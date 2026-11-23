# STAJ TAKİP SİSTEMİ (12/A BİLİŞİM TEKNOLOJİLERİ, 2026–2027) — KAPSAMLI UML 2.5 USE CASE DİYAGRAMI VE AYRINTILI KULLANIM DURUMU DOKÜMANI (v3.0)

- **Proje:** Staj Takip Sistemi (STS) — SBİST MTAL 12/A Bilişim Teknolojileri Alanı (2026–2027)
- **Belge Sürümü:** `v3.0` (09.11.2026 Oğuzhan Hoca Ders/Tahta Geri Bildirimleri ve Gerçek RC2 Kod Tabanı Uzlaştırması)
- **Tarih:** 2026-11-18
- **Çalışma Alanı:** `versions/first`
- **İlişkili Teslim Dosyaları:**
  - PlantUML Kaynağı: [STS_USE_CASE_DIYAGRAMI.puml](file://versions/first/docs/delivery/STS_USE_CASE_DIYAGRAMI.puml)
  - Mermaid Kaynağı: [STS_USE_CASE_DIYAGRAMI.mmd](file://versions/first/docs/delivery/STS_USE_CASE_DIYAGRAMI.mmd)
  - Vektörel A4 Yatay Diyagram (SVG): [STS_USE_CASE_A4_YATAY_V3.svg](file://versions/first/docs/delivery/STS_USE_CASE_A4_YATAY_V3.svg)

---

## 1. Kaynak Doğrulama, Kanıt Etiketleri ve 9 Kasım Görsel/Not Analizi

### 1.1. Kanıt Türü Etiket Sistemi
Bu dokümanda yer alan her kural, kullanım durumu ve açık karar aşağıdaki kaynak hiyerarşisiyle etiketlenmiştir:
- **`[HOCA]`:** Oğuzhan Hoca'nın 12 Ekim, 19 Ekim ve **9 Kasım 2026** ders anlatımları, sınıf tahtası çizimleri ve doğrudan geri bildirimleri.
- **`[KOD]`:** `versions/first` altındaki çalışan gerçek kaynak kod (`src/*`, `templates/*`, `migrations/001_initial.sql`, `migrations/002_audit_immutable.sql`).
- **`[DRIVE]`:** Ortak Google Drive proje klasöründeki (`1c1Vr4r_wj0Mc2Fm_NpJ0PZFzbqlzj3fj`) resmî analiz, rapor (`v1.7`), gereksinim (`v2`) ve eski diyagram PDF dosyaları.
- **`[KİTAP]`:** Drive `Kitaplar` klasöründeki MEB *Yazılım Projesi 11-12* ve *Web Programcılığı 11-12* ders kitaplarındaki UML Use Case kuralları.
- **`[EKİP]`:** WhatsApp proje topluluğu ve Trello görev kararları.
- **`[ÖNERİ]`:** Veri bütünlüğü, güvenlik ve kullanılabilirlik için sunulan mühendislik çözümü.
- **`[BELİRSİZ]`:** Öğretmen notlarında birbiriyle çelişen veya henüz resmî öğretmen kararı alınmamış konular (sessizce kapatılmamış, Bölüm 6'da net onay sorusu olarak ayrılmıştır).

### 1.2. Doğrudan İncelenen Görsel ve Metin Kaynakları (Dürüst Erişim Kaydı)
Bu çalışma sırasında aşağıdaki kaynakların tamamına Google Drive v3 API ve yerel çalışma alanı üzerinden **gerçekten erişilmiş ve görsel/metinsel olarak incelenmiştir**:

| # | Kaynak / Dosya Adı | Erişim Durumu | İnceleme Özeti |
|---|---|---|---|
| 1 | `STS_Tahta_Referans_01_Genel.jpg` (`1-I2nZTQhbFBSnbeixyOueTKL4OkWfgkx`) | **DOĞRULANDI (Açıldı & İncelendi)** | Sınıf beyaz tahtasının tamamı: Üstte soldan sağa `1. ekran`, `2. ekran`, `3. ekran` ve sağda numaralı rol/varlık sırası (`1 Sınıf`, `2 Öğretmen`, `3 İşletme`, `4 Veli`); altta `4. ekran` ve `5. ekran` (`09.11.2026` tarihli). |
| 2 | `STS_Tahta_Referans_02_Birinci_Ikinci_Ekran.jpg` (`1RG2y-tEA_Cw1DZuMGoDA-2f1cayw_q8F`) | **DOĞRULANDI (Açıldı & İncelendi)** | **1. Ekran:** Okul başlığı (`SBİST MTAL` kartı) -> ok ile **2. Ekran:** Okuldaki mesleki alanların (`Bilişim Teknolojileri` vb. alan kartları) ızgara görünümü ("Tümden gelim" başlangıcı). |
| 3 | `STS_Tahta_Referans_03_Ust_Sag_Roller.jpg` (`1QiWaKRpJMOkVh6W6xS_2vrp01OOCd4Lb`) | **DOĞRULANDI (Açıldı & İncelendi)** | **3. Ekran:** Seçilen alanın içinde üç sütunlu yapı (`Sınıflar` [altında ATP/AMP satırları], `İşletmeler`, `Öğretmenler`) ve sağ kenarda hiyerarşik sıra: `① Sınıf`, `2 Öğretmen`, `3 İşletme`, `④ Veli`. |
| 4 | `STS_Tahta_Referans_06_Dorduncu_Ekran.jpg` (`1nuHGmp-qu9sRSFfFHH5SRIDdfZaNXTgq`) | **DOĞRULANDI (Açıldı & İncelendi)** | **4. Ekran:** Seçilen sınıfın (ör. `12/A`) öğrenci izleme tablosu. Üstte 3 özet sayaç kutusu (ör. `19 Öğr`, `17 İşletmede`, `2 Boşta`); altta tablo sütunları: `Öğrenci` (`Cüneyt Ulu`), `Numara` (`392`), `İşletme` (`Salih Bilişim`), `Koord.` (Koordinatör), `Velisi`, `Telefon` (`506...` — başında `0` yok!) ve satır sonunda `[Düz]` `[Sil]` butonları. |
| 5 | `STS_Tahta_Referans_04_Besinci_Ekran_Detay.jpg` (`1N5219I7ue9JBIU0s4jPDTAjhGpxkF7an`) | **DOĞRULANDI (Açıldı & İncelendi)** | **5. Ekran (Yakın Çekim):** Öğrenci profili (`Cüneyt Ulu`, sınıf/yıl bilgisi), üst sekme kutuları, orta kısımda aktif `İşletme: Salih...` bilgisi ve alt kısımda altı çizili **`History (Geçmiş)`** bölümü. |
| 6 | `STS_Tahta_Referans_05_Besinci_Ekran_Baglanti.jpg` (`1pVNZOrrp2ahjIBFst4EbIcisbBY1nUGx`) | **DOĞRULANDI (Açıldı & İncelendi)** | `4. Ekran` satır sonundaki `[Düz]` butonundan çıkan okun doğrudan `5. Ekran` öğrenci detay ve `History (Geçmiş)` (`01.10 - ...`, `09.11.2026 - ...`) kartına bağlandığını gösterir. |
| 7 | Drive `Dosya/STS_Use_Case_A4_Yatay (1).pdf` (`16bEInt6FNmmpaLS3uEdVtf0nxKlWhqhH`) | **DOĞRULANDI (Açıldı & İncelendi)** | Eski A4 yatay Use Case görseli: ters yönlü `<<include>>` okları, Veli -> `Öğrenciyi Değerlendir` yetki hatası, İşletme Yetkilisinde yoklama/değerlendirme çizgisi eksikliği ve lejantta bozuk yazımlar (`<<ecisnd>>`, `<<Asscladd>>`) tespit edildi. |
| 8 | `FirstVersion` Gerçek Kod ve Şema (`src/*`, `templates/admin.php`, `migrations/*`) | **DOĞRULANDI (Tamamı Okundu)** | `Kernel.php`, `AdminService.php`, `UserRepository.php`, `SchoolService.php`, `SchoolRepository.php`, `AccessPolicy.php`, `TrackingService.php`, `ReportService.php`, `Validate.php` ve `templates/admin.php` satır satır incelendi. |

### 1.3. 9 Kasım 2026 Öğretmen Notları ile Mevcut Sistem (`[KOD]`) Karşılaştırma Özeti

| Saat | 9 Kasım Öğretmen / Ders Notu (`[HOCA]`) | Mevcut RC2 Uygulamasındaki Durum (`[KOD]`) | Use Case v3.0 ve Tasarım Karşılığı |
|---|---|---|---|
| `15:48` | *"Alan ve sınıf seçilebilmeli, yazım hataları ve yönetici oluşturacak"* | [templates/admin.php](file://versions/first/templates/admin.php#L16-L17) içinde `Sınıf` ve `Alan / bölüm` serbest metin (`<input>`) kutusudur; yönetici tarafından tanımlanan seçilebilir tablo yoktur. | **`UC-04`** (Okul & Alan Yönetimi) ve **`UC-05`** (ATP/AMP Program & Sınıf Yönetimi) eklendi; **`UC-08`** öğrenci kaydında Alan ve Sınıf `<select>` seçimini zorunlu olarak içerir (`«include»`). |
| `15:48` | *"Görsel hatalar var"* / `15:51` *"Karmaşık"* | `/admin` sayfasında tek bir genel "Yeni hesap oluştur" formu tüm roller için aynı alanları (`Öğrenci numarası`, `Sınıf`, `Alan`) aynı anda gösterir. | Bölüm 5'te rol bazlı ayrıştırılmış formlar ve Oğuzhan Hoca'nın 5 ekranlı **Tümden Gelim** akışı (`UC-14`) tanımlandı; eski PDF'teki yazım ve ok hataları temizlendi. |
| `15:48` & `16:02` | *"İlk parola 12 karakterden az olmalı"* + *"Öğrencinin şifresi şifre oluşturucu olmalı (password generate)"* | [Validate.php](file://versions/first/src/Domain/Validate.php#L34-L40) `strlen($password) < 12` kontrolü yapar; arayüzde otomatik parola üretici (`Password Generator`) yoktur, yöneticinin elle 12 karakter yazması gerekir. | **`UC-07A`** (Güvenli İlk Parola Üretici) eklendi. Minimum uzunluğun `12` karakter olarak korunup tek tıkla üretilmesi ile `<12` karaktere (ör. `8` karakter) indirilmesi arasındaki gerilim **`OK-02`** açık kararı olarak ayrıldı. |
| `15:49` & `15:51` | *"Birden fazla veli sahip olabilir"* ve *"Birden fazla çocuk olabilir"* | [001_initial.sql](file://versions/first/migrations/001_initial.sql#L17) içindeki `guardian_students(guardian_id, student_id)` tablosu veritabanı düzeyinde **N:M** ilişkiyi zaten destekler. | **`UC-09`** ve **`UC-15`** içinde hem bir öğrencinin birden fazla velisi (anne/baba/vasi) hem de bir velinin birden fazla çocuğu (kardeşler) açıkça modellendi. |
| `15:50` & `15:51` | *"Veli girince kimin velisi olmalı, ad soyad fazla gerek yok"* / *"Öğrenci seçimde öğrencinin bilgileri gelmesi gerek"* | Veli oluştururken öğrenci seçimi yok; sonradan `#links` kartında ayrı eşleştirme yapılıyor ve öğrenci açılır listesinde yalnız `Ad · No` yazıyor (Sınıf/Alan görünmüyor). | **`UC-09`** içinde gereksiz alanlar (kullanıcı adı/öğrenci no/sınıf) veli formundan çıkarıldı; öğrenci seçildiğinde `Öğrenci No · Sınıf (ATP/AMP) · Alan · Mevcut Veli` önizleme kartı otomatik gösterilir. |
| `15:57` vs `15:59` | **Ders İçinde Netleşen Karar:** İlk başta ayrı kayıt konuşulurken (`15:57`), `15:59`'da Oğuzhan Hoca *"Binlerce çocuk var, neden öğrenciyi ayrı veliyi ayrı kaydedip sonra aşağıdan bağlıyorum? Veliye neden okul numarası giriyorum? Öğrenciyi kaydederken veliyi de ekleyeyim, yeni çocuk girerken telefon yazınca veli adı otomatik gelsin!"* diyerek **Tek Adımda Birleşik Kayıt** kuralını koymuştur. | Mevcut kodda öğrenci ve veli ayrı oluşturulup sayfa altındaki `#links` kutusundan ikinci kez eşleştiriliyor (her öğrenci için 3 ayrı işlem!). | **Ana Kural (`UC-08` `«include»` `UC-09A`):** Öğrenci ekleme formunun içinde Veli Cep Telefonu (`5XXXXXXXXX`) girilir; kayıtlıysa veli adı DB'den otomatik gelir ve bağlanır, değilse sadece Veli Ad Soyad girilip tek tıkla Öğrenci + Veli + Bağlantı birlikte oluşturulur. İkinci veli (anne/baba) gerekirse `UC-09` (`«extend»`) ile eklenir. |
| `15:59`–`16:04` | *"1. Anahtar ID tekrarlanamaz, velinin telefon numarası, veli her zaman bir kişi"* / *"Velinin şifresi, başında 0 olmasın"* / *"Telefon numarası girilince otomatik gelecek databaseden eğer birden fazla çocuğu varsa"* / *"Bir numara bir veli"* | `guardians.phone` alanında `UNIQUE` kısıtı yok ve numara biçimi (`05xx` / `+905xx` / `5xx`) normalize edilmiyor; mevcut telefonu yazınca otomatik veli getirme yok. | **`UC-09A`** eklendi: Veli cep telefonu başında `0` olmadan 10 haneli (`5XXXXXXXXX`) normalize edilir ve tekil (`UNIQUE`) kabul edilir; ikinci kardeşte aynı numara girildiğinde mevcut veli kaydı veritabanından otomatik gelir, mükerrer veli açılmaz. |
| `16:01`–`16:02` | *"Öğrenci ekle: mail adresi ok, mail&tel"* / *"Her velide mail yok"* | `users.email` sütunu `NOT NULL UNIQUE` ([001_initial.sql](file://versions/first/migrations/001_initial.sql#L5)); e-postası olmayan veli kaydedilemiyor! | **`UC-08`**'de öğrenci e-postası zorunlu/standart, **`UC-09`**'da veli e-postası **isteğe bağlı (`NULL` izinli)** olarak tanımlandı; velinin birincil tekil kimliği `5XXXXXXXXX` cep telefonudur (**`OK-03`**). |
| `16:00`–`16:07` | *"Okul çıkacak ismi SBİST, 9 alan gelecek, Bilişim Teknolojileri alanı, sınıflar (ATP/AMP), öğrenciler, öğretmenler, işletmeler — Tümden gelim"* | Tüm stajlar ve hesaplar düz listede gösteriliyor; okul -> alan -> sınıf -> öğrenci -> `History` kırılımı yok. | Tahtadaki 5 ekranlı **Tümden Gelim** mimarisi **`UC-04`**, **`UC-05`** ve **`UC-14`** ile uçtan uca modellendi ve Bölüm 5.1'de tel kafes (wireframe) olarak çizildi. |

---

## 2. Doğrulanmış UML 2.5 Use Case Diyagramları (`(a)`)

> [!IMPORTANT]
> **MEB Ders Kitabı (`[KİTAP]`) ve UML 2.5 Ok Yönü Kuralı:**
> - **`«include»` (Zorunlu İçerme):** Kesikli ok **Temel Kullanım Durumundan -> İçerilen Alt Kullanım Durumuna** doğru çizilir (`Temel UC -.->|<<include>>| Alt UC`). Örn: *Öğrenci Hesabı Kaydet (`UC-08`)* işlemi çalıştığında *Alan/Sınıf Seçimi (`UC-05`)* ve *Güvenli İlk Parola Üretimi (`UC-07A`)* zorunlu olarak işletilir. Eski Drive PDF'inde yapıldığı gibi `Sisteme Giriş Yap --<<include>>--> Kullanıcı Hesaplarını Yönet` çizmek UML hatasıdır (giriş yapan herkesin kullanıcı yönettiği anlamına gelir) ve tamamen kaldırılmıştır.
> - **`«extend»` (Koşullu Genişletme):** Kesikli ok **İsteğe Bağlı / Koşullu Kullanım Durumundan -> Temel Kullanım Durumuna** doğru çizilir (`Genişleten UC -.->|<<extend>>| Temel UC`). Örn: *Formül Korumalı CSV İndir (`UC-24A`)* yalnızca kullanıcı raporda "CSV İndir" aksiyonunu seçtiğinde *Filtreli Staj Raporu Görüntüle (`UC-24`)* kullanım durumunu genişletir.

### 2.1. Ana Sistem UML Use Case Diyagramı (Tüm Roller ve 6 Paket)

Düzenlenebilir kaynak dosyaları:
- PlantUML: [STS_USE_CASE_DIYAGRAMI.puml](file://versions/first/docs/delivery/STS_USE_CASE_DIYAGRAMI.puml)
- Mermaid: [STS_USE_CASE_DIYAGRAMI.mmd](file://versions/first/docs/delivery/STS_USE_CASE_DIYAGRAMI.mmd)
- A4 Yatay Baskı/Sunum SVG: [STS_USE_CASE_A4_YATAY_V3.svg](file://versions/first/docs/delivery/STS_USE_CASE_A4_YATAY_V3.svg)

```mermaid
flowchart LR
    subgraph ActorsLeft["Okul Yönetimi ve Denetim Aktörleri"]
        ADM["👤 Okul Yöneticisi<br/>(admin)"]
        TCH["👤 Koordinatör Öğretmen<br/>(teacher)"]
    end

    subgraph SystemBoundary["Staj Takip Sistemi (STS — SBİST MTAL 2026–2027 Sistem Sınırı)"]
        direction TB

        subgraph P1["P1. Kimlik Doğrulama, Oturum ve Bildirimler"]
            UC01(["UC-01: Sisteme Giriş Yap<br/>(10 Hata=600sn Kilit, 900sn Oturum) [KOD]"])
            UC02(["UC-02: Güvenli Çıkış Yap [KOD]"])
            UC03(["UC-03: Kendi Bildirimlerini Görüntüle<br/>ve Okundu İşaretle [KOD]"])
        end

        subgraph P2["P2. Okul, Alan/Bölüm, Program (ATP/AMP) ve Sınıf Hiyerarşisi (Tümden Gelim)"]
            UC04(["UC-04: Okul ve Mesleki Alan/Bölüm Yönet<br/>(SBİST MTAL → 9 Alan / Bilişim vb.) [HOCA]"])
            UC05(["UC-05: Program (ATP/AMP) ve Sınıf Yönet<br/>(12/A ATP, 12/B AMP Seçim Listeleri) [HOCA]"])
            UC06(["UC-06: Akademik Staj Dönemi<br/>Oluştur ve Arşivle [KOD]"])
        end

        subgraph P3["P3. Rol Bazlı Hesap, Öğrenci–Veli ve İşletme Kayıt / Eşleştirme"]
            UC07(["UC-07: Parola Sıfırla ve Hesap Parolası Yönet [KOD]"])
            UC07A(["UC-07A: Güvenli İlk Parola Üret<br/>(Password Generator) [HOCA]"])
            UC08(["UC-08: Öğrenci Hesabı ve Profili Yönet<br/>(Alan/Sınıf Selectbox, No, E-posta, Tel) [HOCA+KOD]"])
            UC08B(["UC-08B: Öğrenci Kaydında Veli Bilgisi Gir<br/>(Alternatif Kural — Karar OK-01) [BELİRSİZ]"])
            UC09(["UC-09: Veli Hesabı Kaydet ve Öğrenci(ler)e Bağla<br/>(N:M Çoklu Veli & Çoklu Çocuk, Opsiyonel E-posta) [HOCA+KOD]"])
            UC09A(["UC-09A: Tekil Telefon (5XXXXXXXXX) ile<br/>Mevcut Veliyi Otomatik Getir [HOCA]"])
            UC10(["UC-10: Koordinatör Öğretmen Hesabı<br/>ve Alan Ataması Yönet [HOCA+KOD]"])
            UC11(["UC-11: İşletme ve İşletme Yetkilisi<br/>Kaydet / Yetkilendir (N:M) [KOD]"])
            UC12(["UC-12: Hesap Durumu Yönet (Aktif/Pasif/Arşiv)<br/>ve Giriş Kilidini Kaldır [KOD]"])
        end

        subgraph P4["P4. Staj Eşleştirmesi, Sınıf Özeti ve Öğrenci Geçmişi (History)"]
            UC13(["UC-13: Öğrenci–İşletme–Öğretmen–Dönem<br/>Staj Ataması Oluştur / Güncelle [KOD]"])
            UC14(["UC-14: Tümden Gelim Sınıf Tablosu ve<br/>Öğrenci Staj Geçmişini (History) İncele [HOCA+KOD]"])
            UC15(["UC-15: Bağlı Öğrenci(ler)in Staj Yeri ve<br/>Devam Sayısı Özetini Gör (Salt Okunur) [KOD+HOCA]"])
        end

        subgraph P5["P5. Günlük Yoklama, Haftalık Rapor, Ziyaret ve Değerlendirme"]
            UC16(["UC-16: Günlük Devam / Yoklama Kaydı<br/>Gir, Düzelt ve Arşivle [KOD]"])
            UC17(["UC-17: Haftalık Faaliyet Raporu Taslağı Yaz,<br/>Düzenle ve İncelemeye Gönder [KOD]"])
            UC18(["UC-18: Haftalık Raporu İncele:<br/>Onayla veya Düzeltme İste [KOD]"])
            UC19(["UC-19: İşletme Ziyareti ve<br/>Gözlem Notu Kaydet [KOD]"])
            UC20(["UC-20: Öğrenciyi Değerlendir<br/>(İşletme Puanı: 0–100, Kimliğe Bürünme Yok) [KOD]"])
            UC21(["UC-21: Staj İşletmesini Değerlendir<br/>(Öğrenci Puanı: 0–100, Kimliğe Bürünme Yok) [KOD]"])
            UC22(["UC-22: Okul Değerlendirmesi Kaydet<br/>(Koordinatör Puanı: 0–100) [KOD]"])
        end

        subgraph P6["P6. İnceleme Göstergeleri, Raporlama, CSV ve Denetim Günlüğü"]
            UC23(["UC-23: Devamsızlık/Puan Göstergelerini Gör<br/>ve İnsan İncelemesi (Risk Review) Kaydet [KOD]"])
            UC24(["UC-24: Çok Boyutlu Filtreli Staj Raporu Görüntüle [KOD]"])
            UC24A(["UC-24A: Formül Korumalı CSV İndir [KOD]"])
            UC25(["UC-25: Silinemez Denetim Günlüğünü<br/>(Append-Only Audit Log) İncele [KOD]"])
        end

        subgraph PSYS["Ortak Alt İşlevler (Included Security & Audit)"]
            SYS01(["SYS-01: Kayıt Sahipliği, Rol ve<br/>İyimser Kilit Doğrula [KOD]"])
            SYS02(["SYS-02: Silinemez Denetim Kaydı<br/>(Audit Log) Yaz [KOD]"])
            SYS03(["SYS-03: Uygulama İçi Bildirim Üret [KOD]"])
        end
    end

    subgraph ActorsRight["Saha, Öğrenci ve Veli Aktörleri"]
        WKP["👤 İşletme Yetkilisi<br/>(workplace)"]
        STD["👤 Öğrenci<br/>(student)"]
        GRD["👤 Veli<br/>(guardian)"]
    end

    ADM --- UC01 & UC02 & UC03
    ADM --- UC04 & UC05 & UC06
    ADM --- UC07 & UC08 & UC09 & UC10 & UC11 & UC12
    ADM --- UC13 & UC14
    ADM --- UC16 & UC18 & UC19 & UC22
    ADM --- UC23 & UC24 & UC25

    TCH --- UC01 & UC02 & UC03
    TCH --- UC14
    TCH --- UC18 & UC19 & UC22
    TCH --- UC23 & UC24

    UC01 & UC02 & UC03 --- WKP
    UC16 & UC20 --- WKP

    UC01 & UC02 & UC03 --- STD
    UC17 & UC21 --- STD

    UC01 & UC02 & UC03 --- GRD
    UC15 --- GRD

    UC05 -. "<<include>>" .-> UC04
    UC08 -. "<<include>>" .-> UC05
    UC08 -. "<<include>>" .-> UC07A
    UC09 -. "<<include>>" .-> UC09A
    UC09 -. "<<include>>" .-> UC07A

    UC13 -. "<<include>>" .-> SYS01 & SYS02 & SYS03
    UC16 -. "<<include>>" .-> SYS01 & SYS02 & SYS03
    UC17 -. "<<include>>" .-> SYS01 & SYS02
    UC18 -. "<<include>>" .-> SYS01 & SYS02 & SYS03
    UC20 -. "<<include>>" .-> SYS01
    UC21 -. "<<include>>" .-> SYS01
    UC22 -. "<<include>>" .-> SYS01

    UC08B -. "<<extend>> [Karar OK-01]" .-> UC08
    UC24A -. "<<extend>> [CSV İndir]" .-> UC24

    classDef mevcut fill:#EEF6FF,stroke:#1D4ED8,color:#0F172A,stroke-width:1.5px;
    classDef hoca fill:#FEF3C7,stroke:#B45309,color:#0F172A,stroke-width:1.8px;
    classDef belirsiz fill:#FCE7F3,stroke:#BE185D,color:#0F172A,stroke-dasharray: 4 2;
    classDef sys fill:#F3F4F6,stroke:#4B5563,color:#1F2937;
    classDef actorBox fill:#0F172A,stroke:#0F172A,color:#FFFFFF,font-weight:bold;

    class UC01,UC02,UC03,UC06,UC07,UC11,UC12,UC13,UC15,UC16,UC17,UC18,UC19,UC20,UC21,UC22,UC23,UC24,UC24A,UC25 mevcut;
    class UC04,UC05,UC07A,UC08,UC09,UC09A,UC10,UC14 hoca;
    class UC08B belirsiz;
    class SYS01,SYS02,SYS03 sys;
    class ADM,TCH,WKP,STD,GRD actorBox;
```

### 2.2. Odak Alt Diyagramı: 9 Kasım Öğretmen Eleştirilerine Konu Olan "Tümden Gelim Okul Yapısı ve Veli–Öğrenci Kayıt/Eşleştirme" Use Case Görünümü

```mermaid
flowchart LR
    ADM["👤 Okul Yöneticisi<br/>(admin)"]
    GRD["👤 Veli<br/>(guardian)"]

    subgraph OnboardingBoundary["9 Kasım Odak Bölgesi: Okul Hiyerarşisi ve Öğrenci–Veli Kayıt / Eşleştirme"]
        UC04(["UC-04: Okul & Alan Tanımla<br/>(SBİST MTAL → Bilişim Teknolojileri vb. 9 Alan)"])
        UC05(["UC-05: Program (ATP / AMP) & Sınıf Tanımla<br/>(12/A ATP, 12/B AMP)"])
        UC07A(["UC-07A: Güvenli Parola Oluşturucu<br/>(Password Generator)"])
        UC08(["UC-08: Öğrenci Kaydet<br/>(Ad Soyad, No, Alan/Sınıf Selectbox, E-posta, Tel)"])
        UC08B(["UC-08B: Kayıt Sırasında Veli Gir / Bağla<br/>[Karar OK-01: B Seçeneği]"])
        UC09(["UC-09: Veli Kaydet & Öğrenci(ler) Seçerek Eşleştir<br/>(Ad Soyad, 5XXXXXXXXX Tel, Opsiyonel Mail, N:M)"])
        UC09A(["UC-09A: 5XXXXXXXXX Tekil Telefon Sorgula<br/>(Kayıtlıysa Veliyi ve Kardeşleri Otomatik Getir)"])
        UC09C(["UC-09C: Öğrenci Seçiminde Sınıf/Alan/No<br/>Bilgilerini Otomatik Önizle"])
        UC15(["UC-15: Veli Girişinde Bağlı Çocuk(lar)ın<br/>Staj Yeri ve Devam Sayılarını Gör"])
    end

    ADM --- UC04 & UC05 & UC08 & UC09
    GRD --- UC15

    UC05 -. "<<include>>" .-> UC04
    UC08 -. "<<include>>" .-> UC05
    UC08 -. "<<include>>" .-> UC07A
    UC09 -. "<<include>>" .-> UC09A
    UC09 -. "<<include>>" .-> UC09C
    UC09 -. "<<include>>" .-> UC07A
    UC08B -. "<<extend>> [OK-01]" .-> UC08
    UC08B -. "<<include>>" .-> UC09A
```

---

## 3. Beş Rol İçin Kapsamlı Yetki ve Erişim Matrisi (`(c)`)

Aşağıdaki matris, `FirstVersion` içindeki [AccessPolicy.php](file://versions/first/src/School/AccessPolicy.php), [SchoolRepository.php](file://versions/first/src/School/SchoolRepository.php#L16-L26) ve [TrackingService.php](file://versions/first/src/Tracking/TrackingService.php) kuralları ile 9 Kasım öğretmen kararlarını tek tabloda birleştirir:

| UC Kodu | İşlev / Kullanım Durumu | Durum Etiketi | Okul Yöneticisi (`admin`) | Koordinatör Öğretmen (`teacher`) | İşletme Yetkilisi (`workplace`) | Öğrenci (`student`) | Veli (`guardian`) |
|---|---|---|---|---|---|---|---|
| **UC-01** | Sisteme Giriş Yap (`POST /login`) | `[KOD]` | **Evet** | **Evet** | **Evet** | **Evet** | **Evet** *(E-posta / Kullanıcı adı; hedef: `5XXXXXXXXX` Tel)* |
| **UC-02** | Güvenli Çıkış Yap (`POST /logout`) | `[KOD]` | **Evet** | **Evet** | **Evet** | **Evet** | **Evet** |
| **UC-03** | Uygulama İçi Bildirimleri Gör / Okundu İşaretle | `[KOD]` | **Yalnız Kendi** | **Yalnız Kendi** | **Yalnız Kendi** | **Yalnız Kendi** | **Yalnız Kendi** *(Devam/devamsızlık)* |
| **UC-04** | Okul ve Mesleki Alan/Bölüm Tanımla / Güncelle | `[HOCA]` | **Tam Yetki** | Salt Okunur *(Gezinme)* | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-05** | Program (`ATP`/`AMP`) ve Sınıf Tanımla / Güncelle | `[HOCA]` | **Tam Yetki** | Salt Okunur *(Atanan sınıf)* | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-06** | Akademik Staj Dönemi Oluştur / Arşivle | `[KOD]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-07 / 07A** | Parola Üret (`Generator`) ve Hesap Parolası Sıfırla | `[KOD+HOCA]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-08 / 08B** | Öğrenci Hesabı ve Profili Oluştur / Güncelle | `[KOD+HOCA]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-09 / 09A** | Veli Kaydet (`5XXXXXXXXX` Tekil Tel) ve Öğrenciye Bağla (`N:M`) | `[KOD+HOCA]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-10** | Koordinatör Öğretmen Hesabı ve Alan Ataması Yönet | `[KOD+HOCA]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-11** | İşletme ve İşletme Yetkilisi Kaydet / Eşleştir (`N:M`) | `[KOD]` | **Tam Yetki** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-12** | Hesap Durumu (`Aktif`/`Pasif`/`Arşiv`) ve Kilit Açma | `[KOD]` | **Tam Yetki** *(Kendi hesabını kapatamaz `409`)* | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-13** | Staj Eşleştirmesi Oluştur / Güncelle / Arşivle | `[KOD]` | **Tam Yetki** *(Geçmiş varsa temel alanlar değişmez `409`)* | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-14** | Sınıf Tablosu ve Öğrenci Staj Geçmişini (`History`) İncele | `[KOD+HOCA]` | **Tüm Okul / Tüm Alanlar** | **Atandığı Öğrenciler / Sınıflar** | **Yalnız Kendi İşletmesindeki Stajyerler** | **Yalnız Kendi Stajı ve Geçmişi** | Hayır *(Bkz. `UC-15`)* |
| **UC-15** | Bağlı Öğrenci(ler)in Staj Yeri ve Devam Sayısı Özeti | `[KOD+HOCA]` | *(UC-14 ile tam detay görür)* | *(UC-14 ile tam detay görür)* | Hayır | Hayır | **Yalnız Bağlı Çocuk(lar)ı — Salt Okunur Özet** |
| **UC-16** | Günlük Devam / Yoklama Gir, Düzelt, Arşivle | `[KOD]` | **Tüm Aktif Stajlar** | Salt Okunur *(Giremez `403`)* | **Yalnız Bağlı İşletmedeki Aktif Stajyer** | Salt Okunur *(Giremez `403`)* | **Yalnız Toplam Sayıları Görür** *(Giremez `403`)* |
| **UC-17** | Haftalık Rapor Taslağı Yaz, Düzenle, İncelemeye Gönder | `[KOD]` | **Yalnız İdari Arşivleme** *(Öğrenci adına yazamaz)* | Salt Okunur *(Yazamaz `403`)* | Salt Okunur *(Yazamaz `403`)* | **Yalnız Kendi Stajı** (`draft`/`correction_requested`) | **Göremez / Yazamaz** |
| **UC-18** | Haftalık Raporu Onayla veya Geri Bildirimle Düzeltme İste | `[KOD]` | **Tüm Sunulan (`submitted`) Raporlar** | **Yalnız Atandığı Öğrencinin Raporları** | Hayır (`403`) *(Bkz. Karar `OD-01`)* | Hayır (`403`) | **Göremez / Onaylayamaz** |
| **UC-19** | İşletme Ziyareti ve Gözlem Notu Kaydet | `[KOD]` | **Tüm Aktif Stajlar** | **Yalnız Atandığı Öğrenciler** | **Göremez / Giremez** | **Göremez / Giremez** | **Göremez / Giremez** |
| **UC-20** | Öğrenciyi Değerlendir (`workplace` Puanı `0–100`) | `[KOD]` | **Giremez (`403` — Kimliğe Bürünme Koruması)** *(Okuyabilir)* | **Giremez (`403`)** *(Okuyabilir)* | **Yalnız Bağlı İşletmedeki Stajyer** | **Göremez / Giremez** | **Göremez / Giremez** |
| **UC-21** | İşletmeyi Değerlendir (`student` Puanı `0–100`) | `[KOD]` | **Giremez (`403` — Kimliğe Bürünme Koruması)** *(Okuyabilir)* | **Giremez (`403`)** *(Okuyabilir)* | **Göremez / Giremez** | **Yalnız Kendi Stajı** | **Göremez / Giremez** |
| **UC-22** | Okul Değerlendirmesi Kaydet (`teacher` Puanı `0–100`) | `[KOD]` | **Tüm Aktif Stajlar** | **Yalnız Atandığı Öğrenciler** | **Göremez / Giremez** | **Göremez / Giremez** | **Göremez / Giremez** |
| **UC-23** | Devamsızlık/Puan Göstergesi Gör ve İnsan İncelemesi Kaydet | `[KOD]` | **Tüm Aktif Stajlar** | **Yalnız Atandığı Öğrenciler** | **Göremez / Giremez** | Yalnız gösterge mesajı *(İnceleme notlarını göremez)* | **Göremez / Giremez** |
| **UC-24 / 24A** | Çok Boyutlu Filtreli Rapor ve Formül Korumalı CSV İndir | `[KOD]` | **Tüm Okul Kapsamı** | **Yalnız Atandığı Öğrenciler Kapsamı** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |
| **UC-25** | Silinemez Denetim Günlüğünü (`Audit Log`) İncele | `[KOD]` | **Tam Yetki (Salt Okunur — Silinemez)** | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) | Hayır (`403`) |

---

## 4. Ayrıntılı Use Case Senaryo Kartları (`(b)` — `UC-01` .. `UC-25`)

### Paket 1 — Kimlik Doğrulama, Oturum Güvenliği ve Bildirimler

#### `UC-01`: Sisteme Giriş Yap ve Güvenli Oturum Aç
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([AuthController.php](file://versions/first/src/Http/AuthController.php), [AuthService.php](file://versions/first/src/Identity/AuthService.php), [Session.php](file://versions/first/src/Http/Session.php)) + `[HOCA: Veli telefonla giriş iyileştirmesi — OK-03]`
- **Amaç:** Beş paydaş rolündeki kullanıcıların kimliğini doğrulayarak rol kapsamlı güvenli HTTP oturumu başlatmak ve kaba kuvvet saldırılarını engellemek.
- **Birincil Aktör:** Tüm Roller (`admin`, `teacher`, `workplace`, `student`, `guardian`). **İkincil Aktör:** Yok.
- **Tetikleyici:** Kullanıcının `/login` sayfasında kimlik bilgisi ve parolasını girerek "Giriş yap" formunu (`POST /login`) göndermesi.
- **Önkoşullar:** Kullanıcının sistemde yönetici tarafından oluşturulmuş `active = 1` ve `archived_at IS NULL` durumunda bir hesabı bulunmalıdır; geçerli CSRF jetonu mevcuttur.
- **Başarılı Ana Akış:**
  1. Kullanıcı `/login` ekranını açar; sistem oturum çerezi ve gizli `_csrf` alanı üretir.
  2. Kullanıcı kimlik bilgisini (kullanıcı adı, e-posta veya `[HOCA]` revizyonunda veli için başında `0` olmadan `5XXXXXXXXX` cep telefonu) ve parolasını gönderir.
  3. Sistem `_csrf` jetonunu `hash_equals` ile doğrular ve IP bazlı hız sınırını kontrol eder.
  4. `AuthService::login()` kimlik bilgisini küçük harfe/standart biçime normalize ederek hesabı bulur, kilit süresinin (`locked_until`) dolduğunu ve parolanın `password_verify()` ile eşleştiğini doğrular.
  5. Sistem `failed_attempts = 0`, `locked_until = NULL`, `first_login_at` ve `last_login_at` alanlarını günceller; `session_regenerate_id(true)` ile oturum sabitlemesini (session fixation) önler ve kullanıcıyı `303 See Other` ile `/` paneline yönlendirir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Geçersiz Kimlik veya Pasif/Arşivli Hesap — `401`):** Hesap yoksa, `active=0` ise veya `archived_at` doluysa sistem zamanlama saldırısını önlemek için sahte hash üzerinde `password_verify()` çalıştırır ve *"Giriş bilgileri geçersiz veya hesap kullanıma kapalı."* mesajını döner.
  - **`E2` (10 Ardışık Hatalı Parola ve Geçici Kilit — `423`):** Parola yanlışsa `failed_attempts` artırılır; `10.` hatada `locked_until = now + 600` (10 dakika) yazılır, `audit_logs` tablosuna `login_locked` işlenir ve `423` kilit mesajı gösterilir.
  - **`E3` (900 Saniye Hareketsizlik Zaman Aşımı):** Oturum açıldıktan sonra `900` saniye (15 dakika) işlem yapılmazsa `Session` oturumu düşürür ve kullanıcıyı `/login` sayfasına yönlendirir.
  - **`E4` (CSRF Hatası — `403`):** `_csrf` eksik veya uyuşmuyorsa işlem reddedilir.
- **Son Koşullar:** Yeni oturum kimliği üretilmiş, `users.last_login_at` güncellenmiş, `HttpOnly` + `SameSite` çerezi atanmıştır.
- **Yetki ve Güvenlik Denetimleri:** Kullanıcı adından asla rol çıkarımı yapılmaz (`ADR-03`); rol her istekte `users.role` ve `auth_version` üzerinden doğrulanır.
- **Kabul ve Test Ölçütleri:**
  - `AC-01.1`: Doğru kimlik bilgisiyle `303 -> /` yönlendirmesi ve yeni `sts_session` üretilmesi.
  - `AC-01.2`: 10 hatalı denemede `423` kilidinin devreye girmesi ve 600 saniye (veya admin kilit açma) sonrası açılması.
  - `AC-01.3`: Parola sıfırlandığında (`auth_version + 1`) açık oturumun anında geçersiz kalması.

#### `UC-02`: Güvenli Çıkış Yap
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([Kernel.php](file://versions/first/src/Http/Kernel.php#L58), [AuthController.php](file://versions/first/src/Http/AuthController.php))
- **Amaç:** Aktif kullanıcı oturumunu sunucu ve tarayıcı tarafında güvenli biçimde sonlandırmak.
- **Birincil Aktör:** Oturum açmış tüm roller. **İkincil Aktör:** Yok.
- **Tetikleyici:** Üst menüdeki "Çıkış yap" butonuna tıklanması (`POST /logout`).
- **Önkoşullar:** Aktif oturum ve geçerli `_csrf` jetonu bulunmalıdır (`GET /logout` kabul edilmez).
- **Başarılı Ana Akış:**
  1. Sistem `POST` isteğini ve `_csrf` jetonunu doğrular.
  2. Sunucu oturum verisini temizler, oturum çerezini geçersizleştirir ve `303 /login` yönlendirmesi yapar.
- **Alternatif ve Hata Akışları:**
  - **`E1` (`GET` İsteği veya Geçersiz CSRF — `403`/`404`):** Çıkış CSRF korumalı `POST` dışında tetiklenirse reddedilir.
- **Son Koşullar:** Tarayıcı geri tuşuna basıldığında `Cache-Control: no-store` nedeniyle korumalı sayfalar önbellekten gösterilmez ve `/login` ekranına yönlendirilir.
- **Yetki ve Güvenlik Denetimleri:** CSRF doğrulaması ve `Cache-Control: no-store`.
- **Kabul ve Test Ölçütleri:** `AC-02.1`: Çıkış sonrası `GET /` isteğinin `303 /login` döndürmesi.

#### `UC-03`: Uygulama İçi Bildirimleri Görüntüle ve Okundu İşaretle
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([Notifications.php](file://versions/first/src/Infrastructure/Notifications.php), [Kernel.php](file://versions/first/src/Http/Kernel.php#L80-L92))
- **Amaç:** Kullanıcının kendi rol ve sahiplik kapsamındaki staj olaylarını (atama, Türkçe devam durumu, haftalık rapor geçişi, değerlendirme) takip etmesi.
- **Birincil Aktör:** Oturum açmış tüm roller (`admin`, `teacher`, `workplace`, `student`, `guardian`). **İkincil Aktör:** Yok.
- **Tetikleyici:** Üst menüdeki `Bildirimler (N)` bağlantısına tıklanması (`GET /notifications`) veya "Okundu işaretle" formunun gönderilmesi (`POST /notifications/read`).
- **Önkoşullar:** Aktif oturum mevcuttur.
- **Başarılı Ana Akış:**
  1. Sistem `notifications` tablosundan `user_id = actor.id` olan ve halen `SchoolRepository::owns()` sahiplik kuralını sağlayan bildirimleri listeler.
  2. Kullanıcı bir bildirimi "Okundu" olarak işaretlediğinde (`POST /notifications/read`), sistem `read_at` zaman damgasını yazar ve okunmamış rozet sayısını düşürür.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Sahipliği Sona Ermiş Staj Bildirimi):** Veli-öğrenci veya işletme-yetkili bağı kaldırılmışsa eski staj bildirimleri sızdırılmaz (gösterilmez).
  - **`E1` (Başkasının Bildirim ID'si — `403`/`404`):** Başka kullanıcıya ait bildirim kimliği gönderilirse işlem reddedilir.
- **Son Koşullar:** `notifications.read_at` güncellenir.
- **Yetki ve Güvenlik Denetimleri:** Çift katmanlı kontrol (`user_id = actor.id` + güncel `owns()` sahiplik doğrulaması); bildirim metinleri Türkçe etiketlidir (`Geldi`, `Gelmedi`, `İzinli`, `Geç geldi`, `Onaylandı` vb.).
- **Kabul ve Test Ölçütleri:** `AC-03.1`: Velinin yalnızca bağlı çocuğunun devam bildirimini görmesi; değerlendirme/rapor içeriği sızmaması.

---

### Paket 2 — Okul, Alan/Bölüm, Program (ATP/AMP) ve Sınıf Hiyerarşisi ("Tümden Gelim" — `[HOCA]` 9 Kasım)

#### `UC-04`: Okul ve Mesleki Alan/Bölüm Tanımla ve Yönet
- **Durum ve Kaynak:** `[HOCA: 09.11.2026 Yeni/Revize Gereksinim]` (`[9/11 16:00]`, `[9/11 16:06]` ve Tahta `1. ekran` -> `2. ekran`) + `[KOD: Mevcut şemada serbest metin students.department var, katalog tablosuna dönüştürülecek]`
- **Amaç:** Okul kimliğini (ör. *SBİST MTAL*) ve okul bünyesindeki mesleki alanları/bölümleri (ör. *Bilişim Teknolojileri Alanı* ve diğer alanlar) yönetici tarafından merkezi olarak tanımlamak; yazım hatalarını önlemek ve "Tümden Gelim" gezinmenin üst katmanını kurmak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`). **İkincil Aktör:** Koordinatör Öğretmen (`teacher` — gezinme amacıyla salt okunur).
- **Tetikleyici:** Yöneticinin yönetim ekranında "Okul ve Alanlar" bölümünden yeni alan oluşturması veya mevcut alanı düzenlemesi/arşivlemesi.
- **Önkoşullar:** Yönetici oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Yönetici okul bilgisini (ör. *SBİST Mesleki ve Teknik Anadolu Lisesi*) görüntüler (`1. ekran`) ve okul kartına tıklayarak tanımlı mesleki alan kartları ekranına (`2. ekran`) geçer.
  2. Yönetici "Yeni Alan Ekle" formunda Alan Adını (ör. `Bilişim Teknolojileri Alanı`) ve isteğe bağlı kısa kodu (`BILISIM`) girerek kaydeder.
  3. Sistem alan adını normalize eder, aynı okul altında mükerrer alan adı olmadığını doğrular, kaydı oluşturur ve `audit_logs` tablosuna yazar.
  4. Alan kartı `2. ekran` ızgarasında sınıf, öğrenci, öğretmen ve işletme sayaçlarıyla birlikte listelenir.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Alan Arşivleme):** Fiziksel silme (`DELETE`) yapılmaz; alan arşivlendiğinde geçmiş staj kayıtları korunur ancak yeni sınıf/öğrenci atamalarında açılır listede pasif görünür.
  - **`E1` (Mükerrer Alan Adı — `409`):** Aynı isimde alan zaten tanımlıysa *"Bu mesleki alan zaten kayıtlı."* hatası döner.
- **Son Koşullar:** Tanımlanan alan `UC-05` (Sınıf tanımlama), `UC-08` (Öğrenci kaydı) ve `UC-10` (Öğretmen ataması) seçim kutularında (`<select>`) kullanılabilir hale gelir.
- **Yetki ve Güvenlik Denetimleri:** Yazma işlemleri yalnız `admin` rolüne açıktır (`AccessPolicy::requireRole(['admin'])`) + CSRF + Audit Log.
- **Kabul ve Test Ölçütleri:** `AC-04.1`: Serbest metinle "bilisim", "Bilişim Tek.", "BİLİŞİM" gibi farklı yazımların oluşmasının `<select>` ile tamamen engellenmesi.

#### `UC-05`: Program Türü (`ATP` / `AMP`) ve Sınıf Tanımla / Yönet
- **Durum ve Kaynak:** `[HOCA: 09.11.2026 Yeni/Revize Gereksinim]` (`[9/11 15:48]`, `[9/11 15:51] Sınıflar diye bir alan yok`, `[9/11 16:00] sınıf ayrımları ATP AMP vesaire kategoriler`, Tahta `3. ekran`)
- **Amaç:** Seçilen mesleki alanın altında program türünü (**`ATP`** — Anadolu Teknik Programı, **`AMP`** — Anadolu Meslek Programı, gerekiyorsa **`MESEM`**) ve şubeyi (ör. `12/A`, `12/B`) yapılandırılmış olarak tanımlamak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`). **İkincil Aktör:** Koordinatör Öğretmen (`teacher` — salt okunur sınıf listesi).
- **İçerdiği Alt İşlev (`«include»`):** `UC-04` (Mesleki Alan Seçimi).
- **Tetikleyici:** Yöneticinin `3. ekran` (Alan detay görünümü) içinde "Yeni Sınıf Oluştur" formunu göndermesi.
- **Önkoşullar:** En az bir aktif Mesleki Alan (`UC-04`) tanımlanmış olmalıdır.
- **Başarılı Ana Akış:**
  1. Yönetici açılır listeden Mesleki Alanı (ör. *Bilişim Teknolojileri Alanı*), Program Türünü (`ATP` veya `AMP`), Sınıf Seviyesini (`12`) ve Şube Kodunu (`A`) — varsa Dal adını (ör. *Yazılım Geliştirme*) — seçer.
  2. Sistem sınıf etiketini standart biçimde oluşturur (ör. `12/A ATP — Bilişim Teknolojileri`), tekilliği (`UNIQUE(department_id, program_type, grade_level, section)`) kontrol eder ve kaydeder.
  3. `audit_logs` kaydı yazılır; sınıf `3. ekran` altındaki `Sınıflar` sütununda toplam öğrenci ve staj eşleşme durumuyla birlikte görünür.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Sınıf Güncelleme / Arşivleme):** Öğrencisi bulunan sınıf silinemez; yalnızca arşivlenebilir veya adı/dalı güncellenebilir.
  - **`E1` (Geçersiz Program Kategorisi — `422`):** Tanımlı program listesi (`ATP`, `AMP` vb.) dışındaki değerler reddedilir.
  - **`E2` (Mükerrer Sınıf — `409`):** Aynı alan ve program altında aynı şube tekrar açılamaz.
- **Son Koşullar:** Sınıf kaydı `UC-08` öğrenci ekleme/düzenleme ekranındaki Alan -> Sınıf kademeli `<select>` kutusuna bağlanır.
- **Yetki ve Güvenlik Denetimleri:** Yalnız `admin` yazabilir; tüm değişiklikler `audit_logs` içinde izlenir.
- **Kabul ve Test Ölçütleri:** `AC-05.1`: `ATP` ve `AMP` sınıflarının ayrı kategoriler olarak seçilebilmesi ve rapor/sınıf tablolarında filtrelenebilmesi.

#### `UC-06`: Akademik Staj Dönemi Oluştur ve Arşivle
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([SchoolService.php](file://versions/first/src/School/SchoolService.php#L25-L32), `POST /admin/terms/create`, `/admin/archive`)
- **Amaç:** Staj takviminin başlangıç ve bitiş sınırlarını belirleyen akademik dönemleri (ör. `2026–2027 Eğitim Öğretim Yılı`) tanımlamak ve dönem kapandığında salt okunur olarak arşivlemek.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **Tetikleyici:** Dönem oluşturma veya arşivleme formunun gönderilmesi.
- **Önkoşullar:** Yönetici oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Yönetici dönem adını (`name`), başlangıç (`start_date`) ve bitiş (`end_date`) tarihlerini girer.
  2. `SchoolService::createTerm()` `start_date <= end_date` koşulunu ve dönem adı tekilliğini doğrular, `terms` tablosuna yazar ve `term_created` denetim kaydı üretir.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Dönem Arşivleme / Geri Yükleme):** Yönetici dönemi arşivlediğinde (`archived_at` dolu), o döneme bağlı hiçbir staj kaydına yeni yoklama, rapor veya puan eklenemez (`AccessPolicy::internship(..., write: true)` -> `409`), ancak tüm geçmiş okunabilir kalır.
  - **`E1` (Başlangıç > Bitiş — `422`):** *"Dönem başlangıcı bitişten sonra olamaz."* hatası döner.
- **Son Koşullar:** `terms` ve `audit_logs` güncellenir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, SQLite `CHECK(start_date <= end_date)` ve `UNIQUE(name)`.
- **Kabul ve Test Ölçütleri:** `AC-06.1`: Arşivlenen dönemdeki staja yazma denemesinin `409` ile engellenmesi.

---

### Paket 3 — Rol Bazlı Hesap, Parola Üretici, Tekil Telefonlu Veli ve Öğrenci Eşleştirme

#### `UC-07` & `UC-07A`: Hesap Parolası Sıfırla ve Güvenli İlk Parola Üret (`Password Generator`)
- **Durum ve Kaynak:** `UC-07` `[KOD: Çalışıyor]` ([AdminService::resetPassword()](file://versions/first/src/Identity/AdminService.php#L50-L57)) + `UC-07A` `[HOCA: 09.11.2026 Yeni Gereksinim]` (`[9/11 15:48]`, `[9/11 16:02] password generate`) + `[BELİRSİZ: OK-02 Parola Uzunluğu]`
- **Amaç:** Öğrenci, veli, öğretmen ve işletme yetkilisi hesapları oluşturulurken veya parolası unutulduğunda yöneticinin elle karmaşık parola uydurma yükünü ortadan kaldırmak; tek tıkla kriptografik olarak rastgele ilk parola üretmek ve mevcut oturumları güvenli şekilde düşürmek.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **Tetikleyici:** Yeni hesap kaydında (`UC-08`..`UC-11`) otomatik parola üretiminin tetiklenmesi veya mevcut hesapta `POST /admin/users/reset` çağrılması.
- **Önkoşullar:** Yönetici oturumu açıktır; sıfırlamada hedef kullanıcı sistemde mevcuttur.
- **Başarılı Ana Akış:**
  1. Hesap oluşturma veya parola yenileme formunda sistem kriptografik üreteçle (`random_bytes` / CSPRNG) okunabilir ve güvenli bir ilk parola üretir (`UC-07A`) ve yöneticiye kopyalanabilir kutuda bir kez gösterir.
  2. Yönetici onayladığında arka uç parola politikasını (`Validate::password()`) doğrular ve `password_hash(..., PASSWORD_DEFAULT)` ile özetler (düz metin parola veritabanına veya loglara asla yazılmaz!).
  3. Parola sıfırlamada `users.auth_version = auth_version + 1`, `failed_attempts = 0`, `locked_until = NULL` güncellenir ve `password_reset` denetim kaydı (`audit_logs`) yazılır.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Minimum Uzunluk Kararı — `OK-02`):** Mevcut güvenli varsayılanda parola `12–72` karakterdir (`[KOD]`). Öğretmen tek tıkla çalışan `Password Generator` ile 12 karakteri onaylarsa güvenlik korunur; öğretmen özellikle daha kısa (ör. `8` haneli) ilk parola isterse ilk girişte zorunlu parola değiştirme adımıyla birlikte uygulanır (Bkz. Bölüm 6 `OK-02`).
  - **`E1` (Politikaya Aykırı Parola — `422`):** Sınır dışı veya boş parola reddedilir.
- **Son Koşullar:** Yeni `password_hash` kaydedilir; eski oturumlar `auth_version` artışıyla anında geçersiz olur.
- **Yetki ve Güvenlik Denetimleri:** `Audit` izin listesi parolayı kesin olarak dışlar; parola hiçbir zaman `audit_logs` veya hata loguna düşmez.
- **Kabul ve Test Ölçütleri:** `AC-07.1`: Parola üreticinin tek tıkla geçerli parola oluşturması ve sıfırlama sonrası eski çerezin `401`/`303 /login` alması.

#### `UC-08` (ve `UC-08B`): Öğrenci Hesabı ve Profili Kaydet / Güncelle
- **Durum ve Kaynak:** `[KOD: Temel kayıt çalışıyor]` + `[HOCA: 09.11.2026 Selectbox & Sadeleştirme Revizyonu]` (`[9/11 15:48]`, `[9/11 16:01]`, `[9/11 16:02]`, Tahta `4. ekran` & `5. ekran`) + `[BELİRSİZ: OK-01 Veli Zorunluluğu -> UC-08B]`
- **Amaç:** Öğrenciyi yalnızca öğrenciye özgü sade bir formla; Alan ve Sınıfı açılır listeden (`<select>`) seçerek, öğrenci numarası, e-posta, telefon ve otomatik üretilen parolayla kaydetmek.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **İçerdiği (`«include»`) / Genişleten (`«extend»`) İşlevler:**
  - `«include»` `UC-05` (Alan / Program `ATP-AMP` / Sınıf `<select>` seçimi)
  - `«include»` `UC-07A` (Güvenli İlk Parola Üretici)
  - `«extend»` `UC-08B` *(Koşullu — Karar `OK-01` Seçenek B onaylanırsa öğrenci kaydedilirken aynı ekranda veli telefon/ad-soyad girişi de zorunlu tutulur)*
- **Tetikleyici:** Yöneticinin "Öğrenci Ekle" (veya `4. ekran` sınıf görünümünde "+ Öğrenci Ekle" / `[Düz]`) formunu göndermesi.
- **Önkoşullar:** En az bir aktif Alan (`UC-04`) ve Sınıf (`UC-05`) tanımlanmış olmalıdır.
- **Başarılı Ana Akış (Sadeleştirilmiş Öğrenci Formu):**
  1. Yönetici "Öğrenci Ekle" ekranını açar (Veli veya İşletmeye ait yabancı alanlar bu formda yer almaz).
  2. Yönetici açılır listeden **Mesleki Alanı** (ör. *Bilişim Teknolojileri*) ve buna bağlı **Sınıfı** (ör. *12/A ATP*) seçer (eğer doğrudan `12/A` sınıf ekranından açıldıysa otomatik seçili gelir!).
  3. Yönetici öğrencinin **Ad Soyad** (ör. `Cüneyt Ulu`), **Okul Numarası** (ör. `392`), **E-posta Adresi** (zorunlu) ve **Cep Telefonu** (başında `0` olmadan `5XXXXXXXXX`, isteğe bağlı/önerilen) bilgilerini girer; sistem kullanıcı adını (ör. `ogr.392`) ve ilk parolayı (`UC-07A`) otomatik önerir.
  4. Sistem tek bir veritabanı işlemi (`BEGIN IMMEDIATE` transaction) içinde `users` (`role='student'`) ve `students` kayıtlarını oluşturur; `student_role` SQLite tetikleyicisi rol tutarlılığını doğrular; `audit_logs` kaydı yazılır.
- **Alternatif ve Hata Akışları:**
  - **`A1` (`OK-01` Seçenek A — Ayrı Kayıt, Sonradan Eşleştirme `[9/11 15:57]`):** Öğrenci kaydı veli bilgisi istenmeden tamamlanır; veli bağlantısı `UC-09` üzerinden sonradan kurulur.
  - **`A2` (`OK-01` Seçenek B — Kayıt Anında Zorunlu Veli `[9/11 15:59]` / `UC-08B`):** Öğrenci formunun alt bölümünde Veli Cep Telefonu (`5XXXXXXXXX`) girilir; numara kayıtlıysa `UC-09A` ile mevcut veli otomatik getirilir, kayıtlı değilse veli Ad Soyad bilgisi alınarak öğrenci ve veli tek işlemde kaydedilip `guardian_students` tablosunda eşleştirilir.
  - **`E1` (Mükerrer Öğrenci Numarası / E-posta / Kullanıcı Adı — `409`):** `UNIQUE` kısıtı devreye girer ve hangi alanın çakıştığını belirten net Türkçe mesaj döner.
- **Son Koşullar:** Öğrenci `4. ekran` sınıf tablosunda listelenir ve staj eşleştirmesine (`UC-13`) hazır hale gelir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, `student_role` trigger, `UNIQUE(student_no)`, CSRF ve Audit Log.
- **Kabul ve Test Ölçütleri:** `AC-08.1`: Öğrenci formunda serbest metin sınıf/alan girişi olmaması (`<select>` zorunluluğu); `AC-08.2`: Öğrenci numarası çakışmasında `409` dönmesi.

#### `UC-09` & `UC-09A`: Veli Hesabı Kaydet, Tekil Telefon (`5XXXXXXXXX`) ile Otomatik Getir ve Öğrenci(ler) ile Eşleştir (`N:M`)
- **Durum ve Kaynak:** `[KOD: guardian_students N:M çalışıyor]` + `[HOCA: 09.11.2026 Kritik Revizyon]` (`[9/11 15:49]`–`[9/11 16:04]`: çoklu veli, çoklu çocuk, kimin velisi olduğu, başında `0` olmayan tekil telefon, e-postasız veli, veritabanından otomatik gelme)
- **Amaç:** Veliyi karmaşık alanlar olmadan (yalnız Veli Cep Telefonu, Ad Soyad, İlk Parola ve "Kimin Velisi?" öğrenci seçimiyle) kaydetmek; **1 Telefon Numarası = 1 Veli** kuralıyla mükerrer veli kaydını önlemek ve hem kardeş öğrencileri tek veliye (`1:N`) hem de anne/baba gibi birden fazla veliyi tek öğrenciye (`N:M`) bağlamak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **İçerdiği Alt İşlevler (`«include»`):**
  - `UC-09A`: Tekil Veli Telefonu (`5XXXXXXXXX`) Sorgulama ve Otomatik Doldurma
  - `UC-07A`: Güvenli İlk Parola Üretici
- **Tetikleyici:** Yöneticinin "Veli Kaydet / Öğrenciye Veli Bağla" ekranında veli cep telefonunu girmesi ve formu göndermesi.
- **Önkoşullar:** Eşleştirilecek en az bir aktif öğrenci (`students`) sistemde kayıtlı olmalıdır.
- **Başarılı Ana Akış:**
  1. Yönetici **Veli Cep Telefonu** alanına numarayı girer; sistem başında `0` veya `+90` varsa otomatik temizleyerek 10 haneli `5XXXXXXXXX` biçimine normalize eder (`[9/11 16:02] başında 0 olmasın`).
  2. **`UC-09A` (Otomatik Veli Getirme):** Sistem `guardians.phone` üzerinde tekil sorgu yapar:
     - **Durum 2a (Telefon Veritabanında Mevcut — Ör. İkinci Çocuğu Okulda Olan Veli):** Velinin **Ad Soyad** bilgisi ve mevcut bağlı çocukları ekrana otomatik gelir (`[9/11 16:03]`); yeni kullanıcı/parola açılmaz, yalnızca yeni seçilen öğrenci mevcut veliye bağlanır!
     - **Durum 2b (Yeni Veli):** Yönetici yalnızca **Veli Ad Soyad** bilgisini girer (isteğe bağlı e-posta varsa girer; **e-posta zorunlu değildir** `[9/11 16:02]`); sistem ilk parolayı (`UC-07A`, başında `0` bulunmayan / kurallı parola) otomatik üretir.
  3. Yönetici **"Öğrenci Seç (Kimin Velisi?)"** kutusundan bir veya birden fazla öğrenci seçer; her seçilen öğrenci için ekranda anında **`Öğrenci Ad Soyad · Okul No · Sınıf (12/A ATP) · Alan (Bilişim) · Mevcut Velileri`** doğrulama kartı gösterilir (`[9/11 15:51] Öğrenci seçimde öğrencinin bilgileri gelmesi gerek`).
  4. Yönetici kaydettiğinde sistem tek transaction içinde (yeni veliyse `users` + `guardians` oluşturup) `guardian_students(guardian_id, student_id)` tablosuna bağlantıları yazar ve `audit_logs` kaydı düşer.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Bir Öğrenciye İkinci Veli Bağlama — Anne ve Baba):** Öğrencinin halihazırda bir velisi olsa bile farklı `5XXXXXXXXX` telefon numarasına sahip ikinci bir veli aynı öğrenciye bağlanabilir (`guardian_students` birleşik birincil anahtarı `(guardian_id, student_id)` buna tam izin verir).
  - **`A2` (Veli–Öğrenci Bağlantısını Kaldırma):** Yönetici hatalı eşleştirmeyi kaldırabilir (`POST /admin/links/guardian/remove`). *(Not: Karar `OK-01` kapsamında son öğrencisi kaldırılan velinin pasife alınıp alınmayacağı açık karardır).*
  - **`E1` (Geçersiz Telefon Biçimi — `422`):** Başında `0` bırakılmış veya `5` ile başlamayan / 10 hane olmayan numara girildiğinde arayüz otomatik düzeltir, arka uç ise geçersiz biçimi `422` ile reddeder.
  - **`E2` (Aynı Veli–Öğrenci Çiftini Tekrar Bağlama — `409`):** *"Bu veli seçilen öğrenciye zaten bağlı."* mesajı döner.
- **Son Koşullar:** `guardians.phone` tekilliği korunmuş, `guardian_students` tablosunda `N:M` bağ kurulmuş ve veli giriş yaptığında (`UC-15`) bağlı çocuklarını görebilir hale gelmiştir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, `guardian_role` trigger, `UNIQUE(phone)` kısıtı, `PRIMARY KEY(guardian_id, student_id)`.
- **Kabul ve Test Ölçütleri:**
  - `AC-09.1`: Aynı telefon numarasıyla ikinci bir mükerrer veli satırı açılamaması (`1 Numara = 1 Veli`).
  - `AC-09.2`: E-posta adresi boş bırakılarak veli kaydedilebilmesi.
  - `AC-09.3`: Bir veliye 2 kardeş bağlanabilmesi ve 1 öğrenciye 2 ayrı veli bağlanabilmesi (`N:M`).

#### `UC-10`: Koordinatör Öğretmen Hesabı ve Alan Bilgisi Yönet
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([AdminService.php](file://versions/first/src/Identity/AdminService.php)) + `[HOCA: 09.11.2026 Alan İlişkisi — Tahta 3. ekran]`
- **Amaç:** Stajyer öğrencileri denetleyecek koordinatör öğretmen hesaplarını oluşturmak, bağlı oldukları mesleki alanı (`Bilişim Teknolojileri` vb.) belirtmek ve iletişim bilgilerini güncel tutmak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **İçerdiği Alt İşlevler (`«include»`):** `UC-04` (Mesleki Alan seçimi), `UC-07A` (Güvenli İlk Parola Üretici).
- **Tetikleyici:** Yöneticinin `3. ekran` (Alan görünümü) veya Yönetim panelinden "Koordinatör Öğretmen Ekle / Güncelle" formunu göndermesi.
- **Önkoşullar:** Yönetici oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Yönetici öğretmenin Ad Soyad, Kurumsal E-posta, Cep Telefonu (`5XXXXXXXXX`) ve bağlı olduğu Mesleki Alanı (`<select>`) seçer.
  2. Sistem kullanıcı adı ve ilk parolayı (`UC-07A`) üretir, `users` (`role='teacher'`) ve `teachers` tablolarına kaydeder; `teacher_role` tetikleyicisi rolü doğrular ve `audit_logs` kaydı düşer.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Mükerrer E-posta / Kullanıcı Adı — `409`):** Çakışan kayıt reddedilir.
- **Son Koşullar:** Öğretmen `3. ekran` öğretmen listesinde ve `UC-13` staj atama seçim kutusunda yer alır.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, `teacher_role` trigger, CSRF ve Audit Log.
- **Kabul ve Test Ölçütleri:** `AC-10.1`: Öğretmen formunda öğrenciye ait (`student_no`, `class_name`) alanların görünmemesi.

#### `UC-11`: İşletme ve İşletme Yetkilisi Hesabı Kaydet / Yetkilendir (`N:M`)
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([SchoolService::createWorkplace()](file://versions/first/src/School/SchoolService.php#L12-L24), `linkOfficial()`, `workplaces`, `officials`, `workplace_users`)
- **Amaç:** Staj yapılan kurum/şirketleri (ör. *Salih Bilişim*) ve bu işletmelerde günlük yoklama ile dönem sonu değerlendirmesi yapacak işletme yetkilisi hesaplarını tanımlayıp eşleştirmek.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **Tetikleyici:** Yöneticinin işletme ekleme (`POST /admin/workplaces/create`), işletme yetkilisi hesabı açma veya `POST /admin/links/official` ile yetkilendirme yapması.
- **Önkoşullar:** Yönetici oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Yönetici işletme adını, sektörünü/alanını, telefonunu ve açık adresini girerek `workplaces` kaydını oluşturur.
  2. Yönetici işletme yetkilisi (`role='workplace'`) hesabını `UC-07A` parola üreticisiyle oluşturur (`officials` tablosu).
  3. Yönetici işletme ile yetkiliyi bağlar (`workplace_users` `N:M` tablosu; bir işletmede birden fazla usta öğretici/yetkili olabilir veya bir holding yetkilisi birden fazla şubeye bakabilir); `linked_official_role` tetikleyicisi rolü doğrular ve `audit_logs` kaydı yazılır.
- **Alternatif ve Hata Akışları:**
  - **`A1` (İşletme Arşivleme):** Geçmiş stajı olan işletme silinmez, `archived_at` ile arşivlenir (`POST /admin/archive`).
  - **`E1` (Pasif/Arşivli İşletme veya Yetkili Bağlama — `409`):** `SchoolService::official()` pasif veya arşivli kayıtların eşleştirilmesini engeller.
- **Son Koşullar:** İşletme yetkilisi giriş yaptığında yalnız yetkilendirildiği işletmedeki stajyerleri görür.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, `official_role` ve `linked_official_role` SQLite tetikleyicileri.
- **Kabul ve Test Ölçütleri:** `AC-11.1`: Yetkilendirilmemiş işletme hesabının başka işletmedeki öğrenciyi görememesi (`403`).

#### `UC-12`: Hesap Durumu Yönet (`Aktif` / `Pasif` / `Arşiv`) ve Giriş Kilidini Kaldır
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([AdminService::setState()](file://versions/first/src/Identity/AdminService.php#L58-L74), `unlock()`)
- **Amaç:** Okuldan ayrılan, mezun olan veya görevi değişen kullanıcıları geçmiş verileri bozmadan pasifleştirmek/arşivlemek ve 10 hatalı giriş nedeniyle kilitlenen hesapların kilidini açmak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **Tetikleyici:** `POST /admin/users/state` veya `POST /admin/users/unlock` isteği.
- **Önkoşullar:** Yönetici oturumu açıktır; hedef hesap sistemde mevcuttur.
- **Başarılı Ana Akış:**
  1. Yönetici hesap durumunu (`active`, `inactive`, `archived`) seçer veya "Giriş kilidini kaldır" butonuna basar.
  2. Durum değiştiğinde `users.active`, `users.archived_at` ve `users.auth_version + 1` güncellenir (açık oturumlar anında kapatılır); kilit açmada `failed_attempts = 0, locked_until = NULL` yapılır.
  3. İşlem `audit_logs` tablosuna eski ve yeni durumla kaydedilir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Kendi Yönetici Hesabını Kapatma Engeli — `409`):** `AdminService::setState()` yöneticinin kendi hesabını pasifleştirmesini veya arşivlemesini *"Kendi yönetici hesabınızı kapatamazsınız."* hatasıyla engeller.
  - **`E2` (Rol Değiştirme Engeli — `422`):** Profil bütünlüğünü (`ADR-04`) korumak için mevcut hesabın rolü sonradan değiştirilemez.
- **Son Koşullar:** Hesap durumu güncellenir, geçmiş yoklama/rapor/denetim kayıtları eksiksiz korunur.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, kendi hesabını kilitleme koruması, `auth_version` artışı.
- **Kabul ve Test Ölçütleri:** `AC-12.1`: Arşivlenen öğrencinin geçmiş staj kayıtlarının öğretmen raporunda bozulmadan kalması, ancak yeni giriş yapamaması (`401`).

---

### Paket 4 — Staj Eşleştirmesi, Tümden Gelim Sınıf İzleme ve Öğrenci Geçmişi (`History`)

#### `UC-13`: Öğrenci–İşletme–Koordinatör Öğretmen–Dönem Staj Ataması Oluştur ve Güncelle
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([SchoolService::assign()](file://versions/first/src/School/SchoolService.php#L55-L74), `internships`)
- **Amaç:** Aktif bir öğrenciyi belirli bir akademik dönem içinde onaylı bir işletmeye ve koordinatör öğretmene atayarak resmi staj dosyasını başlatmak.
- **Birincil Aktör:** Okul Yöneticisi (`admin`). **İkincil Aktörler:** Bildirim alan `teacher`, `student`, `workplace`.
- **İçerdiği Alt İşlevler (`«include»`):** `SYS-01` (Aktiflik & tarih doğrulaması), `SYS-02` (`audit_logs`), `SYS-03` (`notifications`).
- **Tetikleyici:** `POST /admin/internships/create` veya `POST /admin/internships/update`.
- **Önkoşullar:** Öğrenci, öğretmen, işletme ve dönem aktif ve arşivsiz olmalıdır.
- **Başarılı Ana Akış:**
  1. Yönetici öğrenciyi, işletmeyi, koordinatör öğretmeni, dönemi ve dönem sınırları içindeki staj başlangıç/bitiş tarihlerini seçer.
  2. `SchoolService::assignmentData()` tüm profillerin aktif olduğunu ve `term.start_date <= start_date <= end_date <= term.end_date` kuralını doğrular.
  3. `internships` kaydı oluşturulur, `internship_created` denetim kaydı yazılır ve öğrenci, öğretmen ve işletme yetkilisine uygulama içi bildirim üretilir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Aynı Dönemde İkinci Staj Çakışması — `409`):** `UNIQUE(student_id, term_id)` kısıtı mükerrer atamayı reddeder. *(Dönem içi işletme değişikliği için Bkz. Karar `OK-05`).*
  - **`E2` (İşlem Geçmişi Olan Atamayı Değiştirme Engeli — `409`):** Yoklama, haftalık rapor, ziyaret veya değerlendirme girilmiş bir stajın öğrenci/işletme/öğretmen/dönem bağları geçmişi bozmamak için değiştirilemez (`SchoolRepository::hasHistory()`).
  - **`E3` (Eski Form Sürümü / Eşzamanlı Değişiklik — `409`):** `version` uyuşmazlığında iyimser kilit (`optimistic locking`) devreye girer.
- **Son Koşullar:** Aktif staj dosyası açılır; `4. ekran` sınıf tablosunda öğrenci "Stajda / İşletmede" olarak görünür.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, `UNIQUE(student_id, term_id)`, `CHECK(start_date <= end_date)`, `version` kontrolü.
- **Kabul ve Test Ölçütleri:** `AC-13.1`: Dönem tarihleri dışındaki staj tarihlerinin reddedilmesi; `AC-13.2`: Yoklama girildikten sonra işletmenin sessizce üzerine yazılamaması (`409`).

#### `UC-14`: Tümden Gelim Gezinme ile Sınıf Tablosu ve Öğrenci Staj Geçmişini (`History`) İncele
- **Durum ve Kaynak:** `[KOD: GET / ve GET /internships/{id} çalışıyor]` + `[HOCA: 09.11.2026 Tahta 1.–5. Ekran Tümden Gelim Akışı]` (`STS_Tahta_Referans_01..06.jpg`)
- **Amaç:** Yönetici ve koordinatör öğretmenin karmaşık düz listeler yerine **Okul -> Alan -> Sınıf -> Sınıf Öğrenci Tablosu -> Öğrenci Detay & Kronolojik Staj Geçmişi (`History`)** sırasıyla tümden gelim biçiminde gezinmesini sağlamak.
- **Birincil Aktörler:** Okul Yöneticisi (`admin`), Koordinatör Öğretmen (`teacher` — kendi kapsamı), İşletme Yetkilisi (`workplace` — kendi stajyerleri), Öğrenci (`student` — kendi dosyası).
- **Tetikleyici:** Kullanıcının ana panelden (`GET /`) okul/alan/sınıf kırılımını seçmesi ve öğrenci satırındaki görüntüle/`[Düz]` bağlantısıyla `5. ekran` (`GET /internships/{id}` / öğrenci kartı) görünümünü açması.
- **Önkoşullar:** Aktif oturum mevcuttur.
- **Başarılı Ana Akış (Tahta 1.–5. Ekran Akışı):**
  1. **1. Ekran (Okul):** Kullanıcı okul kartını (*SBİST MTAL*) görür.
  2. **2. Ekran (Alanlar):** Okuldaki mesleki alan kartları (*Bilişim Teknolojileri Alanı* vb.) listelenir.
  3. **3. Ekran (Alan İçi Varlıklar):** Seçilen alanın altındaki `Sınıflar` (`12/A ATP`, `12/B AMP`), `İşletmeler`, `Öğretmenler` ve `Veliler` sekmeleri/sütunları açılır.
  4. **4. Ekran (Sınıf Öğrenci Tablosu):** Sınıf (ör. `12/A ATP`) seçildiğinde üstte **3 özet sayaç kutusu** (`Toplam Öğrenci` | `İşletmede / Stajda` | `İşletmesiz / Boşta`) ve altta **`Öğrenci | Numara | İşletme | Koordinatör | Velisi | Veli Tel | İşlemler`** tablosu gösterilir.
  5. **5. Ekran (Öğrenci Detay ve `History`):** Öğrenci satırına tıklandığında öğrencinin kimlik/sınıf özeti, aktif işletmesi ve alt bölümde tarih sıralı **`History (Geçmiş)`** (önceki/mevcut staj dönemleri, işletme değişiklikleri, devam özeti, haftalık raporlar, ziyaretler ve değerlendirmeler) görüntülenir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Yetkisiz Staj Dosyasına Doğrudan URL Erişimi — `403`):** Başka öğretmene veya başka işletmeye ait `/internships/{id}` URL'si yazılırsa `AccessPolicy::internship()` `403` döndürür (oturum düşmez).
- **Son Koşullar:** Salt okunur görüntüleme tamamlanır; hiçbir veri değişmez.
- **Yetki ve Güvenlik Denetimleri:** `SchoolRepository::scoped()` ve `owns()` her sorguda sunucu tarafında uygulanır; işletme yetkilisi ve öğrenciye öğretmenin ziyaret (`visits`) ve risk inceleme (`risk_reviews`) notları gösterilmez ([TrackingService.php](file://versions/first/src/Tracking/TrackingService.php#L19-L22)).
- **Kabul ve Test Ölçütleri:** `AC-14.1`: Sınıf ekranında staj yeri atanmamış ("Boşta") öğrencilerin tek bakışta sayılması ve listelenmesi; `AC-14.2`: Öğrenci detayında kronolojik `History` görünümü.

#### `UC-15`: Veli Olarak Bağlı Öğrenci(ler)in Staj Yeri ve Devam Sayısı Özetini Görüntüle (Salt Okunur)
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([AccessPolicy::guardianView()](file://versions/first/src/School/AccessPolicy.php#L50-L55), [TrackingService::detail()](file://versions/first/src/Tracking/TrackingService.php#L15)) + `[HOCA: Birden fazla çocuk desteği]`
- **Amaç:** Velinin yalnızca kendisine bağlanmış çocuk(lar)ının hangi işletmede, hangi koordinatör öğretmen gözetiminde staj yaptığını ve toplam devam/devamsızlık sayılarını sade ve salt okunur olarak görmesini sağlamak.
- **Birincil Aktör:** Veli (`guardian`).
- **Tetikleyici:** Velinin giriş yaptıktan sonra ana ekranı (`GET /`) veya bağlı çocuğunun özet sayfasını (`GET /internships/{id}`) açması.
- **Önkoşullar:** `guardian_students` tablosunda veliye bağlı en az bir öğrenci kaydı mevcuttur.
- **Başarılı Ana Akış:**
  1. Veli sisteme giriş yapar; birden fazla çocuğu okulda kayıtlıysa (`1:N` kardeş durumu) her çocuğun staj özet kartı ayrı ayrı listelenir.
  2. Her çocuk kartında yalnızca güvenli özet alanlar gösterilir: **Öğrenci Adı, İşletme Adı, Koordinatör Öğretmen Adı, Dönem/Tarihler** ve **Devam Sayıları (`Geldi`, `Gelmedi`, `İzinli`, `Geç geldi`)**.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Başka Öğrencinin ID'sini Deneme — `403`):** Veli kendisine bağlı olmayan bir staj kimliğini açmaya çalışırsa `403` alır.
  - **`E2` (Değerlendirme / Rapor / Yoklama Yazma Denemesi — `403`):** Veli hiçbir `POST /internships/...` veya `/reports` uç noktasına erişemez *(Eski Drive Use Case PDF'indeki "Veli -> Öğrenciyi Değerlendir" hatası kesin olarak engellenmiştir)*.
- **Son Koşullar:** Salt okunur özet görüntülenir; haftalık rapor metinleri, puanlar, ziyaret ve risk notları kesinlikle boş (`[]`) döner.
- **Yetki ve Güvenlik Denetimleri:** `ADR-06` (`FR-13`) gizlilik sınırı; hem `AccessPolicy::guardianView()` hem `TrackingService::detail()` düzeyinde çift filtreleme.
- **Kabul ve Test Ölçütleri:** `AC-15.1`: İki çocuklu bir velinin her iki çocuğunun devam özetini görebilmesi; `AC-15.2`: Velinin puanlara, haftalık raporlara ve `/reports.csv` adresine erişememesi (`403`).

---

### Paket 5 — Günlük Yoklama, Haftalık Rapor Onay Döngüsü, Ziyaret ve 3 Yönlü Değerlendirme

#### `UC-16`: Günlük Devam / Yoklama Kaydı Gir, Düzelt ve Arşivle
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveAttendance()](file://versions/first/src/Tracking/TrackingService.php#L25-L46), `attendance`)
- **Amaç:** Öğrencinin staj günlerindeki devam durumunu (`present` Geldi, `absent` Gelmedi, `excused` İzinli, `late` Geç geldi) kayıt altına almak ve ilgili paydaşları Türkçe bildirimle haberdar etmek.
- **Birincil Aktörler:** İşletme Yetkilisi (`workplace`), Okul Yöneticisi (`admin`). **İkincil Aktörler:** Bildirim alan `student`, `guardian`, `teacher`, `admin`.
- **İçerdiği Alt İşlevler (`«include»`):** `SYS-01`, `SYS-02`, `SYS-03`.
- **Tetikleyici:** `POST /internships/{id}/attendance` veya `/attendance/archive`.
- **Önkoşullar:** Staj, dönem, öğrenci, öğretmen ve işletme aktif ve arşivsiz olmalıdır.
- **Başarılı Ana Akış:**
  1. İşletme yetkilisi (veya yönetici) staj dönemi içinde ve gelecekte olmayan bir tarihi, devam durumunu (`Geldi` / `Gelmedi` / `İzinli` / `Geç geldi`) ve isteğe bağlı açıklamayı gönderir.
  2. Sistem o tarihte mükerrer kayıt olmadığını (veya düzenlemede `version` eşleşmesini) doğrular, `attendance` kaydını yazar.
  3. `audit_logs` tablosuna eski/yeni durum işlenir ve `admin`, `teacher`, `student`, `guardian` rollerine Türkçe durum etiketli bildirim gönderilir.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Mevcut Yoklamayı Düzeltme / Arşivleme):** Kayıt silinmez; `id` ve güncel `version` ile güncellenir veya `archived_at` ile arşivlenir.
  - **`E1` (Gelecek Tarih veya Dönem Dışı Tarih — `422`):** *"Tarih staj dönemi içinde olmalı ve gelecekte olmamalıdır."* hatası döner.
  - **`E2` (Aynı Güne İkinci Kayıt veya Eski Form Sürümü — `409`):** `UNIQUE(internship_id, date)` veya `version` kontrolü `409` döndürür.
  - **`E3` (Öğretmen, Öğrenci veya Veli Yoklama Yazma Denemesi — `403`):** Yetkisiz roller engellenir.
- **Son Koşullar:** `attendance`, `audit_logs` ve `notifications` güncellenir; devamsızlık varsa `ScorePolicy` inceleme göstergesi güncellenir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin','workplace'])`, `owns()`, `UNIQUE(internship_id, date)`, iyimser kilit (`version`).
- **Kabul ve Test Ölçütleri:** `AC-16.1`: Gelecek tarihe yoklama girilememesi; `AC-16.2`: Yoklama sonrası veliye Türkçe bildirim (`Gelmedi` / `İzinli` vb.) düşmesi.

#### `UC-17`: Haftalık Staj Faaliyet Raporu Taslağı Yaz, Düzenle ve İncelemeye Gönder
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveWeekly()](file://versions/first/src/Tracking/TrackingService.php#L47-L76), [WeeklyWorkflow.php](file://versions/first/src/Domain/WeeklyWorkflow.php))
- **Amaç:** Öğrencinin her staj haftasında yaptığı mesleki çalışmaları taslak olarak kaydetmesi, koordinatör öğretmenden düzeltme geldiyse güncellemesi ve incelemeye sunması.
- **Birincil Aktör:** Öğrenci (`student`). **İkincil Aktörler:** Bildirim alan `teacher`, `admin`.
- **İçerdiği Alt İşlevler (`«include»`):** `SYS-01`, `SYS-02`.
- **Tetikleyici:** `POST /internships/{id}/weekly` (taslak kaydetme/düzenleme) veya `POST /internships/{id}/weekly/transition` (`action=submit`).
- **Önkoşullar:** Öğrencinin aktif bir stajı vardır; seçilen hafta Pazartesi günü başlamalı, staj dönemiyle örtüşmeli ve gelecekte olmamalıdır.
- **Başarılı Ana Akış:**
  1. Öğrenci hafta başlangıç Pazartesi tarihini (`week_start`) ve haftalık çalışma metnini (`body`, en fazla `20.000` bayt) girerek taslak (`draft`) olarak kaydeder.
  2. Öğrenci hazır olduğunda "İncelemeye gönder" (`submit`) aksiyonunu tetikler; `WeeklyWorkflow::transition()` durumu `draft` (veya `correction_requested`) -> `submitted` yapar.
  3. `audit_logs` kaydı yazılır ve koordinatör öğretmen ile yöneticiye *"Haftalık rapor durumu güncellendi: İncelemede"* bildirimi düşer.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Düzeltme İstenen Raporu Yeniden Gönderme):** Durumu `correction_requested` olan rapor öğrenci tarafından düzenlenebilir ve tekrar `submitted` durumuna geçirilebilir.
  - **`E1` (Pazartesi Olmayan veya Gelecek Hafta — `422`):** *"Hafta pazartesi başlamalı ve staj dönemiyle örtüşmelidir."* hatası döner.
  - **`E2` (`submitted` veya `approved` Raporu Değiştirme Engeli — `409`):** İncelemedeki veya onaylanmış rapor öğrenci tarafından değiştirilemez (`WeeklyWorkflow::editable() === false`).
- **Son Koşullar:** `weekly_reports` ve `audit_logs` güncellenir.
- **Yetki ve Güvenlik Denetimleri:** Yazma ve gönderme yalnız `student` rolüne ve stajın sahibi olan öğrenciye açıktır (`admin` dahi öğrenci adına rapor metni yazamaz; yalnız idari arşivleme yapabilir).
- **Kabul ve Test Ölçütleri:** `AC-17.1`: Onaylanmış raporun düzenlenememesi (`409`); `AC-17.2`: Salı/Çarşamba başlangıçlı haftanın reddedilmesi (`422`).

#### `UC-18`: Haftalık Staj Raporunu İncele: Onayla veya Geri Bildirimle Düzeltme İste
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::transitionWeekly()](file://versions/first/src/Tracking/TrackingService.php#L63-L76), [WeeklyWorkflow.php](file://versions/first/src/Domain/WeeklyWorkflow.php))
- **Amaç:** Koordinatör öğretmenin öğrencinin sunduğu haftalık raporu denetleyerek onaylaması veya gerekçeli geri bildirim yazarak düzeltmeye geri göndermesi.
- **Birincil Aktörler:** Koordinatör Öğretmen (`teacher` — atandığı öğrenci), Okul Yöneticisi (`admin`). **İkincil Aktör:** Bildirim alan `student`.
- **İçerdiği Alt İşlevler (`«include»`):** `SYS-01`, `SYS-02`, `SYS-03`.
- **Tetikleyici:** `POST /internships/{id}/weekly/transition` (`action=approve` veya `action=correction`).
- **Önkoşullar:** Raporun mevcut durumu `submitted` (İncelemede) olmalıdır.
- **Başarılı Ana Akış:**
  1. Koordinatör öğretmen öğrencinin sunduğu raporu okur.
  2. Uygun bulursa `approve` seçer -> durum `approved` olur; eksik bulursa zorunlu `feedback` (geri bildirim) yazarak `correction` seçer -> durum `correction_requested` olur ve `reviewed_by` alanına öğretmenin kimliği yazılır.
  3. `audit_logs` kaydı düşer ve öğrenciye Türkçe durum bildirimi (`Onaylandı` / `Düzeltme istendi`) gönderilir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Geri Bildirimsiz Düzeltme İsteme — `422`):** `action=correction` iken `feedback` boş bırakılırsa `Validate::text(..., required: true)` işlemi reddeder.
  - **`E2` (Taslak Raporu Doğrudan Onaylama Denemesi — `409`):** `draft` durumundaki rapor öğrenci göndermeden onaylanamaz.
- **Son Koşullar:** `weekly_reports.state`, `feedback`, `reviewed_by`, `version` güncellenir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin','teacher'])` + `owns()` (öğretmen yalnız kendi stajyerini inceleyebilir).
- **Kabul ve Test Ölçütleri:** `AC-18.1`: Boş geri bildirimle düzeltme istenememesi; `AC-18.2`: Başka öğretmenin stajyerine onay verilememesi (`403`).

#### `UC-19`: İşletme Ziyareti ve Koordinatör Gözlem Notu Kaydet
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveVisit()](file://versions/first/src/Tracking/TrackingService.php#L81-L88), `teacher_visits`)
- **Amaç:** Koordinatör öğretmenin staj yerini yerinde denetlediğinde ziyaret tarihini ve pedagojik/mesleki gözlem notunu resmi kayda geçirmesi.
- **Birincil Aktörler:** Koordinatör Öğretmen (`teacher`), Okul Yöneticisi (`admin`).
- **Tetikleyici:** `POST /internships/{id}/visits`.
- **Önkoşullar:** Aktif staj mevcuttur; ziyaret tarihi staj dönemi içinde olmalı ve gelecekte olmamalıdır.
- **Başarılı Ana Akış:**
  1. Öğretmen ziyaret tarihini (`date`) ve gözlem notunu (`note`, zorunlu) girer.
  2. Sistem `teacher_visits` kaydını oluşturur ve `visit_created` denetim kaydını yazar.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Gelecek Tarih veya Boş Gözlem Notu — `422`):** İşlem reddedilir.
- **Son Koşullar:** Ziyaret sayısı rapor metriklerine (`ReportRepository`) yansır; ziyaret notları yalnız `admin` ve atanan `teacher` tarafından görülebilir (`student`, `workplace` ve `guardian` göremez).
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin','teacher'])` + gizlilik filtresi ([TrackingService.php](file://versions/first/src/Tracking/TrackingService.php#L19-L21)).
- **Kabul ve Test Ölçütleri:** `AC-19.1`: Ziyaret notunun öğrenci, işletme ve veli ekranlarında gizli kalması.

#### `UC-20`: İşletme Yetkilisi Olarak Öğrenciyi Değerlendir (`0–100` Puan)
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveEvaluation()](file://versions/first/src/Tracking/TrackingService.php#L89-L105), `kind='workplace'`)
- **Amaç:** İşletme yetkilisinin stajyer öğrencinin iş disiplini ve mesleki başarısını `0–100` aralığında normalize puan ve açıklamayla değerlendirmesi.
- **Birincil Aktör:** İşletme Yetkilisi (`workplace`). **İkincil Aktörler:** Bildirim alan `teacher`, `admin`.
- **İçerdiği Alt İşlev (`«include»`):** `SYS-01` (Kimliğe bürünme ve sahiplik denetimi).
- **Tetikleyici:** `POST /internships/{id}/evaluations` (`kind=workplace`).
- **Önkoşullar:** İşletme yetkilisi ilgili stajın işletmesine (`workplace_users`) bağlıdır ve staj aktiftir.
- **Başarılı Ana Akış:**
  1. İşletme yetkilisi `0–100` arası puanı (`score`) ve değerlendirme notunu girer.
  2. Sistem `kind='workplace'` için yalnız `workplace` rolünü kabul eder (`admin` veya `teacher` işletme adına puan giremez!), `evaluations` tablosuna kaydeder, `audit_logs` yazar ve öğretmene/yöneticiye bildirim gönderir.
- **Alternatif ve Hata Akışları:**
  - **`A1` (Kendi Değerlendirmesini Güncelleme):** Yalnız değerlendirmeyi yazan yetkili (`author_id === actor.id`) güncel `version` ile düzenleyebilir.
  - **`E1` (Admin / Öğretmen / Veli Tarafından İşletme Puanı Girme Denemesi — `403`):** Kimliğe bürünme koruması (`ADR-07`) işlemi reddeder.
  - **`E2` (`0–100` Dışı Puan — `422`):** `Validate::score()` ve SQLite `CHECK(score>=0 AND score<=100)` reddeder.
- **Son Koşullar:** `evaluations` (`UNIQUE(internship_id, kind)`) güncellenir; puan `<50` ise öğretmene inceleme göstergesi üretilir.
- **Yetki ve Güvenlik Denetimleri:** `match($kind) { 'workplace' => ['workplace'] }`, `author_id` kontrolü, öğrenci ve veliden gizleme.
- **Kabul ve Test Ölçütleri:** `AC-20.1`: Admin ve Velinin `kind=workplace` gönderdiğinde `403` alması.

#### `UC-21`: Öğrenci Olarak Staj İşletmesini Değerlendir (`0–100` Puan)
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveEvaluation()](file://versions/first/src/Tracking/TrackingService.php#L89-L105), `kind='student'`)
- **Amaç:** Öğrencinin staj yaptığı işletmenin eğitim ortamını `0–100` puan ve görüş notuyla geri bildirim olarak değerlendirmesi.
- **Birincil Aktör:** Öğrenci (`student`). **İkincil Aktörler:** Bildirim alan `teacher`, `admin`.
- **İçerdiği Alt İşlev (`«include»`):** `SYS-01`.
- **Tetikleyici:** `POST /internships/{id}/evaluations` (`kind=student`).
- **Önkoşullar:** Öğrenci ilgili aktif stajın sahibidir.
- **Başarılı Ana Akış:**
  1. Öğrenci `0–100` arası puanı ve görüşünü girer.
  2. Sistem yalnız `student` rolüne izin verir (`admin`, `teacher` veya `workplace` öğrenci adına puan giremez ve `workplace` öğrencinin verdiği puanı göremez!), `evaluations` kaydını yazar ve öğretmene/yöneticiye bildirim üretir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (İşletme Yetkilisinin Öğrenci Değerlendirmesini Görme/Değiştirme Denemesi — Gizli/`403`):** Öğrencinin baskı altında kalmaması için `TrackingService::detail()` işletme yetkilisine yalnız kendi yazdığı değerlendirmeyi gösterir (`author_id === actor.id`).
- **Son Koşullar:** `evaluations` (`kind='student'`) kaydedilir.
- **Yetki ve Güvenlik Denetimleri:** Misilleme önleyici gizlilik filtresi + kimliğe bürünme yasağı.
- **Kabul ve Test Ölçütleri:** `AC-21.1`: İşletme yetkilisinin öğrencinin işletmeye verdiği puanı görememesi.

#### `UC-22`: Koordinatör Öğretmen / Yönetici Olarak Okul Değerlendirmesi Kaydet (`0–100` Puan)
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([TrackingService::saveEvaluation()](file://versions/first/src/Tracking/TrackingService.php#L89-L105), `kind='teacher'`)
- **Amaç:** Koordinatör öğretmenin (veya yöneticinin) dönem içi raporlar ve ziyaret gözlemleri doğrultusunda `0–100` arası okul değerlendirme puanını kaydetmesi.
- **Birincil Aktörler:** Koordinatör Öğretmen (`teacher`), Okul Yöneticisi (`admin`).
- **İçerdiği Alt İşlev (`«include»`):** `SYS-01`.
- **Tetikleyici:** `POST /internships/{id}/evaluations` (`kind=teacher`).
- **Önkoşullar:** Aktif staj mevcuttur ve öğretmen ilgili staja atanmıştır.
- **Başarılı Ana Akış:**
  1. Öğretmen `0–100` arası puanı ve değerlendirme notunu kaydeder.
  2. Sistem ham puanı `evaluations` (`kind='teacher'`) olarak saklar (resmî ağırlık kararı `OD-02` kesinleşmeden puanları çarpıtmaz) ve `audit_logs` kaydı yazar.
- **Alternatif ve Hata Akışları:**
  - **`E1` (`0–100` Dışı Puan — `422`):** Reddedilir.
- **Son Koşullar:** Okul puanı rapor tablosuna ve `<50` düşük puan inceleme göstergesine bağlanır.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin','teacher'])` + `owns()`.
- **Kabul ve Test Ölçütleri:** `AC-22.1`: `<50` okul puanı girildiğinde `ScorePolicy` ve `ReportService` içinde Türkçe inceleme göstergesinin oluşması.

---

### Paket 6 — İnceleme Göstergeleri, Filtreli Raporlama, CSV İhracı ve Silinemez Denetim

#### `UC-23`: Devamsızlık / Düşük Puan İnceleme Göstergelerini Gör ve İnsan İncelemesi (`Risk Review`) Kaydet
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([ScorePolicy.php](file://versions/first/src/Domain/ScorePolicy.php), [TrackingService::reviewRisk()](file://versions/first/src/Tracking/TrackingService.php#L106-L112), `risk_reviews`)
- **Amaç:** Devamsızlık (`days_absent > 0`) veya `<50` işletme/okul puanı bulunan stajları yapay zekâ tahmini veya otomatik ceza gibi göstermeden şeffaf bir **inceleme göstergesi** olarak işaretlemek ve koordinatör öğretmenin insan incelemesi kararını kaydetmek.
- **Birincil Aktörler:** Koordinatör Öğretmen (`teacher`), Okul Yöneticisi (`admin`).
- **Tetikleyici:** Staj detay ekranının görüntülenmesi ve `POST /internships/{id}/risk` formunun gönderilmesi.
- **Önkoşullar:** Aktif staj mevcuttur.
- **Başarılı Ana Akış:**
  1. Sistem `ScorePolicy::indicators()` ile kayıtlı devamsızlık ve `<50` puan sinyallerini hesaplar ve *"Bu bir risk tahmini değildir; öğretmen incelemesi önerilir."* şeffaflık notuyla gösterir.
  2. Öğretmen durumu inceleyip açıklamasını (`note`) kaydeder; `risk_reviews` ve `audit_logs` (`risk_reviewed`) kayıtları oluşturulur.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Boş İnceleme Notu — `422`):** Zorunlu açıklama alanı boş bırakılamaz.
- **Son Koşullar:** İnsan incelemesi tarih ve inceleyen kimliğiyle saklanır.
- **Yetki ve Güvenlik Denetimleri:** `risk_reviews` kayıtları yalnız `admin` ve atanan `teacher` tarafından okunabilir ve yazılabilir (`ADR-07`).
- **Kabul ve Test Ölçütleri:** `AC-23.1`: Sistemin hiçbir koşulda öğrenciyi otomatik "kaldı/başarısız" ilan etmemesi.

#### `UC-24` & `UC-24A`: Çok Boyutlu Filtreli Staj Raporu Görüntüle ve Formül Korumalı CSV İndir
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([ReportService.php](file://versions/first/src/Reporting/ReportService.php), [Csv.php](file://versions/first/src/Reporting/Csv.php), `GET /reports`, `GET /reports.csv`)
- **Amaç:** Yönetici ve koordinatör öğretmenin dönem, sınıf, öğrenci, öğretmen, işletme, tarih aralığı ve devam durumuna göre staj metriklerini süzmesi (`UC-24`) ve isteğe bağlı olarak Excel/LibreOffice formül enjeksiyonuna karşı korumalı CSV dosyası olarak indirmesi (`UC-24A` `«extend»`).
- **Birincil Aktörler:** Okul Yöneticisi (`admin` — tüm okul), Koordinatör Öğretmen (`teacher` — yalnız kendi öğrencileri).
- **Genişleten İşlev (`«extend»`):** `UC-24A` (`GET /reports.csv` tıklandığında `UC-24` filtrelerini aynen kullanarak CSV üretir).
- **Tetikleyici:** `GET /reports` veya `GET /reports.csv` isteği.
- **Önkoşullar:** `admin` veya `teacher` oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Kullanıcı açılır listelerden (`filterOptions`) Öğrenci, Öğretmen, İşletme, Dönem, Sınıf, Tarih aralığı (`from`..`to`) ve Arşiv durumunu seçer.
  2. `ReportService::rows()` yalnız aktörün yetki kapsamındaki stajlar için devam sayılarını, sunulan/onaylı haftalık rapor sayılarını, ziyaret sayısını, 3 değerlendirme puanını ve Türkçe inceleme göstergesini hesaplar.
  3. Kullanıcı **"CSV İndir"** bağlantısına tıklarsa (`UC-24A`), `Csv::encode()` tehlikeli öneklerle (`=`, `+`, `-`, `@`, `\t`, `\r`) başlayan hücreleri `'` ile kaçışlayarak `staj-raporu.csv` dosyasını indirir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (`from > to` Tarih Hatası — `422`):** *"Başlangıç tarihi bitişten sonra olamaz."* hatası döner.
  - **`E2` (Öğrenci, İşletme veya Veli Erişimi — `403`):** `requireRole(['admin','teacher'])` engeller.
- **Son Koşullar:** Salt okunur rapor veya CSV akışı üretilir.
- **Yetki ve Güvenlik Denetimleri:** Rol kapsamlı filtreleme + CSV formül enjeksiyonu koruması (`Csv::encode()`).
- **Kabul ve Test Ölçütleri:** `AC-24.1`: Öğretmenin CSV çıktısında başka öğretmenin öğrencisinin yer almaması; `AC-24.2`: `=CMD|...` içeren metnin CSV'de `'=CMD|...` olarak etkisizleştirilmesi.

#### `UC-25`: Silinemez Denetim Günlüğünü (`Append-Only Audit Log`) İncele
- **Durum ve Kaynak:** `[KOD: Çalışıyor]` ([Audit.php](file://versions/first/src/Infrastructure/Audit.php), [002_audit_immutable.sql](file://versions/first/migrations/002_audit_immutable.sql), `GET /admin/audit`)
- **Amaç:** Sistemdeki tüm kritik yönetim, atama, yoklama, rapor, değerlendirme ve kilit olaylarını yapan kullanıcı, zaman ve izinli öncesi/sonrası (`before_json` / `after_json`) farklarıyla şeffaf ve değiştirilemez biçimde denetlemek.
- **Birincil Aktör:** Okul Yöneticisi (`admin`).
- **Tetikleyici:** Yöneticinin `GET /admin/audit` ekranını açması.
- **Önkoşullar:** Yönetici oturumu açıktır.
- **Başarılı Ana Akış:**
  1. Yönetici denetim günlüğü sayfasını açar; son 500 kritik işlem ters kronolojik sırayla (`actor_name`, `action`, `entity`, `entity_id`, `before_json`, `after_json`, `created_at`) listelenir.
- **Alternatif ve Hata Akışları:**
  - **`E1` (Kayıt Silme veya Değiştirme Girişimi — Veritabanı Koruması):** Uygulama arayüzünde silme/düzenleme yoktur; doğrudan SQLite üzerinden dahi `UPDATE` veya `DELETE` denendiğinde `audit_no_update` ve `audit_no_delete` tetikleyicileri `audit history is append only` hatasıyla işlemi iptal eder.
- **Son Koşullar:** Salt okunur denetim listesi görüntülenir.
- **Yetki ve Güvenlik Denetimleri:** `requireRole(['admin'])`, hassas alan (parola/jeton) izin listesi (`Audit` allowlist) ve SQLite değişmezlik tetikleyicileri.
- **Kabul ve Test Ölçütleri:** `AC-25.1`: Parola sıfırlama kaydında parola metninin veya özetinin `audit_logs` içinde kesinlikle bulunmaması.

---

## 5. Eleştirilen Ekran Akışlarının Sadeleştirilmiş Tasarımı ve Veri Modeli (`1:N` / `N:M`) Karşılaştırması (`(d)`)

### 5.1. Çok Okullu, Sıfır Hardcoding, Üst İstatistikli ve Sekmeli "5 Ekranlı Tümden Gelim" Mimarisi
Mevcut RC2 `/admin` ekranında hesaplar, işletmeler, dönemler, bağlantılar ve atamalar tek uzun sayfada alt alta dizildiği için Oğuzhan Hoca tarafından *"Neden her şeyi tek bir ekrana koydunuz, çok karmaşık!"* diyerek eleştirilmiştir. Ayrıca sistemin **başka okullara da pazarlanabilir (satılabilir)** olması için okulun, alanların (*Bilişim*, *Elektrik* veya başka okul türlerinde *Sayısal*, *Sözel* vb.), sınıf kategorilerinin (*ATP*, *AMP*, *MESEM* vb.) ve sınıfların **kesinlikle kod içine gömülmemesi (`sıfır hardcoding`)**, tamamının yönetici tarafından tanımlanması ve **her sayfanın en üstünde o seviyenin canlı öğrenci/staj yerleşim istatistiğinin** (`Toplam Öğrenci | Staj Yeri Bulan | Staj Yeri Bulamayan`) görünmesi istenmiştir:

```mermaid
flowchart LR
    E1["1. Ekran: Okullar (Çoklu Okul)<br/>──────────────────<br/>📊 Üst İstatistik: Tüm Okullar Toplamı<br/>🏫 SBİST MTAL (+ Yeni Okul Ekle)"]
    E2["2. Ekran: Seçili Okulun Alanları<br/>──────────────────<br/>📊 Üst İstatistik: Okuldaki Bütün Alanların<br/>Toplam Öğr | Staj Bulan | Bulamayan<br/>📦 Bilişim · 📦 Elektrik ... (+ Alan Ekle)"]
    E3["3. Ekran: Alan İçi Üst Sekmeli (Tab) Panel<br/>──────────────────<br/>📊 Üst İstatistik: Seçili Alanın Toplamı<br/>🗂️ Sekmeler: [① Sınıflar] [② Öğretmenler]<br/>[③ İşletmeler] [④ Veliler] [⚙️ Kategoriler]"]
    E4["4. Ekran: Sınıf Öğrenci Tablosu (12/A)<br/>──────────────────<br/>📊 Üst İstatistik: [19 Öğr] [17 Bulan] [2 Boşta]<br/>Öğrenci | No | İşletme | Koord. | Velisi | Tel<br/>(+ Tek Adımda Öğrenci+Veli Ekle · [Düz] [Arşiv])"]
    E5["5. Ekran: Öğrenci Kartı & History<br/>──────────────────<br/>👤 Cüneyt Ulu · 392 · 12/A ATP<br/>🏢 Aktif İşletme: Salih Bilişim<br/>📜 History (Kronolojik Staj, Yoklama,<br/>Haftalık Rapor ve Ziyaret Geçmişi)"]

    E1 -->|"Okul Seç"| E2
    E2 -->|"Alan Seç"| E3
    E3 -->|"Sınıflar Sekmesi -> Sınıf Seç"| E4
    E4 -->|"[Düz] / Detay Tıkla"| E5
```

### 5.2. Sıfır Hardcoding Katalog ve Seçim Kutusu (`<select>`) Akışı (`UC-04A` -> `UC-04B` -> `UC-05A` -> `UC-05B`)
1. **Başka Okullara Pazarlanabilir Dinamik Tanımlama (Yalnız `admin` — Hiçbir Sabit Kodlama Yok):**
   - **Okul (`schools`):** Yönetici istediği okulu oluşturur (ör. `SBİST MTAL` veya başka bir meslek/Anadolu lisesi).
   - **Alan / Bölüm (`departments`):** Seçili okula özgü alanlar yönetici tarafından eklenir (ör. Meslek lisesinde *Bilişim Teknolojileri*, *Elektrik-Elektronik*; Anadolu lisesinde *Sayısal*, *Sözel* — kodda sabit liste yoktur!).
   - **Sınıf Kategorisi / Program Türü (`class_categories`):** Okula özgü sınıf ayrımları (`ATP`, `AMP`, `MESEM`, `Yabancı Dil Ağırlıklı` vb.) kodda `ENUM`/`CHECK` ile kilitlenmez; yönetici tarafından tanımlanır (`UC-05A`).
   - **Sınıf (`school_classes`):** Alan ve dinamik kategori seçilerek şube (`12/A`, `12/B`) oluşturulur (`UC-05B`).
2. **Üst Sekmeli (`Top Tabs`) Arayüz Düzeni:**
   - Her şeyi alt alta tek sayfaya yığmak yerine, alan/okul yönetiminde üstte **ana sekmeler (`Tabs`)** yer alır: **`[ Sınıflar ]`**, **`[ Öğretmenler ]`**, **`[ İşletmeler ]`**, **`[ Veliler ]`**, **`[ Dönem ve Kategoriler ]`**. Kullanıcı hangi sekmeye tıklarsa ekranda yalnız o sekmenin sade tablosu ve `+ Yeni Ekle` formu açılır.
3. **Her Sayfada Üst İstatistik Kutuları (`UC-14A` — Dinamik Toplama / Roll-up):**
   - **2. Ekranda (Alanlar görünümü):** Okuldaki *bütün alanların* (Elektrik + Bilişim + Makine vb. tamamının) toplam öğrenci sayısı, staj yeri bulan (aktif `internships` kaydı olan) öğrenci sayısı ve henüz staj yeri bulamayan öğrenci sayısı üstteki 3 kutuda canlı hesaplanır.
   - **3. Ekranda (Bilişim Alanı içi):** Yalnız *Bilişim* alanındaki sınıfların toplamı üstte görünür.
   - **4. Ekranda (`12/A` Sınıfı içi):** Yalnız `12/A` sınıfının toplamı (`[19 Öğrenci] | [17 Staj Buldu] | [2 Bulamadı]`) üstte görünür.
4. **Öğrenci Formunda `<select>` Kullanımı (`UC-08`):**
   - Öğrenci formunda serbest yazı (`<input type="text">`) kaldırılır; tanımlanan Alan ve Sınıf açılır kutudan (`<select>`) seçilir ve yazım hataları kökünden engellenir.

### 5.3. Öğrenci ve Veli Kayıt / Eşleştirme Akışı (Sadeleştirilmiş Formlar)

| Form / Ekran | Yalnızca İstenen Alanlar (Gereksiz Alanlar Gizli) | Akıllı Doğrulama ve Otomasyon Kuralları |
|---|---|---|
| **Öğrenci Kayıt Formu (`UC-08`)** | 1. Mesleki Alan (`<select>`)<br/>2. Sınıf & Program (`<select>` ör. `12/A ATP`)<br/>3. Ad Soyad (ör. `Cüneyt Ulu`)<br/>4. Öğrenci Numarası (ör. `392`)<br/>5. E-posta Adresi (zorunlu)<br/>6. Öğrenci Cep Tel (`5XXXXXXXXX`, opsiyonel)<br/>7. İlk Parola (`[Parola Üret]` butonuyla otomatik dolu) | - Kullanıcı adı otomatik önerilir (`ogr.392`).<br/>- Parola yöneticinin elle 12 karakter saymasına gerek kalmadan `Password Generator` ile tek tıkta üretilir.<br/>- *(Karar `OK-01` B seçilirse alt satırda Veli Cep Tel `5XXXXXXXXX` alanı da yer alır).* |
| **Veli Kayıt & Öğrenci Eşleştirme Formu (`UC-09` + `UC-09A`)** | 1. **Veli Cep Telefonu (`5XXXXXXXXX`)** *(başında `0` yok — ilk alan!)*<br/>2. **Veli Ad Soyad** *(telefon kayıtlıysa DB'den otomatik gelir ve kilitlenir!)*<br/>3. **Kimin Velisi? — Öğrenci Seçimi** *(Çoklu seçilebilir arama/selectbox; seçilince `392 · Cüneyt Ulu · 12/A ATP · Bilişim` bilgi kartı açılır)*<br/>4. Veli E-posta *(İsteğe bağlı — "Her velide mail yok")*<br/>5. İlk Parola *(Yalnız yeni velide otomatik üretilir; başında `0` bulunmaz)* | - **`1 Numara = 1 Veli`:** İkinci çocuğu (kardeşi) kaydederken velinin `5XXXXXXXXX` numarası yazıldığında mevcut veli kaydı veritabanından otomatik gelir; yeni şifre/hesap açılmaz, sadece yeni çocuk mevcut veliye eklenir (`1:N`).<br/>- Bir öğrenciye hem annesi hem babası ayrı telefon numaralarıyla veli olarak eklenebilir (`N:1` -> toplamda **`N:M`**). |

### 5.4. Gerçek Veri Modeli (`migrations/001_initial.sql`) ile `1:N` / `N:M` İhtiyaçlarının Karşılaştırması

| Veri Modeli Konusu | 9 Kasım Öğretmen Gereksinimi (`[HOCA]`) | Mevcut SQLite Şeması (`[KOD]` — `001_initial.sql`) | Uyum Durumu ve Gerekli Şema Evrimi (`Migration 003` Hedefi) |
|---|---|---|---|
| **Veli ↔ Öğrenci Çoklu Bağlantısı (`1:N` ve `N:M`)** | Bir velinin birden fazla çocuğu olabilir (`1:N`); bir öğrencinin de birden fazla velisi olabilir (`N:1` -> **`N:M`**). | `CREATE TABLE guardian_students (guardian_id INTEGER NOT NULL REFERENCES guardians(id), student_id INTEGER NOT NULL REFERENCES students(id), PRIMARY KEY(guardian_id, student_id));` | **TAM UYUMLU (`N:M` Hazır):** Mevcut `guardian_students` ara tablosu hem çoklu veliyi hem çoklu çocuğu veritabanı düzeyinde zaten desteklemektedir! |
| **Tekil Veli Telefon Numarası (`1 Numara = 1 Veli`)** | Veli telefon numarası başında `0` olmadan (`5XXXXXXXXX`) tekil anahtar gibi davranmalı; aynı numarayla ikinci veli açılmamalı. | `guardians.phone TEXT NOT NULL DEFAULT ''` (Tekillik `UNIQUE` kısıtı yok; `05xx` / `+905xx` normalize edilmiyor). | **EKSİK (Şema + Kod Güncellemesi Gerekir):** `guardians.phone` alanı `5XXXXXXXXX` (10 rakam) olarak normalize edilmeli ve `CREATE UNIQUE INDEX guardians_phone_unique ON guardians(phone)` eklenmelidir. |
| **E-postasız Veli Kaydı** | Öğrencide e-posta alınmalı ancak *"her velide mail yok"* (`[9/11 16:02]`). | `users.email TEXT NOT NULL COLLATE NOCASE UNIQUE` (Tüm rollerde e-posta zorunlu). | **ÇELİŞİYOR (Şema Güncellemesi Gerekir):** `users.email` alanı `guardian` rolü için `NULL` izinli olmalı (SQLite'ta `UNIQUE` sütun birden fazla `NULL` değere izin verir) ve veli girişinde `5XXXXXXXXX` telefon numarası da kimlik olarak kabul edilmelidir. |
| **Çok Okullu, Sıfır Hardcoding Okul -> Alan -> Kategori -> Sınıf Hiyerarşisi** | Başka okullara da pazarlanabilmesi için Okul, Alan (*Bilişim*, *Elektrik* veya *Sayısal*, *Sözel* vb.), Kategori (*ATP*, *AMP* vb.) ve Sınıf hiçbir sabit kodlama (`hardcode`) olmadan yönetici tarafından oluşturulmalı ve `<select>` ile seçilmeli. | `students.class_name TEXT` ve `students.department TEXT` serbest metin sütunlarıdır; `schools`, `departments`, `class_categories` veya `school_classes` tablosu yoktur. | **EKSİK (Yeni Katalog Tabloları Gerekir — Sıfır Hardcoding):** `schools`, `departments(school_id, name)`, `class_categories(school_id, name)` ve `school_classes(department_id, category_id, name)` tabloları eklenmeli (`ENUM`/`CHECK` ile sabit liste yapılmamalı!); `students` tablosuna `class_id REFERENCES school_classes(id)` bağlanmalıdır. |

### 5.5. Giderilecek Yazım ve Görsel Karmaşıklık Kontrol Listesi
1. **Eski Use Case Görseli Yazım Hataları:** `STS_Use_Case_A4_Yatay (1).pdf` lejantındaki bozuk `<<ecisnd>>` ve `<<Asscladd>>` ifadeleri yeni [STS_USE_CASE_A4_YATAY_V3.svg](file://versions/first/docs/delivery/STS_USE_CASE_A4_YATAY_V3.svg) dosyasında doğru `«include»` ve `«extend»` Türkçe açıklamalarıyla tamamen temizlenmiştir.
2. **Form Karmaşıklığı:** Tek "Yeni hesap oluştur" kutusu yerine rol bazlı sekmeler (`Öğrenci Ekle`, `Veli Ekle/Bağla`, `Öğretmen Ekle`, `İşletme Yetkilisi Ekle`) kullanılmalıdır.
3. **Öğrenci Seçim Önizlemesi:** Veli veya staj eşleştirme kutularında öğrenci seçildiğinde yalnızca isim değil, `Okul No · Sınıf (ATP/AMP) · Alan` bilgisi görünür olmalıdır.

---

## 6. Eski Use Case ile Değişiklik Karşılaştırması ve Öğretmene Sorulacak Net Açık Kararlar (`(e)`)

### 6.1. Eski Use Case (`STS_Use_Case_A4_Yatay (1).pdf` & RC2 `DIAGRAMS.md`) vs Yeni Use Case (`v3.0`) Karşılaştırması

| # | Konu / Bileşen | Eski Drive PDF (`STS_Use_Case_A4_Yatay (1).pdf`) | Önceki RC2 `DIAGRAMS.md` (`UC-01..UC-20`) | Yeni Doğrulanmış Use Case (`v3.0` — `UC-01..UC-25`) |
|---|---|---|---|---|
| 1 | **Veli Yetki Sınırı** | **HATALI:** Veli -> `Öğrenciyi Değerlendir` çizgisi var; Veli kutusunda "Raporları ve değerlendirme sonuçlarını görüntüleme" yazıyor. | Düzeltildi (`UC-10` salt okunur özet), ancak çoklu çocuk ve telefonla tekil veli akışı yoktu. | **TAM DOĞRU:** Veli yalnız `UC-01/02/03` ve `UC-15` (bağlı çocuklarının salt okunur staj yeri ve devam sayısı özeti) ile sınırlandı; çoklu çocuk (`1:N`) açıkça modellendi. |
| 2 | **UML `«include»` Ok Yönleri** | **HATALI:** `Sisteme Giriş Yap --<<include>>--> Kullanıcı Hesaplarını Yönet` gibi ters ve mantıksız ok zincirleri var. | Hiç `«include»` / `«extend»` ilişkisi gösterilmemişti (düz akış şemasıydı). | **TAM DOĞRU (UML 2.5):** Tüm `«include»` okları `Temel UC -> Alt UC` yönünde (`UC-08 -> UC-05`, `UC-09 -> UC-09A`, `UC-16 -> SYS-01` vb.) kuruldu. |
| 3 | **UML `«extend»` İlişkileri** | **HATALI:** `QR ile Yoklama Yap --<<extend>>--> İşletmeyi Değerlendir` ve `PDF/Excel Aktar --<<extend>>--> Haftalık Rapor Hazırla` gibi yanlış hedefler vardı. | Yoktu. | **TAM DOĞRU (UML 2.5):** `UC-24A (CSV İndir) --<<extend>>--> UC-24 (Filtreli Rapor)` ve `UC-08B (Kayıtta Zorunlu Veli) --<<extend>>--> UC-08` olarak doğru koşullarla tanımlandı. |
| 4 | **İşletme Yetkilisi Yetkileri** | **HATALI:** İşletme Yetkilisinden `Devam Kaydı Gir` ve `Öğrenciyi Değerlendir` balonlarına çizgi çekilmemişti! | Düzeltildi (`UC-11`, `UC-16`). | **TAM DOĞRU:** İşletme Yetkilisi `UC-16` (Yoklama) ve `UC-20` (`0–100` Öğrenci Değerlendirme) ile doğrudan ilişkilendirildi. |
| 5 | **Koordinatör Öğretmen Ziyareti** | **EKSİK:** Yan kutuda yazmasına rağmen diyagram içinde `İşletme Ziyareti` kullanım durumu balonu yoktu! | `UC-14` olarak eklendi. | **TAM DOĞRU:** `UC-19` (İşletme Ziyareti ve Gözlem Notu Kaydet) ve `UC-22` (Okul Değerlendirmesi) eksiksiz yer aldı. |
| 6 | **Öğrenci Yoklama Yetkisi** | **HATALI:** Öğrenciden `Devam Kaydı Gir` balonuna çizgi gidiyordu (öğrenci kendi yoklamasını giriyor gibi görünüyordu). | Kaldırıldı. | **TAM DOĞRU:** Öğrenci yoklama giremez (`403`); yalnız `UC-17` (Haftalık Rapor) ve `UC-21` (İşletmeyi Değerlendir) yazma yetkisine sahiptir. |
| 7 | **Okul / Alan / Sınıf (`ATP`-`AMP`) Hiyerarşisi** | **YOKTU.** | **YOKTU** (serbest metin varsayılmıştı). | **EKLENDİ (`UC-04`, `UC-05`, `UC-14`):** SBİST MTAL -> 9 Alan -> `ATP`/`AMP` Sınıflar tümden gelim yapısı eklendi. |
| 8 | **Tekil Veli Telefonu & Otomatik Getirme** | **YOKTU.** | **YOKTU.** | **EKLENDİ (`UC-09`, `UC-09A`):** Başında `0` olmayan `5XXXXXXXXX` tekil numara kontrolü, DB'den otomatik veli getirme ve opsiyonel e-posta eklendi. |
| 9 | **Güvenli Parola Üretici (`Password Generator`)** | **YOKTU.** | **YOKTU.** | **EKLENDİ (`UC-07A`):** Öğrenci/veli/kullanıcı kaydında otomatik parola üretimi eklendi. |
| 10 | **Öğrenci Staj Geçmişi (`History`)** | **YOKTU.** | Yalnız tekil staj detayı vardı. | **EKLENDİ (`UC-14`):** Tahta `4. ekran -> 5. ekran` akışındaki sınıf sayaçları ve öğrenci `History` görünümü eklendi. |
| 11 | **Kapsam Dışı Özellikler (QR, PDF/Excel, E-posta)** | QR yoklama, PDF/Excel ve dış e-posta sanki mevcut sistemin parçasıymış gibi diyagramın merkezindeydi. | Çıkarıldı. | Gerçek kapsam (`CSV` ihracı ve uygulama içi bildirim) korundu; kapsam dışı kalemler uydurulmadı. |
| 12 | **Görsel ve Yazım Kalitesi** | Lejantta `<<ecisnd>>`, `<<Asscladd>>` bozuk metinleri vardı. | Sadece düz Mermaid kutularıydı. | Hem PlantUML (`.puml`), hem Mermaid (`.mmd`), hem de yüksek çözünürlüklü A4 Yatay vektörel `.svg` yazım hatasız üretildi. |

---

### 6.2. Öğretmene Sorulacak Net Açık Kararlar (`OK-01` .. `OK-08`)

> [!WARNING]
> **Mühendislik Dürüstlüğü İlkesi:** 9 Kasım 2026 ders notlarında kendi içinde gerilim taşıyan kurallar sessizce tek tarafa yontulmamıştır. Aşağıdaki sorular Oğuzhan Hoca'ya sunularak kod revizyonuna geçmeden önce kesin onay alınacaktır.

| Karar Kodu | Konu ve Kaynaklardaki Çelişki / Belirsizlik (`[HOCA]` / `[KOD]`) | Seçenek A (Önerilen Esnek Akış) | Seçenek B (Sıkı Zorunlu Akış) | Oğuzhan Hoca'ya Sorulacak Net Soru |
|---|---|---|---|---|
| **`OK-01`** | **Öğrenci Kaydında Tek Adımda Veli Bağlama ve Velisiz Geçici Kayıt İstisnası:**<br/>• Oğuzhan Hoca (`09.11.2026`): *"Binlerce çocuk var; neden öğrenciyi ayrı veliyi ayrı kaydedip sonra tekrar bağlıyorum? Öğrenciyi kaydederken veliyi ekleyeyim, ikinci çocukta telefon yazınca veli adı otomatik gelsin!"* | **Ana Akış (Kesinleşti): Tek Adımda Öğrenci + Veli Kaydı (`UC-08` + `UC-09A`):** Öğrenci ekleme formunun alt kısmında `Veli Cep Telefonu (5XXXXXXXXX)` girilir; kayıtlıysa Veli Ad Soyad DB'den otomatik dolar, değilse yalnız Veli Ad Soyad yazılıp tek tıkla **Öğrenci + Veli + Bağlantı** birlikte kaydedilir. | **İstisna Sorusu:** Nadir durumlarda (ör. nakil gelen öğrencinin veli telefonu o an bilinmiyorsa) "Veli bilgisini daha sonra tamamla" kutucuğuna izin verilsin mi, yoksa veli telefonu her öğrenci kaydında %100 zorunlu mu olsun? | *"Hocam, öğrenci ekleme ekranında Veli Cep Telefonu (`5XXXXXXXXX`) ile tek adımda otomatik veli getirme/kaydetme yapısını kurduk; nakil gibi istisnai durumlarda veli numarası o an yoksa boş geçmeye izin verelim mi, yoksa her öğrencide zorunlu mu olsun?"* |
| **`OK-02`** | **İlk Parola Uzunluğu ve Parola Oluşturucu (`Password Generator`):**<br/>• `[9/11 15:48]`: *"İlk parola 12 karakterden az olmalı"*<br/>• `[9/11 16:02]`: *"Öğrencinin şifresi şifre oluşturucu olmalı (password generate), velinin şifresi başında 0 olmasın"*<br/>• `[KOD]`: Güvenlik politikası en az `12` karakter istiyor. | **8 Karakterli Otomatik İlk Parola + İlk Girişte Değiştirme (veya 8+ Karakter Sınırı):** `Password Generator` başında `0` olmayan, kolay okunur **8 karakterli** (ör. `K7m9P4x2`) ilk parola üretir; minimum sınır `8` karaktere çekilir. | **12 Karakterli Otomatik Parola Üretici:** Güvenlik standardı (`12` karakter) korunur ancak yönetici elle parola yazmaz; `Password Generator` otomatik olarak `4-4-4` gruplu okunabilir 12 karakter üretir. | *"Hocam, forma tek tıkla çalışan Otomatik Şifre Oluşturucu eklediğimizde ilk şifrenin kaç karakter olmasını istersiniz (örneğin başında 0 olmayan 8 karakter mi) ve kullanıcı ilk girişte bu şifreyi değiştirmek zorunda olsun mu?"* |
| **`OK-03`** | **E-postasız Velinin Sisteme Giriş Anahtarı:**<br/>• `[9/11 16:02]`: *"Her velide mail yok"* ve *"Bir numara bir veli (`5XXXXXXXXX`)"*<br/>• `[KOD]`: Giriş ekranı `username` veya `email` bekliyor. | **Telefon Numarası (`5XXXXXXXXX`) ile Doğrudan Giriş:** Giriş ekranındaki tek kutu hem **Cep Telefonunu (`5XXXXXXXXX`)**, hem **Okul No / Kullanıcı Adını**, hem **E-postayı** kabul eder; e-postası olmayan veli doğrudan cep telefonu ve şifresiyle giriş yapar. | Otomatik üretilen kullanıcı adıyla (ör. `veli.506...`) giriş yapılır. | *"Hocam, e-postası olmayan velilerin sisteme doğrudan başında 0 olmadan 10 haneli cep telefonu numarası (`5XXXXXXXXX`) ve şifresiyle giriş yapması uygun mudur?"* |
| **`OK-04`** | **Okuldaki Alanlar ve `ATP` / `AMP` Sınıf Kategorileri:**<br/>• `[9/11 16:00]` & `[16:06]`: *"SBİST 9 alan gelecek... Bilişim Teknolojileri alanı, sınıf ayrımları ATP, AMP vesaire kategoriler"* | Yönetici istediği sayıda Alan ekleyebilir; kurulumda **SBİST MTAL**'in resmi mesleki alanları hazır tohumlanır (seed edilir) ve sınıf oluştururken program türü **`ATP` / `AMP` (ve gerekiyorsa `MESEM`)** açılır listesinden seçilir. | Yalnızca Bilişim Teknolojileri alanı sabit tanımlanır, diğer alanlar boş bırakılır. | *"Hocam, SBİST MTAL altında başlangıçta hazır gelmesini istediğiniz 9 mesleki alanın tam listesi nedir ve sınıf kategorilerinde `ATP` ile `AMP` dışında (`MESEM` veya Dal ayrımı gibi) başka bir kategori olacak mı?"* |
| **`OK-05`** | **Dönem İçinde İşletme Değişikliği ve `History (Geçmiş)` Kuralı:**<br/>• Tahta `5. ekran`: Öğrenci kartının altında **`History (Geçmiş)`** (`01.10 - ...`, `09.11.2026 - ...`) çizilmiştir.<br/>• `[KOD]`: `UNIQUE(student_id, term_id)` aynı dönemde ikinci işletme kaydını engeller (`ADR-10`). | **Aktif Stajı Sonlandırıp Yeni İşletme Atama (`History` Korunarak):** Öğrenci dönem ortasında işletme değiştirirse eski staj kaydı silinmez veya üzerine yazılmaz; eski staj "Tamamlandı/Ayrıldı (`ended_at`)" olarak `History` listesine düşer ve aynı dönemde yeni işletmeyle yeni aktif staj satırı açılır. | Bir dönemde yalnız tek işletme kaydı tutulur. | *"Hocam, 5. ekranda tahtaya çizdiğiniz `History (Geçmiş)` bölümü için; bir öğrenci dönem ortasında işletme değiştirdiğinde eski işletmedeki yoklama/rapor geçmişini koruyup yeni işletmeye geçiş tarihini mi listelemeliyiz?"* |
| **`OK-06`** | **4. Ekrandaki `[Sil]` Butonunun Davranışı (Arşivleme vs Fiziksel Silme):**<br/>• Tahta `4. ekran`: Öğrenci satırının sonunda `[Düz]` ve `[Sil]` kutuları çizilmiştir.<br/>• `[KOD]` (`ADR-08`): Veri kaybını önlemek için fiziksel `DELETE` yerine geri alınabilir **Arşivleme (`archived_at`)** kullanılır. | **Güvenli Arşivleme (Hiç Geçmişi Yoksa Pasife/Arşive Alma):** `[Sil / Arşivle]` butonu geçmiş yoklama ve denetim izlerini bozmadan öğrenciyi aktif sınıf listesinden çıkarıp arşive alır (yönetici isterse geri yükleyebilir). | Hiç staj kaydı olmayan hatalı açılmış öğrenci fiziksel silinir, staj kaydı olan arşivlenir. | *"Hocam, sınıf tablosundaki `[Sil]` işlemi geçmiş yoklama/rapor kayıtlarının kaybolmaması için öğrenciyi aktif listeden kaldırıp 'Arşiv'e mi almalı, yoksa hiç staj kaydı girilmemiş hatalı kayıtları tamamen mi silmeli?"* |
| **`OK-07`** | **Haftalık Raporda İşletme Ön Onayı (`OD-01` Devamı):**<br/>• Koordinatör öğretmen onayı öncesi işletme yetkilisinin sistem üzerinden rapor onaylaması gerekiyor mu? | Mevcut akış korunur: Öğrenci yazar -> Koordinatör Öğretmen onaylar veya düzeltme ister; işletme yetkilisi yoklama ve dönem sonu puanını girer. | Öğrenci -> İşletme Ön Onayı -> Koordinatör Öğretmen Son Onayı (2 aşamalı onay). | *"Hocam, haftalık raporlarda yalnız koordinatör öğretmenin onayı yeterli mi, yoksa işletme yetkilisinin de sistemden ön onay vermesi gerekiyor mu?"* |
| **`OK-08`** | **Resmî Not Ağırlığı ve Devamsızlık Uyarı Eşiği (`OD-02` & `OD-03` Devamı):**<br/>• Raporlarda birleşik dönem sonu puanı ve devamsızlık gün sınırı. | İşletme ve okul puanları `0–100` olarak ayrı gösterilir; `>=1` özürsüz devamsızlık veya `<50` puanda öğretmene inceleme uyarısı çıkar. | Öğretmenin belirleyeceği sabit ağırlık (ör. `%60` işletme + `%40` okul) ve sabit gün eşiği (ör. özürsüz devamsızlık sınırı) uygulanır. | *"Hocam, raporlarda işletme ve okul puanlarını ayrı ayrı göstermek yeterli mi ve devamsızlık uyarı eşiğini kaç gün olarak sabitleyelim?"* |
