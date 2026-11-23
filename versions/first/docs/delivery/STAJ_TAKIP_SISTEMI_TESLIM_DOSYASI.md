# 12. SINIF STAJ TAKİP SİSTEMİ (2026–2027) — ÖĞRETMEN İNCELEME VE PROJE TESLİM DOSYASI (RC2)

**Ders:** Yazılım Projesi 11–12 / Web Programcılığı 11–12 (Bilişim Teknolojileri Alanı)  
**Danışman / Ders Öğretmeni:** Oğuzhan Hoca  
**Proje Çalışma Alanı:** `versions/first`  
**Belge Sürümü:** RC2 — Birleştirilmiş Mühendislik ve Uygulama Teslim Paketi (`2026-11-07`)  
**Kaynak İzlenebilirliği:** `[HOCA]` (12 ve 19 Ekim 2026 ders kayıtları), `[DRIVE]` (Resmi proje belgeleri v1.7 / v2.0), `[EKİP]` (WhatsApp / Trello proje kayıtları), `[KİTAP]` (MEB Yazılım Projesi ve Web Programcılığı çerçevesi), `[ÖNERİ]` (Mühendislik iyileştirmeleri), `[BELİRSİZ]` (Onay bekleyen kararlar)

---

## BÖLÜM 1 — KAPAK VE PROJE EKİBİ BİLGİLERİ (1. Kriter)

### 1.1. Kimlik Kartı
- **Proje Adı:** 12. Sınıf Staj Takip Sistemi (STS) — 2026–2027
- **Sınıf / Şube:** 12/A (Bilişim Teknolojileri)
- **Teslim Formatı:** Mavi proje dosyası + poşet dosya düzeni (zımbasız, numaralı sayfalar ve çalışma alanı bağlantı karekodları ile — `[HOCA]` 19 Ekim `00:49–06:04`)

### 1.2. Doğrulanmış Ekip Üyeleri ve Görev Alanları (`[DRIVE]` & `[EKİP]`)

> **Not:** Aşağıdaki isimler ve görev alanları `evidence/drive-master.txt`, `evidence/STS_ANALIZ_RAPORU.md` ve WhatsApp `Trello` (`2026-11-01`) kayıtlarından doğrulanmıştır. Öğrenci numaraları ve 5. ekip üyesinin basılı dosyada kullanılacak resmi adı (`Kadriye` / `Damla`) uydurulmamış, baskı öncesi ekip tarafından doldurulmak üzere yer tutucu olarak bırakılmıştır.

| Sıra | Ekip Üyesi (Kaynaklarda Geçen Ad) | Öğrenci No (Baskı Öncesi Doldurulacak) | Planlanan ve Yürütülen Görev Alanı (`[DRIVE]` / `[EKİP]`) |
|---|---|---|---|
| **1** | **Cüneyt** | `[Öğrenci No Girilecek]` | Proje koordinasyonu, güvenlik/veri bütünlüğü gereksinim analizi (`v2.0`), ER/veritabanı tasarımı ve sunucu/sistem entegrasyonu |
| **2** | **Hasan** | `[Öğrenci No Girilecek]` | Kullanıcı girişi, oturum yönetimi, birleştirilmiş proje senaryosu ve klasör düzeni |
| **3** | **Ali Eren** | `[Öğrenci No Girilecek]` | Kullanıcı rolleri, yetki sınırları, Use Case diyagramı ve klasör düzeni |
| **4** | **Kadriye / Damla** *(Kaynaklarda iki ad geçmektedir; teslimde tek resmi ad yazılacaktır)* | `[Öğrenci No Girilecek]` | Arayüz tasarımı (Figma / ekran standartları), proje yönetim süreci, haftalık takvim ve dosyalama |
| **5** | **Batuhan** | `[Öğrenci No Girilecek]` | Risk analizi (Plan A / Plan B), test senaryoları ve klasör düzeni |

---

## BÖLÜM 2 — PROJE SENARYOSU (2. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `27:10–29:30`), `[DRIVE]` (`drive-scenario.txt`, `drive-report.txt` §1–4)

Mesleki ve teknik ortaöğretim kurumlarında 12. sınıf öğrencileri akademik yıl boyunca işletmelerde beceri eğitimi (staj) yapmaktadır. Staj sürecinde beş temel paydaş yer alır: **Okul Yönetimi (Admin)**, **Koordinatör Öğretmen**, **İşletme Yetkilisi (Usta Öğretici / Eğitim Personeli)**, **Öğrenci** ve **Veli**.

### Uçtan Uca Çalışma Senaryosu:
1. **Dönem ve Hesap Kurulumu (`Admin`):** Okul yöneticisi yeni akademik dönemi (ör. `2026–2027`) açar; öğrenci, koordinatör öğretmen, işletme yetkilisi ve veli hesaplarını oluşturur. Sistemde dışarıya açık "Üye Ol" ekranı yoktur (`[HOCA]` `[EKİP]`).
2. **Bağlantı ve Staj Eşleştirmesi (`Admin`):** Yönetici veliyi öğrencisine (`guardian_students`), işletme yetkilisini işletmesine (`workplace_users`) bağlar ve öğrenci–öğretmen–işletme–dönem staj atamasını (`internships`) kaydeder.
3. **Günlük Devam Takibi (`İşletme Yetkilisi`):** İşletme yetkilisi kendi işletmesindeki stajyer için günlük yoklama (`Geldi`, `Gelmedi`, `İzinli`, `Geç geldi`) ve açıklama girer. Aynı gün için mükerrer kayıt engellenir; yapılan kayıt ilgili paydaşlara uygulama içi bildirim üretir.
4. **Haftalık Faaliyet Raporu ve Onay Döngüsü (`Öğrenci ↔ Koordinatör Öğretmen`):** Öğrenci hafta boyunca yaptığı çalışmaları haftalık rapor taslağı (`draft`) olarak yazar ve incelemeye gönderir (`submitted`). Koordinatör öğretmen raporu inceler; eksiklik varsa gerekçeli geri bildirim yazarak **Düzeltme iste** (`correction_requested`) durumuna alır, öğrenci düzeltip yeniden gönderdiğinde **Onayla** (`approved`) işlemiyle raporu kesinleştirir.
5. **İşletme Ziyareti, Çok Yönlü Değerlendirme ve İnsan İncelemesi (`Öğretmen / İşletme / Öğrenci`):**
   - Koordinatör öğretmen işletme ziyaretini ve gözlem notunu (`teacher_visits`) kaydeder.
   - İşletme yetkilisi öğrenciyi (`workplace`), öğrenci işletmeyi (`student`), öğretmen ise okul değerlendirmesini (`teacher`) 0–100 puan üzerinden değerlendirir.
   - Devamsızlık veya 50 altı değerlendirme puanı oluştuğunda sistem şeffaf bir inceleme göstergesi üretir; koordinatör öğretmen durumu görüşerek insan inceleme kaydı (`risk_reviews`) düşer.
6. **Veli Özeti ve Yönetim Raporları (`Veli / Öğretmen / Admin`):**
   - Veli sisteme girdiğinde yalnızca kendi çocuğunun staj yaptığı işletmeyi ve devam sayılarını (Geldi/Gelmedi/İzinli/Geç) salt okunur olarak görür; iç yazışmalara ve özel notlara erişemez.
   - Koordinatör öğretmen ve okul yönetimi kendi yetki kapsamındaki stajları tarih, öğrenci, işletme, dönem, sınıf ve devam durumuna göre filtreler ve Excel uyumlu CSV olarak dışa aktarır.

---

## BÖLÜM 3 — İHTİYAÇ ANALİZİ (3. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (21 Eylül proje seçim soruları + 12 Ekim `28:00–31:00`), `[DRIVE]` (`drive-report.txt` §1–2, `drive-master.txt` §2)

| Öğretmenin Temel Mühendislik Sorusu (`[HOCA]`) | Staj Takip Sistemindeki Somut Karşılığı |
|---|---|
| **1. Sorun gerçek mi ve kim yaşıyor?** | Evet. Meslek lisesi 12. sınıf öğrencileri, koordinatör öğretmenler, okul idaresi, işletme yetkilileri ve veliler her eğitim döneminde bu sorunu doğrudan yaşamaktadır. |
| **2. Mevcut çözüm neden yetersiz?** | Devam çizelgelerinin kağıt üzerinde, haftalık raporların defterde, bilgilendirmelerin WhatsApp mesajlarında ve özetlerin dağınık Excel dosyalarında tutulması; veri kaybına, geç haberdar olmaya, mükerrer girişe ve dönem sonunda raporlama zorluğuna yol açmaktadır. |
| **3. Çözüm gerçekçi ve uygulanabilir mi?** | Evet. İlk sürümde harici ücretli SMS servisi, donanımsal kart/RFID okuyucu veya üç ayrı mobil/masaüstü uygulama yerine; her cihazın tarayıcısından çalışan, sıfır harici lisans maliyetli, rol tabanlı merkezi bir web uygulaması kurulmuştur. |
| **4. Sistem hangi somut ihtiyaçları karşılıyor?** | (1) Merkezi ve tekil yoklama, (2) İzlenebilir haftalık rapor onay akışı, (3) 3 yönlü değerlendirme ve öğretmen ziyaret kaydı, (4) Veli için mahremiyeti korunan devam özeti, (5) Filtrelenebilir yönetim raporları ve silinemez denetim günlüğü (`audit_logs`). |
| **5. Daha sonra nasıl geliştirilebilir?** | Servis ve yetkilendirme katmanı (`TrackingService`, `AccessPolicy`) sunum katmanından bağımsız tasarlandığı için ileride QR/RFID yoklama, e-posta/SMS bildirimi veya mobil uygulama aynı iş kuralları üzerine eklenebilir. |

---

## BÖLÜM 4 — GEREKSİNİM ANALİZİ (4. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `30:48–35:15`), `[DRIVE]` (`drive-requirements.txt` v2.0, `drive-master.txt`)  
**Ayrıntılı İzlenebilirlik Matrisi:** [RC2_GEREKSINIM_KANIT_MATRISI.md](file://versions/first/docs/delivery/RC2_GEREKSINIM_KANIT_MATRISI.md)

### 4.1. İşlevsel Gereksinimler (`FR-01` .. `FR-14`)
- **Kimlik ve Hesap Yönetimi (`FR-01`, `FR-02`, `FR-03`):** Açık üyelik yoktur; hesapları Admin açar (`AdminService`). Kullanıcı adı veya e-posta ile giriş yapılır (`AuthService`). Yetkilendirme kullanıcı adından değil, veritabanı rolü ve kayıt sahipliğinden (`AccessPolicy`) denetlenir.
- **Okul ve Staj Eşleştirmesi (`FR-04`):** Admin işletme, akademik dönem, veli-öğrenci bağı, işletme-yetkili bağı ve öğrenci–öğretmen–işletme–dönem staj atamasını (`SchoolService`) yönetir. Bir öğrenciye aynı dönemde mükerrer staj atanamaz (`UNIQUE(student_id, term_id)`).
- **Günlük Devam Takibi (`FR-05`, `FR-06`, `FR-07`):** İşletme yetkilisi atanmış öğrencisi için staj dönemi içinde ve gelecekte olmayan tarihlerde günlük devam girer (`TrackingService::saveAttendance`). Aynı staj ve gün için ikinci kayıt engellenir (`UNIQUE(internship_id, date)`).
- **Haftalık Rapor ve Onay (`FR-08`):** Öğrenci pazartesi başlangıçlı haftalık faaliyet raporunu yazar ve gönderir; koordinatör öğretmen onaylar veya geri bildirimle düzeltme ister (`WeeklyWorkflow`).
- **Ziyaret, Değerlendirme ve İnceleme (`FR-09`, `FR-10`, `FR-11`):** Koordinatör öğretmen ziyaret notu (`teacher_visits`) ve okul değerlendirmesi; işletme yetkilisi öğrenci değerlendirmesi; öğrenci işletme değerlendirmesi (`evaluations`, 0–100 puan) kaydeder. Devamsızlık ve `<50` puan durumları inceleme sinyali üretir (`ScorePolicy::indicators`).
- **Raporlama, Veli Özeti ve Arşiv/Denetim (`FR-12`, `FR-13`, `FR-14`):** Admin ve öğretmen filtreli rapor ve CSV alır (`ReportService`, `Csv`). Veli yalnızca bağlı öğrencinin devam sayılarını görür. Kritik kayıtlar fiziksel silinmeden arşivlenir ve tüm mutasyonlar `audit_logs` tablosuna yazılır (`Audit`).

### 4.2. İşlevsel Olmayan ve Sistem Gereksinimleri (`NFR-01` .. `NFR-12`)
- **Yazılımsal Gereksinimler (`NFR-01`, `NFR-02`):** PHP 8.3 (`pdo_sqlite`), SQLite 3 (WAL modu, `PRAGMA foreign_keys = ON`, `busy_timeout = 5000`), HTML5 ve standartlaştırılmış CSS3 (`public/assets/app.css`). İstemci tarafında harici JS kütüphanesi veya CDN bağımlılığı yoktur.
- **Donanımsal ve Sunucu Gereksinimleri (`NFR-03`, `NFR-04`):** Okul ölçeğinde (100–500 öğrenci) 1 vCPU, 1 GB RAM ve 1 GB disk alanı yeterlidir; geliştirme ve demo ortamında yerel loopback (`127.0.0.1`) üzerinde çalışır.
- **Güvenlik ve Oturum Politikası (`NFR-05`..`NFR-08`):** Parolalar `password_hash(PASSWORD_DEFAULT)` ile saklanır; 10 ardışık hatalı girişte hesap **10 dakika (`600 sn`)** geçici kilitlenir; **15 dakika (`900 sn`)** hareketsizlikte yalnızca web oturumu kapanır; tüm POST formlarında CSRF jetonu ve tüm SQL sorgularında PDO parametrik sorgular zorunludur.

---

## BÖLÜM 5 — PROJE YÖNETİM SÜRECİ VE TARİHLİ HAFTALIK TAKVİM (5. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `31:00–35:00`, 19 Ekim `05:28–06:04`), `[DRIVE]` (`drive-report.txt` §18, §19.4, §22), `[EKİP]` (WhatsApp `Ana konu`, `Drive`, `Trello`, `Github repo`, `Sunucu`)

### 5.1. Doğrulanmış Proje Kronolojisi ve Haftalık Takvim

```mermaid
flowchart TD
    W1["1. Aşama (21–28 Eylül 2026)<br/>Fikir Seçimi ve Problem Tanımı<br/>• 38 fikir içinden STS seçimi (28 Eylül)<br/>• Paydaş ve ihtiyaç analizi"]
    W2["2. Aşama (1–19 Ekim 2026)<br/>Gereksinim Analizi ve Mimari Tasarım<br/>• 5 Ekim: Ana Proje Bağlamı ve ER v2.0<br/>• 12 Ekim: Oğuzhan Hoca 13 kriter dersi<br/>• 19 Ekim: Proje Raporu v1.7 ve ders değerlendirmesi"]
    W3["3. Aşama (21 Ekim – 1 Kasım 2026)<br/>Tasarım Belgeleri, Sözleşme ve Görev Dağılımı<br/>• 23 Ekim: Hoca Uyumlu Gereksinim v2 ve Birleşik Senaryo<br/>• 24–26 Ekim: Drive 'Dosya' A4 baskı belgeleri (Risk, Sözleşme, Use Case, Class)<br/>• 1 Kasım: Trello 2–8 Kasım görev dağılımı"]
    W4["4. Aşama (6–7 Kasım 2026)<br/>FirstVersion Kodlama, Test ve RC1/RC2 Doğrulaması<br/>• Modüler PHP 8.3 + SQLite uygulaması<br/>• 56 dosya lint, 27 domain testi, 12 HTTP kabul testi<br/>• Gerçek Chromium 4 ekran boyutu x 5 rol doğrulaması ve RC2 teslim paketi"]

    W1 --> W2 --> W3 --> W4
```

### 5.2. Dijital Çalışma Alanları (Basılı Dosyada Karekod Olarak Sunulan Bağlantılar — `[HOCA]` 19 Ekim `05:28`)
- **Google Drive Proje Klasörü:** `https://drive.google.com/drive/folders/1c1Vr4r_wj0Mc2Fm_NpJ0PZFzbqlzj3fj` (Alt klasör `Dosya`: `1xyIo4pU20it4eXMfT5J6zmVOOn7D7dO6`)
- **GitHub Kaynak Kod Deposu:** `curoc1/12a-yazilim-projesi-2026` (Yalnız kaynak kod ve belgeler; canlı veritabanı veya parola içermez)
- **Trello Görev Panosu:** `12A Yazılım Projesi 2026–2027` (`Proje_Baglantilari_ve_QR_Kodlar_A4.pdf`)

---

## BÖLÜM 6 — RİSK ANALİZİ VE PLAN A / PLAN B (6. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `32:00–35:00`), `[DRIVE]` (`drive-report.txt` §9, §15.1), [ARGON_RISK_REGISTER.md](file://versions/first/docs/ARGON_RISK_REGISTER.md)

Projede **iki farklı risk kavramı** birbirine karıştırılmadan ele alınmıştır: (1) Yazılım projesi ve sistem işletim riskleri, (2) Öğrencinin staj sürecindeki devamsızlık/performans inceleme göstergeleri.

### 6.1. Proje ve Sistem Risk Analizi Matrisi (Plan A / Plan B)

| Risk Kodu | Risk Tanımı | Olasılık | Etki | Plan A (Önleyici Mühendislik Tedbiri) | Plan B (Risk Gerçekleşirse Kurtarma Adımı) |
|---|---|---|---|---|---|
| **RSK-01** | **Veri Kaybı veya Veritabanı Bozulması** | Orta | Çok Yüksek | SQLite `WAL` modu, `PRAGMA foreign_keys=ON`, `BEGIN IMMEDIATE` atomik işlemler ve `VACUUM INTO` ile tutarlı yerel yedekleme ([Backup.php](file://versions/first/src/Infrastructure/Backup.php)). | `bin/console.php restore` ile son sağlam yedeği yeni bir `runtime/restored` dizinine açıp `PRAGMA integrity_check` doğrulamasıyla sistemi ayağa kaldırmak. |
| **RSK-02** | **Yetkisiz Erişim ve Veri Sızıntısı (IDOR / RBAC İhlali)** | Orta | Çok Yüksek | Menü gizlemenin ötesinde her HTTP isteğinde [AccessPolicy.php](file://versions/first/src/School/AccessPolicy.php) ile sunucu tarafı rol ve kayıt sahipliği kontrolü; veli için daraltılmış `guardianView` projeksiyonu. | `403` yanıtıyla işlemi reddetmek, aktif oturumu bozmamak ve denetim testleriyle (`tests/http_smoke.py`) tüm Kohort-1 / Kohort-2 sınırlarını doğrulamak. |
| **RSK-03** | **SQL Injection, XSS ve CSRF Saldırıları** | Orta | Çok Yüksek | PDO prepared statements ([Database.php](file://versions/first/src/Infrastructure/Database.php)), şablonlarda `$e()` kaçışlama ([Renderer.php](file://versions/first/src/Http/Renderer.php)), tüm POST isteklerinde CSRF kontrolü ([Session.php](file://versions/first/src/Http/Session.php)) ve `Content-Security-Policy: default-src 'none'`. | Hatalı/saldırı amaçlı girdileri `403`/`422` ile reddetmek; parola sıfırlama (`auth_version+1`) ile şüpheli oturumları derhal düşürmek. |
| **RSK-04** | **Mükerrer Kayıt ve Eşzamanlı Yazma Çakışması** | Orta | Yüksek | `UNIQUE(student_id, term_id)`, `UNIQUE(internship_id, date)`, `UNIQUE(internship_id, week_start)` kısıtları ve `version` tabanlı iyimser kilitleme (optimistic locking). | Çakışan ikinci yazma isteğini veri ezmeden `409 Conflict` (`"Kayıt değişmiş veya arşivlenmiş"`) mesajıyla durdurmak (`tests/race_worker.php` ile doğrulandı). |
| **RSK-05** | **Kapsam Kayması (Scope Creep) ve Görev Gecikmesi** | Yüksek | Yüksek | Çekirdek web modüllerini (5 rol, devam, haftalık rapor, değerlendirme, CSV, yedek) önce tamamlamak; QR/SMS/mobil istemciyi Faz 2'ye ayırmak (`ADR-05`). | İkincil bir özellik yetişmezse çekirdek iş akışını bozmadan özelliği kapsam dışı bırakıp sözleşmede Faz 2 olarak belgelemek. |
| **RSK-06** | **Gereksinim ve Diyagram Belgeleri Arası Uyumsuzluk** | Orta | Yüksek | Tüm diyagramları ve teslim dosyasını doğrudan çalışan SQL şemasından (`001_initial.sql`) ve kaynak koddan (`src/`) üretmek ([DIAGRAMS.md](file://versions/first/docs/delivery/DIAGRAMS.md)). | Öğretmen incelemesinde tespit edilen kural değişikliklerini [RC2_ACIK_KARARLAR.md](file://versions/first/docs/delivery/RC2_ACIK_KARARLAR.md) üzerinden tek servis noktasında güncellemek. |

---

## BÖLÜM 7 — YAZILIM SÖZLEŞMESİ TASLAĞI (7. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `33:00–35:15`, 19 Ekim `04:00–05:25`), `[DRIVE]` (`STS_Yazilim_Sozlesmesi_A4_2_Sayfa (1).pdf`, `drive-report.txt` §19.5)

> **Durum Notu:** Bu metin, öğretmenin proje dosyasında bulunmasını istediği **resmi yazılım sözleşmesi taslağıdır**. Henüz ıslak imza atılmış veya nihai öğretmen onayı tamamlanmış gibi gösterilmemiştir; açık karar kutuları Bölüm 14 ve [RC2_ACIK_KARARLAR.md](file://versions/first/docs/delivery/RC2_ACIK_KARARLAR.md) ile bağlantılıdır.

### 7.1. Sözleşme Maddeleri Özeti
1. **Taraflar:**
   - **Proje Danışmanı / Kabul Makamı:** Oğuzhan Hoca (Bilişim Teknolojileri Alanı)
   - **Geliştirici Ekip:** 12/A Sınıfı Staj Takip Sistemi Proje Grubu (Bölüm 1'deki ekip üyeleri)
2. **Sözleşmenin Konusu ve Teslim Kapsamı:**
   - 5 kullanıcı rolü (`admin`, `teacher`, `workplace`, `student`, `guardian`) için kimlik doğrulama, staj eşleştirme, günlük devam takibi, haftalık faaliyet raporu onay akışı, 3 yönlü değerlendirme, öğretmen ziyaret notları, inceleme göstergeleri, filtreli raporlama/CSV dışa aktarım, kontrollü arşivleme, silinemez denetim günlüğü ve yerel tutarlı yedekleme özelliklerini içeren web uygulaması ve 13 bölümlü mühendislik dosyası.
3. **Kapsam Dışı Bırakılanlar (Faz 2):**
   - Açık üyelik ekranı, ücretli SMS/WhatsApp API entegrasyonu, donanımsal QR/RFID okuyucu, resmi e-Okul/MEBBİS entegrasyonu ve bağımsız mobil/masaüstü istemciler ilk teslim kapsamı dışındadır.
4. **Kabul Ölçütleri:**
   - `docs/ACCEPTANCE.md` içinde tanımlanan `A01`–`A15` kabul senaryolarının (rol ayrımı, 10 hatalı girişte 10 dk kilit, 15 dk hareketsizlik zaman aşımı, mükerrer kayıt engeli, haftalık rapor düzeltme/onay döngüsü, CSV formül koruması ve yedekten geri yükleme) eksiksiz çalışması.
5. **Veri Gizliliği ve Güvenlik Taahhüdü:**
   - Geliştirme, test ve sunum süreçlerinde gerçek öğrenci/veli TC kimlik numarası veya gerçek parola kullanılmaz; parolalar yalnızca kriptografik özet (`password_hash`) olarak saklanır ve GitHub deposuna veritabanı dosyası yüklenmez.
6. **Toplantıda İşaretlenecek Teknik Karar Kutuları (`[BELİRSİZ]`):**
   - Veritabanı tercihi: `[X] SQLite (Mevcut RC2 Uygulaması)` / `[ ] MySQL-MariaDB (Adaptör Talebi)`
   - Haftalık rapor onayı: `[X] Doğrudan Koordinatör Öğretmen Onayı` / `[ ] İşletme Ön Onayı + Öğretmen Onayı`
   - Puan gösterimi: `[X] Ayrı Ham Puanlar (0–100)` / `[ ] Örnek Ağırlıklı Puan (%60 İşletme + %40 Okul)`
7. **İmza Alanları (Teslimde Doldurulacaktır):**
   - Proje Ekibi Temsilcileri: `_______________________` — Tarih: `... / ... / 2026`
   - Ders Öğretmeni (Onay / İnceleme): `_______________________` — Tarih: `... / ... / 2026`

---

## BÖLÜM 8 — USE CASE DİYAGRAMI VE ROL-YETKİ MATRİSİ (8. Kriter)

**Tam Diyagram Kaynağı:** [docs/delivery/DIAGRAMS.md](file://versions/first/docs/delivery/DIAGRAMS.md) (§1)  
**Kod Karşılığı:** [src/School/AccessPolicy.php](file://versions/first/src/School/AccessPolicy.php), [src/School/SchoolRepository.php](file://versions/first/src/School/SchoolRepository.php)

### 8.1. Sunucu Tarafında Zorunlu Kılınan Rol–Yetki Matrisi

| İşlem / Kullanım Durumu | Okul Yöneticisi (`admin`) | Koordinatör Öğretmen (`teacher`) | İşletme Yetkilisi (`workplace`) | Öğrenci (`student`) | Veli (`guardian`) |
|---|---|---|---|---|---|
| **Hesap, profil, işletme, dönem ve bağlantı yönetimi** | Tüm kayıtlar | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **Staj ataması oluşturma / güncelleme / arşivleme** | Tüm kayıtlar | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **Staj dosyası ve devam durumu görüntüleme** | Tüm stajlar | Atanmış öğrenciler | Bağlı işletme öğrencileri | Yalnız kendi stajı | Yalnız bağlı öğrencinin daraltılmış özeti |
| **Günlük devam kaydı ekleme / düzeltme / arşivleme** | Tüm aktif stajlar | Hayır (`403`) | Bağlı işletmedeki aktif stajlar | Hayır (`403`) | Hayır (`403`) |
| **Haftalık rapor taslağı yazma / düzenleme / gönderme** | Yalnız arşivleme | Hayır (`403`) | Hayır (`403`) | Yalnız kendi aktif stajı | Hayır (`403`) |
| **Haftalık raporu onaylama / düzeltme isteme** | Tüm aktif stajlar | Atanmış öğrenciler | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **İşletme ziyareti ve okul değerlendirmesi (`teacher`)** | Tüm aktif stajlar | Atanmış öğrenciler | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **Öğrencinin işletmeyi değerlendirmesi (`student`)** | Hayır (`403` — Kimliğe bürünemez) | Hayır (`403`) | Hayır (`403`) | Yalnız kendi aktif stajı | Hayır (`403`) |
| **İşletmenin öğrenciyi değerlendirmesi (`workplace`)** | Hayır (`403` — Kimliğe bürünemez) | Hayır (`403`) | Bağlı işletmedeki aktif stajlar | Hayır (`403`) | Hayır (`403`) |
| **İnsan incelemesi (`risk_reviews`) ve Filtreli Rapor / CSV** | Tüm stajlar | Atanmış öğrenciler | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **Bildirimleri okuma ve okundu işaretleme** | Kendi bildirimleri | Kendi bildirimleri | Kendi bildirimleri | Kendi bildirimleri | Kendi bildirimleri (güncel bağ kontrolüyle) |
| **Denetim günlüğü (`/admin/audit`) görüntüleme** | Tüm kayıtlar | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |

---

## BÖLÜM 9 — UML CLASS DİYAGRAMI VE KATMANLI MİMARİ (9. Kriter)

**Tam Diyagram Kaynağı:** [docs/delivery/DIAGRAMS.md](file://versions/first/docs/delivery/DIAGRAMS.md) (§2)  
**Kod Karşılığı:** `src/` altındaki 7 alt alan (`Domain`, `Shared`, `Infrastructure`, `Identity`, `School`, `Tracking`, `Reporting`, `Http`) ve **24 PHP sınıfı**.

### 9.1. Katman Sorumlulukları (`Single Responsibility` & `Clean Architecture`)
1. **`STS\Domain` ([Problem.php](file://versions/first/src/Domain/Problem.php), [Validate.php](file://versions/first/src/Domain/Validate.php), [WeeklyWorkflow.php](file://versions/first/src/Domain/WeeklyWorkflow.php), [ScorePolicy.php](file://versions/first/src/Domain/ScorePolicy.php)):** HTTP, oturum veya veritabanı bağımlılığı olmayan saf iş kuralları, girdi doğrulama, haftalık rapor durum makinesi ve puan/inceleme hesaplamaları.
2. **`STS\Identity` ([AuthService.php](file://versions/first/src/Identity/AuthService.php), [AdminService.php](file://versions/first/src/Identity/AdminService.php), [UserRepository.php](file://versions/first/src/Identity/UserRepository.php)):** Kimlik doğrulama, 10/600s kilit sayacı, parola özeti/sıfırlama ve kullanıcı/profil yaşam döngüsü.
3. **`STS\School` ([AccessPolicy.php](file://versions/first/src/School/AccessPolicy.php), [SchoolService.php](file://versions/first/src/School/SchoolService.php), [SchoolRepository.php](file://versions/first/src/School/SchoolRepository.php)):** Merkezi erişim politikası, işletmeler, dönemler, veli/yetkili bağlantıları ve staj atamaları.
4. **`STS\Tracking` ([TrackingService.php](file://versions/first/src/Tracking/TrackingService.php), [TrackingRepository.php](file://versions/first/src/Tracking/TrackingRepository.php)):** Günlük devam, haftalık raporlar, öğretmen ziyaretleri, 3 yönlü değerlendirmeler ve insan inceleme kayıtları.
5. **`STS\Reporting` ([ReportService.php](file://versions/first/src/Reporting/ReportService.php), [ReportRepository.php](file://versions/first/src/Reporting/ReportRepository.php), [Csv.php](file://versions/first/src/Reporting/Csv.php)):** Rol kapsamlı filtreleme, metrik toplama ve formül enjeksiyon korumalı CSV üretimi.
6. **`STS\Infrastructure` ([Config.php](file://versions/first/src/Infrastructure/Config.php), [Database.php](file://versions/first/src/Infrastructure/Database.php), [Audit.php](file://versions/first/src/Infrastructure/Audit.php), [Notifications.php](file://versions/first/src/Infrastructure/Notifications.php), [Backup.php](file://versions/first/src/Infrastructure/Backup.php)):** Tip güvenli yapılandırma, PDO SQLite bağlantısı ve `BEGIN IMMEDIATE` transaction yönetimi, izinli alan listeli denetim izi, bildirimler ve tutarlı yedekleme.
7. **`STS\Http` ([Kernel.php](file://versions/first/src/Http/Kernel.php), [Session.php](file://versions/first/src/Http/Session.php), [Renderer.php](file://versions/first/src/Http/Renderer.php), [AuthController.php](file://versions/first/src/Http/AuthController.php), [AdminController.php](file://versions/first/src/Http/AdminController.php), [TrackingController.php](file://versions/first/src/Http/TrackingController.php)):** Güvenlik başlıkları, CSRF/oturum doğrulaması, yönlendirme ve şablon sunumu.

---

## BÖLÜM 10 — ER DİYAGRAMI VE VERİTABANI TASARIMI (10. Kriter)

**Tam Diyagram Kaynağı:** [docs/delivery/DIAGRAMS.md](file://versions/first/docs/delivery/DIAGRAMS.md) (§3)  
**Gerçek Şema Dosyaları:** [migrations/001_initial.sql](file://versions/first/migrations/001_initial.sql), [migrations/002_audit_immutable.sql](file://versions/first/migrations/002_audit_immutable.sql)

### 10.1. Veritabanı Tablo Envanteri (15 Uygulama Tablosu + `schema_migrations`)

| # | Tablo Adı | Birincil Anahtar (PK) | Yabancı Anahtarlar (FK) & Benzersizlik (UNIQUE / CHECK) | İşlevi |
|---|---|---|---|---|
| 1 | `roles` | `code` (`TEXT`) | `'admin','teacher','workplace','student','guardian'` | Sabit rol kodları sözlüğü |
| 2 | `users` | `id` | `role -> roles(code)`, `UNIQUE(username COLLATE NOCASE)`, `UNIQUE(email COLLATE NOCASE)`, `CHECK(active IN (0,1))` | Giriş hesapları, kilit sayacı ve oturum sürümü (`auth_version`) |
| 3 | `students` | `id` | `UNIQUE(user_id) -> users(id)`, `UNIQUE(student_no)`, Trigger: `student_role` | Öğrenci profili (ad soyad, okul no, sınıf, alan, telefon) |
| 4 | `teachers` | `id` | `UNIQUE(user_id) -> users(id)`, Trigger: `teacher_role` | Koordinatör öğretmen profili |
| 5 | `guardians` | `id` | `UNIQUE(user_id) -> users(id)`, Trigger: `guardian_role` | Veli profili |
| 6 | `officials` | `id` | `UNIQUE(user_id) -> users(id)`, Trigger: `official_role` | İşletme yetkilisi profili |
| 7 | `workplaces` | `id` | — | Staj yapılan işletme bilgileri ve arşiv durumu |
| 8 | `terms` | `id` | `UNIQUE(name)`, `CHECK(start_date <= end_date)` | Akademik staj dönemleri |
| 9 | `guardian_students` | `(guardian_id, student_id)` | `guardian_id -> guardians(id)`, `student_id -> students(id)` | Veli–öğrenci çoka-çok yetkilendirme bağı |
| 10 | `workplace_users` | `(workplace_id, user_id)` | `workplace_id -> workplaces(id)`, `user_id -> users(id)`, Trigger: `linked_official_role` | İşletme–yetkili kullanıcı çoka-çok yetkilendirme bağı |
| 11 | `internships` | `id` | `student_id`, `teacher_id`, `workplace_id`, `term_id`; `UNIQUE(student_id, term_id)`, `CHECK(start_date <= end_date)` | Merkez staj eşleştirme kaydı |
| 12 | `attendance` | `id` | `internship_id -> internships(id)`, `recorded_by -> users(id)`, `UNIQUE(internship_id, date)`, `CHECK(status IN ('present','absent','excused','late'))` | Günlük devam/devamsızlık kayıtları |
| 13 | `weekly_reports` | `id` | `internship_id -> internships(id)`, `reviewed_by -> users(id)`, `UNIQUE(internship_id, week_start)`, `CHECK(state IN ('draft','submitted','correction_requested','approved'))` | Haftalık faaliyet raporları ve öğretmen geri bildirimi |
| 14 | `teacher_visits` | `id` | `internship_id -> internships(id)`, `teacher_user_id -> users(id)` | Koordinatör öğretmen işletme ziyaret ve gözlem kayıtları |
| 15 | `evaluations` | `id` | `internship_id -> internships(id)`, `author_id -> users(id)`, `UNIQUE(internship_id, kind)`, `CHECK(kind IN ('student','workplace','teacher'))`, `CHECK(score >= 0 AND score <= 100)` | 3 yönlü staj değerlendirme puan ve açıklamaları |
| 16 | `risk_reviews` | `id` | `internship_id -> internships(id)`, `reviewer_id -> users(id)` | Koordinatör öğretmen insan inceleme kayıtları |
| 17 | `notifications` | `id` | `user_id -> users(id)`, `internship_id -> internships(id)` | Uygulama içi bildirimler ve okunma zamanı (`read_at`) |
| 18 | `audit_logs` | `id` | `actor_id -> users(id)`, Trigger: `audit_no_update`, `audit_no_delete` | Silinemez ve değiştirilemez denetim günlüğü (`append-only`) |

---

## BÖLÜM 11 — STANDART ARAYÜZ TASARIMI VE ERİŞİLEBİLİRLİK (11. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `51:16–52:28`), `[DRIVE]` (`drive-report.txt` §14), [ARGON_BROWSER_ACCEPTANCE.md](file://versions/first/docs/ARGON_BROWSER_ACCEPTANCE.md)

### 11.1. Arayüz Tasarım Standardı ([public/assets/app.css](file://versions/first/public/assets/app.css))
- **Renk Paleti ve Kontrast:** Ana üst bar koyu lacivert (`#102b4d`), birincil işlem butonları standart mavi (`#164f87`, hover `#103e6c`), ikincil butonlar beyaz zemin üzerine çerçeveli (`#164f87` metin, `#b1c6dc` kenarlık), başarı bildirimleri yeşil (`#e4f5ed` / `#0f5132`), hata bildirimleri kırmızı (`#fef3f2` / `#7a271a`), klavye odak halkası yüksek kontrastlı kehribar (`3px solid #d99222`).
- **Buton ve Form Standartlığı:** Tüm birincil gönderim butonları (`button, .button`) aynı iç boşluk (`.65rem 1rem`), aynı köşe yuvarlatma (`7px`) ve aynı yazı tipini kullanır; tüm girdi alanları (`input, select, textarea`) `<label>` bileşenleriyle doğrudan ilişkilendirilmiştir.
- **Duyarlılık (Responsive) ve Sıfır Yatay Taşma:** `375×812` (Mobil), `768×1024` (Tablet), `1280×800` (Dizüstü) ve `1920×1080` (Masaüstü) boyutlarında 5 rolün tamamında test edilmiş ve `0 px` yatay taşma (`scrollWidth == clientWidth`) doğrulanmıştır.

---

## BÖLÜM 12 — KODLAMA (OOP / CLEAN CODE / `try-catch`) VE BEYAZ/KARA KUTU TESTLERİ (12. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `42:00–44:20`, `65:32–67:30`; 19 Ekim `10:47–13:39`), [argon-rc2-verification.md](file://versions/first/evidence/verification/argon-rc2-verification.md)

### 12.1. Teknoloji Seçimi Gerekçesi ve Clean Code Uygulaması
- **Neden Modüler PHP 8.3 + PDO + SQLite?**
  1. Oğuzhan Hoca dil ve teknoloji seçimini ekibe bırakmış (`12 Ekim 48:49`), ancak nesne yönelimli mimari (`Class`), `try-catch` hata yönetimi, parametrik SQL ve devredilebilir temiz kod istemiştir.
  2. Harici bir framework veya ağır bağımlılık kullanmadan PSR-4 uyumlu 24 küçük sınıfla kurulan yapı, her lise öğrencisi ve öğretmen tarafından kolayca okunabilir; en uzun servis sınıfı (`TrackingService.php`) yalnızca 137 satırdır.
- **`try-catch` ve Hata İzolasyonu:**
  - HTTP katmanında ([Kernel.php](file://versions/first/src/Http/Kernel.php#L33-L86)) iş kuralı hataları (`Problem`) yakalanarak ilgili HTTP koduyla (`401`, `403`, `404`, `409`, `422`, `423`) Türkçe hata şablonuna yönlendirilir; beklenmeyen istisnalar (`Throwable`) rastgele korelasyon koduyla (`bin2hex(random_bytes(8))`) loglanır ve kullanıcıya hiçbir SQL/stack trace sızdırılmaz.
  - Veritabanı katmanında ([Database.php](file://versions/first/src/Infrastructure/Database.php#L36-L49)) her mutasyon `BEGIN IMMEDIATE` içinde çalışır ve herhangi bir `Throwable` durumunda `ROLLBACK` yapılarak kısmi veri, yanıltıcı denetim izi veya yetim bildirim kalması engellenir.

### 12.2. Beyaz Kutu (White-Box) ve Kara Kutu (Black-Box) Test Sonuçları
1. **Sözdizimi ve Yapısal Denetim (`tests/lint.php` & `tests/rc2_static_and_sqlite_verify.py`):** 56 PHP dosyasının tamamı sözdizimi ve katman kurallarından geçmiştir.
2. **Beyaz / Gri Kutu Servis ve Veritabanı Testleri (`tests/run.php` — 27 Test):**
   - `tests/integration.php` (10 test): 5 rol kimlik doğrulama, atomik benzersizlik, 10 hata / 600 sn kilit, 900 sn oturum zaman aşımı, Kohort-1/Kohort-2 IDOR engeli, veli daraltılmış görünümü, arşivleme ve transaction rollback.
   - `tests/tracking.php` (7 test): `WeeklyWorkflow` durum makinesi, `ScorePolicy` normalizasyonu, yoklama iyimser kilitleme (`version`), haftalık rapor düzeltme/onay döngüsü, ziyaret ve değerlendirme sahipliği, CSV formül kaçışlama (`=1+1`, `\t@SUM`).
   - `tests/maintenance.php` (9 test) + `Application` bootstrap (1 test): CSV sütun hizalaması, canlı yedekleme ve izole geri yükleme, iki paralel PHP sürecinde (`race_worker.php`) yoklama tekilliği, `audit_logs` değişmezlik trigger'ları, `Audit::ALLOWED` izin listesi, bildirim hatasında tam geri alma (`rollback`) ve Türkçe bildirim/inceleme mesajı tutarlılığı.
3. **Kara Kutu HTTP ve Gerçek Tarayıcı Testleri (`tests/http_smoke.py` — 12 Senaryo & Playwright — 76 Görünüm):**
   - Gerçek loopback HTTP üzerinden CSRF reddi, `' OR 1=1 --` SQL Injection reddi, `<script>` XSS kaçışlama, `/bootstrap.php` ve `.sqlite` doğrudan erişim engeli, parola sıfırlamada aktif oturum düşürme ve 4 ekran boyutunda sıfır yatay taşma doğrulanmıştır.

---

## BÖLÜM 13 — BAKIM, YEDEKLEME, GERİ YÜKLEME VE DESTEK PLANI (13. Kriter)

**Kaynak Dayanağı:** `[HOCA]` (12 Ekim `51:20–56:35`), `[DRIVE]` (`drive-report.txt` §15.1, §15.3), [RC2_UYGULAMA_VE_DEMO_KILAVUZU.md](file://versions/first/docs/delivery/RC2_UYGULAMA_VE_DEMO_KILAVUZU.md)

1. **Tutarlı Canlı Yedekleme (`VACUUM INTO`):**
   - SQLite veritabanı çalışırken dosya kopyalamak yerine `Backup::create()` ([Backup.php](file://versions/first/src/Infrastructure/Backup.php)) `VACUUM INTO` komutunu çalıştırır, yedek dosyasını `0600` izinle oluşturur ve yedek üzerinde otomatik olarak `PRAGMA integrity_check` ve `PRAGMA foreign_key_check` doğrulaması yapar.
2. **İzole Geri Yükleme ve Üzerine Yazma Koruması:**
   - `Backup::restore()` mevcut bir veritabanı dosyasının üzerine **asla** yazmaz; yedeği önce doğrular, ardından izole hedef dizine geri yükler ve tekrar bütünlük kontrolünden geçirir.
3. **Sürüm ve Göç (Migration) Yönetimi:**
   - Yeni şema değişiklikleri `migrations/` altına sıralı `.sql` dosyası olarak eklenir; `Database::migrate()` yalnızca uygulanmamış dosyaları `schema_migrations` tablosunu kontrol ederek atomik biçimde uygular.

---

## BÖLÜM 14 — PROJE SINIRLARI, GELECEK SÜRÜM (FAZ 2) VE AÇIK ÖĞRETMEN KARARLARI

- **Bu Teslimin Gerçek Durumu:** Staj Takip Sistemi **RC2 — Öğretmen ve Ekip İnceleme Adayı** seviyesindedir. Tüm çekirdek işlevler, güvenlik kontrolleri ve belgeler çalışan kodla hizalanmıştır; ancak **gerçek öğretmen ve okul kullanıcı kabul testi (UAT) tamamlanmadan "üretime hazır" ilan edilmemiştir**.
- **Öğretmen Onayı Bekleyen 7 Açık Karar:** Ayrıntılı karşılaştırma ve toplantı soruları [docs/delivery/RC2_ACIK_KARARLAR.md](file://versions/first/docs/delivery/RC2_ACIK_KARARLAR.md) belgesindedir.
