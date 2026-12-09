# TruePos

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lbali/truepos.svg?style=flat-square)](https://packagist.org/packages/lbali/truepos)
[![License](https://img.shields.io/github/license/lbali/truepos?style=flat-square)](LICENSE)
[![PHP Version](https://img.shields.io/packagist/php-v/lbali/truepos?style=flat-square)](composer.json)

Tüm Türk sanal POS sağlayıcılarını tek bir birleşik API altında toplayan, framework-bağımsız PHP paketi. Laravel entegrasyonu dahildir.

Bir sağlayıcıdan diğerine geçmek için tek yapmanız gereken ayarları değiştirmek — kodunuz aynı kalır.

> **Durum: Beta** — Canlıya almadan önce kendi banka/ödeme kuruluşu bilgilerinizle test edin. 3DS geri dönüşleri mümkün olan yerlerde hash ile doğrulanır; bazı sağlayıcılarda (PosNet) doğrulama sunucudan sunucuya provizyon adımında yapılır.

## Desteklenen Sağlayıcılar

### Banka Sanal POS'ları

| Sağlayıcı | Sürücü | Ayar Adı | Bankalar |
|-----------|--------|----------|----------|
| **NestPay (EST)** | `nestpay` | `akbank` `isbank` `ziraat` `halkbank` `teb` `denizbank` | Akbank, İş Bankası, Ziraat, Halkbank, TEB, Denizbank, Anadolubank, ING |
| **Garanti GVP** | `garanti` | `garanti` | Garanti BBVA |
| **PosNet** | `posnet` | `yapikredi` | Yapı Kredi |
| **PayFor** | `payfor` | `qnbfinansbank` | QNB Finansbank |
| **Vakıfbank VPOS** | `vakifbank` | `vakifbank` | Vakıfbank |
| **Kuveyt Türk** | `kuveytturk` | `kuveytturk` | Kuveyt Türk |

### Ödeme Kuruluşları

| Sağlayıcı | Sürücü | Ayar Adı |
|-----------|--------|----------|
| **iyzico** | `iyzico` | `iyzico` |
| **Moka** | `moka` | `moka` |
| **Sipay** | `sipay` | `sipay` |
| **Param** | `param` | `param` |
| **PayTR** | `paytr` | `paytr` |
| **Tosla** | `tosla` | `tosla` |
| **EsnekPOS** | `esnekpos` | `esnekpos` |
| **Paratika** | `paratika` | `paratika` |
| **Lidio** | `lidio` | `lidio` |

### Orkestratör

| Sağlayıcı | Sürücü | Ayar Adı |
|-----------|--------|----------|
| **Craftgate** | `craftgate` | `craftgate` |

### Desteklenen Özellikler

| Sağlayıcı | Satış | 3D Secure | 3D Pay | 3D Host | Taksit | Ön Provizyon | İade | İptal | Sorgu |
|-----------|:-----:|:---------:|:------:|:-------:|:------:|:------------:|:----:|:-----:|:-----:|
| **NestPay** | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Garanti** | :white_check_mark: | :white_check_mark: | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **PosNet** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **PayFor** | :white_check_mark: | :white_check_mark: | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Vakıfbank** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Kuveyt Türk** | | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **iyzico** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Moka** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Sipay** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Param** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **PayTR** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Tosla** | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **EsnekPOS** | | :white_check_mark: | | :white_check_mark: | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Paratika** | :white_check_mark: | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Lidio** | :white_check_mark: | :white_check_mark: | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| **Craftgate** | :white_check_mark: | :white_check_mark: | | | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: | :white_check_mark: |

> NestPay sürücüsü tek başına 8+ bankayı destekler. Toplamda **20+ banka ve ödeme kuruluşu** tek API ile kullanılabilir.

> **Kart saklama (card-on-file / recurring):** `CardStorageInterface` ile saklı karttan tekrar tahsilat. Şu an **iyzico** destekliyor — ödemede `->storeCard()` ile kart tokenize edilir, sonra `chargeStoredCard()` ile PAN/CVC olmadan çekilir (abonelik yenileme vb.).

## Gereksinimler

- PHP 8.2+
- PSR-18 HTTP İstemcisi (Guzzle, Symfony HttpClient vb.)
- Laravel 11/12/13 (isteğe bağlı — ServiceProvider, Facade, ayar dosyası, rotalar). Laravel 13 PHP 8.3+ ister.

## Kurulum

```bash
composer require lbali/truepos
```

### Laravel Kurulumu

Ayar dosyasını yayınlayın:

```bash
php artisan vendor:publish --tag=truepos-config
```

İşlem kaydı tutmak istiyorsanız migration'ları da yayınlayın:

```bash
php artisan vendor:publish --tag=truepos-migrations
php artisan migrate
```

## Kullanım

### Basit Ödeme

```php
use TruePos\Facades\TruePos;
use TruePos\Builder\PaymentRequestBuilder;
use TruePos\ValueObjects\CreditCard;
use TruePos\ValueObjects\Customer;

$request = PaymentRequestBuilder::create()
    ->card(new CreditCard(
        number: '4546711234567894',
        expiryMonth: '12',
        expiryYear: '30',
        cvv: '000',
        holderName: 'Levent Bali',
    ))
    ->amount(250.50)
    ->installment(3)
    ->customer(new Customer(ip: request()->ip()))
    ->build();

$response = TruePos::gateway('akbank')->purchase($request);

if ($response->isSuccessful()) {
    // $response->transactionId
    // $response->authCode
}
```

### 3D Secure Ödeme

```php
$request = PaymentRequestBuilder::create()
    ->card($card)
    ->amount(500.00)
    ->threeD(route('truepos.threed.callback'))
    ->installment(6)
    ->customer(new Customer(ip: request()->ip()))
    ->build();

$response = TruePos::gateway('garanti')->purchase($request);

if ($response->isThreeDRedirect()) {
    return view('truepos::redirect', [
        'gatewayUrl'  => $response->threeDSecureData->gatewayUrl,
        'parameters'  => $response->threeDSecureData->formParameters,
    ]);
}
```

3D Secure geri dönüşü Laravel'de otomatik yönetilir. Sonucu dinlemek için olay dinleyicileri kullanın:

```php
use TruePos\Events\PaymentCompleted;
use TruePos\Events\PaymentFailed;

Event::listen(PaymentCompleted::class, function (PaymentCompleted $event) {
    $response = $event->response;
    // Siparişi onayla
});

Event::listen(PaymentFailed::class, function (PaymentFailed $event) {
    $response = $event->response;
    // Hata yönetimi
});
```

Callback akışı iki adımlıdır. Bankanın POST'ladığı `truepos.threed.callback` rotası oturum ve CSRF olmadan çalışır. Başka siteden gelen bu POST'ta SameSite=Lax oturum çerezi gönderilmez, burada oturum açılsaydı kullanıcının mevcut oturumu yenisiyle ezilirdi. Callback sonucu kısa süreliğine önbelleğe yazar ve kullanıcıyı `web` grubundaki `truepos.threed.result` rotasına (GET) yönlendirir. Bu rota sonucu kullanıcının kendi oturumuna flash'layıp `threed_success_url` ya da `threed_failure_url` adresine gönderir:

```php
// threed_success_url sayfasında
$response = session('truepos_response'); // PaymentResponse
```

Gateway, 3DS başlatılırken kaydedilen sipariş numarası eşlemesinden bulunur (`oid`, `OrderId`, `orderID`, `MerchantOrderId`, iyzico için `conversationId`, PayTR için `merchant_oid`). Eşleme yoksa callback URL'ine gateway adını ekleyebilirsiniz: `route('truepos.threed.callback', ['gateway' => 'iyzico'])`. İkisi birlikte varsa ve farklıysa callback reddedilir. Sonuç rotasının middleware'leri `threed_result_middleware` (varsayılan `['web']`), ömrü `threed_result_ttl` (saniye) ayarıyla değiştirilebilir.

### Kart Saklama (Card-on-File) ve Recurring

Tokenizasyonu destekleyen sağlayıcılarda (şu an **iyzico**) kartı bir ödeme sırasında saklayıp sonradan PAN/CVC olmadan tekrar tahsil edebilirsiniz (abonelik yenileme, tek-tık ödeme):

```php
use TruePos\Builder\PaymentRequestBuilder;
use TruePos\Contracts\CardStorageInterface;
use TruePos\DataTransferObjects\StoredCardChargeRequest;
use TruePos\ValueObjects\Money;

$gateway = $truePos->gateway('iyzico');

// 1) İlk ödemede kartı sakla (3DS önerilir): ->storeCard()
$request = PaymentRequestBuilder::create()
    ->card($card)
    ->amount(Money::fromDecimal(149.90))
    ->customer($customer)
    ->storeCard()        // iyzico registerCard=1
    ->threeD($callbackUrl)
    ->build();

$response = $gateway->purchase($request);
// 3DS tamamlandıktan sonra dönen yanıt token'ları taşır:
$cardUserKey = $response->cardUserKey;
$cardToken   = $response->cardToken;   // güvenli sakla (PAN'ı DEĞİL)

// 2) Sonraki tahsilatlar — saklı kartla, non-3DS:
if ($gateway instanceof CardStorageInterface) {
    $renewal = $gateway->chargeStoredCard(new StoredCardChargeRequest(
        amount: Money::fromDecimal(149.90),
        orderId: 'SUB-2026-07',
        cardUserKey: $cardUserKey,
        cardToken: $cardToken,
        customer: $customer,
    ));
}
```

> Bir sağlayıcının kart saklamayı destekleyip desteklemediğini `instanceof CardStorageInterface` ile kontrol edin.

### Framework-Bağımsız Kullanım (Symfony, saf PHP vb.)

Laravel olmadan da kullanılabilir. Sadece PSR-18 HTTP istemcisi ve isteğe bağlı PSR-16 önbellek gerekir:

```php
use GuzzleHttp\Client;
use TruePos\Builder\PaymentRequestBuilder;
use TruePos\Factory\GatewayFactory;
use TruePos\TruePosManager;
use TruePos\ValueObjects\CreditCard;
use TruePos\ValueObjects\Customer;

$manager = new TruePosManager(
    config: [
        'default' => 'akbank',
        'gateways' => [
            'akbank' => [
                'driver' => 'nestpay',
                'client_id' => 'your_client_id',
                'username' => 'your_username',
                'password' => 'your_password',
                'store_key' => 'your_store_key',
                'store_type' => '3d',
                'payment_url' => 'https://www.sanalakpos.com/fim/api',
                'threed_gateway_url' => 'https://www.sanalakpos.com/fim/est3Dgate',
            ],
        ],
    ],
    factory: new GatewayFactory(),
    httpClient: new Client(['timeout' => 30]),
);

$request = PaymentRequestBuilder::create()
    ->card(new CreditCard('4546711234567894', '12', '30', '000'))
    ->amount(100.00)
    ->customer(new Customer(ip: '127.0.0.1'))
    ->build();

$response = $manager->gateway('akbank')->purchase($request);
```

### Sağlayıcı Değiştirme

Aynı kod, farklı banka:

```php
TruePos::gateway('akbank')->purchase($request);
TruePos::gateway('isbank')->purchase($request);
TruePos::gateway('garanti')->purchase($request);
TruePos::gateway('yapikredi')->purchase($request);
TruePos::gateway('iyzico')->purchase($request);
TruePos::gateway('tosla')->purchase($request);

// Veya .env'den varsayılan sağlayıcıyı kullan:
TruePos::gateway()->purchase($request);
```

### İade

```php
use TruePos\DataTransferObjects\RefundRequest;
use TruePos\ValueObjects\Money;

$response = TruePos::gateway('akbank')->refund(new RefundRequest(
    orderId: 'ORD-12345',
    amount: Money::fromDecimal(50.00), // Kısmi iade
));
```

### İptal

```php
use TruePos\DataTransferObjects\CancelRequest;

$response = TruePos::gateway('akbank')->cancel(new CancelRequest(
    orderId: 'ORD-12345',
));
```

### Ön Provizyon + Kapama

```php
// Tutarı bloke et
$request = PaymentRequestBuilder::create()
    ->card($card)
    ->amount(1000.00)
    ->preAuth()
    ->build();

$holdResponse = TruePos::gateway()->preAuthorize($request);

// Daha sonra: kapat (daha düşük tutarla da olabilir)
$captureResponse = TruePos::gateway()->postAuthorize(
    transactionId: $holdResponse->transactionId,
    amount: Money::fromDecimal(800.00),
);
```

## Yapılandırma

`.env` dosyanıza banka bilgilerinizi ekleyin:

```env
TRUEPOS_GATEWAY=akbank

# Akbank (NestPay)
AKBANK_CLIENT_ID=your_client_id
AKBANK_USERNAME=your_username
AKBANK_PASSWORD=your_password
AKBANK_STORE_KEY=your_store_key

# Garanti
GARANTI_TERMINAL_ID=your_terminal_id
GARANTI_MERCHANT_ID=your_merchant_id
GARANTI_PROV_PASSWORD=your_password
GARANTI_STORE_KEY=your_store_key

# Yapı Kredi (PosNet)
YAPIKREDI_MERCHANT_ID=your_merchant_id
YAPIKREDI_TERMINAL_ID=your_terminal_id
YAPIKREDI_POSNET_ID=your_posnet_id
YAPIKREDI_ENC_KEY=your_enc_key

# iyzico
IYZICO_API_KEY=your_api_key
IYZICO_SECRET_KEY=your_secret_key

# Tosla
TOSLA_CLIENT_ID=your_client_id
TOSLA_API_USER=your_api_user
TOSLA_API_PASS=your_api_pass
```

Tüm sağlayıcı yapılandırmaları için `config/truepos.php` dosyasını inceleyin.

## Mimari

Bu paket aşağıdaki OOP tasarım kalıplarını kullanır:

| Kalıp | Kullanım Yeri |
|-------|--------------|
| **Şablon Yöntem** | `AbstractGateway` — ödeme akışının iskeleti |
| **Strateji** | `HashGenerator`, `Serializer`, `ResponseParser` |
| **Fabrika Yöntemi** | `GatewayFactory` — yapılandırmadan sağlayıcı oluşturma |
| **İnşaatçı** | `PaymentRequestBuilder` — akıcı, değişmez |
| **Uyarlayıcı** | `ResponseParser` — banka yanıtlarını normalleştirme |
| **Dekoratör** | `LoggingGateway`, `RetryGateway` |
| **Gözlemci** | PSR-14 olayları (Laravel/Symfony uyumlu) |
| **Durum** | `TransactionStateMachine` |
| **Sorumluluk Zinciri** | `ValidationPipeline` |
| **Değer Nesnesi** | `CreditCard`, `Money`, `Customer` |
| **Boş Nesne** | `NullTransactionRepository` |

## Test

```bash
composer test        # PHPUnit
composer analyse     # PHPStan seviye 8
composer lint        # Laravel Pint
composer check       # Hepsi birden
```

## Bilinen Kısıtlamalar

- Her sağlayıcı için gerçek banka/ödeme kuruluşu ortamı farklılık gösterebilir. Canlıya almadan önce kendi banka bilgilerinizle test edin.
- PCI-DSS uyumluluğu üye işyeri/uygulama tarafının sorumluluğundadır. Bu paket kart verisini bellekte işler, saklamaz.
- Kart verisini mümkünse 3D Host veya barındırılan ödeme formu ile doğrudan bankada toplamak önerilir (`->threeDHost()` kullanın).
- Banka API'leri zaman zaman geriye uyumsuz değişiklik yapabilir. Sorun yaşarsanız issue açın.
- iyzico kimlik doğrulaması **v2 HMAC (IYZWSv2)** kullanır ve 3DS akışı **server-to-server**'dır (initialize hazır `threeDSHtmlContent` döndürür; bu HTML doğrudan render edilir). Kart saklama yalnız tokenizasyonu olan sağlayıcılarda (`CardStorageInterface`) çalışır.
- iyzico'da `transactionId` her zaman `paymentId`'dir. İade tutar bazlı `/v2/payment/refund` ile `paymentId` üzerinden yapılır, kalem bazlı `paymentTransactionId` gerekmez. Ön provizyon `/payment/preauth`, kapama `/payment/postauth`, iptal `/payment/cancel`, durum sorgusu `/payment/detail` endpoint'ine gider. Bu adresler `payment_url`'in kök adresinden türetilir, gerekirse `base_url` ile verilebilir.
- iyzico 3DS callback'inde gelen `signature` alanı HMAC-SHA256 ile doğrulanır. İmzası olmayan ya da tutmayan callback reddedilir.

## Güvenlik

Güvenlik açığı bildirimi için **public issue açmayın**. Ayrıntılar için [SECURITY.md](SECURITY.md) dosyasına bakın.

## Katkıda Bulunma

Ayrıntılar için [CONTRIBUTING.md](CONTRIBUTING.md) dosyasına bakın.

Kısa özet — yeni sağlayıcı eklemek için:

1. `src/Gateways/YeniSaglayici/` dizininde 3 dosya oluşturun:
   - `YeniSaglayiciGateway.php` (extends `AbstractGateway`)
   - `YeniSaglayiciHashGenerator.php` (implements `HashGeneratorInterface`)
   - `YeniSaglayiciResponseParser.php` (implements `ResponseParserInterface`)

2. `src/Enums/Gateway.php` dosyasına yeni case ekleyin

3. `src/Factory/GatewayFactory.php` dosyasında kayıt edin

4. `config/truepos.php` dosyasına örnek yapılandırma ekleyin

5. `tests/` altına testleri ve fixture'ları yazın

## Lisans

MIT
