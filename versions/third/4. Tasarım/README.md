# 4. Tasarım

Staj Takip Sistemi’nin ana yayını [stajtakipsistemi.com](https://stajtakipsistemi.com/login) ve [www.stajtakipsistemi.com](https://www.stajtakipsistemi.com/login) adreslerinden açılır.

Yöneticiler **Otomasyon** menüsünde okul, alan ve sınıf kapsamı seçerek kurallar oluşturabilir. **Otomasyon Günlüğü** gönderimleri filtrelemeyi ve yeniden denenebilir hataları kuyruğa almayı sağlar.

## Çalıştırma

PHP ve HTTP testleri için `./bin/test` çalıştırın. Profil fotoğrafı işleme için Python 3.11 veya üstü ve Pillow gerekir.

```bash
uv venv .photo-venv
uv pip install --python .photo-venv/bin/python Pillow==13.0.0
```

PHP-FPM süreç başlatmayı kapatıyorsa `bin/normalize-profile-photo.py --socket` yardımcısını `STS_RUNTIME` altındaki özel `profile-photo.sock` soketine bağlayın. Soket yalnızca uygulama kullanıcısına açık olmalıdır.

Otomasyon kuyruğunu işlemek için aynı çalışma diziniyle `bin/php bin/console.php automation-dispatch` komutunu periyodik çalıştırın. Gönderim için `STS_SMTP_APP_PASSWORD_FILE` değişkeniyle veya `STS_RUNTIME/smtp-password` üzerinden web kökü dışında, izinleri `0600` olan SMTP parola dosyasını belirtin. E-postalardaki giriş adresini `STS_ACCOUNT_LOGIN_URL` belirler.
