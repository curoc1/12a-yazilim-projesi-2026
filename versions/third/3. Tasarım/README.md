# 3. Tasarım

Önizleme: https://tasarim3.stajtakipsistemi.com

Çalışma veritabanı ayrı bir servis dizinindedir. Test: `./bin/test`.

Otomasyon kurallarını yönetici hesabıyla **Otomasyon** ekranından kaydedin ve etkinleştirin. Taslaklar e-posta oluşturmaz. Gönderim kuyruğunu `sts-design3-automation.timer` işler. Eski olaylar yeniden çalıştırılmaz.

**Otomasyon Günlüğü** gönderim durumlarını ve son 60 dakikanın kotasını gösterir. Yeniden deneme aynı kural sürümünde, teslim edilmediği doğrulanmış gönderimleri sıraya ekler. Önceki denemeler de kotada sayılır.

Kurallar birden çok okulu, bir okulun tamamını veya o okul içindeki alan ve sınıfları kapsayabilir. İşletme alıcısı staja bağlı etkin yetkili hesaplarını, yönetici alıcısı bütün okulları yönetme yetkisine sahip etkin sistem yöneticilerini kullanır.

E-postadaki giriş bağlantısı `STS_ACCOUNT_LOGIN_URL` ortam ayarından alınır.


## Public repository snapshot
Runtime databases, sessions, backups, production configuration and SMTP credentials are excluded. The SMTP account is a placeholder; configure your own sender and private password file before mail deployment. Do not run this snapshot over the live installation.
