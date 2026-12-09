<?php

declare(strict_types=1);

namespace TruePos\Gateways\Iyzico;

use TruePos\Contracts\CardStorageInterface;
use TruePos\DataTransferObjects\CancelRequest;
use TruePos\DataTransferObjects\PaymentRequest;
use TruePos\DataTransferObjects\PaymentResponse;
use TruePos\DataTransferObjects\RefundRequest;
use TruePos\DataTransferObjects\StatusRequest;
use TruePos\DataTransferObjects\StoredCardChargeRequest;
use TruePos\DataTransferObjects\ThreeDSecureData;
use TruePos\Enums\Currency;
use TruePos\Enums\Gateway;
use TruePos\Enums\PaymentModel;
use TruePos\Enums\TransactionType;
use TruePos\Exceptions\InvalidConfigurationException;
use TruePos\Exceptions\ThreeDSecureException;
use TruePos\Gateways\AbstractGateway;
use TruePos\ValueObjects\Money;

/**
 * iyzico payment facilitator gateway.
 *
 * REST JSON API with PKI-based authorization headers.
 * Amount is decimal string (e.g., "1.0", "100.50").
 * Requires basket items in every payment request.
 * 3DS uses iyzico's initialize/callback flow.
 */
final class IyzicoGateway extends AbstractGateway implements CardStorageInterface
{
    public function gateway(): Gateway
    {
        return Gateway::Iyzico;
    }

    public function supportsInstallment(): bool
    {
        return true;
    }

    public function supportedPaymentModels(): array
    {
        return [
            PaymentModel::Regular,
            PaymentModel::ThreeD,
        ];
    }

    /**
     * Saklı kartla (cardUserKey + cardToken) tek çekim — PAN/CVC yok, non-3DS.
     * Recurring/abonelik yenilemeleri için (CardStorageInterface).
     */
    public function chargeStoredCard(StoredCardChargeRequest $request): PaymentResponse
    {
        return $this->executeTransaction(
            $this->buildStoredCardParameters($request),
            TransactionType::Purchase,
        );
    }

    /**
     * iyzico 3DS callback doğrulaması. callbackUrl'e gelen POST şu alanları taşır:
     * status, paymentId, conversationData, conversationId, mdStatus, signature.
     * signature, HMAC-SHA256 ile secretKey üzerinden hesaplanır
     * (bkz. IyzicoHashGenerator::verify). İmza yoksa ya da tutmazsa callback reddedilir.
     * Ödeme yine de completeThreeD() içindeki /payment/3dsecure/auth çağrısıyla kesinleşir.
     *
     * @param  array<string, mixed>  $callbackData
     */
    public function validateThreeDCallbackPayload(array $callbackData): bool
    {
        if (empty($callbackData['paymentId']) || empty($callbackData['conversationId'])) {
            return false;
        }

        $signature = $callbackData['signature'] ?? null;
        if (! is_string($signature) || $signature === '') {
            return false;
        }

        return $this->hashGenerator->verify($signature, $callbackData, $this->credentials());
    }

    protected function buildPurchaseParameters(PaymentRequest $request): array
    {
        return [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $request->orderId,
            'price' => $request->amount->toDecimal(),
            'paidPrice' => $request->amount->toDecimal(),
            'currency' => $this->currencyCode($request->amount),
            'installment' => $request->hasInstallment() ? $request->installment : 1,
            'basketId' => $request->orderId,
            'paymentChannel' => 'WEB',
            'paymentGroup' => 'PRODUCT',
            'paymentCard' => [
                'cardHolderName' => $request->card?->holderName ?? '',
                'cardNumber' => $request->card?->number ?? '',
                'expireMonth' => $request->card ? str_pad($request->card->expiryMonth, 2, '0', STR_PAD_LEFT) : '',
                'expireYear' => $request->card ? (strlen($request->card->expiryYear) === 2 ? '20'.$request->card->expiryYear : $request->card->expiryYear) : '',
                'cvc' => $request->card?->cvv ?? '',
                'registerCard' => $request->storeCard ? '1' : '0',
            ],
            'buyer' => [
                'id' => $request->customer?->identity ?? 'BUYER_'.$request->orderId,
                'name' => $this->extractFirstName($request->customer?->name),
                'surname' => $this->extractLastName($request->customer?->name),
                'email' => $request->customer?->email ?? 'noemail@example.com',
                'ip' => $request->customer?->ip ?? '',
                'identityNumber' => $request->customer?->identity ?? '11111111111',
                'registrationAddress' => 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
            ],
            'shippingAddress' => [
                'contactName' => $request->customer?->name ?? 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
                'address' => 'N/A',
            ],
            'billingAddress' => [
                'contactName' => $request->customer?->name ?? 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
                'address' => 'N/A',
            ],
            'basketItems' => [
                [
                    'id' => $request->orderId,
                    'name' => $request->metadata['itemName'] ?? 'Ödeme',
                    'category1' => $request->metadata['category'] ?? 'Default',
                    'itemType' => 'PHYSICAL',
                    'price' => $request->amount->toDecimal(),
                ],
            ],
        ];
    }

    /** Parametreler satışla aynı; fark endpoint'te (/payment/preauth, bkz. endpointFor). */
    protected function buildPreAuthParameters(PaymentRequest $request): array
    {
        return $this->buildPurchaseParameters($request);
    }

    /** /payment/postauth: ön provizyonun paymentId'si ile kapama. */
    protected function buildPostAuthParameters(string $transactionId, Money $amount): array
    {
        return [
            'locale' => $this->config['locale'] ?? 'tr',
            'paymentId' => $transactionId,
            'paidPrice' => $amount->toDecimal(),
            'currency' => $this->currencyCode($amount),
            'ip' => '127.0.0.1',
        ];
    }

    /**
     * Tutar bazlı iade (/v2/payment/refund): paymentId + price. Böylece ödeme yanıtındaki
     * transactionId (paymentId) doğrudan kullanılır; kalem bazlı paymentTransactionId gerekmez.
     */
    protected function buildRefundParameters(RefundRequest $request): array
    {
        return [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $request->orderId,
            'paymentId' => $request->transactionId ?? '',
            'price' => $request->amount->toDecimal(),
            'ip' => '127.0.0.1',
        ];
    }

    protected function buildCancelParameters(CancelRequest $request): array
    {
        return [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $request->orderId,
            'paymentId' => $request->transactionId ?? '',
            'ip' => '127.0.0.1',
        ];
    }

    /** /payment/detail: paymentId varsa onunla, yoksa sipariş numarasıyla (paymentConversationId) sorgular. */
    protected function buildStatusParameters(StatusRequest $request): array
    {
        $params = [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $request->orderId,
            'paymentConversationId' => $request->orderId,
        ];

        if ($request->transactionId !== null && $request->transactionId !== '') {
            $params['paymentId'] = $request->transactionId;
        }

        return $params;
    }

    protected function buildThreeDFormParameters(PaymentRequest $request): array
    {
        $params = $this->buildPurchaseParameters($request);
        $params['callbackUrl'] = $request->callbackUrl ?? $this->config['callback_url'] ?? '';

        return $params;
    }

    protected function buildThreeDProvisionParameters(array $callbackData): array
    {
        $params = [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $callbackData['conversationId'] ?? '',
            'paymentId' => $callbackData['paymentId'] ?? '',
        ];

        if (! empty($callbackData['conversationData'])) {
            $params['conversationData'] = $callbackData['conversationData'];
        }

        return $params;
    }

    protected function applyHash(array $parameters, string $hash): array
    {
        $parameters['_authorization'] = $hash;
        $parameters['_random'] = $parameters['_random'] ?? bin2hex(random_bytes(8));

        return $parameters;
    }

    /**
     * iyzico v2 kimlik doğrulama (IYZWSv2). İmza gövdeye ve URL path'ine bağlı olduğundan
     * post-serialization signRequest hook'unda üretilir:
     *   signature = hex( HMAC-SHA256(randomKey + uriPath + body, secretKey) )
     *   Authorization: IYZWSv2 base64("apiKey:..&randomKey:..&signature:..")
     *   x-iyzi-rnd: randomKey
     * (Legacy v1 IYZWS/PKI yalnız 3DS form yolunda kalır; v2 server-to-server'da.)
     *
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    protected function signRequest(string $payload, string $url, array $headers): array
    {
        $apiKey = (string) ($this->config['api_key'] ?? '');
        $secretKey = (string) ($this->config['secret_key'] ?? '');
        $randomKey = time().bin2hex(random_bytes(8));
        $uriPath = (string) (parse_url($url, PHP_URL_PATH) ?: '');
        $signature = hash_hmac('sha256', $randomKey.$uriPath.$payload, $secretKey);

        $authParams = 'apiKey:'.$apiKey.'&randomKey:'.$randomKey.'&signature:'.$signature;
        $headers['Authorization'] = 'IYZWSv2 '.base64_encode($authParams);
        $headers['x-iyzi-rnd'] = $randomKey;
        $headers['Accept'] = 'application/json';

        return $headers;
    }

    protected function credentials(): array
    {
        return [
            'apiKey' => $this->config['api_key'],
            'secretKey' => $this->config['secret_key'],
        ];
    }

    protected function endpoint(): string
    {
        return $this->config['payment_url'];
    }

    protected function threeDGatewayUrl(): string
    {
        return $this->config['threed_gateway_url'];
    }

    protected function extractMdStatus(array $callbackData): ?string
    {
        return $callbackData['status'] ?? null;
    }

    protected function isThreeDAuthSuccessful(?string $mdStatus): bool
    {
        return $mdStatus === 'success';
    }

    protected function requiresProvisionAfterThreeD(): bool
    {
        return true;
    }

    protected function threeDUsesServerInitialize(): bool
    {
        return true;
    }

    /**
     * iyzico /payment/3dsecure/initialize yanıtı: { status, threeDSHtmlContent (base64) }.
     * Hazır HTML'i çözüp ThreeDSecureData->htmlContent olarak döner.
     *
     * @param  array<string, mixed>  $parsed
     */
    protected function parseThreeDInitialize(array $parsed): ThreeDSecureData
    {
        if (($parsed['status'] ?? '') !== 'success') {
            throw ThreeDSecureException::initializationFailed($parsed['errorMessage'] ?? null);
        }

        $html = (string) ($parsed['threeDSHtmlContent'] ?? '');
        $decoded = base64_decode($html, true);

        return new ThreeDSecureData(htmlContent: $decoded !== false && $decoded !== '' ? $decoded : $html);
    }

    /**
     * iyzico her işlem tipi için ayrı endpoint kullanır. Satış payment_url'e gider
     * (geriye uyumluluk); diğerleri API kök adresinden türetilir.
     */
    protected function endpointFor(TransactionType $type): string
    {
        return match ($type) {
            TransactionType::Purchase => $this->endpoint(),
            TransactionType::PreAuth => $this->baseUrl().'/payment/preauth',
            TransactionType::PostAuth => $this->baseUrl().'/payment/postauth',
            TransactionType::Refund => $this->baseUrl().'/v2/payment/refund',
            TransactionType::Cancel => $this->baseUrl().'/payment/cancel',
            TransactionType::StatusQuery => $this->baseUrl().'/payment/detail',
        };
    }

    /** 3DS ön provizyon /payment/3dsecure/initialize/preauth'a, satış threed_gateway_url'e gider. */
    protected function threeDInitializeEndpoint(TransactionType $type): string
    {
        if ($type === TransactionType::PreAuth) {
            return $this->baseUrl().'/payment/3dsecure/initialize/preauth';
        }

        return $this->threeDGatewayUrl();
    }

    /** 3DS tamamlama iyzico'da /payment/3dsecure/auth'a gider (purchase endpoint'i değil). */
    protected function threeDProvisionEndpoint(): string
    {
        if (! empty($this->config['threed_auth_url'])) {
            return (string) $this->config['threed_auth_url'];
        }

        return $this->baseUrl().'/payment/3dsecure/auth';
    }

    /**
     * API kök adresi: config('base_url') verilmişse o, yoksa payment_url'in
     * scheme://host[:port] kısmı (ör. https://sandbox-api.iyzipay.com).
     */
    private function baseUrl(): string
    {
        if (! empty($this->config['base_url'])) {
            return rtrim((string) $this->config['base_url'], '/');
        }

        $parts = parse_url((string) ($this->config['payment_url'] ?? ''));
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            throw InvalidConfigurationException::missingKey('iyzico', 'base_url');
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Saklı kart parametreleri — buildPurchaseParameters ile aynı, ancak paymentCard
     * ham kart yerine cardUserKey + cardToken taşır.
     *
     * @return array<string, mixed>
     */
    private function buildStoredCardParameters(StoredCardChargeRequest $request): array
    {
        return [
            'locale' => $this->config['locale'] ?? 'tr',
            'conversationId' => $request->orderId,
            'price' => $request->amount->toDecimal(),
            'paidPrice' => $request->amount->toDecimal(),
            'currency' => $this->currencyCode($request->amount),
            'installment' => $request->hasInstallment() ? $request->installment : 1,
            'basketId' => $request->orderId,
            'paymentChannel' => 'WEB',
            'paymentGroup' => 'PRODUCT',
            'paymentCard' => [
                'cardUserKey' => $request->cardUserKey,
                'cardToken' => $request->cardToken,
            ],
            'buyer' => [
                'id' => $request->customer?->identity ?? 'BUYER_'.$request->orderId,
                'name' => $this->extractFirstName($request->customer?->name),
                'surname' => $this->extractLastName($request->customer?->name),
                'email' => $request->customer?->email ?? 'noemail@example.com',
                'ip' => $request->customer?->ip ?? '',
                'identityNumber' => $request->customer?->identity ?? '11111111111',
                'registrationAddress' => 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
            ],
            'shippingAddress' => [
                'contactName' => $request->customer?->name ?? 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
                'address' => 'N/A',
            ],
            'billingAddress' => [
                'contactName' => $request->customer?->name ?? 'N/A',
                'city' => 'Istanbul',
                'country' => 'Turkey',
                'address' => 'N/A',
            ],
            'basketItems' => [
                [
                    'id' => $request->orderId,
                    'name' => $request->metadata['itemName'] ?? 'Ödeme',
                    'category1' => $request->metadata['category'] ?? 'Default',
                    'itemType' => 'PHYSICAL',
                    'price' => $request->amount->toDecimal(),
                ],
            ],
        ];
    }

    private function currencyCode(Money $money): string
    {
        return match ($money->currency) {
            Currency::TRY => 'TRY',
            Currency::USD => 'USD',
            Currency::EUR => 'EUR',
            Currency::GBP => 'GBP',
        };
    }

    private function extractFirstName(?string $fullName): string
    {
        if ($fullName === null || $fullName === '') {
            return 'N/A';
        }

        $parts = explode(' ', trim($fullName));

        return $parts[0];
    }

    private function extractLastName(?string $fullName): string
    {
        if ($fullName === null || $fullName === '') {
            return 'N/A';
        }

        $parts = explode(' ', trim($fullName));

        return count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $parts[0];
    }
}
