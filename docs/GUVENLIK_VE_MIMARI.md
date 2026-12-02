# Evim — güvenlik, veri erişimi ve mimari

## Kullanım modeli

Bu paket tek aileye ait, localhost üzerinde çalışan bir eğitim uygulamasıdır. Çok aileli SaaS değildir. Aileler arası kiracı izolasyonu, ağdan çok cihazlı erişim ve internet yayını tasarlanmamıştır. Apache yapılandırması doğru uygulanırsa `.htaccess` yalnız yerel erişime izin verir; modemden port açılmamalıdır. `.htaccess` desteği olmayan sunucuda bu dosya koruma sağlamaz.

Kullanıcılar ortak ev görevlerini, alışverişi, stoğu, yemek planını, etkinlikleri, faturaları ve bakım kayıtlarını görür. Bu modüllere özel veri girilmemelidir. Yalnız giderler bölümünde ortak/özel ayrımı vardır. Özel gider yalnız oluşturan hesaba gösterilir ve aynı filtre özet/rapor/CSV için de kullanılır. Yönetici uygulama arayüzünde bu kuralın dışına çıkmaz. Hesap yöneticisinin başka kullanıcının parolasını sıfırlayabilmesi nedeniyle yöneticiye yine de güvenilmesi gerekir. Ayrıca bilgisayar ve veritabanı yöneticisi ham verilere erişebilir. Bu bir kriptografik gizlilik garantisi değildir.

Yönetici kullanıcı ekler, hesapları etkin/pasif yapar, parola sıfırlar, bütçe belirler ve güvenlik kayıtlarını görür. Üyeler ortak modülleri kullanır. Kaynak silme işlemleri çoğunlukla kaydı oluşturan veya yönetici ile sınırlıdır; görev durumu atanan kişi tarafından da değiştirilebilir. Stok miktarları ortak çalışmaya açıktır. Ödenen faturalar kayıt bütünlüğü için normal silme akışından kaldırılmaz. Son aktif yönetici ve yöneticinin kendi hesabını pasifleştirmesi korunur.

## Kontrollerin amacı

**Parola güvenliği:** Parolalar PHP `password_hash()` ile tek yönlü özetlenir ve `password_verify()` ile doğrulanır. Rastgele salt PHP tarafından oluşturulur. Düz metin parolalar kaydedilmez. Parola 12–72 bayt ile sınırlıdır; 72 bayt sınırı bcrypt davranışıyla uyumludur. Bu, tüm kişisel verilerin şifrelendiği anlamına gelmez. Kaynak: [PHP password_hash](https://www.php.net/manual/en/function.password-hash.php).

**Oturum:** Girişte oturum kimliği yenilenir. HttpOnly çerez, yerel HTTP için SameSite=Lax, 20 dakikalık hareketsizlik ve 8 saatlik toplam oturum süresi uygulanır. Kullanıcının aktifliği ve auth_version değeri sunucuda kontrol edilir. Parola sıfırlama/değiştirme önceki oturumları geçersiz hale getirir. HTTP localhost çerezi Secure olamaz; bu nedenle HTTPS ve ağ güvenliği yerine geçmez. Yalnız geliştirme önizlemesi için açıkça seçilen EV_PREVIEW_HTTPS ortamı Secure/None çerez kullanabilir; yerel teslimde bu seçenek açılmaz.

**SQL enjeksiyonu:** Değerler PDO yerel prepared statement parametrelerine bağlanır. SQL'in sabit olmayan yapısal seçimleri izinli listelerle sınırlanır. Veritabanı hesabı SELECT/INSERT/UPDATE/DELETE dışında yetki almaz; şema phpMyAdmin yöneticisi tarafından önceden içe aktarılır. Kaynak: [PHP PDO](https://www.php.net/manual/en/pdo.prepared-statements.php).

**XSS:** Kullanıcı metinleri HTML bağlamında kaçışlanır. Yerel script dosyaları kullanılır; harici CDN ve inline event handler yoktur. CSP ek savunmadır, tek başına XSS koruması değildir. Grafik genişlikleri için stil özniteliklerine izin verilebilir.

**CSRF:** Giriş, çıkış, kurulum, veri yazma ve CSV dışa aktarımı dahil POST formları oturuma bağlı rastgele token ile doğrulanır. GET istekleri iş verisini değiştirmez. SameSite tek başına savunma kabul edilmez. Kaynak: [OWASP CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html).

**Yetkilendirme:** Düğmelerin görünürlüğüne ek olarak sunucuda rol ve kayıt bazında izin doğrulanır. İstekteki kullanıcı kimliği güvenilir sayılmaz; created_by oturumdan alınır. Kimlik numarası değiştirmek başka hesabın özel giderini açmamalıdır.

**Kayıt bütünlüğü:** Alışveriş satın alma, fatura ödeme ve tekrarlanan görev tamamlama akışları transaction ve satır kilidiyle uygulanır. Tamamlanmış işlem tekrar gönderildiğinde yeni gider/tekrar kaydı oluşmaması amaçlanır. Para DECIMAL olarak saklanır; bu muhasebe veya banka entegrasyonu değildir.

**Giriş sınırlaması:** Kullanıcı kimliği veya IP başına son 15 dakikadaki başarısız girişler kontrol edilir; 5 başarısız denemeden sonra geçici sınırlama uygulanır. IP ve kimlik ham metin yerine özetlenmiş tanımlayıcılarla tutulur. Paylaşımlı bir IP'nin engellenmesi meşru kullanıcıları da etkileyebilir. Bu, dağıtık saldırılara karşı profesyonel bir koruma servisi değildir.

**Günlük ve dışa aktarım:** Denetim kayıtlarında işlem türü ve sınırlı teknik özet bulunur; parolalar ve özel gider başlıkları kaydedilmez. Kayıtlar değiştirilemez kriptografik denetim sistemi değildir. CSV metin hücrelerinde formül başlangıçları etkisizleştirilir; dışa aktarılan dosya yine kişisel veri içerebilir.

**Dosyalar:** app, config ve database klasörleri Apache'de doğrudan erişime kapalıdır. SQL, kilit ve yedek benzeri dosyalar da engellenir. Kurulum loopback ve localhost Host kontrolü yapar, CSRF kullanır ve mevcut kullanıcılar varsa yeniden hesap açmaz. Kurulumdan sonra install.php silinir. Geliştirici PHP sunucusu `.htaccess` okumaz; test için router.php aynı temel klasör sınırlarını uygular. PHP test sunucusu üretim sunucusu değildir.

## Özellikle uygulanmayanlar

MFA, e-posta ile hesap kurtarma, dosya/kamera yükleme, ödeme kartı saklama, banka bağlantısı, alan bazlı şifreleme, uçtan uca şifreleme, otomatik şifreli yedekleme, harici push/SMS/e-posta ve gerçek zamanlı servis yoktur. Örnek kişiler için paylaşılan sabit parola yoktur. Yönetici parola sıfırladıktan sonra ilk girişte değişimi zorunlu kılan iş akışı yoktur. Birinci yönetici parolası kaybolursa hazır “arka kapı” yoktur; güvenli ve denetimli yerel kurtarma ayrıca tasarlanmalıdır.

Yemek malzemesi eşleştirmesi tam ürün adı üzerinden var/yok seviyesindedir; tarif miktarı, birim dönüşümü, tüketim veya kısmi eksik hesaplamaz. Tekrarlanan görevler, ilgili görevin tamamlanmasıyla sonraki kaydı oluşturur. Uygulama kapalıyken kendiliğinden bildirim veya işlem çalışmaz.

Gerçek verilerle kullanım öncesinde bilgisayar hesap güvenliği, disk şifrelemesi, Wamp/Apache/PHP/MySQL güncellemeleri, yedekleme ve geri yükleme, erişim politikası, veri saklama/silme politikası ve bağımsız güvenlik incelemesi değerlendirilmelidir. Bu sürüm bu koşulları tamamlamış sayılmaz.

## Kod ve veri yapısı

Tarayıcı `index.php` üzerinden sayfa ister. core.php oturumu ve PDO bağlantısını sağlar. auth.php giriş/çıkışı; actions.php POST işlemleri, doğrulama ve yetkileri yürütür. views.php verileri kullanıcıya sunar. assets klasörü yerel CSS/JS/SVG içerir. schema.sql ilişkisel tabloları oluşturur. seed.php ilk kurulumda seçilirse örnek veriler ekler. Kullanıcılar fiziksel silinmez, pasif yapılır; geçmiş kayıtların ilişkileri korunur.

Ana ilişkiler: users → tasks.assigned_to/created_by; users → expenses.paid_by/created_by; inventory → shopping.inventory_id; bills → expenses.expense_id. İlişkili satın alma ve ödeme kayıtları aynı transaction içinde yazılır. İki rol bulunur; rol tek başına bütün kayıtları okumaya yetki vermez.

Not: Tamamlanan görevler yeniden açılamaz; yeni bir görev oluşturulmalıdır. Bu kural tekrar görevi çoğaltmayı önler. Tekrarlanan görevde son tarih zorunludur. Stok ve alışveriş birimleri farklıysa satın alma durdurulur; birim dönüşümü yapılmaz. Normal üyeler gideri kendi ödemesi olarak kaydeder, yönetici aktif başka bir ödeyen seçebilir.
