# Staj Takip Sistemi · 2. Tasarım

ThirdVersion backend'inin bu tasarım hazırlanırken alınan kopyası bu klasörde yer alır. Arayüz değişiklikleri `templates/` ve `public/assets/design-2.css` içindedir.

Ekip referansları iki üst dizindeki `Tasarim_Arastirmalari/` klasöründedir. Özet kartları gösterge paneli örneklerinden, lacivert yan menü Batuhan'ın ikinci örneğinden ve satır düzeni listeleme örneklerinden uyarlandı. Öğrenci profili kimlik bilgilerini üstte toplar. Kayıt ekranları mevcut öğrenci, veli, öğretmen ve işletme akışlarında alanları konuya göre gruplar.

## Yerel önizleme

Bu klasörde aşağıdaki komutları çalıştırın. Demo verisi ayrı bir geçici dizinde oluşturulur.

```bash
export STS_RUNTIME="$(mktemp -d /tmp/sts-design2-preview.XXXXXX)"
./bin/php bin/console.php seed-demo
./bin/php -S 127.0.0.1:8082 -t public public/router.php
```

Demo giriş bilgileri yerel `$STS_RUNTIME/demo-credentials.json` dosyasındadır.


## Public repository snapshot
Runtime databases, sessions, backups, production configuration and SMTP credentials are excluded. The SMTP account is a placeholder; configure your own sender and private password file before mail deployment. Do not run this snapshot over the live installation.
