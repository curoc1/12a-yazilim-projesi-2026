# STS Masaüstü Yönetici İstemcisi

Staj Takip Sistemi’nin mevcut yönetim ekranlarını Windows’ta açan Türkçe Electron istemcisidir. Resmî STS logolarını ve renklerini kullanır. Okullara, raporlara ve denetim günlüğüne hızlı erişim sağlar. Bağlantı durumunu gösterir, sayfaları yazdırır ve PDF olarak kaydeder.

## İhtiyaç Analizi ve 2. Faz kapsamı

İhtiyaç Analizi’ndeki web öncelikli yaklaşım geçerlidir. Tarayıcı, STS’ye erişimin temel yoludur. Windows istemcisi, yönetim işlemlerini sık kullanan kurumlar için isteğe bağlı bir 2. Faz ekidir. Kullanıcı doğrulaması, yetkiler, denetim kayıtları ve iş kuralları mevcut STS sunucusunca yürütülür. Masaüstü istemcisi için sunucuya yeni uç nokta eklemek gerekmez.

## İlk kullanım

1. Uygulamayı açın ve kurumunuzun size verdiği yönetici hesabıyla STS giriş sayfasında oturum açın. Varsayılan sunucu `https://stajtakipsistemi.com` adresidir.
2. **Okullar**, **Raporlar** ve **Denetim Günlüğü** düğmeleriyle ilgili sayfalara geçin. Açık bölüm araç çubuğunda vurgulanır. Geri, ileri ve yenileme işlemlerini araç çubuğundan yapabilirsiniz.
3. **Yazdır** düğmesi Windows yazdırma penceresini açar. **PDF Kaydet** düğmesi açık sayfayı seçtiğiniz konuma kaydeder. STS sayfasından başlatılan CSV ve diğer dosya indirmeleri için kayıt penceresi ve sonuç bildirimi gösterilir.
4. **Ayarlar** bölümünde sunucu adresini, ekran kilidi PIN’ini ve otomatik kilit süresini yönetebilirsiniz. **Varsayılana Dön** düğmesi varsayılan adresi alana getirir. Değişiklik **Ayarları Kaydet** düğmesiyle uygulanır.

Yazdırma ve dosya seçme pencerelerinin sistem metinleri Windows görüntüleme dilini izler.

| İşlev | Sunucu yolu |
| --- | --- |
| Oturum açma | `/login` |
| Okullar | `/schools` |
| Raporlar | `/reports` |
| Denetim Günlüğü | `/admin/audit` |
| Bağlantı denetimi | `/health` |

## Sunucu ve bağlantı

Adres alanına protokolü, sunucu adını ve gerekiyorsa bağlantı noktası numarasını girin. Kurum sunucuları HTTPS kullanır. Yerel sınamalarda `http://localhost` ve `http://127.0.0.1` adreslerine izin verilir. Sunucu değiştiğinde istemcideki oturum verileri temizlenir ve yeni sunucunun giriş sayfası açılır.

İstemci `/health` adresini açılışta ve her 30 saniyede bir denetler. Her denetimin zaman aşımı 8 saniyedir. HTTP 2xx yanıtı **Çevrimiçi**, diğer HTTP yanıtları **Kısıtlı**, yanıt alınamaması **Çevrimdışı** olarak gösterilir. Bağlantı göstergesinin üzerine gelerek HTTP kodunu, gecikmeyi ve son denetim zamanını görebilirsiniz. Göstergeyi seçmek denetimi yeniden başlatır.

Sayfa yüklenemezse bağlantı ekranındaki **Yeniden Dene** düğmesi son adresi açmayı dener. **Sunucu Ayarları** düğmesi yapılandırma penceresini açar. Sunucu bağlantısı geri geldiğinde açık oturum, geçerliliği sürdüğü sürece kullanılabilir.

## Oturum ve ekran kilidi

- Tarayıcı oturumu uygulamaya özel `persist:sts-admin` bölümünde saklanır. Uygulama yeniden açıldığında sunucunun geçerli kalıcı oturum çerezleri yeniden kullanılır. Oturumun süresini ve yeniden giriş gereksinimini STS sunucusu belirler.
- **Ekranı Kilitle** düğmesi veya **Ctrl+Shift+L** kısayolu ekranı kilitler. İlk kullanımda 4–8 rakamdan oluşan bir PIN belirlenir. Sonraki açılışlarda PIN tanımlıysa uygulama kilitli başlar.
- Otomatik kilit kapalı tutulabilir veya 5, 10, 15 ya da 30 dakikaya ayarlanabilir. Süre Windows’taki klavye ve fare hareketsizliğine göre ölçülür. Windows oturumu kilitlendiğinde PIN tanımlıysa istemci de kilitlenir.
- Beş hatalı PIN denemesinden sonra 30 saniye beklemek gerekir. Bekleme süresi, istemci yeniden başlatıldığında da uygulanır. PIN değiştirmek veya kaldırmak için mevcut PIN doğrulanır.
- PIN unutulursa **Oturumu Kapat ve Kilidi Sıfırla** işlemini onaylayın. İstemci, oturum verilerini başarıyla temizledikten sonra PIN’i kaldırır ve giriş sayfasını açar. STS hesabıyla yeniden kimlik doğrulamak gerekir.
- **Ayarlar → Oturum Çerezlerini Temizle** işlemi çerezleri, önbelleği ve ilgili site depolamasını temizler. Uygulama giriş sayfasına döner ve mevcut ekran kilidi ayarları korunur.

## Güvenlik tasarımı

Yerel araç çubuğu ve sunucu sayfası ayrı Electron görünümlerinde çalışır. Her iki görünümde bağlam yalıtımı, korumalı çalışma alanı ve web güvenliği etkindir. Node.js bütünleştirmesi kapalıdır. Yalnızca yerel arayüze, ana süreçte kaynağı doğrulanan sınırlı işlem kanalları sunulur. Yerel HTML dosyaları içerik güvenliği politikasıyla paket içindeki kaynakları kullanır.

Sunucu görünümündeki gezinme yapılandırılan kökenle sınırlıdır. Harici HTTPS bağlantıları varsayılan tarayıcıda açılabilir. Diğer harici protokoller ve farklı kökene giden sunucu yönlendirmeleri engellenir. Yerel HTTP istisnası yalnızca belirtilen iki geliştirme adresine uygulanır. HTTPS sertifika denetimi Electron’un varsayılan doğrulamasını kullanır.

Ayarlar ve PIN ekranı açılmadan önce sunucu görünümü pencereden kaldırılır. Oturum parolası doğrudan STS giriş sayfasına girilir. Yerel `desktop-admin.json` dosyasında sunucu adresi, kilit ayarları ve PIN’in rastgele üretilmiş 16 baytlık tuzla hesaplanan `scrypt` özeti saklanır. PIN özeti sabit süreli karşılaştırmayla doğrulanır. Dosya Electron’un `userData` dizinindedir. Ekran kilidi, açık STS oturumunun masaüstünden kullanılmasını sınırlar. Cihaz ve Windows kullanıcı profili güvenliği kurumun uç nokta yönetimi kapsamındadır.

## Windows üzerinde derleme

Derleme işlemlerini `pc-main` üzerindeki Windows ortamında, proje dizininde çalıştırın. Node.js ve npm kurulu olmalıdır. İlk bağımlılık kurulumu ve paketleme, npm kayıt defterine ve Electron derleme araçlarının yayımlandığı adreslere erişim gerektirir.

Komut İstemi’nde veya PowerShell 7’de iki Windows paketini üretin.

```bat
npm install && npm run build:win
```

- `npm start` geliştirme sürümünü açar.
- `npm run check` JavaScript dosyalarının sözdizimini doğrular.
- `npm run build:portable` yalnızca taşınabilir yürütülebilir dosyayı üretir.
- `dist` dizinindeki `STS-Masaustu-Yonetici-Kurulum-*.exe`, Türkçe NSIS kurulum sihirbazını açar. Kurulum dizini seçilebilir.
- `STS-Masaustu-Yonetici-Tasinabilir-*.exe` kurulum sihirbazı olmadan çalışır. Oturum ve ayarlar Windows kullanıcı profilinde tutulur.

Windows paket simgesinin kaynağı `assets/sts-logo-icon.png` dosyasıdır. electron-builder bu PNG’yi Windows simgesine dönüştürür. Kuruma özel birden çok çözünürlük gerekiyorsa aynı logodan üretilmiş bir `.ico` dosyası hazırlanabilir ve `package.json` içindeki `build.win.icon` alanında seçilebilir. [electron-builder simge belgeleri](https://www.electron.build/docs/features/icons-and-images/)

Kurum içi dağıtımdan önce yürütülebilir dosyalara kurumun kod imzalama sertifikasını uygulayın. Projedeki Electron 33 serisi 28 Nisan 2025’te destek süresini tamamlamıştır. Canlı yönetici oturumlarıyla dağıtımdan önce desteklenen bir Electron sürümüne geçişi ve Windows kabul sınamasını tamamlayın. [Electron sürüm takvimi](https://releases.electronjs.org/schedule)

## Windows kabul sınaması

| İşlem | Beklenen sonuç |
| --- | --- |
| Kurulum ve taşınabilir paketi açma | Her iki pakette uygulama adı ve STS simgesi görünür. Kurulum sihirbazı Türkçe açılır ve dizin seçilebilir. |
| Oturum açma, kapatıp yeniden başlatma | Sunucuda geçerli kalıcı oturum yeniden kullanılır. PIN tanımlıysa uygulama kilitli başlar. |
| Hızlı erişim ve pencere genişliğini değiştirme | Seçili sayfa vurgulanır. Araç çubuğu satır değiştirdiğinde sayfa görünümü çubuğun altında kalır. |
| Ayarlar, PIN kilidi ve kurtarma | Formlar tıklanabilir ve klavyeyle kullanılabilir. Açık web sayfası gizlenir. Kurtarma sonunda STS giriş sayfası açılır. |
| Bağlantıyı kesme ve yeniden sağlama | Bağlantı ekranı görünür. **Yeniden Dene** ve **Sunucu Ayarları** çalışır. |
| CSV indirme, yazdırma ve PDF kaydetme | İndirme ve PDF kayıt pencereleri açılır. Yazdırma penceresi açılır ve işlemlerin sonucu Türkçe bildirimle gösterilir. |
