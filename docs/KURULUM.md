# Evim — WampServer kurulum ve kullanım rehberi

Bu uygulama, tek bir aile için hazırlanmış PHP/MySQL eğitim projesidir. İnternetsiz çalışır; Node.js, Composer veya ek bir ücretli servis gerekmez. WampServer bilgisayarınızda çalışır. Bu paketi internete açmayın ve örnek veriler kullanın.

## Kolay kurulum (önerilen)

Windows bilgisayarınızda WampServer zaten kuruluysa ZIP'i çıkarın ve içindeki **Evim_Kur.bat** dosyasına çift tıklayın. WampServer ana klasörünü, MySQL/MariaDB portunu (çoğunlukla 3306) ve yerel root veritabanı parolasını sorar. Boş root parolası kullanıyorsanız parola ekranında Enter'a basın. Windows yönetici iznini kabul edin. Kurucu uygulamayı `www\ev` klasörüne kopyalar, `ev_yonetim` veritabanını ve bu uygulamaya özel asgari yetkili hesabı hazırlar, şemayı içe aktarır ve yerel `config.php` oluşturur. Veritabanı kayıtlarını silen komut çalıştırmaz.

İlk yönetici hesabınızı açılan `http://localhost/ev/install.php` sayfasında kendiniz oluşturun. Sonra bu klasördeki `install.php` dosyasını silin ve masaüstündeki **Evim** kısayolunu kullanın. Sorun giderme ayrıntısı `docs/WINDOWS_HIZLI_KURULUM.txt` içindedir.

Bu hızlı kurucu bu çalışma ortamında gerçek Windows/WampServer üzerinde çalıştırılarak doğrulanmadı. İsterseniz aşağıdaki el ile kurulum yolunu izleyebilirsiniz. `config.php` zaten mevcutsa kurucu mevcut ayarları ezmez; uygulamayı var olan masaüstü kısayolundan açın.

## 1. Paketi doğru klasöre çıkarın

ZIP dosyasına sağ tıklayın ve “Tümünü ayıkla” deyin. İçindeki **ev** klasörünü `C:\wamp64\www\` içine kopyalayın. Sonuç şöyle olmalı:

```text
C:\wamp64\www\ev\index.php
C:\wamp64\www\ev\install.php
C:\wamp64\www\ev\app\
C:\wamp64\www\ev\assets\
C:\wamp64\www\ev\config\
C:\wamp64\www\ev\database\schema.sql
```

`ev\ev\index.php` şeklinde fazladan klasör oluşmamasına dikkat edin. WampServer başka diske kuruluysa kendi `www` klasörünüzü kullanın. Belgeleri `www` içine koymanız gerekmez; ZIP içindeki `docs` klasörü masaüstünde kalabilir.

## 2. WampServer'ı açın

WampServer'ı çalıştırın. Saatin yanındaki simgenin yeşil olmasını bekleyin. Ardından tarayıcı adres çubuğuna `http://localhost/` yazın. Wamp ana sayfası açılmalı.

Projede **PHP 8.1 veya üzeri**, `pdo_mysql` ve `mbstring` eklentileri gerekir. Wamp simgesi → PHP → PHP extensions bölümünden bu eklentileri kontrol edin. Değişiklik sonrası “Restart All Services” seçin. MySQL 8 veya MariaDB 10.4+ uygundur; bunlardan birini seçmek yeterlidir.

## 3. Veritabanını oluşturun

Tarayıcıdan `http://localhost/phpmyadmin/` açın. WampServer'ın yerel veritabanı yönetici hesabıyla girin. Temiz Wamp kurulumlarında bu hesap sıklıkla `root` ve boş paroladır; hesabınız farklıysa kendi bilgilerinizi kullanın. Bunu uygulamanın kalıcı hesabı olarak kullanmayacağız.

Üstte **SQL** sekmesini açıp şunu çalıştırın:

```sql
CREATE DATABASE ev_yonetim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Solda **ev_yonetim** veritabanına tıklayın. Üstte **İçe aktar / Import** seçeneğine girin. Dosya olarak `C:\wamp64\www\ev\database\schema.sql` dosyasını seçin ve “Git / Go / İçe aktar” düğmesine basın.

Sol tarafta `users`, `tasks`, `expenses` gibi tablolar görünmeli. Şema dosyası mevcut verileri silmez. Aynı şemayı ikinci kez içe aktarmayın; tablolar zaten varsa kurulumun hangi aşamasında olduğunuzu kontrol edin.

## 4. Uygulamaya ayrı veritabanı hesabı verin

phpMyAdmin SQL sekmesinde aşağıdaki komutları çalıştırın. **BURAYA_KENDI_DB_PAROLANIZ** ifadesini kendiniz seçtiğiniz güçlü, benzersiz bir parolayla değiştirin. Başlangıçta kodlamayı kolaylaştırmak için parola içinde tek tırnak veya ters eğik çizgi kullanmayın. Bu parola, uygulamaya giriş parolanızdan farklı olsun.

```sql
CREATE USER 'ev_app'@'localhost' IDENTIFIED BY 'BURAYA_KENDI_DB_PAROLANIZ';
GRANT SELECT, INSERT, UPDATE, DELETE ON ev_yonetim.* TO 'ev_app'@'localhost';
```

Bu hesap tabloları okuyup değiştirebilir; tablo silme veya yeni veritabanı oluşturma yetkisi yoktur. Windows/Wamp yöneticisinin ya da bilgisayarı ele geçiren birinin erişimini engellemez.

“User already exists” uyarısı çıkarsa yeni hesap oluşturmak yerine mevcut hesabın kime ait olduğunu kontrol edin. Size ait olduğu kesinse phpMyAdmin kullanıcı hesapları ekranından parolasını düzenleyin; başkasının hesabını silmeyin.

## 5. Bağlantı dosyasını ayarlayın

`C:\wamp64\www\ev\config\` klasörünü açın. `config.example.php` dosyasını **kopyalayın**. Kopyanın adını `config.php` yapın. Windows'ta Dosya Gezgini → Görünüm → Göster → Dosya adı uzantıları açık olsun; dosya yanlışlıkla `config.php.txt` olmasın.

`config.php` dosyasını Not Defteri veya VS Code ile açın. PHP etiketini ve dizinin yapısını bozmadan değerleri düzenleyin:

```php
'db_host' => 'localhost',
'db_port' => 3306,
'db_name' => 'ev_yonetim',
'db_user' => 'ev_app',
'db_pass' => 'BURAYA_KENDI_DB_PAROLANIZ',
```

Diğer ayarları silmeyin. Parolayı buraya yazın; dosyayı kimseyle paylaşmayın. MySQL çoğunlukla 3306 portundadır. MariaDB farklı bir port kullanabilir. phpMyAdmin SQL sekmesinde `SELECT @@port;` çalıştırarak bağlı olduğunuz sunucunun portunu öğrenebilirsiniz. Dosyadaki port aynı olmalıdır.

## 6. İlk yönetici hesabını oluşturun

Tarayıcıda `http://localhost/ev/install.php` açın. Adınızı, kullanıcı adınızı ve en az 12 bayt uzunluğunda bir parola girin. Kullanıcı adı İngilizce harf, rakam, nokta, tire veya alt çizgi içersin. Parola en fazla 72 bayttır; Türkçe karakterler birden fazla bayt olabilir.

Sunum için **örnek verileri ekle** kutusunu işaretli bırakın. “Hesabı oluştur ve kurulumu kilitle” düğmesine basın. Kurulum bitince `C:\wamp64\www\ev\install.php` dosyasını silin. `config\installed.lock` dosyasını silmeyin.

İlk kurulum yalnız aynı bilgisayardaki localhost isteğine açıktır. Yönetici hesabı oluşturulmuşsa kilit dosyası silinse de kurulum ikinci bir yönetici oluşturmaz. Yeni üyeler uygulama içinden eklenir.

## 7. Giriş yapın ve ilk denemeyi yapın

`http://localhost/ev/` açın. Bir önceki adımda seçtiğiniz **uygulama** kullanıcı adı ve parolasıyla girin. Burada `root` veya `ev_app` kullanılmaz; onlar veritabanı hesaplarıdır.

Ana ekrandaki menülerden görevleri, giderleri, alışverişi ve stokları inceleyin. Yeni bir ürün ekleyip satın alındı olarak kaydedin. Satın alma tutarı sıfırdan büyükse ortak Market gideri oluşur; stok miktarı artar. Sıfır tutarda gider oluşturulmaz. Aynı işlem ikinci kez satın alma kaydı oluşturmaz.

Örnek üyelerin ortak, sabit giriş parolaları yoktur. Üye hesabını göstermek isterseniz **Üyeler** ekranından örnek üyeye yeni parola belirleyin veya yeni bir üye oluşturun. Yeni üyeye parolasını güvenli biçimde iletin; mümkünse ilk kullanımında Profil ekranından değiştirsin. Uygulama ilk girişte parola değişimini zorunlu tutmaz.

## Günlük kullanım

Her çalıştırmada WampServer'ı açın, yeşil simgeyi bekleyin ve `http://localhost/ev/` adresine gidin. Veriler tarayıcıda değil MySQL/MariaDB'de tutulur; tarayıcıyı kapatmak kayıtları silmez. Kullanım bitince uygulamadan çıkış yapın. Bilgisayarı kilitlemek ayrıca gerekir.

Yönetici aylık bütçeyi ve kullanıcı hesaplarını yönetir. Üyeler ortak ev kayıtlarını görür; görev durumunu yalnız atanan kişi, oluşturan kişi veya yönetici değiştirebilir. “Özel” giderler yalnız kaydı oluşturan uygulama hesabına görünür; yönetici arayüzü de bunu aşmaz. Fakat bilgisayar/veritabanı yöneticisi veritabanına doğrudan erişebilir. Bu yüzden bunu güçlü bir kriptografik gizlilik sınırı gibi sunmayın.

Görev tamamlama sırasında günlük/haftalık/aylık tekrarın bir sonraki kaydı oluşturulur. Zamanlayıcı yoktur. Takvim ve yaklaşan tarih uyarıları uygulama açıldığında hesaplanır; SMS/e-posta/push bildirimi gönderilmez. Yemek malzemeleri her satırda bir ürün adı olarak girilir; tam ad eşleştirmesi kullanılır, tarif miktarlarını tüketen veya kısmi stok hesabı yapan bir motor değildir.

## Yedekleme

phpMyAdmin'de `ev_yonetim` → Dışa aktar / Export → SQL ile yedek alın. Yedeği `www` klasörüne koymayın. Paylaşılan ya da açık klasör yerine erişimi kısıtlı ve mümkünse şifreli bir depolama alanında tutun. SQL yedeği özel giderleri ve parola özetlerini içerir; normal bir sunum dosyası değildir.

Geri yükleme denemesi için ayrı, boş bir veritabanı oluşturun ve SQL'i oraya içe aktarın. Mevcut veritabanının üzerine düşünmeden aktarmayın; veriler kaybolabilir. Taşıma yaparken yeni bilgisayarda veritabanı hesabını ayrıca oluşturmanız ve `config.php` bilgilerini ayarlamanız gerekir.

## Sık görülen sorunlar

**localhost açılmıyor:** Wamp simgesi yeşil mi kontrol edin. Apache servisinin çalıştığından emin olun. `index.php` dosyasına çift tıklamak yerine tarayıcıya localhost adresini yazın.

**404 / Sayfa bulunamadı:** `www\ev\index.php` yolunu kontrol edin. Uygulama fazladan bir klasörün içine çıkmış olabilir.

**403 / Forbidden:** Paket yalnız yerel erişime izin verir. Aynı bilgisayarda `localhost` kullanın. Wamp'ın Apache 2.4 mod_authz_core ayarını kontrol edin; `.htaccess` korumalarını silerek çözmeye çalışmayın.

**Bağlantı veya tablolar hazır değil:** Doğru MySQL/MariaDB sunucusuna mı girdiniz? `@@port` ile portu, config dosyasındaki parola ve veritabanı adını, schema.sql aktarımını kontrol edin.

**Giriş başarısız / çok fazla deneme:** Kullanıcı adı/parolayı kontrol edin. Art arda hatalı denemelerde 15 dakikalık geçici sınırlama vardır. Yönetici hesabın aktif olup olmadığını kontrol edebilir. Kişisel parolanızı sohbete veya ekran görüntüsüne koymayın.

**Oturum veya form doğrulaması hatası:** Sayfayı yenileyin; oturum sona erdiyse tekrar giriş yapın. Önceden açık kalmış sekmeler eski token taşıyabilir.

**PHP kodları düz metin olarak görünüyor:** Dosyayı yerelden açmış olabilirsiniz ya da Apache PHP ayarı çalışmıyordur. localhost kullanın; düz metin servis edilen uygulamayı kullanmayın.

**500 / beklenmeyen hata:** PHP 8.1+, pdo_mysql ve mbstring durumunu kontrol edin. Wamp PHP hata günlüğü teknik inceleme içindir; günlüğü paylaşmadan önce gizli bilgi bulunmadığını kontrol edin.

## Teslim ve güvenlik sınırı

Uygulama PHP 8.3 ve MariaDB 10.11 ile Linux deneme ortamında kontrol edilmiştir; sizin Windows/Wamp kurulumunuzda birebir test yapılmamıştır. Bu bir eğitim prototipidir, bağımsız sızma testinden geçmiş üretim ürünü değildir. Şifrelenen şey tüm veritabanı değil, tek yönlü özetlenen parolalardır. Gerçek kişisel veriler, internet yayını, MFA, e-posta ile parola kurtarma ve cihazlar arası kullanım için ayrıca tasarım ve güvenlik incelemesi gerekir. Modem portu açmayın ve Wamp'ı internete yayınlamayın.

Not: Tamamlanan görevler yeniden açılamaz; yeni bir görev oluşturulmalıdır. Bu kural tekrar görevi çoğaltmayı önler. Tekrarlanan görevde son tarih zorunludur. Stok ve alışveriş birimleri farklıysa satın alma durdurulur; birim dönüşümü yapılmaz. Normal üyeler gideri kendi ödemesi olarak kaydeder, yönetici aktif başka bir ödeyen seçebilir.
