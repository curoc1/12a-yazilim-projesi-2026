<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $detail
 * @var array $schoolClasses
 * @var array $teachers
 * @var array $workplaces
 * @var array $terms
 * @var string $today
 * @var int $now
 * @var callable $e
 * @var callable $dateFmt
 * @var callable $phoneFmt
 * @var callable $statusMeta
 * @var string $csrfField
 */
$isAdmin = ($actor['role'] ?? '') === 'admin';
$student = $detail['student'];
$guardian = $detail['guardian'];
$active = $detail['active_internship'];
$history = $detail['history'];
$studentId = (int) $student['id'];
$currentUrl = '/students/' . $studentId;
$studentLocked = $student['locked_until'] !== null && (int) $student['locked_until'] > $now;
$guardianLocked = $guardian['locked_until'] !== null && (int) $guardian['locked_until'] > $now;

$defaultTerm = null;
foreach ($terms as $t) {
    if (!empty($t['is_current'])) {
        $defaultTerm = $t;
        break;
    }
}
if ($defaultTerm === null && $terms !== []) {
    $defaultTerm = $terms[0];
}
?>

<div class="page-head profile-heading">
    <span class="profile-heading__icon" aria-hidden="true"><i class="icon icon--user"></i></span>
    <div class="profile-heading__identity">
        <p class="entity-label">Öğrenci profili</p>
        <?php
        $guide = ['Bu öğrenciye ait kayıtlar', 'Devam takviminde gün gün yoklamayı, Geçmiş bölümünde önceki yerleştirmeleri görebilirsiniz. Aktif stajın rapor ve değerlendirmeleri Staj Takip Dosyası’ndadır.'];
        ?>
        <div class="heading-with-guide">
            <h1 class="page-head__title">
                <?= $e($student['full_name']) ?>
                <span class="pill pill--neutral mono">No: <?= $e($student['student_no']) ?></span>
                <?php if ($active !== null): ?>
                    <span class="pill pill--success">İşletmede</span>
                <?php else: ?>
                    <span class="pill pill--warning">İşletmesiz</span>
                <?php endif; ?>
                <?php if ($student['archived_at'] !== null): ?>
                    <span class="pill pill--neutral">Arşivli</span>
                <?php elseif (empty($student['active'])): ?>
                    <span class="pill pill--warning">Pasif Hesap</span>
                <?php endif; ?>
            </h1>
            <?php require __DIR__ . '/page_guide.php'; ?>
        </div>
        <p class="page-head__sub">
            <?= $e($student['school_name']) ?> · <?= $e($student['department_name']) ?> · <?= $e($student['class_name']) ?> (<?= $e($student['category_name']) ?>)
        </p>
    </div>
    <?php if (in_array($actor['role'], ['admin', 'teacher'], true)): ?>
        <div class="page-head__actions">
            <a class="btn btn--outline btn--sm" href="/classes/<?= $e((int) $student['class_id']) ?>">Sınıf Listesine Dön</a>
        </div>
    <?php endif; ?>
</div>

<nav class="section-links no-print" aria-label="Profil bölümleri">
    <a href="#assign">Staj durumu</a>
    <a href="#attendance-calendar">Devam takvimi</a>
    <a href="#guardian">Veli bilgileri</a>
    <a href="#history">Geçmiş</a>
</nav>

<div class="detail-grid">
    <!-- Left Column: Active Internship & Transfer / Assign -->
    <div class="detail-col">
        <section class="panel" id="assign">
            <div class="panel__head">
                <div class="heading-with-guide">
            <h2 class="panel__title">Aktif Staj Durumu</h2>
            <?php
            $guide = ['İşletme değişikliği', 'Öğrencinin staj yeri dönem içinde değişirse nakil işlemi eski kaydı Geçmiş bölümünde saklar ve yeni işletme için ayrı staj kaydı açar.', 'internship-transfer-guide'];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
                <?php if ($active !== null): ?>
                    <a class="btn btn--primary btn--sm" href="/internships/<?= $e((int) $active['id']) ?>">Staj Takip Dosyasını Aç</a>
                <?php endif; ?>
            </div>

            <?php if ($active !== null): ?>
                <dl class="meta-list meta-list--two">
                    <div><dt>İşletme</dt><dd><strong><?= $e($active['workplace_name']) ?></strong></dd></div>
                    <div><dt>Koordinatör Öğretmen</dt><dd><?= $e($active['teacher_name']) ?></dd></div>
                    <div><dt>Dönem</dt><dd><?= $e($active['term_name']) ?></dd></div>
                    <div><dt>Tarih Aralığı</dt><dd><?= $e($dateFmt($active['start_date'])) ?> – <?= $e($dateFmt($active['end_date'])) ?></dd></div>
                </dl>

                <?php if ($isAdmin): ?>
                    <details class="sub-collapsible">
                        <summary class="btn btn--outline btn--sm">İşletme Değiştir (Dönem İçi Nakil)</summary>
                        <div class="sub-collapsible__body">
                            <p class="field__hint">Mevcut staj kaydı geçmişe aktarılır. Yeni işletme için ayrı bir staj kaydı açılır.</p>
                            <form method="post" action="/students/<?= $e($studentId) ?>/transfer" class="form-grid">
                                <?= $csrfField ?>
                                <div class="field field--span-2">
                                    <label class="field__label" for="tr-wp">Yeni İşletme *</label>
                                    <select id="tr-wp" class="input" name="workplace_id" required>
                                        <option value="">İşletme seçiniz…</option>
                                        <?php foreach ($workplaces as $wp): ?>
                                            <option value="<?= $e((int) $wp['id']) ?>" <?= (int) $wp['id'] === (int) $active['workplace_id'] ? 'selected' : '' ?>>
                                                <?= $e($wp['name']) ?> (Aktif: <?= $e((int) ($wp['active_intern_count'] ?? 0)) ?>/<?= $e((int) $wp['quota'] > 0 ? $wp['quota'] : '∞') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field field--span-2">
                                    <label class="field__label" for="tr-teacher">Koordinatör Öğretmen</label>
                                    <select id="tr-teacher" class="input" name="teacher_id">
                                        <?php foreach ($teachers as $t): ?>
                                            <?php if (!empty($t['active']) && $t['archived_at'] === null): ?>
                                                <option value="<?= $e((int) $t['id']) ?>" <?= (int) $t['id'] === (int) $active['teacher_id'] ? 'selected' : '' ?>>
                                                    <?= $e($t['full_name']) ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label class="field__label" for="tr-ended">Önceki Staj Kapanış Tarihi *</label>
                                    <input id="tr-ended" class="input" type="date" name="ended_at" value="<?= $e($today) ?>" required>
                                </div>
                                <div class="field">
                                    <label class="field__label" for="tr-start">Yeni Staj Başlangıç Tarihi *</label>
                                    <input id="tr-start" class="input" type="date" name="start_date" value="<?= $e($today) ?>" required>
                                </div>
                                <div class="field">
                                    <label class="field__label" for="tr-end">Yeni Staj Bitiş Tarihi *</label>
                                    <input id="tr-end" class="input" type="date" name="end_date" value="<?= $e($active['end_date']) ?>" required>
                                </div>
                                <div class="field field--span-2">
                                    <label class="field__label" for="tr-reason">Değişiklik / Nakil Nedeni *</label>
                                    <input id="tr-reason" class="input" type="text" name="end_reason" maxlength="500" required placeholder="Örn. İşletme değişikliği talebi / alan uyumu">
                                </div>
                                <div class="form-actions field--full">
                                    <button type="submit" class="btn btn--primary">Nakil İşlemini Kaydet</button>
                                </div>
                            </form>
                        </div>
                    </details>
                <?php endif; ?>

            <?php else: ?>
                <div class="empty-state empty-state--compact">
                    <p>Bu öğrenci için şu anda aktif bir staj yerleştirmesi bulunmamaktadır.</p>
                </div>

                <?php if ($isAdmin && !empty($student['active']) && $student['archived_at'] === null): ?>
                    <?php if ($workplaces === [] || $teachers === [] || $terms === []): ?>
                        <div class="alert alert--warning">
                            <span class="alert__text">Staj yerleştirmesi yapabilmek için okulda en az bir aktif dönem, koordinatör öğretmen ve işletme tanımlı olmalıdır.</span>
                        </div>
                    <?php else: ?>
                        <form method="post" action="/students/<?= $e($studentId) ?>/assign" class="form-grid form-top-gap">
                            <?= $csrfField ?>
                            <div class="field field--span-2">
                                <label class="field__label" for="as-wp">İşletme *</label>
                                <select id="as-wp" class="input" name="workplace_id" required>
                                    <option value="">İşletme seçiniz…</option>
                                    <?php foreach ($workplaces as $wp): ?>
                                        <option value="<?= $e((int) $wp['id']) ?>">
                                            <?= $e($wp['name']) ?> (Aktif: <?= $e((int) ($wp['active_intern_count'] ?? 0)) ?>/<?= $e((int) $wp['quota'] > 0 ? $wp['quota'] : '∞') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label class="field__label" for="as-teacher">Koordinatör Öğretmen *</label>
                                <select id="as-teacher" class="input" name="teacher_id" required>
                                    <option value="">Öğretmen seçiniz…</option>
                                    <?php foreach ($teachers as $t): ?>
                                        <?php if (!empty($t['active']) && $t['archived_at'] === null): ?>
                                            <option value="<?= $e((int) $t['id']) ?>"><?= $e($t['full_name']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label class="field__label" for="as-term">Dönem *</label>
                                <select id="as-term" class="input" name="term_id" required>
                                    <?php foreach ($terms as $t): ?>
                                        <option value="<?= $e((int) $t['id']) ?>" <?= $defaultTerm && (int) $t['id'] === (int) $defaultTerm['id'] ? 'selected' : '' ?>>
                                            <?= $e($t['name']) ?> (<?= $e($dateFmt($t['start_date'])) ?>–<?= $e($dateFmt($t['end_date'])) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label class="field__label" for="as-start">Başlangıç Tarihi *</label>
                                <input id="as-start" class="input" type="date" name="start_date" value="<?= $e($defaultTerm['start_date'] ?? $today) ?>" required>
                            </div>
                            <div class="field">
                                <label class="field__label" for="as-end">Bitiş Tarihi *</label>
                                <input id="as-end" class="input" type="date" name="end_date" value="<?= $e($defaultTerm['end_date'] ?? $today) ?>" required>
                            </div>
                            <div class="form-actions field--full">
                                <button type="submit" class="btn btn--primary">İşletmeye Yerleştir</button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="panel" id="guardian">
            <div class="panel__head">
                <div class="heading-with-guide">
            <h2 class="panel__title">Veli Bilgileri</h2>
            <?php
            $guide = ['Kardeşler nasıl eşleşir?', 'Kardeşler aynı veli telefonu üzerinden tek hesaba bağlanır. Yeni bir öğrenci kaydında kayıtlı veli numarasını girmek yeterlidir.', 'guardian-matching-guide'];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
                <span class="pill <?= !empty($guardian['active']) ? 'pill--success' : 'pill--warning' ?>">
                    <?= !empty($guardian['active']) ? 'Aktif Hesap' : 'Pasif Hesap' ?>
                </span>
            </div>
            <dl class="meta-list meta-list--two">
                <div><dt>Velinin adı soyadı</dt><dd><strong><?= $e($guardian['full_name']) ?></strong></dd></div>
                <div><dt>Giriş telefonu</dt><dd><code class="mono"><?= $e($guardian['phone']) ?></code> <span class="cell-sub">(<?= $e($phoneFmt($guardian['phone'])) ?>)</span></dd></div>
            </dl>
            <?php if (!empty($guardian['siblings'])): ?>
                <div class="siblings-box">
                    <span class="siblings-box__label">Aynı Veliye Bağlı Diğer Öğrenciler (<?= $e((int) $guardian['sibling_count']) ?>):</span>
                    <div class="chip-group">
                        <?php foreach ($guardian['siblings'] as $sib): ?>
                            <?php if (in_array($actor['role'], ['admin', 'teacher'], true)): ?>
                                <a class="chip-link" href="/students/<?= $e((int) $sib['student_id']) ?>">
                                    <?= $e($sib['full_name']) ?> · <?= $e($sib['class_name']) ?> (No: <?= $e($sib['student_no']) ?>)
                                </a>
                            <?php else: ?>
                                <span class="chip-link"><?= $e($sib['full_name']) ?> · <?= $e($sib['class_name']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <div class="control-bar">
                    <form method="post" action="/admin/users/<?= $e((int) $guardian['user_id']) ?>/reset" class="inline-form">
                        <?= $csrfField ?>
                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                        <button type="submit" class="btn btn--outline btn--xs">Veli Parolasını Sıfırla</button>
                    </form>
                    <?php if ($guardianLocked): ?>
                        <form method="post" action="/admin/users/<?= $e((int) $guardian['user_id']) ?>/unlock" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                            <button type="submit" class="btn btn--outline btn--xs">Veli Kilidini Aç</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Right Column: Student Profile / Edit & Account Controls -->
    <div class="detail-col">
        <?php require __DIR__ . '/attendance_calendar.php'; ?>
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Öğrenci Kimlik ve Profil Bilgileri</h2>
            </div>

            <?php if ($isAdmin): ?>
                <?php $studentEditPath = '/students/' . $studentId . '/update'; ?>
                <form method="post" action="/students/<?= $e($studentId) ?>/update" class="form-stack" data-student-guardian-form data-original-phone="<?= $e($guardian['phone']) ?>" data-original-guardian-name="<?= $e($guardian['full_name']) ?>"<?= $oldForm === $studentEditPath ? ' data-form-retry' : '' ?>>
                    <?= $csrfField ?>
                    <?= $formError($studentEditPath) ?>
                    <div class="form-grid">
                        <div class="field field--span-2">
                            <label class="field__label" for="ed-name">Adı soyadı *</label>
                            <input id="ed-name" class="input" type="text" name="full_name" value="<?= $e($old('full_name', (string) $student['full_name'], $studentEditPath)) ?>" maxlength="200" required>
                        </div>
                        <div class="field field--span-2">
                            <label class="field__label" for="ed-class">Sınıf *</label>
                            <select id="ed-class" class="input" name="class_id" required>
                                <?php foreach ($schoolClasses as $sc): ?>
                                    <option value="<?= $e((int) $sc['id']) ?>" <?= (string) $sc['id'] === $old('class_id', (string) $student['class_id'], $studentEditPath) ? 'selected' : '' ?>>
                                        <?= $e($sc['name']) ?> (<?= $e($sc['category_name']) ?>) — <?= $e($sc['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field field--span-2">
                            <label class="field__label" for="ed-email">E-posta *</label>
                            <input id="ed-email" class="input" type="email" name="email" value="<?= $e($old('email', (string) $student['email'], $studentEditPath)) ?>" maxlength="200" required>
                        </div>
                        <div class="field">
                            <label class="field__label" for="ed-no">Öğrenci numarası *</label>
                            <input id="ed-no" class="input" type="text" name="student_no" value="<?= $e($old('student_no', (string) $student['student_no'], $studentEditPath)) ?>" maxlength="50" required>
                        </div>
                        <div class="field">
                            <label class="field__label" for="ed-username">Kullanıcı Adı</label>
                            <input id="ed-username" class="input mono" type="text" name="username" value="<?= $e($old('username', (string) $student['username'], $studentEditPath)) ?>" maxlength="80" required>
                        </div>
                        <div class="field field--span-2">
                            <label class="field__label" for="ed-phone">Cep Telefonu</label>
                            <input id="ed-phone" class="input mono" type="tel" name="phone" value="<?= $e($old('phone', (string) $student['phone'], $studentEditPath)) ?>" maxlength="20" placeholder="5XXXXXXXXX" data-phone-input>
                        </div>
                    </div>

                    <fieldset class="fieldset fieldset--guardian">
                        <legend class="fieldset__legend">Veli Telefonu Değiştir / Eşleştir (5XXXXXXXXX)</legend>
                        <div class="guardian-lookup-banner is-hidden" data-guardian-banner role="status" aria-live="polite"></div>
                        <div class="form-grid">
                            <div class="field">
                                <label class="field__label" for="ed-gphone">Veli Telefonu</label>
                                <input
                                    id="ed-gphone"
                                    class="input mono"
                                    type="tel"
                                    name="guardian_phone"
                                    value="<?= $e($old('guardian_phone', (string) $guardian['phone'], $studentEditPath)) ?>"
                                    maxlength="20"
                                    data-phone-input
                                    data-guardian-lookup
                                >
                            </div>
                            <div class="field">
                                <label class="field__label" for="ed-gname">Velinin adı soyadı</label>
                                <input
                                    id="ed-gname"
                                    class="input"
                                    type="text"
                                    name="guardian_full_name"
                                    value="<?= $e($old('guardian_full_name', (string) $guardian['full_name'], $studentEditPath)) ?>"
                                    maxlength="200"
                                    data-guardian-name
                                >
                            </div>
                            <div class="field field--span-2 is-hidden" data-guardian-password-wrap>
                                <label class="field__label" for="ed-gpass">Yeni Veli Parolası (Boşsa Otomatik Üretilir)</label>
                                <div class="input-group">
                                    <input id="ed-gpass" class="input mono" type="text" name="guardian_password" maxlength="72" autocomplete="new-password" data-password-rules>
                                    <button type="button" class="btn btn--outline btn--sm" data-generate-password="ed-gpass">Şifre Üret</button>
                                    <button type="button" class="btn btn--outline btn--sm" data-copy-from="ed-gpass">Kopyala</button>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">Öğrenci Bilgilerini Güncelle</button>
                    </div>
                </form>
            <?php else: ?>
                <dl class="meta-list meta-list--two">
                    <div><dt>Adı soyadı</dt><dd><strong><?= $e($student['full_name']) ?></strong></dd></div>
                    <div><dt>Öğrenci No</dt><dd class="mono"><?= $e($student['student_no']) ?></dd></div>
                    <div><dt>Kullanıcı Adı</dt><dd class="mono"><?= $e($student['username']) ?></dd></div>
                    <div><dt>E-posta</dt><dd><?= $e($student['email']) ?></dd></div>
                    <div><dt>Telefon</dt><dd class="mono"><?= $e($phoneFmt($student['phone'])) ?></dd></div>
                    <div><dt>Sınıf</dt><dd><?= $e($student['class_name']) ?> (<?= $e($student['category_name']) ?>)</dd></div>
                </dl>
            <?php endif; ?>
        </section>

        <?php if ($isAdmin): ?>
            <?php $stMail = ($mailStats[(int) $student['user_id']] ?? null) ?: ['sent_count' => 0]; ?>
            <section class="panel">
                <div class="panel__head">
                    <h2 class="panel__title">Öğrenci Hesap Kontrolleri</h2>
                    <span class="pill pill--neutral">Gönderilen e-posta sayısı: <?= $e((int) ($stMail['sent_count'] ?? 0)) ?></span>
                    <?php if ($studentLocked): ?>
                        <span class="pill pill--danger">Geçici Kilitli</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($stMail['last_sent_at'])): ?>
                    <p class="account-mail-status">Son gönderim <?= $e($dateTime($stMail['last_sent_at'])) ?></p>
                <?php endif; ?>
                <div class="control-bar account-mail-actions">
                    <?php if (!empty($student['active']) && $student['archived_at'] === null && !empty($student['email'])): ?>
                        <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/send-mail" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="mode" value="info">
                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                            <button type="submit" class="btn btn--outline btn--sm"><?= !empty($stMail['sent_count']) ? 'Bilgi e-postasını tekrar gönder' : 'Bilgi e-postası gönder' ?></button>
                        </form>
                        <?php
                        $mailTargetId = (int) $student['user_id'];
                        $mailAddress = $student['email'];
                        require __DIR__ . '/account_mail_resend.php';
                        ?>
                    <?php endif; ?>
                    <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/reset" class="inline-form">
                        <?= $csrfField ?>
                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                        <button type="submit" class="btn btn--outline btn--sm">Parolayı Otomatik Sıfırla</button>
                    </form>

                    <?php if ($studentLocked): ?>
                        <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/unlock" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                            <button type="submit" class="btn btn--outline btn--sm">Kilidi Aç</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/state" class="inline-form">
                        <?= $csrfField ?>
                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                        <input type="hidden" name="state" value="active">
                        <button type="submit" class="btn btn--outline btn--sm" <?= (!empty($student['active']) && $student['archived_at'] === null) ? 'disabled' : '' ?>>Aktif</button>
                    </form>
                    <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/state" class="inline-form">
                        <?= $csrfField ?>
                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                        <input type="hidden" name="state" value="inactive">
                        <button type="submit" class="btn btn--outline btn--sm" <?= (empty($student['active']) && $student['archived_at'] === null) ? 'disabled' : '' ?>>Pasif</button>
                    </form>
                    <form method="post" action="/admin/users/<?= $e((int) $student['user_id']) ?>/state" class="inline-form">
                        <?= $csrfField ?>
                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                        <input type="hidden" name="state" value="archived">
                        <button type="submit" class="btn btn--danger btn--sm" <?= $student['archived_at'] !== null ? 'disabled' : '' ?>>Arşivle</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<section class="panel history-section" id="history">
    <div class="panel__head">
        <h2 class="history-title">History (Geçmiş) · Staj ve nakil kayıtları (<?= $e(count($history)) ?>)</h2>
    </div>

    <?php if ($history === []): ?>
        <div class="empty-state">
            <p>Bu öğrenci için henüz kayıtlı bir staj geçmişi bulunmamaktadır.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table data-mobile-records class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>İşletme</th>
                        <th>Koordinatör</th>
                        <th>Dönem</th>
                        <th>Tarih Aralığı</th>
                        <th>Durum</th>
                        <th>Kapanış / Nakil Notu</th>
                        <th class="col-actions">Dosya</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <?php $st = $statusMeta((string) $item['status']); ?>
                        <tr class="<?= $item['archived_at'] !== null ? 'row-archived' : '' ?>">
                            <td class="mono">#<?= $e((int) $item['id']) ?></td>
                            <td><strong><?= $e($item['workplace_name']) ?></strong></td>
                            <td><?= $e($item['teacher_name']) ?></td>
                            <td><?= $e($item['term_name']) ?></td>
                            <td>
                                <?= $e($dateFmt($item['start_date'])) ?> – <?= $e($dateFmt($item['end_date'])) ?>
                                <?php if (!empty($item['ended_at'])): ?>
                                    <div class="cell-sub">Kapanış: <?= $e($dateFmt($item['ended_at'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="pill <?= $e($st['class']) ?>"><?= $e($st['label']) ?></span>
                                <?php if ($item['archived_at'] !== null): ?>
                                    <span class="pill pill--neutral">Arşivli</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $e($item['end_reason'] ?: '—') ?></td>
                            <td class="col-actions">
                                <a class="btn btn--outline btn--sm" href="/internships/<?= $e((int) $item['id']) ?>">Staj Dosyası</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
