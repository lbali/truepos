<?php

declare(strict_types=1);

namespace TruePos\Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Client\ClientInterface;
use TruePos\Contracts\ThreeDSecureInterface;
use TruePos\DataTransferObjects\PaymentResponse;
use TruePos\Decorators\RetryGateway;
use TruePos\Exceptions\ThreeDSecureException;
use TruePos\Tests\Support\FakeHttpClient;
use TruePos\Tests\TestCase;
use TruePos\TruePosManager;

final class ThreeDSecureCallbackTest extends TestCase
{
    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient;
        $this->app->instance(ClientInterface::class, $this->http);
    }

    #[Test]
    public function retry_decorated_gateway_is_still_three_d_capable(): void
    {
        $gateway = $this->app->make(TruePosManager::class)->gateway('test_iyzico');

        $this->assertInstanceOf(RetryGateway::class, $gateway);
        $this->assertInstanceOf(ThreeDSecureInterface::class, $gateway);
    }

    #[Test]
    public function iyzico_callback_is_resolved_by_conversation_id_and_result_is_flashed_to_session(): void
    {
        $this->app->make(TruePosManager::class)->registerThreeDMapping('ORD-1', 'test_iyzico');
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'basketId' => 'ORD-1']);

        $callback = $this->post('/truepos/3d/callback', $this->signedCallback());

        $callback->assertRedirect();
        $this->assertMatchesRegularExpression('#/truepos/3d/result/[a-f0-9]{40}$#', (string) $callback->headers->get('Location'));
        $this->assertSame('https://sandbox-api.iyzipay.com/payment/3dsecure/auth', (string) $this->http->lastRequest()->getUri());

        $result = $this->get((string) $callback->headers->get('Location'));

        $result->assertRedirect('/odeme/basarili');
        $result->assertSessionHas('truepos_response', fn (PaymentResponse $r): bool => $r->isSuccessful() && $r->transactionId === 'PAY-1');

        // Sonuç tek kullanımlık.
        $this->get((string) $callback->headers->get('Location'))->assertRedirect('/odeme/hata');
    }

    #[Test]
    public function gateway_route_parameter_is_used_when_no_mapping_exists(): void
    {
        $this->http->pushJson(['status' => 'success', 'paymentId' => 'PAY-1', 'basketId' => 'ORD-1']);

        $this->post(route('truepos.threed.callback', ['gateway' => 'test_iyzico']), $this->signedCallback())
            ->assertRedirect();

        $this->assertCount(1, $this->http->requests);
    }

    #[Test]
    public function mapping_and_route_parameter_must_agree(): void
    {
        $this->app->make(TruePosManager::class)->registerThreeDMapping('ORD-1', 'test_nestpay');
        $this->withoutExceptionHandling();

        $this->expectException(ThreeDSecureException::class);

        $this->post(route('truepos.threed.callback', ['gateway' => 'test_iyzico']), $this->signedCallback());
    }

    #[Test]
    public function unresolvable_callback_is_rejected(): void
    {
        $this->withoutExceptionHandling();

        $this->expectException(ThreeDSecureException::class);

        $this->post('/truepos/3d/callback', $this->signedCallback());
    }

    #[Test]
    public function callback_is_stateless_and_result_route_uses_web_group(): void
    {
        $callback = Route::getRoutes()->getByName('truepos.threed.callback');
        $result = Route::getRoutes()->getByName('truepos.threed.result');

        $this->assertNotNull($callback);
        $this->assertNotNull($result);
        $this->assertNotContains('web', $callback->gatherMiddleware());
        $this->assertContains('web', $result->gatherMiddleware());
        $this->assertSame('/truepos/3d/callback', route('truepos.threed.callback', [], false));
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));

        $app['config']->set('truepos.threed_success_url', '/odeme/basarili');
        $app['config']->set('truepos.threed_failure_url', '/odeme/hata');
        $app['config']->set('truepos.gateways.test_iyzico', [
            'driver' => 'iyzico',
            'api_key' => 'KEY',
            'secret_key' => 'SECRET',
            'payment_url' => 'https://sandbox-api.iyzipay.com/payment/auth',
            'threed_gateway_url' => 'https://sandbox-api.iyzipay.com/payment/3dsecure/initialize',
            // RetryGateway sarmalı açıkken de 3DS callback'i çalışmalı.
            'retry' => true,
            'retry_delay_ms' => 0,
        ]);
    }

    /** @return array<string, string> */
    private function signedCallback(): array
    {
        $callback = ['status' => 'success', 'paymentId' => 'PAY-1', 'conversationData' => '', 'conversationId' => 'ORD-1', 'mdStatus' => '1'];
        $callback['signature'] = hash_hmac('sha256', ':ORD-1:1:PAY-1:success', 'SECRET');

        return $callback;
    }
}
