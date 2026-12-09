<?php

declare(strict_types=1);

namespace TruePos;

use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use TruePos\Contracts\GatewayInterface;
use TruePos\DataTransferObjects\PaymentResponse;
use TruePos\Decorators\LoggingGateway;
use TruePos\Decorators\RetryGateway;
use TruePos\Enums\Gateway;
use TruePos\Exceptions\InvalidConfigurationException;
use TruePos\Factory\GatewayFactory;
use TruePos\Gateways\AbstractGateway;

final class TruePosManager
{
    /** @var array<string, GatewayInterface> */
    private array $gateways = [];

    /**
     * @param  array<string, mixed>  $config  Full truepos config array.
     */
    public function __construct(
        private readonly array $config,
        private readonly GatewayFactory $factory,
        private readonly ClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?CacheInterface $cache = null,
    ) {}

    /**
     * Get a gateway instance by config name (e.g., 'akbank', 'garanti', 'isbank').
     */
    public function gateway(?string $name = null): GatewayInterface
    {
        $name ??= $this->defaultGateway();

        return $this->gateways[$name] ??= $this->resolve($name);
    }

    /**
     * Store the orderId → gateway mapping for 3DS callback resolution.
     */
    public function registerThreeDMapping(string $orderId, string $gatewayName): void
    {
        $ttl = (int) ($this->config['threed_mapping_ttl'] ?? 3600);

        $this->cache?->set("truepos_3d_{$orderId}", $gatewayName, $ttl);
    }

    /**
     * Resolve the gateway name for a 3DS callback by orderId.
     */
    public function resolveThreeDMapping(string $orderId): ?string
    {
        return $this->cache?->get("truepos_3d_{$orderId}");
    }

    /**
     * 3DS callback sonucunu kısa ömürlü, tahmin edilemez bir anahtarla önbelleğe yazar.
     * Önbellek yoksa null döner.
     */
    public function storeThreeDResult(PaymentResponse $response): ?string
    {
        if ($this->cache === null) {
            return null;
        }

        $token = bin2hex(random_bytes(20));
        $ttl = (int) ($this->config['threed_result_ttl'] ?? 300);

        $this->cache->set("truepos_3d_result_{$token}", $response, $ttl);

        return $token;
    }

    /**
     * Önbellekteki 3DS sonucunu bir kez okur ve siler.
     */
    public function pullThreeDResult(string $token): ?PaymentResponse
    {
        if ($this->cache === null || preg_match('/^[a-f0-9]{40}$/', $token) !== 1) {
            return null;
        }

        $key = "truepos_3d_result_{$token}";
        $response = $this->cache->get($key);
        $this->cache->delete($key);

        return $response instanceof PaymentResponse ? $response : null;
    }

    private function resolve(string $name): GatewayInterface
    {
        $gatewayConfig = $this->config['gateways'][$name] ?? null;

        if ($gatewayConfig === null) {
            throw InvalidConfigurationException::gatewayNotConfigured($name);
        }

        $driver = $gatewayConfig['driver'] ?? $name;
        $gatewayEnum = Gateway::from($driver);

        $gateway = $this->factory->create(
            gateway: $gatewayEnum,
            config: $gatewayConfig,
            httpClient: $this->httpClient,
        );

        // Auto-register 3DS mapping when a 3D redirect is created
        if ($gateway instanceof AbstractGateway && $this->cache !== null) {
            $gateway->setOnThreeDInitialized(
                fn (string $orderId, string $gatewayName) => $this->registerThreeDMapping($orderId, $name),
            );
        }

        // Apply decorators from config
        $loggingEnabled = $gatewayConfig['logging']
            ?? $this->config['logging']
            ?? false;

        if ($loggingEnabled && $this->logger !== null) {
            $gateway = new LoggingGateway($gateway, $this->logger);
        }

        if ($gatewayConfig['retry'] ?? false) {
            $gateway = new RetryGateway(
                $gateway,
                $gatewayConfig['retry_attempts'] ?? 2,
                $gatewayConfig['retry_delay_ms'] ?? 500,
            );
        }

        return $gateway;
    }

    private function defaultGateway(): string
    {
        $default = $this->config['default'] ?? null;

        if ($default === null) {
            throw InvalidConfigurationException::noDefault();
        }

        return $default;
    }
}
