# Evim — sunum konuşması ve canlı demo rehberi

Bu metin yaklaşık 8–10 dakikalık bir sunum için tasarlanmıştır. Konuşmayı kelimesi kelimesine ezberlemek yerine uygulamada her adımın ne yaptığını anlayın. Köşeli açıklamalar konuşulacak söz değil, sunum sırasında yapacağınız işlemlerdir. Proje yapay zekâ desteğiyle hazırlanmıştır; kendi katkınızı, hangi parçaları incelediğinizi ve neyi anladığınızı dürüstçe belirtin. İncelemediğiniz kodu kendi yazdığınız gibi anlatmayın.

## Sunumdan önce

WampServer'ı açın ve simgenin yeşil olduğundan emin olun. `http://localhost/ev/` adresine giriş yapın. Gerçek aile bilgisi yerine kurulumda eklenen örnek verileri kullanın. Kullanıcı adını ve parolayı sınıfa göstermeyin. Üye yetkisi göstermek isterseniz ikinci tarayıcıda ayrı bir üye hesabı hazırlayın; özel pencere farklı oturum sağlar. Tamamlanmamış bir alışveriş ürünü ve ödenmemiş bir fatura bulunsun. Canlı demoyu önceden bir kez prova edin; ödeme/satın alma gibi işlemler gerçek veritabanını değiştirir, tekrar yaptığınızda önceki durum aynı olmayacaktır.

## 1. Projenin amacı — yaklaşık 1 dakika

“Projemin adı Evim. Bir evdeki görevler, harcamalar, alınacak ürünler ve yaklaşan tarihler genellikle farklı yerlerde tutuluyor. Bu projede bunları tek bir yerel web uygulamasında topladım. Amaç yalnızca kayıt eklemek değil; alışveriş, stok ve gider gibi bölümler arasında bağlantı kurmak.

Uygulama tek bir aile için tasarlandı. PHP sunucu tarafında işlemleri yürütüyor, MySQL verileri saklıyor, HTML ve CSS ekranları oluşturuyor. Küçük JavaScript işlevleri menü, onay ve yazdırma gibi arayüz davranışlarını destekliyor. WampServer bu bileşenleri kendi bilgisayarımda çalıştırmamı sağlıyor.”

[Ana paneli açın. Bekleyen görev, bütçe, alışveriş ve stok özetlerini gösterin.]

“Bu ekrandaki sayılar veritabanındaki güncel kayıtlardan hesaplanıyor; sabit bir görsel değil.”

## 2. Üyeler ve görev paylaşımı — yaklaşık 1 dakika

[Görevler bölümünü açın. Bir üye adına ‘Haftalık market alışverişi’ görevi oluşturun. Son tarih ve öncelik seçin.]

“Her görevin başlığı, sorumlusu, son tarihi ve önceliği var. Görev bekliyor, devam ediyor veya tamamlandı durumunda olabilir. Bir görev günlük, haftalık ya da aylık tekrarlanabilir. Tekrarlanan görevi tamamlayınca sonraki tarih için yeni kayıt oluşturulur. Bu işlem arka planda kendiliğinden değil, tamamlanma işlemi sırasında gerçekleşir.

Görevler aile için ortaktır. Buna rağmen herkes her görevi değiştiremez. Durumu atanan kişi, görevi oluşturan kişi veya yönetici değiştirebilir; bu kontrol yalnız ekranda değil PHP tarafında yapılır.”

[Gerekirse görevi tamamlayın; tekrar seçilmişse yeni görevi gösterin.]

## 3. Bağlantılı alışveriş, stok ve gider — yaklaşık 2 dakika

[Stok ekranında bir ürünün eşik altında olduğunu gösterin. Ürünü alışveriş listesine aktarın.]

“Stokta ürünün miktarı ve alt sınırı tutuluyor. Miktar sınırın altındaysa uyarı veriliyor. Alışveriş listesine ekle düğmesi eksik ürünü listeye taşıyor. Aynı ürün zaten bekleyen listede varsa gereksiz tekrar oluşmasını önlüyoruz.”

[Alışveriş ekranına geçin. Ürünü satın almak için toplam gerçek tutarı örneğin 85,00 girin.]

“Bu satın alma işlemi üç şeyi birlikte yapıyor: ürünü alınmış işaretliyor, stok miktarını artırıyor ve tutar sıfırdan büyükse Market kategorisinde gider ekliyor. Bunlar veritabanı transaction'ı içinde yapılıyor. Yani aradaki adımlardan biri başarısız olursa yarım kayıt kalmaması amaçlanıyor. Aynı kaydı ikinci kez satın alınmış yaparak iki kez gider oluşturulamıyor.”

[Stok ve gider ekranlarında sonucu gösterin.]

## 4. Bütçe ve mahremiyet — yaklaşık 1 dakika

[Giderler bölümünde seçili ayın toplamını ve kategori dağılımını gösterin.]

“Harcamaları kategoriye, tarihe ve ödeyen kişiye göre kaydediyoruz. Yönetici aylık bütçe belirliyor. Giderin görünürlüğü ortak veya özel seçilebiliyor. Ortak giderler aile üyelerine görünürken özel gideri yalnız kaydı oluşturan uygulama hesabı görebiliyor. Rapor ve CSV çıktısı da aynı görünürlük kuralını kullanıyor.

Burada önemli bir sınır var: uygulama yöneticisi ekran üzerinden özel gideri göremese bile, bilgisayarın veya veritabanının yöneticisi doğrudan veritabanına erişebilir. Bu yüzden bu özelliği uçtan uca şifreleme diye anlatmıyorum.”

## 5. Planlama ve raporlar — yaklaşık 1 dakika

[Takvim, yemek planı, faturalar ve bakım ekranlarını kısa gösterin.]

“Takvim görevleri, fatura tarihlerini, bakım işlerini ve elle eklenen etkinlikleri bir araya getiriyor. Yaklaşan ve geciken tarihler uygulama açıkken görülebiliyor; SMS veya e-posta göndermiyor.

Yemek planında gün ve öğün seçiliyor. Malzemeler ürün adı olarak yazılıyor. Eksik malzemeler alışverişe aktarılabiliyor. Bu sürüm tam isim eşleştirmesi kullanıyor; tarif miktarını hesaplayan veya pişirince stoğu tüketen gelişmiş bir tarif motoru değil.

Bir faturayı ödendi işaretlemek gider kaydı oluşturuyor. Raporlar bölümünde aylık harcamaları görebiliyor, CSV indirebiliyor ve yazdırabiliyoruz.”

## 6. Güvenliği nasıl ele aldım? — yaklaşık 2 dakika

“Bu sistem evdeki kişilerle ilgili veri tutabildiği için güvenliği baştan tasarıma dahil ettim. Öncelikle sunumda gerçek veriler yerine örnek veriler kullanıyorum ve uygulamayı internete açmıyorum.

Parolaları düz metin tutmuyorum. PHP'nin password_hash işlevi tek yönlü özet üretiyor; girişte password_verify ile kontrol ediliyor. Bu şifreleme değildir ve parolayı sonradan geri okumaya yarayan bir işlem yoktur.

SQL sorgularında PDO parametreleri kullanılıyor. Kullanıcıdan gelen değer sorgu kodunun bir parçası olarak birleştirilmiyor. Kullanıcı metinlerini sayfaya yazarken HTML kaçışlama uygulanıyor; bunun amacı metnin tarayıcıda kod gibi yorumlanmasını önlemek.

Formlarda CSRF tokenı var. Sunucu oturuma bağlı bu rastgele değeri doğrulamadan veri değiştiren işlemi kabul etmiyor. Kullanıcının giriş yapmış olması tek başına yeterli görülmüyor.

Yetki kontrolü her işlemde sunucuda yapılıyor. Yalnız düğmeyi gizlemek güvenlik sağlamaz; saldırgan isteği elle göndermeyi deneyebilir. Giriş denemeleri geçici olarak sınırlandırılıyor, oturumun süresi var ve parola değiştiğinde önceki oturumların geçerliliği kontrol ediliyor.

Veritabanı bağlantısında root yerine yalnız gerekli tablo okuma ve yazma yetkileri olan ayrı hesap kullanılıyor. Yapılandırma, SQL dosyaları ve iç PHP klasörleri doğrudan web erişimine kapalı. Kurulum tamamlandıktan sonra kurulum dosyası siliniyor.”

[İstenirse yönetici Güvenlik kayıtları ekranını gösterin; gerçek parola veya özel kayıt içeriği göstermeyin.]

“Bu önlemler sistemi kusursuz veya profesyonel olarak sertifikalı yapmaz. Bilgisayarın ele geçirilmesi, kötü amaçlı yazılım veya çalınan yedekler gibi riskler sürer. Tam veritabanı şifrelemesi, iki aşamalı giriş ve bağımsız sızma testi bu sürümün kapsamında değil.”

## 7. Kapanış — yaklaşık 30 saniye

“Bu projede kayıt ekleme, listeleme, güncelleme ve silme işlemlerinin yanında ilişkisel veritabanı tasarımını, transaction kullanımını, rol kontrolünü ve temel web güvenliğini bir arada ele aldım. En önemli tasarım kararı, bölümleri birbirine bağlamak ve kişisel veri erişimini sınırlandırmak oldu. Sonraki aşamada otomatik test kapsamını artırmak, erişilebilirliği geliştirmek ve kontrollü bir sunucu ortamına geçmeden önce bağımsız güvenlik incelemesi yaptırmak isterim.”

## Öğretmen sorarsa kısa cevaplar

**WampServer bir programlama dili mi?** Hayır. Apache, PHP ve MySQL/MariaDB gibi bileşenleri Windows üzerinde birlikte çalıştıran geliştirme ortamıdır.

**Frontend ve backend farkı nedir?** HTML/CSS ve küçük JavaScript işlevleri tarayıcı arayüzüdür. PHP kimlik doğrulama, yetkilendirme, doğrulama ve veritabanı işlemlerini sunucuda yürütür.

**Neden veritabanı kullanıldı?** Kayıtların kalıcı saklanması ve kullanıcı, görev, alışveriş, stok gibi ilişkilerin kurulması için. Tarayıcı kapanınca veriler kaybolmaz.

**Birincil ve yabancı anahtar nedir?** Birincil anahtar kaydı benzersiz tanımlar. Yabancı anahtar başka tablodaki kayda bağlanır; örneğin tasks.assigned_to, users.id alanını gösterir.

**Kimlik doğrulama ve yetkilendirme farkı nedir?** Doğrulama kim olduğumu kontrol eder; yetkilendirme hangi kaydı görüp hangi işlemi yapabileceğimi kontrol eder.

**Neden root hesabı kullanılmıyor?** Bir açık durumunda uygulamanın tüm sunucuyu veya şemayı yönetmesini önlemek için gereksiz yetkileri kaldırıyoruz. Ayrı hesap da erişebildiği uygulama verilerinin tamamını koruyamaz; etki alanını küçültür.

**CSRF ve XSS aynı şey mi?** Hayır. CSRF, kullanıcının oturumunu kullanarak istemediği bir işlemi yaptırmayı hedefler. XSS, güvensiz çıktının tarayıcıda saldırgan kodu olarak çalışmasıdır. Token ve çıktı kaçışlama farklı riskleri azaltır.

**Neden her veriyi şifrelemediniz?** Parola güvenliği için geri çevrilebilir şifreleme değil özet kullanılıyor. Diğer veriler için alan şifrelemesi ve anahtar yönetimi ayrı tasarım gerektirir; bu eğitim sürümünde uygulanmadı. Bu nedenle gerçek kişisel veri kullanmıyoruz.

**Aile üyeleri kendi telefonundan girebilir mi?** Bu teslim sürümü localhost ile yalnız aynı bilgisayarda kullanım için kapalıdır. Telefona açmak için ağ, HTTPS, erişim ve güvenlik tasarımını yeniden değerlendirmek gerekir; modemden port açmak çözüm olarak önerilmez.

**Yapay zekâ kullandınız mı?** Evet, geliştirme ve belgeler için yapay zekâ desteği kullandım. Sunumdan önce kodun ilgili bölümlerini inceledim ve uygulamadaki iş akışlarını denedim. [Yalnız gerçekten yaptığınız incelemeyi anlatın.]

## Kodda nereleri açıp gösterebilirim?

`app/core.php`: veritabanı bağlantısı, CSRF, oturum ve yardımcılar. `app/auth.php`: giriş ve çıkış. `app/actions.php`: kayıt işlemleri, yetki kontrolleri ve transaction akışları. `app/views.php`: ekranlar. `database/schema.sql`: tablolar ve ilişkiler. `install.php`: ilk hesabı oluşturup kurulumu kilitleyen ekran (normal kullanımda dosya silinmiş olmalıdır; kaynak ZIP'ten açıklamak için açılabilir).

Sunumdan önce en az bir görev ekleyip tamamlayın, bir alışverişi satın alarak gider ve stoku doğrulayın, özel giderin diğer üyede görünmediğini kontrol edin ve bir CSV çıktısı alın. Böylece yaptığınız işi yalnız metinden değil, uygulamanın gerçek davranışından anlatabilirsiniz.

Not: Tamamlanan görevler yeniden açılamaz; yeni bir görev oluşturulmalıdır. Bu kural tekrar görevi çoğaltmayı önler. Tekrarlanan görevde son tarih zorunludur. Stok ve alışveriş birimleri farklıysa satın alma durdurulur; birim dönüşümü yapılmaz. Normal üyeler gideri kendi ödemesi olarak kaydeder, yönetici aktif başka bir ödeyen seçebilir.
