# STAJ TAKİP SİSTEMİ (RC2) — KURULUM, UYGULAMA, BAKIM VE SINIF DEMO KILAVUZU

**Tarih:** 2026-11-07  
**Çalışma Alanı:** `versions/first`  
**Hedef Kitle:** Ders Öğretmeni (Oğuzhan Hoca), Proje Ekibi ve Projeyi Devralacak Geliştiriciler

---

## 1. Çalışma Alanı Yapısı ve Teknik Gereksinimler

### 1.1. Dizin Yapısı
```text
versions/first/
├── bootstrap.php                # PSR-4 otomatik sınıf yükleyici (STS\* -> src/*)
├── config/
│   └── runtime.json             # Konteyner imajı (php:8.3-cli-alpine) ve varsayılan veri dizini
├── bin/
│   ├── php                      # İzole, salt okunur kök dosya sistemli PHP 8.3 çalıştırıcısı
│   ├── console.php              # CLI yönetim aracı: migrate|bootstrap|seed-demo|backup|restore|check
│   ├── manage.py                # Loopback HTTP sunucu yöneticisi: start|stop|status|provision
│   └── test                     # Tam test koşucusu (lint + unit/domain + HTTP kabul)
├── migrations/
│   ├── 001_initial.sql          # 15 uygulama tablosu, indeksler ve 5 rol doğrulama trigger'ı
│   └── 002_audit_immutable.sql  # audit_logs için UPDATE/DELETE engelleyici trigger'lar
├── public/
│   ├── index.php                # HTTP giriş noktası
│   ├── router.php               # Statik varlık (/assets/app.css) ve uygulama yönlendiricisi
│   └── assets/app.css           # Standartlaştırılmış duyarlı (responsive) arayüz stilleri
├── src/                         # Katmanlı OOP kaynak kodları (24 sınıf)
├── templates/                   # Yalnızca sunum içeren 12 Türkçe HTML/PHP şablonu
├── tests/                       # Sözdizimi, servis, eşzamanlılık, HTTP ve RC2 doğrulama testleri
└── docs/
    └── delivery/                # Öğretmen teslim dosyası, diyagramlar, kanıt matrisi ve kılavuzlar
```

### 1.2. Ortam Değişkenleri (`Config::load`)
Uygulama `.env` dosyası okumaz; güvenli varsayılanlarla çalışır ve gerektiğinde şu ortam değişkenleriyle yapılandırılır ([Config.php](file://versions/first/src/Infrastructure/Config.php)):
- `STS_DATA_DIR`: Çalışma veritabanı ve oturum dizini (`runtime/` altında olmalıdır; varsayılan: `runtime/app`)
- `STS_LOCK_ATTEMPTS`: Geçici kilit öncesi başarısız giriş sayısı (varsayılan: `10`)
- `STS_LOCK_SECONDS`: Geçici giriş kilidi süresi (varsayılan: `600` sn = 10 dk)
- `STS_IDLE_SECONDS`: Hareketsizlik oturum zaman aşımı (varsayılan: `900` sn = 15 dk)
- `STS_WORKPLACE_WEIGHT` / `STS_SCHOOL_WEIGHT`: Örnek puan ağırlıkları (varsayılan: `0.6` / `0.4`)
- `STS_SHOW_ILLUSTRATIVE_GRADE`: Raporlarda örnek ağırlıklı puan sütununu gösterme (`0` veya `1`; varsayılan: `0`)

---

## 2. Kurulum, Sentetik Demo Hazırlama ve Sunucu Yönetimi

> **Güvenlik Kuralı:** Tüm komutlar `versions/first` dizininde, `sudo` kullanmadan çalıştırılır. Canlı `stajtakipsistemi.com` veya `versions/demo` dizinine dokunmaz.

### 2.1. Sentetik Demo Ortamı Oluşturma (`seed-demo`)
Sentetik demo komutu yalnız `runtime/demo*` ile başlayan izole bir dizinde çalışır; iki bağımsız kohort (`cohort 1` ve `cohort 2`) oluşturur ve üretilen rastgele parolaları ekrana basmadan `0600` izinli `access.json` dosyasına yazar:

```bash
cd versions/first
./bin/php bin/console.php seed-demo runtime/demo-okul
```

Demo kullanıcı adlarını ve rastgele üretilmiş parolaları yalnızca yerel terminalde görmek için:
```bash
# DİKKAT: Çıktıyı hiçbir rapora, ekran görüntüsüne veya sohbet kanalına yapıştırmayın.
/usr/bin/python3 -c 'import json; d=json.load(open("runtime/demo-okul/access.json")); print([(k, v["username"]) for k,v in d.items()])'
```

### 2.2. Boş Ortam Hazırlama ve İlk Yönetici Hesabını Açma (`migrate` & `provision`)
Sentetik veri olmadan sıfırdan bir okul ortamı başlatmak için:
```bash
cd versions/first
./bin/php bin/console.php migrate runtime/app
/usr/bin/python3 bin/manage.py provision --data runtime/app
```

### 2.3. Yerel Loopback Sunucusunu Başlatma, Durum Kontrolü ve Durdurma
```bash
# 127.0.0.1 üzerinde boş bir port seçerek başlatır ve /health kontrolü yapar:
/usr/bin/python3 bin/manage.py start --data runtime/demo-okul

# Çalışan dinleyicinin URL ve konteyner durumunu gösterir:
/usr/bin/python3 bin/manage.py status

# Yalnızca bu projeye ait dinleyiciyi güvenli biçimde durdurur:
/usr/bin/python3 bin/manage.py stop
```

---

## 3. Öğretmen Sunumu İçin 5 Rolde Adım Adım Demo Senaryosu

Sunum sırasında her rolün yetki sınırını ve iş akışını göstermek için aşağıdaki sırayla 3–5 dakikalık canlı gösterim yapılabilir:

### Rol 1 — Okul Yöneticisi (`admin` / `fixture_admin`)
1. `/login` ekranından `fixture_admin` hesabıyla giriş yapın.
2. Üst menüden **Yönetim** (`/admin`) sayfasına geçin; **İşletmeler** bölümünden yeni bir işletme ekleyin ve **Hesap bağlantıları** bölümünde veli–öğrenci ile işletme–yetkili eşleştirmelerini gösterin.
3. **Staj atamaları** bölümünde mevcut staj kaydını açıp *"Takip kaydı bulunan atamaların öğrenci, öğretmen, işletme ve dönem bilgileri değiştirilemez"* korumasını gösterin (`A05`).
4. **Denetim günlüğü** (`/admin/audit`) sayfasına geçerek yapılan işlemlerin kullanıcı adı, zaman damgası ve Önce/Sonra JSON değerleriyle (`parola/token` içermeden) kaydedildiğini gösterin (`A12`).

### Rol 2 — İşletme Yetkilisi (`workplace` / `fixture_workplace_user1`)
1. `fixture_workplace_user1` hesabıyla giriş yapın; **Stajlarım** (`/`) ekranında yalnızca kendi işletmesine atanmış öğrencinin (`Synthetic student1`) listelendiğini, ikinci kohorttaki öğrencinin görünmediğini gösterin (`A04`).
2. Öğrencinin staj dosyasına (`/internships/1`) girin; **Devam kaydı ekle** formundan yeni bir tarih için `Geldi` veya `Gelmedi` kaydı ekleyin, ardından aynı kaydın **Düzelt** bölümüyle güncellenebildiğini gösterin (`A06`).
3. **Değerlendirmeler** bölümünden **İşletmenin öğrenci değerlendirmesi** puanını (0–100) ve açıklamasını kaydedin (`A09`).
4. Adres çubuğundan `/admin` veya `/reports.csv` adresine gitmeyi deneyin; oturumun düşmeden `403 — Bu işlem için yetkiniz yok` ekranının ve **Stajlarıma dön** butonunun geldiğini gösterin (`A03`, `A04`).

### Rol 3 — Öğrenci (`student` / `fixture_student1`)
1. `fixture_student1` hesabıyla giriş yapın ve `/internships/1` staj dosyasını açın.
2. **Haftalık faaliyet raporları** bölümünden pazartesi tarihli yeni bir taslak oluşturun (**Taslağı kaydet**) ve ardından **İncelemeye gönder** butonuna basın (`A07`).
3. Gönderilen (`İncelemede`) raporun artık öğrenci tarafından düzenlenemediğini gösterin.
4. **Değerlendirmeler** bölümünden **Öğrencinin işletme değerlendirmesi** puanını kaydedin (`A09`).

### Rol 4 — Koordinatör Öğretmen (`teacher` / `fixture_teacher1`)
1. `fixture_teacher1` hesabıyla giriş yapın ve `/internships/1` staj dosyasını açın.
2. Öğrencinin gönderdiği haftalık rapora geri bildirim yazarak önce **Düzeltme iste** (veya doğrudan **Onayla**) işlemini uygulayın (`A07`).
3. **Öğretmen ziyaretleri** formundan ziyaret tarihi ve gözlem notu ekleyin (`A08`); **Okul değerlendirmesi** puanını girin (`A09`) ve devamsızlık/düşük puan uyarısı için **İnsan incelemesi** kaydı oluşturun (`A10`).
4. Üst menüden **Raporlar** (`/reports`) ekranına geçin; açılır listelerden (`<select>`) öğrenci/dönem seçerek filtreleyin ve **CSV indir** butonuyla `staj-raporu.csv` dosyasını indirin (`A11`).

### Rol 5 — Veli (`guardian` / `fixture_guardian1`)
1. `fixture_guardian1` hesabıyla giriş yapın; üst menüde **Bildirimler (N)** sayacını gösterip `/notifications` sayfasından devamsızlık bildirimini **Okundu işaretle** ile onaylayın (`A10`).
2. `/internships/1` sayfasına geçin; velinin yalnızca öğrencinin staj yerini, dönemini ve devam sayılarını (`Geldi / Gelmedi / İzinli / Geç geldi`) gördüğünü, haftalık rapor metinlerinin, değerlendirme puanlarının, öğretmen ziyaret notlarının ve veri giriş formlarının veliye **kesinlikle gösterilmediğini** doğrulayın (`A04`, `FR-13`).

---

## 4. Testleri Çalıştırma, Yedekleme, Geri Yükleme ve Sorun Giderme

### 4.1. Otomatik Test Paketi
Docker soketine erişimi olan standart kullanıcı oturumunda:
```bash
cd versions/first
./bin/test
```
Docker erişimi olmayan kısıtlı/sandbox oturumlarında doğrudan yerel `sqlite3` ve `python3` ile çalışan RC2 bağımsız doğrulama aracı:
```bash
cd versions/first
/usr/bin/python3 tests/rc2_static_and_sqlite_verify.py
```

### 4.2. Güvenli Yedekleme ve İzole Geri Yükleme
```bash
# 1. Veritabanı bütünlüğünü kontrol et:
./bin/php bin/console.php check runtime/app

# 2. Açık veritabanından tutarlı yedek al (VACUUM INTO):
mkdir -p runtime/backups
./bin/php bin/console.php backup runtime/app runtime/backups/sts-yedek-01.sqlite

# 3. Yedeği ayrı bir dizine geri yükle (mevcut dosyanın üzerine yazmaz):
mkdir -p runtime/kurtarma
./bin/php bin/console.php restore runtime/app runtime/backups/sts-yedek-01.sqlite runtime/kurtarma/sts.sqlite
./bin/php bin/console.php check runtime/kurtarma
```

### 4.3. Sorun Giderme ve Geri Dönüş (Rollback)
- **`Recorded listener already running` hatası:** Yeni bir `start` komutundan önce `/usr/bin/python3 bin/manage.py status` ile durumu kontrol edin ve `/usr/bin/python3 bin/manage.py stop` ile önceki dinleyiciyi kapatın.
- **`docker: permission denied` hatası:** Komutun Docker soketini maskeleyen kısıtlı bir alt kabukta (`--sandbox`) çalıştığını gösterir; normal VPS kullanıcı kabuğunda (`uid=1003(Curocx)`, `groups=103(docker)`) çalıştırın veya yerel SQLite/statik doğrulama için `/usr/bin/python3 tests/rc2_static_and_sqlite_verify.py` kullanın.
- **Kod Değişikliği Geri Alma (Backout):** RC1 ve RC2 aşamalarında değiştirilen tüm dosyaların değişiklik öncesi SHA-256 özetleri `evidence/verification/source-baseline-20261107.json` ve `evidence/verification/rc2-prepatch-baseline-20261107.json` içinde kayıtlıdır.
