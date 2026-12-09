<?php

declare(strict_types=1);

namespace TruePos\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use TruePos\Contracts\ThreeDSecureInterface;
use TruePos\Events\PaymentCompleted;
use TruePos\Events\PaymentFailed;
use TruePos\Events\ThreeDSecureCallbackReceived;
use TruePos\Exceptions\ThreeDSecureException;
use TruePos\Support\SensitiveDataRedactor;
use TruePos\TruePosManager;

final class ThreeDSecureController extends Controller
{
    /**
     * Sağlayıcıların callback'te sipariş numarasını taşıdığı alanlar.
     * NestPay/PayFor: oid, Garanti: orderID/OrderId, KuveytTürk: MerchantOrderId,
     * iyzico: conversationId, PayTR: merchant_oid.
     */
    private const ORDER_ID_FIELDS = ['oid', 'OrderId', 'orderID', 'MerchantOrderId', 'conversationId', 'merchant_oid'];

    /**
     * Bankadan gelen 3DS POST'u. Bu rota bilerek `web` grubunun dışında (oturum ve CSRF yok):
     * istek başka bir siteden geldiği için SameSite=Lax oturum çerezi gönderilmez, burada
     * oturum açmak kullanıcının mevcut oturumunu yenisiyle ezerdi. Sonuç önbelleğe yazılır
     * ve kullanıcı `web` grubundaki result rotasına (GET) yönlendirilir.
     */
    public function callback(Request $request, TruePosManager $manager, ?string $gateway = null): RedirectResponse
    {
        $callbackData = $request->all();

        event(new ThreeDSecureCallbackReceived(SensitiveDataRedactor::redact($callbackData)));

        $gatewayName = $this->resolveGateway($callbackData, $gateway, $manager);
        $resolved = $manager->gateway($gatewayName);

        if (! $resolved instanceof ThreeDSecureInterface) {
            throw ThreeDSecureException::authenticationFailed();
        }

        $response = $resolved->completeThreeD($callbackData);

        if ($response->isSuccessful()) {
            event(new PaymentCompleted($response));
        } else {
            event(new PaymentFailed($response));
        }

        $token = $manager->storeThreeDResult($response);

        if ($token === null) {
            return redirect($this->resultUrl($response->isSuccessful()));
        }

        return redirect()->route('truepos.threed.result', ['token' => $token]);
    }

    /**
     * Callback'in yönlendirdiği GET rotası (`web` grubunda). Üst düzey GET gezintisinde
     * oturum çerezi gönderildiği için sonuç kullanıcının kendi oturumuna flash'lanır:
     * session('truepos_response').
     */
    public function result(string $token, TruePosManager $manager): RedirectResponse
    {
        $response = $manager->pullThreeDResult($token);

        if ($response === null) {
            return redirect($this->resultUrl(false));
        }

        return redirect($this->resultUrl($response->isSuccessful()))
            ->with('truepos_response', $response);
    }

    private function resultUrl(bool $successful): string
    {
        return (string) ($successful
            ? config('truepos.threed_success_url', '/')
            : config('truepos.threed_failure_url', '/'));
    }

    /**
     * Önce sipariş numarasından (3DS başlatılırken kaydedilen eşleme) gateway'i bulur;
     * eşleme yoksa callback URL'indeki {gateway} parametresine düşer. İkisi de varsa
     * ve farklıysa callback reddedilir.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveGateway(array $data, ?string $routeGateway, TruePosManager $manager): string
    {
        $orderId = '';
        foreach (self::ORDER_ID_FIELDS as $field) {
            if (isset($data[$field]) && is_scalar($data[$field]) && (string) $data[$field] !== '') {
                $orderId = (string) $data[$field];
                break;
            }
        }

        $mapped = $orderId !== '' ? $manager->resolveThreeDMapping($orderId) : null;
        $routeGateway = $routeGateway !== '' ? $routeGateway : null;

        if ($mapped !== null && $routeGateway !== null && $mapped !== $routeGateway) {
            throw ThreeDSecureException::gatewayNotResolved();
        }

        $gateway = $mapped ?? $routeGateway;

        if ($gateway === null) {
            throw ThreeDSecureException::gatewayNotResolved();
        }

        return $gateway;
    }
}
