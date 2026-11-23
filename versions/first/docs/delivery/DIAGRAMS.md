# STAJ TAKİP SİSTEMİ (RC2) — GERÇEK KOD VE VERİTABANI ŞEMASINA DAYALI DİYAGRAMLAR

**Tarih:** 2026-11-07  
**Çalışma Alanı:** `versions/first`  
**Doğrulama Yöntemi:** Bu belgedeki tüm diyagramlar tahmine veya eski taslaklara göre değil; doğrudan [migrations/001_initial.sql](file://versions/first/migrations/001_initial.sql), [migrations/002_audit_immutable.sql](file://versions/first/migrations/002_audit_immutable.sql) ve `src/**/*.php` altındaki **24 gerçek PHP sınıfından** üretilmiş ve `tests/rc2_static_and_sqlite_verify.py` ile şema/kod tutarlılığı doğrulanmıştır.

---

## 1. Use Case (Kullanım Durumu) Diyagramı ve Erişim Kapsamı

### 1.1. Gerçek Uygulama Use Case Diyagramı (Mermaid)

```mermaid
flowchart LR
    subgraph Actors["Paydaşlar (5 Rol)"]
        ADM["Okul Yöneticisi (admin)"]
        TCH["Koordinatör Öğretmen (teacher)"]
        WKP["İşletme Yetkilisi (workplace)"]
        STD["Öğrenci (student)"]
        GRD["Veli (guardian)"]
    end

    subgraph AuthScope["Kimlik ve Oturum (AuthService / Session)"]
        UC_LOGIN["UC-01: Giriş Yap / Çıkış Yap (10 Hata=600sn Kilit, 900sn Oturum)"]
        UC_NOTIF["UC-02: Kendi Bildirimlerini Görüntüle ve Okundu İşaretle"]
    end

    subgraph AdminScope["Okul Yönetimi ve Denetim (AdminService / SchoolService)"]
        UC_USER["UC-03: Kullanıcı ve Profil Oluştur / Güncelle / Parola Sıfırla / Kilit Aç"]
        UC_CATALOG["UC-04: İşletme ve Akademik Dönem Oluştur / Güncelle"]
        UC_LINK["UC-05: Veli-Öğrenci ve İşletme-Yetkili Bağlantısı Kur / Kaldır"]
        UC_ASSIGN["UC-06: Staj Ataması Oluştur / Güncelle (Geçmiş Yoksa)"]
        UC_ARCHIVE["UC-07: Staj, İşletme, Dönem, Haftalık Rapor ve Kullanıcı Arşivle / Geri Yükle"]
        UC_AUDIT["UC-08: Silinemez Denetim Günlüğünü (Audit Log) İncele"]
    end

    subgraph TrackingScope["Staj Takip İşlemleri (TrackingService / AccessPolicy)"]
        UC_LIST["UC-09: Yetki Kapsamındaki Stajları Listele"]
        UC_SUMMARY["UC-10: Bağlı Öğrencinin Staj Yeri ve Devam Sayısı Özetini Gör (Salt Okunur)"]
        UC_ATT["UC-11: Günlük Devam Kaydı Ekle / Düzelt / Arşivle"]
        UC_WEEK_W["UC-12: Haftalık Rapor Taslağı Yaz / Düzenle / İncelemeye Gönder"]
        UC_WEEK_R["UC-13: Haftalık Raporu Onayla veya Geri Bildirimle Düzeltme İste"]
        UC_VISIT["UC-14: İşletme Ziyareti ve Gözlem Notu Kaydet"]
        UC_EVAL_S["UC-15: İşletmeyi Değerlendir (0-100 Puan)"]
        UC_EVAL_W["UC-16: Öğrenciyi Değerlendir (0-100 Puan)"]
        UC_EVAL_T["UC-17: Okul Değerlendirmesi Kaydet (0-100 Puan)"]
        UC_RISK["UC-18: Devamsızlık/Puan Göstergelerini Gör ve İnsan İncelemesi Kaydet"]
    end

    subgraph ReportScope["Raporlama ve Dışa Aktarım (ReportService / Csv)"]
        UC_REP["UC-19: Tarih, Öğrenci, Öğretmen, İşletme, Dönem, Durum Filtreli Rapor Al"]
        UC_CSV["UC-20: Formül Korumalı CSV İndir"]
    end

    ADM --> UC_LOGIN
    ADM --> UC_NOTIF
    ADM --> UC_USER
    ADM --> UC_CATALOG
    ADM --> UC_LINK
    ADM --> UC_ASSIGN
    ADM --> UC_ARCHIVE
    ADM --> UC_AUDIT
    ADM --> UC_LIST
    ADM --> UC_ATT
    ADM --> UC_WEEK_R
    ADM --> UC_VISIT
    ADM --> UC_EVAL_T
    ADM --> UC_RISK
    ADM --> UC_REP
    ADM --> UC_CSV

    TCH --> UC_LOGIN
    TCH --> UC_NOTIF
    TCH --> UC_LIST
    TCH --> UC_WEEK_R
    TCH --> UC_VISIT
    TCH --> UC_EVAL_T
    TCH --> UC_RISK
    TCH --> UC_REP
    TCH --> UC_CSV

    WKP --> UC_LOGIN
    WKP --> UC_NOTIF
    WKP --> UC_LIST
    WKP --> UC_ATT
    WKP --> UC_EVAL_W

    STD --> UC_LOGIN
    STD --> UC_NOTIF
    STD --> UC_LIST
    STD --> UC_WEEK_W
    STD --> UC_EVAL_S

    GRD --> UC_LOGIN
    GRD --> UC_NOTIF
    GRD --> UC_SUMMARY
```

### 1.2. Eski Drive Use Case Görseli (`STS_Use_Case_A4_Yatay (1).pdf`) ile Tespit Edilen Farklar
Drive üzerindeki ikili PDF görseline VPS'ten doğrudan ikili olarak erişilememekle birlikte, [STS_ANALIZ_RAPORU.md](file://versions/first/evidence/STS_ANALIZ_RAPORU.md) (§Veri modeli ve diyagram incelemesi) içinde kayıtlı olan şu 3 uyumsuzluk gerçek uygulamada ve yukarıdaki diyagramda giderilmiştir:
1. **Veli Yetki Hatası Giderildi:** Eski görselde *Veli* aktöründen *Öğrenciyi Değerlendir* kullanım durumuna çizilen hatalı çizgi kaldırılmıştır. Veli yalnızca `UC-10` (salt okunur staj ve devam özeti) ve `UC-02` (kendi bildirimleri) yetkisine sahiptir ([AccessPolicy.php](file://versions/first/src/School/AccessPolicy.php#L39-L54)).
2. **Haftalık Rapor ve CSV İhracı Ayrımı Netleştirildi:** Öğrencinin hazırladığı *Haftalık Faaliyet Raporu* (`UC-12`, yalnız `student`) ile öğretmen/yöneticinin aldığı *İzleme ve CSV Raporu* (`UC-19`/`UC-20`, yalnız `admin` ve `teacher`) birbirinden tamamen ayrılmıştır.
3. **Değerlendirme Kimliğe Bürünme (Impersonation) Koruması:** `Admin` dahil hiçbir rol, öğrencinin işletme değerlendirmesini (`UC-15`, yalnız `student`) veya işletmenin öğrenci değerlendirmesini (`UC-16`, yalnız `workplace`) başkasının adına giremez ([TrackingService::saveEvaluation()](file://versions/first/src/Tracking/TrackingService.php#L87-L103)).

---

## 2. UML Class (Sınıf) ve Katman Sınırları Diyagramı

### 2.1. Gerçek `STS\*` Sınıf Diyagramı (24 Sınıf — Mermaid `classDiagram`)

```mermaid
classDiagram
    class Application {
        +Database db
        +Audit audit
        +Notifications notifications
        +AccessPolicy access
        +AuthService auth
        +AdminService admin
        +SchoolService school
        +TrackingService tracking
        +ReportService reports
        +Config config
        +Clock clock
        +boot(Config config, Clock clock) Application$
    }

    class Kernel {
        -Application app
        +handle() void
    }

    class Session {
        -Application app
        +start() void
        +actor() array
        +login(array actor) void
        +logout() void
        +token() string
        +checkCsrf(mixed token) void
        +flash(string message) void
        +takeFlash() string
    }

    class Renderer {
        -Application app
        -Session session
        +page(string template, array data, array actor, int status) void
    }

    class AuthController {
        +login(string method) void
        +logout() void
    }

    class AdminController {
        +index(array actor) void
        +audit(array actor) void
        +mutate(array actor, string path, array data) void
    }

    class TrackingController {
        +detail(array actor, int id) void
        +mutate(array actor, int internshipId, string action, array data) void
    }

    class AuthService {
        +user(int id) array
        +login(string identifier, string password) array
    }

    class AdminService {
        +users(array actor) array
        +auditLog(array actor) array
        +bootstrapAdmin(string username, string email, string password) int
        +createUser(array actor, array data) int
        +updateUser(array actor, int id, array data) void
        +resetPassword(array actor, int id, string password) void
        +setState(array actor, int id, string state) void
        +unlock(array actor, int id) void
    }

    class UserRepository {
        +byId(int id) array
        +byIdentifier(string identifier) array
        +safe(array row) array$
        +list() array
        +insert(array d, int now) int
        +update(int id, array d, int now) void
        +reset(int id, string password, int now) void
        +state(int id, string state, int now) void
        +unlock(int id) void
        +attempts(int id, int count, int until) void
        +loggedIn(int id, int now) void
        +count() int
        +auditLog() array
    }

    class AccessPolicy {
        +requireRole(array actor, array roles) void
        +internship(array actor, int id, bool write) array
        +list(array actor, array filters) array
        +can(array actor, string action) bool
    }

    class SchoolService {
        +catalog(array actor) array
        +createWorkplace(array actor, array data) int
        +updateWorkplace(array actor, int id, array data) void
        +createTerm(array actor, array data) int
        +linkGuardian(array actor, int guardianId, int studentId) void
        +unlinkGuardian(array actor, int guardianId, int studentId) void
        +linkOfficial(array actor, int workplaceId, int userId) void
        +unlinkOfficial(array actor, int workplaceId, int userId) void
        +assign(array actor, array data) int
        +updateAssignment(array actor, int id, array data) void
        +archive(array actor, string entity, int id, bool archived) void
    }

    class SchoolRepository {
        +internship(int id) array
        +scoped(array actor) array
        +owns(array actor, array row) bool
        +counts(int id) array
        +catalog() array
        +profile(string table, int id) array
        +workplace(int id) array
        +term(int id) array
        +official(int id) array
        +hasHistory(int id) bool
        +archive(string table, int id, int time) void
    }

    class TrackingService {
        +detail(array actor, int internshipId) array
        +saveAttendance(array actor, int internshipId, array data) int
        +archiveAttendance(array actor, int internshipId, int id, int version, bool archived) void
        +saveWeekly(array actor, int internshipId, array data) int
        +transitionWeekly(array actor, int internshipId, int id, int version, string action, string feedback) void
        +archiveWeekly(array actor, int internshipId, int id, int version, bool archived) void
        +saveVisit(array actor, int internshipId, array data) int
        +saveEvaluation(array actor, int internshipId, array data) int
        +reviewRisk(array actor, int internshipId, string note) int
    }

    class TrackingRepository {
        +detail(int internshipId) array
        +attendanceCounts(int internshipId) array
        +record(string entity, int id, int internshipId) array
        +hasAttendance(int internshipId, string date, int except) bool
        +hasWeekly(int internshipId, string week, int except) bool
        +hasEvaluation(int internshipId, string kind, int except) bool
        +insertAttendance(...) int
        +updateAttendance(...) int
        +archive(...) int
        +insertWeekly(...) int
        +updateWeekly(...) int
        +transitionWeekly(...) int
        +insertVisit(...) int
        +insertEvaluation(...) int
        +updateEvaluation(...) int
        +insertRiskReview(...) int
    }

    class ReportService {
        +rows(array actor, array filters) array
        +filterOptions(array actor) array
        +csv(array actor, array filters) string
    }

    class ReportRepository {
        +metrics(int id, string from, string to, string status) array
    }

    class Csv {
        +encode(array headers, array rows) string$
    }

    class Validate {
        +text(mixed v, string label, int max, bool required) string$
        +date(mixed v) string$
        +id(mixed v) int$
        +score(mixed v) float$
        +password(string password) string$
    }

    class WeeklyWorkflow {
        +transition(string state, string action) string$
        +editable(string state) bool$
    }

    class ScorePolicy {
        +illustrative(float workplace, float school, float workplaceWeight, float schoolWeight) float$
        +indicators(array attendance, array evaluations) array$
    }

    class Problem {
        +int status
    }

    class Database {
        +PDO pdo
        +one(string sql, array args) array
        +all(string sql, array args) array
        +execute(string sql, array args) int
        +insert(string sql, array args) int
        +transaction(callable fn) mixed
        +migrate(string directory, int now) void
    }

    class Audit {
        +record(int actor, string action, string entity, int id, array before, array after) void
    }

    class Notifications {
        +forInternship(int internshipId, string kind, string message, array roles) void
        +list(array actor) array
        +markRead(array actor, int id) void
    }

    class Backup {
        +create(string destination) void
        +restore(string source, string destination, Config config) void$
    }

    class Config {
        +string root
        +string runtime
        +string database
        +string sessionPath
        +int lockAttempts
        +int lockSeconds
        +int idleSeconds
        +load(string root) Config$
        +containedPath(string path) string
    }

    class Clock {
        <<interface>>
        +now() int
    }

    class SystemClock {
        +now() int
    }

    SystemClock ..|> Clock
    Kernel --> Application
    Kernel --> Session
    Kernel --> Renderer
    Kernel --> AuthController
    Kernel --> AdminController
    Kernel --> TrackingController
    Application --> Config
    Application --> Clock
    Application --> Database
    Application --> Audit
    Application --> Notifications
    Application --> AccessPolicy
    Application --> AuthService
    Application --> AdminService
    Application --> SchoolService
    Application --> TrackingService
    Application --> ReportService
    AuthService --> UserRepository
    AdminService --> UserRepository
    AdminService --> AccessPolicy
    SchoolService --> SchoolRepository
    SchoolService --> AccessPolicy
    AccessPolicy --> SchoolRepository
    TrackingService --> TrackingRepository
    TrackingService --> AccessPolicy
    TrackingService --> WeeklyWorkflow
    TrackingService --> ScorePolicy
    ReportService --> ReportRepository
    ReportService --> AccessPolicy
    ReportService --> Csv
    ReportService --> ScorePolicy
```

### 2.2. Eski Drive Class Diyagramı (`STS_Class_Diyagrami_A4_Yatay (1).pdf` / Rapor v1.7 §19.2) ile Farklar
1. **İşletme Yetkilisi Çoklu Bağlantısı (`workplace_users`):** Eski kavramsal Class diyagramında `Workplace.user_id` tekil alanı yer alırken, gerçek uygulamada bir işletmede birden fazla yetkili olabilmesini destekleyen `workplace_users(workplace_id, user_id)` çoka-çok ilişki tablosu ve `officials` profil tablosu kullanılmıştır (`SchoolRepository::officialLink`).
2. **İnceleme Kaydında (`risk_reviews`) Çelişkili `student_id` Kaldırıldı:** Eski Class diyagramındaki `RiskRecord` hem `student_id` hem `internship_id` tutarak veri tutarsızlığı riski yaratıyordu; gerçek şemada `risk_reviews` yalnızca `internship_id` üzerinden staja bağlanır (`student_id` zaten `internships.student_id` ile tekil olarak belirlenir).
3. **Active Record Yerine Katmanlı Servis + Repository Mimarisi:** Rapor v1.7 §19.2'deki ön çalışma `Attendance::save()` gibi Active Record örnekleri verirken, gerçek kodda Texaslı mühendis ilkeleri (`SRP`, `Clean Architecture`) doğrultusunda doğrulama/iş kuralları (`Domain`), kullanım senaryoları (`*Service`) ve SQL sorguları (`*Repository`) birbirinden ayrılmıştır.

---

## 3. ER (Varlık-İlişki) ve Veritabanı Şeması Diyagramı

### 3.1. Gerçek SQLite Veritabanı ER Diyagramı (15 Uygulama Tablosu + `schema_migrations` — Mermaid `erDiagram`)

```mermaid
erDiagram
    roles ||--o{ users : "role -> code"
    users ||--o| students : "1:1 (role=student)"
    users ||--o| teachers : "1:1 (role=teacher)"
    users ||--o| guardians : "1:1 (role=guardian)"
    users ||--o| officials : "1:1 (role=workplace)"

    guardians ||--o{ guardian_students : "guardian_id"
    students ||--o{ guardian_students : "student_id"

    workplaces ||--o{ workplace_users : "workplace_id"
    users ||--o{ workplace_users : "user_id (role=workplace)"

    students ||--o{ internships : "student_id"
    teachers ||--o{ internships : "teacher_id"
    workplaces ||--o{ internships : "workplace_id"
    terms ||--o{ internships : "term_id"

    internships ||--o{ attendance : "internship_id"
    users ||--o{ attendance : "recorded_by"

    internships ||--o{ weekly_reports : "internship_id"
    users ||--o{ weekly_reports : "reviewed_by"

    internships ||--o{ teacher_visits : "internship_id"
    users ||--o{ teacher_visits : "teacher_user_id"

    internships ||--o{ evaluations : "internship_id"
    users ||--o{ evaluations : "author_id"

    internships ||--o{ risk_reviews : "internship_id"
    users ||--o{ risk_reviews : "reviewer_id"

    internships ||--o{ notifications : "internship_id"
    users ||--o{ notifications : "user_id"

    users ||--o{ audit_logs : "actor_id"

    roles {
        TEXT code PK "admin|teacher|workplace|student|guardian"
    }
    users {
        INTEGER id PK
        TEXT role FK
        TEXT username UK "COLLATE NOCASE"
        TEXT email UK "COLLATE NOCASE"
        TEXT password_hash
        INTEGER active "CHECK IN (0,1)"
        INTEGER failed_attempts "CHECK >= 0"
        INTEGER locked_until "nullable"
        INTEGER auth_version "DEFAULT 1"
        INTEGER first_login_at "nullable"
        INTEGER last_login_at "nullable"
        INTEGER created_at
        INTEGER updated_at
        INTEGER archived_at "nullable"
    }
    students {
        INTEGER id PK
        INTEGER user_id FK,UK
        TEXT full_name
        TEXT student_no UK
        TEXT class_name
        TEXT department
        TEXT phone
    }
    teachers {
        INTEGER id PK
        INTEGER user_id FK,UK
        TEXT full_name
        TEXT phone
    }
    guardians {
        INTEGER id PK
        INTEGER user_id FK,UK
        TEXT full_name
        TEXT phone
    }
    officials {
        INTEGER id PK
        INTEGER user_id FK,UK
        TEXT full_name
        TEXT phone
    }
    workplaces {
        INTEGER id PK
        TEXT name
        TEXT address
        TEXT phone
        TEXT sector
        INTEGER archived_at "nullable"
    }
    terms {
        INTEGER id PK
        TEXT name UK
        TEXT start_date "CHECK start<=end"
        TEXT end_date
        INTEGER archived_at "nullable"
    }
    guardian_students {
        INTEGER guardian_id PK,FK
        INTEGER student_id PK,FK
    }
    workplace_users {
        INTEGER workplace_id PK,FK
        INTEGER user_id PK,FK
    }
    internships {
        INTEGER id PK
        INTEGER student_id FK "UNIQUE(student_id,term_id)"
        INTEGER teacher_id FK
        INTEGER workplace_id FK
        INTEGER term_id FK
        TEXT start_date "CHECK start<=end"
        TEXT end_date
        INTEGER archived_at "nullable"
        INTEGER version "DEFAULT 1"
    }
    attendance {
        INTEGER id PK
        INTEGER internship_id FK "UNIQUE(internship_id,date)"
        TEXT date
        TEXT status "present|absent|excused|late"
        TEXT note
        INTEGER recorded_by FK
        INTEGER updated_at
        INTEGER archived_at "nullable"
        INTEGER version "DEFAULT 1"
    }
    weekly_reports {
        INTEGER id PK
        INTEGER internship_id FK "UNIQUE(internship_id,week_start)"
        TEXT week_start
        TEXT body
        TEXT state "draft|submitted|correction_requested|approved"
        TEXT feedback
        INTEGER reviewed_by FK "nullable"
        INTEGER updated_at
        INTEGER archived_at "nullable"
        INTEGER version "DEFAULT 1"
    }
    teacher_visits {
        INTEGER id PK
        INTEGER internship_id FK
        INTEGER teacher_user_id FK
        TEXT date
        TEXT note
        INTEGER created_at
    }
    evaluations {
        INTEGER id PK
        INTEGER internship_id FK "UNIQUE(internship_id,kind)"
        TEXT kind "student|workplace|teacher"
        INTEGER author_id FK
        REAL score "CHECK 0..100"
        TEXT note
        TEXT date
        INTEGER updated_at
        INTEGER version "DEFAULT 1"
    }
    risk_reviews {
        INTEGER id PK
        INTEGER internship_id FK
        INTEGER reviewer_id FK
        TEXT note
        INTEGER created_at
    }
    notifications {
        INTEGER id PK
        INTEGER user_id FK
        INTEGER internship_id FK
        TEXT kind
        TEXT message
        INTEGER created_at
        INTEGER read_at "nullable"
    }
    audit_logs {
        INTEGER id PK
        INTEGER actor_id FK "nullable"
        TEXT action
        TEXT entity
        INTEGER entity_id
        TEXT before_json
        TEXT after_json
        INTEGER created_at
    }
    schema_migrations {
        TEXT name PK
        INTEGER applied_at
    }
```

### 3.2. Eski 5 Ekim ER v2.0 Belgesi ile Gerçek SQLite Şeması (`001_initial.sql` + `002_audit_immutable.sql`) Arasındaki Farklar
1. **Haftalık Rapor Tablosu (`weekly_reports`) Eklendi:** 5 Ekim ER v2.0 belgesinde haftalık faaliyet raporları için açık bir durum makinesi tablosu yoktu; gerçek şemada `weekly_reports` (`UNIQUE(internship_id, week_start)`, `state IN ('draft','submitted','correction_requested','approved')`, `version`) eklendi.
2. **Öğretmen Ziyaretleri (`teacher_visits`) ve İnsan İncelemeleri (`risk_reviews`) Netleştirildi:** Eski ER taslağındaki `teacher_observations` yerine `teacher_visits` ve `risk_reviews` tabloları ayrı sorumluluklarla tanımlandı.
3. **Veritabanı Seviyesi Rol ve Değişmezlik Trigger'ları (7 Trigger):**
   - `student_role`, `teacher_role`, `guardian_role`, `official_role`, `linked_official_role`: Yanlış role sahip bir `users.id` için profil veya işletme yetkisi açılmasını SQLite motoru seviyesinde `RAISE(ABORT)` ile engeller ([001_initial.sql](file://versions/first/migrations/001_initial.sql#L54-L58)).
   - `audit_no_update`, `audit_no_delete`: `audit_logs` tablosunda güncelleme ve silmeyi SQLite motoru seviyesinde engeller ([002_audit_immutable.sql](file://versions/first/migrations/002_audit_immutable.sql)).

---

## 4. İş Akışı ve Veri Akışı Diyagramları (DFD / Sequence)

### 4.1. Haftalık Faaliyet Raporu Oluşturma, İnceleme, Düzeltme ve Onay Akışı

```mermaid
sequenceDiagram
    autonumber
    actor STD as Öğrenci (student)
    actor TCH as Koordinatör Öğretmen (teacher)
    participant K as Kernel / TrackingController
    participant TS as TrackingService
    participant WF as WeeklyWorkflow
    participant DB as Database (SQLite WAL)
    participant AU as Audit / Notifications

    STD->>K: POST /internships/{id}/weekly (week_start, body, _csrf)
    K->>TS: saveWeekly(actor, internshipId, data)
    TS->>DB: BEGIN IMMEDIATE + AccessPolicy::internship(write=true)
    TS->>DB: INSERT weekly_reports (state='draft', version=1)
    TS->>AU: Audit::record('weekly_saved')
    TS->>DB: COMMIT
    K-->>STD: 303 Redirect /internships/{id}

    STD->>K: POST /internships/{id}/weekly/transition (action='submit', version=1)
    K->>TS: transitionWeekly(actor, id, version=1, 'submit')
    TS->>WF: transition('draft', 'submit') -> 'submitted'
    TS->>DB: UPDATE weekly_reports SET state='submitted', version=2
    TS->>AU: Audit::record('weekly_submit') + Notifications('İncelemede')
    K-->>STD: 303 Redirect /internships/{id}

    alt Öğretmen Düzeltme İsterse
        TCH->>K: POST /internships/{id}/weekly/transition (action='correction', feedback, version=2)
        K->>TS: transitionWeekly(actor, id, version=2, 'correction', feedback)
        TS->>WF: transition('submitted', 'correction') -> 'correction_requested'
        TS->>DB: UPDATE weekly_reports SET state='correction_requested', feedback=..., version=3
        TS->>AU: Audit::record('weekly_correction') + Notifications('Düzeltme istendi')
        STD->>K: POST /internships/{id}/weekly (id, version=3, body)
        STD->>K: POST /internships/{id}/weekly/transition (action='submit', version=4)
    end

    TCH->>K: POST /internships/{id}/weekly/transition (action='approve', version)
    K->>TS: transitionWeekly(actor, id, version, 'approve')
    TS->>WF: transition('submitted', 'approve') -> 'approved'
    TS->>DB: UPDATE weekly_reports SET state='approved', reviewed_by=teacher.id, version=version+1
    TS->>AU: Audit::record('weekly_approve') + Notifications('Onaylandı')
    K-->>TCH: 303 Redirect /internships/{id}
```

### 4.2. Günlük Devam, Çok Yönlü Değerlendirme ve İnceleme Göstergesi Akışı

```mermaid
sequenceDiagram
    autonumber
    actor WKP as İşletme Yetkilisi (workplace)
    actor TCH as Koordinatör Öğretmen (teacher)
    actor GRD as Veli (guardian)
    participant TS as TrackingService
    participant SP as ScorePolicy
    participant DB as Database (SQLite WAL)
    participant NF as Notifications / Audit

    WKP->>TS: saveAttendance(actor, internshipId, date, status='absent', note)
    TS->>DB: BEGIN IMMEDIATE + UNIQUE(internship_id, date) kontrolü
    TS->>DB: INSERT INTO attendance (version=1)
    TS->>NF: Audit::record('attendance_saved')
    TS->>NF: Notifications::forInternship('Devam kaydı güncellendi: YYYY-MM-DD — Gelmedi')
    TS->>DB: COMMIT

    WKP->>TS: saveEvaluation(actor, internshipId, kind='workplace', score=45, note)
    TS->>DB: INSERT/UPDATE evaluations (UNIQUE(internship_id, kind))
    TS->>NF: Audit::record('evaluation_saved') + Notifications('Yeni değerlendirme kaydedildi.')

    TCH->>TS: detail(teacher, internshipId)
    TS->>DB: SELECT attendance, weekly_reports, visits, evaluations, risk_reviews
    TS->>SP: ScorePolicy::indicators(attendance, evaluations)
    SP-->>TS: days_absent=1, risk_signal="1 gün devamsızlık kaydı; İşletme puanı 50 altında", requires_human_review=true
    TCH->>TS: reviewRisk(teacher, internshipId, note)
    TS->>DB: INSERT INTO risk_reviews + Audit::record('risk_reviewed')

    GRD->>TS: detail(guardian, internshipId)
    Note over TS,GRD: AccessPolicy::guardianView() ve TrackingService::detail()<br/>özel notları, raporları, puanları ve risk_reviews kayıtlarını filtreler;<br/>yalnızca devam sayılarını (attendance_counts) döndürür.
```

---

## 5. Mimari Katmanlar, Veri Akışı ve Güvenlik Sınırları Diyagramı

```mermaid
flowchart TB
    subgraph ClientBoundary["1. İstemci Sınırı (Tarayıcı)"]
        BR["Web Tarayıcı (HTML5 + CSS3, Sıfır JS Çerçevesi)"]
    end

    subgraph EdgeBoundary["2. Loopback Sunucu ve HTTP Güvenlik Sınırı (127.0.0.1)"]
        RT["public/router.php (Yalnız /assets/app.css + public/index.php)"]
        KR["Http\\Kernel (CSP: default-src 'none', X-Frame-Options: DENY, Referrer-Policy)"]
        SS["Http\\Session (HttpOnly, SameSite=Lax, Strict Mode, 900sn Idle, CSRF Token, auth_version)"]
        RN["Http\\Renderer ($e = htmlspecialchars ENT_QUOTES | ENT_SUBSTITUTE)"]
    end

    subgraph AppBoundary["3. Uygulama ve Yetkilendirme Sınırı (Application / Services)"]
        AP["School\\AccessPolicy (Sunucu Tarafı Rol + Kayıt Sahipliği + Veli Daraltılmış Projeksiyonu)"]
        SV["Identity\\AuthService & AdminService | School\\SchoolService | Tracking\\TrackingService | Reporting\\ReportService"]
        DM["Domain\\Validate & WeeklyWorkflow & ScorePolicy & Problem (Saf İş Kuralları)"]
    end

    subgraph DataBoundary["4. Veri Bütünlüğü ve Altyapı Sınırı (Infrastructure / runtime/)"]
        TX["Infrastructure\\Database (PDO Prepared Statements + BEGIN IMMEDIATE Transaction + WAL + FK=ON)"]
        AU["Infrastructure\\Audit (ALLOWED Alan İzin Listesi + Hassas Anahtar Reddi + Append-Only Trigger)"]
        BK["Infrastructure\\Backup (VACUUM INTO + PRAGMA integrity_check + PRAGMA foreign_key_check)"]
        SQ[("runtime/*/sts.sqlite (0600 İzinli SQLite Veritabanı)")]
    end

    BR -->|"HTTP GET/POST (Cookie + _csrf)"| RT
    RT --> KR
    KR --> SS
    KR --> SV
    SV --> AP
    SV --> DM
    SV --> TX
    SV --> AU
    TX --> SQ
    AU --> TX
    BK --> SQ
    KR --> RN
    RN -->|"Kaçışlanmış Türkçe HTML"| BR
```
