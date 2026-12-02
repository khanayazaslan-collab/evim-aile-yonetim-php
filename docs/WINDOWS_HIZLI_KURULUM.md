# Evim Windows uygulama paketi — hızlı kurulum

Bu paket, bilgisayarında WampServer 3.4 veya uyumlu PHP/MySQL/MariaDB kurulmuş Windows 10/11 içindir. Tek başına `.exe` değildir; uygulamanın web sunucusu ve veritabanı WampServer tarafından yerel bilgisayarda çalıştırılır. İnternet yayını gerekmez.

## İlk kurulum

1. ZIP dosyasının tamamını sağ tıklayıp **Tümünü ayıkla** ile bir klasöre çıkarın. ZIP içindeki `Evim_Kur.bat`, `Evim_Baslat.bat`, `windows` ve `ev` öğeleri aynı ana klasörde olmalı. Dosyaları tek tek taşımayın.
2. Ana klasördeki **Evim_Kur.bat** dosyasına çift tıklayın. Windows yönetici izni penceresi açılırsa onaylayın; bu izin WampServer `www` klasörüne dosya kopyalamak içindir.
3. WampServer yolunu sorarsa kurulu olduğu ana klasörü girin; tipik yol `C:\wamp64` olur. `www` ve `wampmanager.exe` bu klasörün içinde bulunmalıdır.
4. Veritabanı portu sorulunca çoğu WampServer kurulumunda `3306` değerini kabul etmek için Enter'a basın. MySQL/MariaDB'niz farklı port kullanıyorsa phpMyAdmin'deki `SELECT @@port;` sorgusundan doğru değeri öğrenip girin.
5. MySQL/MariaDB `root` parolasını gizli giriş alanına yazın. Temiz WampServer kurulumlarında bu parola bazen boştur; boşsa hiçbir şey yazmadan Enter'a basın. Bu, veritabanı yöneticisi parolasıdır; birazdan oluşturacağınız Evim giriş parolası değildir.
6. Apache portu için de genellikle `80` değerini kabul etmek üzere Enter'a basın. Farklı bir port ayarladıysanız onu yazın.
7. Kurucu dosyaları `www\ev` konumuna kopyalar, `ev_yonetim` veritabanını ve Evim'e özel rastgele adlı kısıtlı veritabanı hesabını hazırlar, tabloları ekler ve yerel `config.php` dosyasını yazar. Veritabanında `DROP` veya `DELETE` çalıştırılmaz. Uygulama parolası ekrana veya ZIP'e yazılmaz. İlk kurulum çoğunlukla boş veritabanı içindir.
8. Tarayıcıda açılan sayfada ilk yönetici adını, kullanıcı adını ve en az 12 baytlık parolayı siz belirleyin. Sunum için örnek verileri ekleme seçeneği işaretli kalabilir. Bu hesap için hazır parola yoktur.
9. İlk hesap oluşturulunca kurulum ekranındaki uyarıyı izleyip `C:\wamp64\www\ev\install.php` dosyasını silin. `config\installed.lock` dosyasını silmeyin. Kurulum sırasında masaüstünde **Evim** kısayolu oluşur.

## Sonraki açılışlar

Masaüstündeki **Evim** kısayoluna çift tıklayın. WampServer başlatılır, servislerin hazır olması beklenir ve uygulama Microsoft Edge varsa kenarlıksız uygulama penceresinde; yoksa varsayılan tarayıcıda `http://localhost/ev/` adresinden açılır. Wamp simgesi yeşile dönmüyorsa simge menüsünden **Start All Services** seçin. İsterseniz ana klasördeki `Evim_Baslat.bat` dosyasını da kullanabilirsiniz.

Bu bir yerel web uygulamasıdır; bağlantı kendi bilgisayarınızda kalır. Modem portu açmayın, internete yayınlamayın ve LAN paylaşımını etkinleştirmeyin.

## Veri ve tekrar kurulum güvenliği

Uygulama kayıtları MySQL/MariaDB `ev_yonetim` veritabanında tutulur. Kurucu aynı veritabanı varsa onu silmez; mevcut tablolar `IF NOT EXISTS` yöntemiyle korunur. Fakat `www\ev\config\config.php` zaten varsa kurucu mevcut ayarları bozmamak için durur; mevcut kurulumu masaüstündeki kısayoldan başlatın. Veritabanı yedeğini phpMyAdmin ile alıp `www` klasörü dışında koruyun.

## Takılma olursa

- **Wamp bulunamadı:** Ana Wamp klasörünü tam yoluyla yazın. İçinde `wampmanager.exe` ve `www` olmalı.
- **Veritabanına bağlanamadı:** Wamp simgesinden Start All Services seçin; root parolasını ve MySQL/MariaDB portunu kontrol edin. WampServer kurulumundan sonra phpMyAdmin açılıp çalışabiliyor olmalı.
- **Veritabanı istemcisi bulunamadı:** `wampmanager.exe` yanında WampServer'ın `bin\mysql` ya da `bin\mariadb` klasörü olmalı. WampServer kurulumunun eksiksiz olduğundan emin olun.
- **Masaüstü kısayolu oluşmadı:** ZIP içindeki `Evim_Baslat.bat` dosyasını çalıştırın.
- **PHP eklentileri eksik:** WampServer → PHP → PHP extensions içinden `pdo_mysql` ve `mbstring` etkinleştirip tüm servisleri yeniden başlatın. Kurulum sayfası PHP 8.1+ ister.
- **Klasöre erişim reddedildi:** Kurulum dosyası yönetici izni ister. WampServer başka klasöre kurulmuşsa doğru yolu yazın.
- **Kurulum tekrarlandı:** `config.php` zaten varsa kurucu ikinci kez değiştirmez. Uygulama kısayolunu açın.

## Sınırlar

Bu Windows betiği kaynak kodda incelendi ve Linux ortamında paket yapısı denetlendi; gerçek Windows/Wamp bilgisayarında çalıştırılmadı. Kurulum penceresi ayrıntılı hata verirse hata metninin ekran görüntüsünü parola ve özel bilgileri kapatarak paylaşın. Bu proje eğitim prototipidir, tek başına EXE değildir ve internete açılmak için tasarlanmamıştır.
