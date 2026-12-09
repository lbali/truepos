<?php

declare(strict_types=1);

namespace TruePos\Gateways\Iyzico;

use TruePos\Contracts\HashGeneratorInterface;

/**
 * iyzico Authorization header:
 * "IYZWS {apiKey}:{hash}"
 *
 * hash = Base64(SHA-1(apiKey + randomHeaderValue + secretKey + requestBody))
 *
 * For PKI (Payment Key Identifier) string generation:
 * Concatenate all request fields in a specific format [key=value,]
 *
 * verify(): 3DS callback imzası (HMAC-SHA256), bkz. metot açıklaması.
 */
final class IyzicoHashGenerator implements HashGeneratorInterface
{
    public function generate(array $parameters, array $credentials): string
    {
        $apiKey = $credentials['apiKey'] ?? '';
        $secretKey = $credentials['secretKey'] ?? '';
        $randomString = $parameters['_random'] ?? bin2hex(random_bytes(8));

        // Build PKI string from parameters (iyzico's specific format)
        $pkiString = $this->buildPkiString($parameters);

        $hashStr = $apiKey . $randomString . $secretKey . $pkiString;

        return base64_encode(hash('sha1', $hashStr, true));
    }

    /**
     * iyzico 3DS callback imzasını doğrular (iyzipay-php callbackUrl_Signature_Validation örneği):
     *
     *   signature = hex( HMAC-SHA256(conversationData:conversationId:mdStatus:paymentId:status, secretKey) )
     *
     * Boş alanlar boş string olarak birleştirilir. secretKey ya da imza yoksa false döner.
     */
    public function verify(string $expected, array $parameters, array $credentials): bool
    {
        $secretKey = (string) ($credentials['secretKey'] ?? '');

        if ($expected === '' || $secretKey === '') {
            return false;
        }

        $dataToSign = implode(':', array_map(
            static fn (string $field): string => is_scalar($parameters[$field] ?? null) ? (string) $parameters[$field] : '',
            ['conversationData', 'conversationId', 'mdStatus', 'paymentId', 'status'],
        ));

        $calculated = hash_hmac('sha256', $dataToSign, $secretKey);

        return hash_equals($calculated, strtolower($expected));
    }

    /**
     * Build iyzico PKI (Payment Key Identifier) request string.
     * Format: [key=value,key=value,...]
     * @param  array<string, mixed>  $data
     */
    private function buildPkiString(array $data): string
    {
        $filtered = array_filter($data, function ($key) {
            return ! str_starts_with((string) $key, '_');
        }, ARRAY_FILTER_USE_KEY);

        if (empty($filtered)) {
            return '[]';
        }

        $parts = [];
        foreach ($filtered as $key => $value) {
            if (is_array($value)) {
                $parts[] = $key . '=' . $this->buildPkiString($value);
            } else {
                $parts[] = $key . '=' . $value;
            }
        }

        return '[' . implode(',', $parts) . ']';
    }
}
