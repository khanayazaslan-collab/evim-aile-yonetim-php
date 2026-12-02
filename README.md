# Evim — Aile Yönetim Sistemi

Türkçe arayüzlü, tek hane için hazırlanmış bir PHP ve MySQL aile yönetim uygulaması. Görevleri, bütçe ve giderleri, alışveriş/stok takibini, yemek planını, ortak takvimi ve ev bakımını tek panelde toplar.

> **Durum:** Eğitim ve yerel geliştirme projesidir. Canlı internete açmak veya gerçek aile verileriyle kullanmak için güvenlik ve hane bazlı erişim gereksinimleri ayrıca değerlendirilmelidir. Ayrıntılar için `docs/GUVENLIK_VE_MIMARI.txt` dosyasına bakın.

## Öne çıkanlar

- Üye ve rol yönetimi, güvenli parola özetleri ve oturum denetimi
- Tekrarlanan görevler, giderler, bütçe, alışveriş listesi ve stok uyarıları
- Haftalık yemek planı ve ortak takvim
- Fatura ve bakım takibi
- CSV ve yazdırılabilir raporlar
- WampServer için Windows kurulum/başlatma yardımcıları

## Gereksinimler

- PHP 8.1+
- MySQL 8 veya MariaDB 10.4+
- Windows yerel kurulum için WampServer

## Windows'ta başlatma

1. Depoyu indirin ve WampServer'ın çalıştığını doğrulayın.
2. Ana klasörde `Evim_Kur.bat` dosyasını çalıştırın; kurucu DB root parolasını gizli şekilde ister.
3. Kurulum tamamlanınca açılan yerel sayfada ilk yönetici hesabını oluşturun.
4. Sonraki çalıştırmalarda `Evim_Baslat.bat` dosyasını kullanın.

El ile kurulum adımları `docs/KURULUM.md` ve `docs/WINDOWS_HIZLI_KURULUM.md` içinde bulunur.

## Yapı

- `ev/` — PHP uygulaması, arayüz, statik dosyalar ve şema
- `docs/` — kurulum, mimari, güvenlik, sunum ve test notları
- `tests/` — izole ve boş bir test veritabanı kullanan senaryolar
- `windows/` — Windows kurulum/başlatma yardımcıları

## Güvenlik notu

Örnek veritabanı ayarlarını `ev/config/config.example.php` içinde bulabilirsiniz. Gerçek `config.php`, parolalar ve yerel veritabanı yedeklerini Git'e eklemeyin. Kurulum ve güvenlik sınırlamalarını anlamadan uygulamayı internete açmayın.

## Dil

Uygulama ve proje belgeleri Türkçedir. README'deki teknik adımlar Türkçe hazırlanmıştır.
