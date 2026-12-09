# Değişiklik Günlüğü

Bu projedeki önemli değişiklikler burada belgelenir.

## [Yayınlanmamış]

### Düzeltmeler
- **iyzico endpoint'leri**: `IyzicoGateway` artık `endpointFor()`'u override ediyor. Önceden tüm işlemler `payment_url`'e (`/payment/auth`) gidiyordu: ön provizyon satışa dönüşüyor, iade, iptal ve durum sorgusu yanlış endpoint'e gidiyordu. Yeni eşleme: `/payment/preauth`, `/payment/postauth`, `/v2/payment/refund`, `/payment/cancel`, `/payment/detail`. 3DS ön provizyon `/payment/3dsecure/initialize/preauth` üzerinden başlatılıyor.
- **iyzico iade ve kapama kimliği**: iade `paymentTransactionId` yerine tutar bazlı v2 iade ile `paymentId` kullanıyor. Post-auth da `paymentId` gönderiyor.
- **iyzico durum sorgusu**: `/payment/detail` yanıtındaki `paymentStatus` dikkate alınıyor. Sorgu başarılı olsa bile ödeme başarısızsa yanıt başarısız dönüyor. `transactionId` yoksa sipariş numarasıyla (`paymentConversationId`) sorgulanıyor.
- **iyzico callback imzası**: `IyzicoHashGenerator::verify()` her zaman `true` dönüyordu. Artık `conversationData:conversationId:mdStatus:paymentId:status` üzerinden HMAC-SHA256 imzasını doğruluyor ve `validateThreeDCallbackPayload()` bunu kullanıyor. İmzasız callback reddedilir.
- **3DS callback gateway tespiti**: iyzico (`conversationId`) ve PayTR (`merchant_oid`) callback'leri de eşlemeden bulunuyor. Callback URL'ine isteğe bağlı `{gateway}` parametresi eklendi.
- **RetryGateway ve 3DS**: `retry` açıkken gateway `ThreeDSecureInterface` olarak görünmüyordu ve 3DS callback'i hata veriyordu. `RetryGateway` artık 3DS çağrılarını iç gateway'e (yeniden denemeden) yönlendiriyor.
- **3DS sonucu oturuma ulaşmıyordu**: callback rotası `web` grubunda olmadığı için `->with('truepos_response', ...)` flash'ı kayboluyordu. Callback artık oturumsuz kalıyor ve sonucu `web` grubundaki yeni `truepos.threed.result` rotası (GET) üzerinden kullanıcının oturumuna flash'lıyor. CSRF muafiyeti Laravel 11+ sınıfı `ValidateCsrfToken`'ı da kapsıyor.

### Eklenenler
- Ayarlar: `threed_result_route`, `threed_result_middleware`, `threed_result_ttl`, iyzico için isteğe bağlı `base_url`.
- `TruePosManager::storeThreeDResult()` ve `pullThreeDResult()`.
- `AbstractGateway::threeDInitializeEndpoint(TransactionType)` hook'u.

## [0.2.0-beta] - 2026-06-18

### Eklenenler
- **Kart saklama / card-on-file** yeteneği (`CardStorageInterface`) — `ThreeDSecureInterface` gibi opsiyonel bir capability. İlk implementasyon: iyzico.
  - `PaymentRequest::$storeCard` (builder `->storeCard()`) ile ödeme sırasında kart tokenize edilir (iyzico `registerCard=1`).
  - Token'lar `PaymentResponse->cardUserKey` + `->cardToken` olarak döner (`IyzicoResponseParser`).
  - `chargeStoredCard(StoredCardChargeRequest)` ile saklı kartla PAN/CVC'siz, non-3DS tahsilat (recurring/abonelik için).
- `StoredCardChargeRequest` DTO.
- `AbstractGateway`: post-serialization `signRequest()` hook'u (gövde+path tabanlı auth için) ve server-to-server 3DS için `threeDUsesServerInitialize()` / `parseThreeDInitialize()` / `threeDProvisionEndpoint()` hook'ları. `ThreeDSecureData`'ya `htmlContent` (server-init modeli).

### Değişenler
- **iyzico kimlik doğrulama v1 PKI (IYZWS) → v2 HMAC (IYZWSv2)**. Güncel iyzico v1 imzayı "Geçersiz imza" ile reddediyordu; server-to-server çağrılar (purchase/refund/cancel/status/chargeStoredCard) artık `HMAC-SHA256(randomKey + uriPath + body, secretKey)` imzalı.
- **iyzico 3DS artık server-to-server**: form-POST yerine `/payment/3dsecure/initialize` çağrılıp hazır `threeDSHtmlContent` döndürülüyor; tamamlama `/payment/3dsecure/auth`'a gidiyor; callback doğrulaması `paymentId`+`conversationId` üzerinden.
- `AbstractGateway::executeTransaction()` artık `protected` + opsiyonel `endpointOverride` (capability metotları ve 3DS provision için).

### Düzeltmeler
- Sayısal sepet/parametre anahtarlarında `str_starts_with()` int-key `TypeError`'ı (regular ödemede "bağlantı hatası" olarak görünüyordu).
- iyzico server-to-server çağrılarda eksik `Authorization` header'ı.

### Test
- Test paketi 156 test / 496 doğrulama (iyzico kart saklama + v2 auth + 3DS server-init dahil). PHPStan seviye 8 temiz. iyzico sandbox'ta canlı doğrulandı: non-3DS ödeme başarılı, 3DS initialize gerçek HTML döndürüyor.

## [0.1.0-beta] - 2026-04-17

### Eklenenler
- 16 ödeme sağlayıcı entegrasyonu (NestPay, Garanti, PosNet, PayFor, Vakıfbank, KuveytTürk, PayTR, iyzico, Moka, Sipay, Param, Tosla, Craftgate, EsnekPOS, Paratika, Lidio)
- Framework-bağımsız çekirdek, isteğe bağlı Laravel entegrasyonu
- Otomatik sağlayıcı eşleme ile 3D Secure geri dönüş yönetimi
- Akıcı ve değişmez PaymentRequestBuilder
- İşlem durum makinesi (TransactionStateMachine)
- Loglama ve yeniden deneme dekoratörleri
- Doğrulama hattı (ValidationPipeline)
- Kapsamlı test paketi (73 test, 119 doğrulama)
- PHPStan seviye 8 tam uyumluluk

### Güvenlik
- Tüm sağlayıcılarda fail-closed 3DS geri dönüş doğrulaması
- CreditCard __debugInfo ile hassas veri maskeleme
- Olay ve veritabanı için hassas veri redaksiyonu (SensitiveDataRedactor)
- İdempotent olmayan işlemlerde yeniden deneme koruması
- Canlı ortamda SSL doğrulaması zorunluluğu
