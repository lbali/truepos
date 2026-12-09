<?php

declare(strict_types=1);

namespace TruePos\Tests\Unit\Decorators;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TruePos\Contracts\GatewayInterface;
use TruePos\Contracts\ThreeDSecureInterface;
use TruePos\DataTransferObjects\CancelRequest;
use TruePos\DataTransferObjects\PaymentRequest;
use TruePos\DataTransferObjects\PaymentResponse;
use TruePos\DataTransferObjects\StatusRequest;
use TruePos\Decorators\RetryGateway;
use TruePos\Enums\Gateway;
use TruePos\Enums\TransactionStatus;
use TruePos\Enums\TransactionType;
use TruePos\Exceptions\GatewayException;
use TruePos\ValueObjects\Money;

final class RetryGatewayTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private GatewayInterface|Mockery\MockInterface $inner;

    private RetryGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inner = Mockery::mock(GatewayInterface::class);
        // Use delayMs=0 to avoid slow tests
        $this->gateway = new RetryGateway($this->inner, maxRetries: 2, delayMs: 0);
    }

    #[Test]
    public function it_does_not_retry_purchase(): void
    {
        $request = new PaymentRequest(
            amount: new Money(1050),
            orderId: 'ORD-001',
        );

        $exception = new GatewayException('Connection failed');

        $this->inner->expects('purchase')
            ->with($request)
            ->once()
            ->andThrow($exception);

        $this->expectException(GatewayException::class);

        $this->gateway->purchase($request);
    }

    #[Test]
    public function it_retries_status_on_gateway_exception(): void
    {
        $request = new StatusRequest(orderId: 'ORD-001');

        $response = new PaymentResponse(
            isSuccessful: true,
            status: TransactionStatus::Completed,
            gateway: Gateway::NestPay,
            transactionType: TransactionType::StatusQuery,
        );

        $callCount = 0;
        $this->inner->expects('status')
            ->with($request)
            ->times(2)
            ->andReturnUsing(function () use (&$callCount, $response) {
                $callCount++;
                if ($callCount === 1) {
                    throw new GatewayException('Timeout');
                }

                return $response;
            });

        $result = $this->gateway->status($request);

        $this->assertSame($response, $result);
    }

    #[Test]
    public function it_throws_after_max_retries_exhausted(): void
    {
        $request = new StatusRequest(orderId: 'ORD-001');

        $this->inner->expects('status')
            ->with($request)
            ->times(3) // 1 initial + 2 retries
            ->andThrow(new GatewayException('Timeout'));

        $this->expectException(GatewayException::class);
        $this->expectExceptionMessage('Timeout');

        $this->gateway->status($request);
    }

    #[Test]
    public function it_retries_cancel_successfully(): void
    {
        $request = new CancelRequest(orderId: 'ORD-001');

        $response = new PaymentResponse(
            isSuccessful: true,
            status: TransactionStatus::Cancelled,
            gateway: Gateway::NestPay,
            transactionType: TransactionType::Cancel,
        );

        $callCount = 0;
        $this->inner->expects('cancel')
            ->with($request)
            ->times(2)
            ->andReturnUsing(function () use (&$callCount, $response) {
                $callCount++;
                if ($callCount === 1) {
                    throw new GatewayException('Temporary failure');
                }

                return $response;
            });

        $result = $this->gateway->cancel($request);

        $this->assertSame($response, $result);
    }

    #[Test]
    public function it_exposes_three_d_secure_of_the_inner_gateway(): void
    {
        $inner = Mockery::mock(GatewayInterface::class, ThreeDSecureInterface::class);
        $response = new PaymentResponse(
            isSuccessful: true,
            status: TransactionStatus::Completed,
            gateway: Gateway::Iyzico,
            transactionType: TransactionType::Purchase,
        );
        $callback = ['paymentId' => 'PAY-1'];

        // 3DS tamamlama idempotent değil: hata olsa bile yeniden denenmemeli.
        $inner->expects('completeThreeD')->with($callback)->once()->andReturn($response);
        $inner->expects('validateThreeDCallbackPayload')->with($callback)->once()->andReturn(true);

        $gateway = new RetryGateway($inner, maxRetries: 2, delayMs: 0);

        $this->assertInstanceOf(ThreeDSecureInterface::class, $gateway);
        $this->assertTrue($gateway->validateThreeDCallbackPayload($callback));
        $this->assertSame($response, $gateway->completeThreeD($callback));
    }

    #[Test]
    public function it_does_not_retry_complete_three_d(): void
    {
        $inner = Mockery::mock(GatewayInterface::class, ThreeDSecureInterface::class);
        $inner->expects('completeThreeD')->once()->andThrow(new GatewayException('Connection failed'));

        $this->expectException(GatewayException::class);

        (new RetryGateway($inner, maxRetries: 2, delayMs: 0))->completeThreeD([]);
    }

    #[Test]
    public function three_d_calls_fail_clearly_when_inner_gateway_lacks_support(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $this->gateway->completeThreeD([]);
    }
}
