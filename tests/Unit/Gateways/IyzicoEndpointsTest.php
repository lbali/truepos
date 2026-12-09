<?php

declare(strict_types=1);

namespace TruePos\Tests\Unit\Gateways;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TruePos\Builder\PaymentRequestBuilder;
use TruePos\DataTransferObjects\CancelRequest;
use TruePos\DataTransferObjects\PaymentRequest;
use TruePos\DataTransferObjects\RefundRequest;
use TruePos\DataTransferObjects\StatusRequest;
use TruePos\Exceptions\HashMismatchException;
use TruePos\Gateways\Iyzico\IyzicoGateway;
use TruePos\Gateways\Iyzico\IyzicoHashGenerator;
use TruePos\Gateways\Iyzico\IyzicoResponseParser;
use TruePos\Serializers\JsonSerializer;
use TruePos\Tests\Support\FakeHttpClient;
use TruePos\ValueObjects\CreditCard;
use TruePos\ValueObjects\Money;

/**
 * iyzico'nun her işlem tipini doğru endpoint'e ve doğru kimlikle gönderdiğini doğrular
 * (yollar iyzipay-php SDK'sı ile aynı).
 */
final class IyzicoEndpointsTest extends TestCase
{
    private const BASE = 'https://sandbox-api.iyzipay.com';

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient;
    }

    #[Test]
    public function purchase_goes_to_payment_auth(): void
    {
        $this->gateway()->purchase($this->request());

        $this->assertSame(self::BASE.'/payment/auth', (string) $this->http->lastRequest()->getUri());
    }

    #[Test]
    public function pre_authorize_goes_to_payment_preauth_not_auth(): void
    {
        $this->gateway()->preAuthorize($this->request());

        $this->assertSame(self::BASE.'/payment/preauth', (string) $this->http->lastRequest()->getUri());
    }

    #[Test]
    public function post_authorize_uses_payment_id_on_payment_postauth(): void
    {
        $this->gateway()->postAuthorize('PAY-1', Money::fromDecimal('10.50'));

        $this->assertSame(self::BASE.'/payment/postauth', (string) $this->http->lastRequest()->getUri());
        $body = $this->http->lastJsonBody();
        $this->assertSame('PAY-1', $body['paymentId']);
        $this->assertArrayNotHasKey('paymentTransactionId', $body);
        $this->assertSame('10.50', $body['paidPrice']);
    }

    #[Test]
    public function refund_uses_payment_id_on_amount_based_refund_endpoint(): void
    {
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'price' => 5.0]);

        $response = $this->gateway()->refund(new RefundRequest('ORD-1', Money::fromDecimal('5.00'), 'PAY-1'));

        $this->assertSame(self::BASE.'/v2/payment/refund', (string) $this->http->lastRequest()->getUri());
        $body = $this->http->lastJsonBody();
        $this->assertSame('PAY-1', $body['paymentId']);
        $this->assertArrayNotHasKey('paymentTransactionId', $body);
        $this->assertTrue($response->isSuccessful());
    }

    #[Test]
    public function cancel_goes_to_payment_cancel_with_payment_id(): void
    {
        $this->gateway()->cancel(new CancelRequest('ORD-1', 'PAY-1'));

        $this->assertSame(self::BASE.'/payment/cancel', (string) $this->http->lastRequest()->getUri());
        $this->assertSame('PAY-1', $this->http->lastJsonBody()['paymentId']);
    }

    #[Test]
    public function status_goes_to_payment_detail_and_reads_payment_status(): void
    {
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'paymentStatus' => 'FAILURE']);

        $response = $this->gateway()->status(new StatusRequest('ORD-1', 'PAY-1'));

        $this->assertSame(self::BASE.'/payment/detail', (string) $this->http->lastRequest()->getUri());
        $body = $this->http->lastJsonBody();
        $this->assertSame('PAY-1', $body['paymentId']);
        $this->assertSame('ORD-1', $body['paymentConversationId']);
        $this->assertFalse($response->isSuccessful(), 'paymentStatus FAILURE başarılı sayılmamalı.');
    }

    #[Test]
    public function status_without_transaction_id_queries_by_order_id(): void
    {
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'paymentStatus' => 'SUCCESS']);

        $response = $this->gateway()->status(new StatusRequest('ORD-1'));

        $body = $this->http->lastJsonBody();
        $this->assertArrayNotHasKey('paymentId', $body);
        $this->assertSame('ORD-1', $body['paymentConversationId']);
        $this->assertTrue($response->isSuccessful());
    }

    #[Test]
    public function signature_is_computed_over_the_actual_endpoint_path(): void
    {
        $this->gateway()->refund(new RefundRequest('ORD-1', Money::fromDecimal('5.00'), 'PAY-1'));

        $request = $this->http->lastRequest();
        $randomKey = $request->getHeaderLine('x-iyzi-rnd');
        $decoded = base64_decode(substr($request->getHeaderLine('Authorization'), strlen('IYZWSv2 ')));
        $expected = hash_hmac('sha256', $randomKey.'/v2/payment/refund'.$request->getBody(), 'SECRET');

        $this->assertStringContainsString('signature:'.$expected, $decoded);
    }

    #[Test]
    public function three_d_purchase_initializes_on_3dsecure_initialize(): void
    {
        $this->http->pushJson(['status' => 'success', 'threeDSHtmlContent' => base64_encode('<html></html>')]);

        $this->gateway()->purchase($this->request(threeD: true));

        $this->assertSame(self::BASE.'/payment/3dsecure/initialize', (string) $this->http->lastRequest()->getUri());
    }

    #[Test]
    public function three_d_pre_authorize_initializes_on_preauth_endpoint(): void
    {
        $this->http->pushJson(['status' => 'success', 'threeDSHtmlContent' => base64_encode('<html></html>')]);

        $response = $this->gateway()->preAuthorize($this->request(threeD: true));

        $this->assertSame(self::BASE.'/payment/3dsecure/initialize/preauth', (string) $this->http->lastRequest()->getUri());
        $this->assertTrue($response->isThreeDRedirect());
    }

    #[Test]
    public function complete_three_d_with_valid_signature_calls_3dsecure_auth(): void
    {
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'basketId' => 'ORD-1']);

        $response = $this->gateway()->completeThreeD($this->signedCallback());

        $this->assertSame(self::BASE.'/payment/3dsecure/auth', (string) $this->http->lastRequest()->getUri());
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('PAY-1', $response->transactionId);
    }

    #[Test]
    public function complete_three_d_rejects_forged_callback_without_http_call(): void
    {
        $callback = $this->signedCallback();
        $callback['paymentId'] = 'PAY-OTHER';

        try {
            $this->gateway()->completeThreeD($callback);
            $this->fail('Sahte callback kabul edildi.');
        } catch (HashMismatchException) {
            $this->assertSame([], $this->http->requests);
        }
    }

    #[Test]
    public function base_url_config_overrides_derived_host(): void
    {
        $this->gateway(['base_url' => 'https://api.iyzipay.com/'])->cancel(new CancelRequest('ORD-1', 'PAY-1'));

        $this->assertSame('https://api.iyzipay.com/payment/cancel', (string) $this->http->lastRequest()->getUri());
    }

    #[Test]
    public function hash_generator_verifies_official_sample_signature(): void
    {
        // iyzipay-php samples/callbackUrl_Signature_Validation.php örneğindeki değerler.
        $generator = new IyzicoHashGenerator;
        $params = ['status' => 'success', 'paymentId' => '22484292', 'conversationData' => '', 'conversationId' => '', 'mdStatus' => '1'];
        $credentials = ['secretKey' => 'jLc7GQHD2pyJoqXDeEcTnGHYtP7Ai5jl'];

        $this->assertTrue($generator->verify('a4f73b80bb32a6ef8358090bbd8609a49a7b53f463048f8ef147496e236d04f0', $params, $credentials));
        $this->assertFalse($generator->verify('a4f73b80bb32a6ef8358090bbd8609a49a7b53f463048f8ef147496e236d04f1', $params, $credentials));
        $this->assertFalse($generator->verify('', $params, $credentials));
        $this->assertFalse($generator->verify('a4f73b80bb32a6ef8358090bbd8609a49a7b53f463048f8ef147496e236d04f0', $params, []));
    }

    /** @return array<string, string> */
    private function signedCallback(): array
    {
        $callback = ['status' => 'success', 'paymentId' => 'PAY-1', 'conversationData' => '', 'conversationId' => 'ORD-1', 'mdStatus' => '1'];
        $callback['signature'] = hash_hmac('sha256', ':ORD-1:1:PAY-1:success', 'SECRET');

        return $callback;
    }

    private function request(bool $threeD = false): PaymentRequest
    {
        $builder = PaymentRequestBuilder::create()
            ->card(new CreditCard('5528790000000008', '12', '30', '123', 'Test User'))
            ->amount(10.00)
            ->orderId('ORD-1');

        if ($threeD) {
            $builder = $builder->threeD('https://shop.test/truepos/3d/callback');
        }

        return $builder->build();
    }

    /** @param  array<string, mixed>  $extra */
    private function gateway(array $extra = []): IyzicoGateway
    {
        return new IyzicoGateway(
            config: $extra + [
                'api_key' => 'KEY',
                'secret_key' => 'SECRET',
                'payment_url' => self::BASE.'/payment/auth',
                'threed_gateway_url' => self::BASE.'/payment/3dsecure/initialize',
            ],
            serializer: new JsonSerializer,
            hashGenerator: new IyzicoHashGenerator,
            responseParser: new IyzicoResponseParser,
            httpClient: $this->http,
        );
    }
}
