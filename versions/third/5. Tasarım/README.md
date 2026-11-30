# Staj Takip Sistemi — SecondVersion (STS v2)

Çok okullu, dinamik alan/kategori yapılı, **5 ekranlı Tümden Gelim** hiyerarşisine (`Okullar -> Seçili Okul -> Seçili Alan -> Sınıf Öğrenci Listesi -> Öğrenci Detay & History`) ve tekil telefonlu veli (`1 Numara = 1 Veli`) modeline sahip kurumsal işletmede mesleki eğitim (staj) yönetim uygulaması.

## Gereksinimler

- PHP 8.4 (`PDO` + `pdo_sqlite`, rootless kurulum: `/home/Curocx/.local/opt/sts-php84/bin/php`)
- SQLite 3 (WAL + Foreign Keys + `VACUUM INTO`)
- Otomatik testler için: Python 3 + Node.js (yalnızca JS sözdizimi ve isteğe bağlı headless Chromium tarayıcı QA'sı için)

## Yerel Loopback Üzerinde Çalıştırma

### 1. Sentetik Demo Verisiyle Hızlı Başlatma (`SBİST MTAL`)

```bash
cd /home/Curocx/stajtakipsistemi/SecondVersion

# İzole çalışma dizini (varsayılan: ./runtime)
export STS_RUNTIME="/tmp/sts-v2-local"

# Şema migrasyonları + SBİST MTAL sentetik demo verisi
/home/Curocx/.local/opt/sts-php84/bin/php bin/console.php seed-demo

# Yalnızca loopback üzerinde PHP 8.4 yerleşik sunucusu
/home/Curocx/.local/opt/sts-php84/bin/php -S 127.0.0.1:8080 -t public public/router.php
```

> Demo giriş bilgileri güvenlik gereği stdout'a yazılmaz; yalnızca `0600` izinli `$STS_RUNTIME/demo-credentials.json` dosyasına kaydedilir.

### 2. Temiz Kurulum (Üretim / Boş Veritabanı)

```bash
export STS_RUNTIME="/path/to/secure-runtime"
./bin/php bin/console.php migrate
./bin/php bin/console.php bootstrap-admin admin admin@kurum.example.tr 'GucluParola2026'
./bin/php bin/console.php check
```

### 3. Yedekleme ve Geri Yükleme (`VACUUM INTO`)

```bash
./bin/php bin/console.php backup "$STS_RUNTIME/backups/gunluk.sqlite"
./bin/php bin/console.php restore "$STS_RUNTIME/backups/gunluk.sqlite" "$STS_RUNTIME/backups/restored.sqlite"
```

## Mimari Özet (Clean Architecture)

- **`src/Domain/`**: Saf iş kuralları — `Validate` (telefon `5XXXXXXXXX` normalizasyonu, `0` ile başlamayan 8–72 karakter parola doğrulama), `PasswordGenerator` (CSPRNG), `WeeklyWorkflow` durum makinesi, `ScorePolicy`, `Problem`.
- **`src/Infrastructure/`**: `Config` (ortam değişkenleri, symlink koruması), `Database` (prepared statements, `BEGIN IMMEDIATE`, migrasyonlar, `VACUUM INTO` yedekleme/bütünlük doğrulama), `Audit` (yalnızca eklemeli/değiştirilemez denetim günlüğü, sır filtresi), `Notifications`.
- **`src/Identity/`**: `UserRepository`, `AuthService` (10 hatalı denemede 600 sn `423` kilit, zamanlama saldırılarına karşı sabit doğrulama, telefonla veli girişi), `AdminService` (`auth_version` artırarak oturum iptali).
- **`src/School/`**: Sıfır sabit kodlamalı çok okullu hiyerarşi (`SchoolRepository`, `SchoolService`, `AccessPolicy`): `schools -> departments -> class_categories -> school_classes -> students/guardians -> internships`, tek adımda öğrenci+veli ekleme (`createStudentWithGuardian`), dönem içi işletme nakli (`transferInternship` + `History`), kademeli KPI özetleri.
- **`src/Tracking/`**: Günlük devam, haftalık rapor iş akışı (`draft -> submitted -> correction_requested -> approved`), öğretmen ziyaretleri, 3 yönlü değerlendirmelerde rol taklidi engeli ve karşılıklı puan izolasyonu, katı veli mahremiyeti.
- **`src/Reporting/`**: Filtreli raporlama (`ReportService`, `ReportRepository`) ve CSV formül enjeksiyon koruması (`Csv`).
- **`src/Http/` & `templates/` & `public/`**: CSRF korumalı oturum yönetimi (`Session`), güvenlik başlıkları (`CSP`, `X-Frame-Options: DENY`, `nosniff`), 5 ekranlı sunucu taraflı şablonlar ve tek dosya CSP-uyumlu istemci betiği (`public/assets/app.js`).
- **`migrations/`**: `001_v2_initial.sql` (tam ilişkisel şema + rol tetikleyicileri + kısmi tekil aktif staj indeksi) ve `002_audit_immutable.sql` (`audit_logs` üzerinde `UPDATE`/`DELETE` engelleyici tetikleyiciler).

## Otomatik Doğrulama ve Testler

```bash
# 1. PHP 8.4 lint (48 dosya) + app.js syntax + PHP birim/güvenlik testleri + HTTP smoke/güvenlik testleri
./bin/test

# 2. Gerçek Headless Chromium / Playwright görsel & etkileşim QA (ekran görüntüleri: evidence/screenshots/)
python3 tests/browser_qa.py
```

Ayrıntılı doğrulama sonuçları ve ekran görüntüsü envanteri için bkz. [evidence/QA_REPORT_V2.md](evidence/QA_REPORT_V2.md).


## Public repository snapshot
Runtime databases, sessions, backups, production configuration and SMTP credentials are excluded. The SMTP account is a placeholder; configure your own sender and private password file before mail deployment. Do not run this snapshot over the live installation.
