# kolaysms/kolaysms-php

[KolaySMS](https://kolaysms.com.tr) SMS API’si için PHP istemcisi. Sert bir çatı (framework) bağımlılığı yoktur, PHP 7.4+ hedefler ve isteğe bağlı olarak Laravel 8–12 ile bütünleşir.

**Bir KolaySMS hesabı ve API anahtarı gerekir.** Bu kütüphane WordPress.org, Automattic veya Laravel LLC ile bağlı değildir.

Varsayılan lisans **MIT**’tir. Yazar daha sonra değiştirebilir.

İngilizce belgeler için [README.md](README.md) dosyasına bakın.

## Kurulum

```bash
composer require kolaysms/kolaysms-php
```

Paket Packagist’e yayınlanana kadar path veya VCS deposu ile ekleyin.

## SMS gönderme

```php
use KolaySms\Client;
use KolaySms\Exception\KolaySmsException;

$client = new Client(getenv('KOLAYSMS_TOKEN'));

try {
    $result = $client->send('0532 123 45 67', 'Merhaba Dünya');
    if ($result->isSuccess()) {
        echo $result->getMessageId();
    } else {
        echo $result->getErrorCode() . ': ' . $result->getBody();
    }

    $result->throwOnFailure();
} catch (KolaySmsException $e) {
    // Geçersiz telefon, boş ileti, eksik anahtar, iletişim hatası veya API hatası
}
```

`send()`, `token`, `numara` ve `mesaj` alanlarını `https://kolaysms.com.tr/api/send` adresine gönderir.

- `0532…`, `+90 532…`, `0090…` ve `532…` biçimleri `905XXXXXXXXX` olacak şekilde normelleştirilir. Sabit hat ve yabancı numaralar reddedilir (`InvalidPhoneException`).
- Başarılı bir HTTP 2xx gövdesinde `ID:` ve ardından bir ileti kimliği bulunur. Bu kimlik kırpılır ve döndürülür. Diğer gövdeler (veya gövdede `ID:` olsa bile 2xx olmayan bir HTTP durumu) başarısızdır; kısaltılmış ham gövde hata metni olarak saklanır.
- API anahtarı sonuçlarda veya istisna iletilerinde asla döndürülmez.

### ASCII kipi (varsayılan olarak açık)

Türkçe karakterler gönderilmeden önce ASCII’ye dönüştürülür (`Çiğ` → `Cig`). **Vurgu işaretli metnin ulaştığını doğrulamadıysanız bunu açık bırakın.** KolaySMS UTF-8 kabul eder; ancak bazı mobil operatörler Türkçe karakter içeren iletileri teslim etmeyebilir.

```php
$client = new Client($token, ['ascii_mode' => false]); // UTF-8’i değiştirmeden gönder
```

### HTTP katmanı

Varsayılan olarak yerleşik cURL taşması (`ext-curl`) kullanılır. İsterseniz bir `KolaySms\Http\TransportInterface` (örneğin PSR-18 istemcili `Psr18Transport`) enjekte edebilirsiniz.

## OTP yardımcısı

```php
use KolaySms\Client;
use KolaySms\Otp\MemoryStorage;   // veya Psr16Storage($psr16Cache)
use KolaySms\Otp\OtpService;

$otp = new OtpService($client, new MemoryStorage(), [
    'secret' => getenv('KOLAYSMS_OTP_SECRET'), // zorunlu; HMAC anahtarı
    'expiry' => 300,
    'cooldown' => 60,
    'max_sends' => 5,
    'max_attempts' => 5,
]);

$otp->sendCode('0532 123 45 67', 'login', $sessionId);
$check = $otp->verifyCode('0532 123 45 67', 'login', $userInput, $sessionId);
```

Kodlar HMAC-SHA256 ile özetlenir ve `hash_equals` ile karşılaştırılır. Düz metin kod sonuç nesnesinde bulunmaz.

## Laravel

Servis sağlayıcı ve `KolaySms` cephesi otomatik keşfedilir.

```bash
php artisan vendor:publish --tag=kolaysms-config
```

`.env` içinde `KOLAYSMS_TOKEN` tanımlayın. İsteğe bağlı: `KOLAYSMS_ASCII_MODE`, `KOLAYSMS_OTP_SECRET` ve `config/kolaysms.php` içindeki diğer anahtarlar.

```php
use KolaySms\Laravel\Facades\KolaySms;

KolaySms::send('0532 123 45 67', 'Merhaba');
```

### Bildirim kanalı

`toKolaySms()` bir dizge, bir dizi veya `KolaySmsMessage` döndürebilir. Kanal adı `kolaysms` şeklindedir. Bildirim alan modelde `routeNotificationForKolaysms()` ile telefon numarasını verin.

Laravel 8–12 için kullanılan API’ler (`ServiceProvider`, yapılandırma yayımlama, `Notification::extend`, facade) bu sürümlerle uyumlu olacak şekilde yazılmıştır. Bu kutudaki çalışma zamanı duman testleri (PHP 8.4.28, Europe/Istanbul) Laravel 11.57.2, 12.75.0 ve 13.45.0 üzerinde geçti (`composer create-project laravel/laravel` şu an Laravel 13 kuruyor). Laravel 8–10, bu PHP sürümünün resmi destek aralığının dışında kaldığı için burada çalıştırılmadı.

## Gereksinimler

- PHP 7.4 veya üzeri
- Yerleşik taşma için `ext-curl` **veya** bir PSR-18 istemci

## Geliştirme

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs
```

Testlerden gerçek SMS göndermeyin. Birim testleri HTTP katmanını taklit eder.

## Sürüm notları

[CHANGELOG.md](CHANGELOG.md) dosyasına bakın.
