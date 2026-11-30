<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $class
 * @var array $roster
 * @var array $departments
 * @var array $schoolClasses
 * @var callable $e
 * @var callable $phoneFmt
 * @var callable $statusMeta
 * @var string $csrfField
 */
$isAdmin = ($actor['role'] ?? '') === 'admin';
$classId = (int) $class['id'];
$deptId = (int) $class['department_id'];
$stats = $class['stats'] ?? [];
$currentUrl = '/classes/' . $classId;
?>

<div class="page-head">
    <div>
        <p class="entity-label">Sınıf listesi</p>
        <?php
        $guide = ['Öğrenci listesinde nasıl ilerlerim?', $isAdmin
            ? 'Öğrencinin adına basarak kartını açın. Staj yeri olmayan bir öğrenci için İşletme Ata’yı kullanın. Yeni öğrenci kaydı için Öğrenci ve veli ekle’ye basın.'
            : 'Öğrencinin adına basarak profilini ve kayıtlı staj bilgilerini açın. Sınıfın genel durumunu Sınıf Raporu’nda görün.'];
        ?>
        <div class="heading-with-guide">
            <h1 class="page-head__title">
                <?= $e($class['name']) ?>
                <span class="pill pill--info"><?= $e($class['category_name']) ?></span>
                <?php if ($class['archived_at'] !== null): ?>
                    <span class="pill pill--neutral">Arşivli</span>
                <?php endif; ?>
            </h1>
            <?php require __DIR__ . '/page_guide.php'; ?>
        </div>
        <p class="page-head__sub"><?= $e($class['school_name']) ?> · <?= $e($class['department_name']) ?> · Sınıf öğrenci ve staj yerleştirme listesi</p>
    </div>
    <div class="page-head__actions no-print">
        <a class="btn btn--outline btn--sm" href="/reports?class_id=<?= $e($classId) ?>">Sınıf Raporu</a>
        <button type="button" class="btn btn--outline btn--sm" data-print-page>Yazdır</button>
    </div>
</div>

<?php require __DIR__ . '/placement_stats.php'; ?>

<?php
$studentCreatePath = '/classes/' . $classId . '/students/create';
$oldClassVal = $old('class_id', (string) $classId, $studentCreatePath);
$selectedDepartment = $deptId;
foreach ($schoolClasses as $schoolClass) {
    if ((string) $schoolClass['id'] === $oldClassVal) {
        $selectedDepartment = (int) $schoolClass['department_id'];
        break;
    }
}

?>
<?php if ($isAdmin && $class['archived_at'] === null): ?>
    <details class="panel collapsible-panel no-print"<?= ($oldForm ?? '') === $studentCreatePath ? ' open' : '' ?>>
        <summary class="collapsible-panel__summary btn btn--primary btn--sm">+ Öğrenci ve veli ekle</summary>
        <div class="collapsible-panel__body">
            <p class="disclosure-help">Kayıtlı bir veli, telefon numarasıyla öğrenciye bağlanır.</p>
            <form method="post" action="/classes/<?= $e($classId) ?>/students/create" class="form-stack" data-student-guardian-form<?= $oldForm === $studentCreatePath ? ' data-form-retry' : '' ?> data-school-id="<?= $e($class['school_id']) ?>">
                <?= $csrfField ?>
                <?= $formError($studentCreatePath) ?>

                <fieldset class="fieldset">
                    <legend class="fieldset__legend">Öğrenci bilgileri</legend>
                    <div class="form-grid">
                        <div class="field">
                            <label class="field__label" for="sg-dept">Alan / Bölüm</label>
                            <select id="sg-dept" class="input" data-dept-filter="sg-class">
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $e((int) $d['id']) ?>" <?= (int) $d['id'] === $selectedDepartment ? 'selected' : '' ?>>
                                        <?= $e($d['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-class">Sınıf *</label>
                            <select id="sg-class" class="input" name="class_id" required>
                                <?php foreach ($schoolClasses as $sc): ?>
                                    <option
                                        value="<?= $e((int) $sc['id']) ?>"
                                        data-dept-id="<?= $e((int) $sc['department_id']) ?>"
                                        <?= (string) (int) $sc['id'] === $oldClassVal ? 'selected' : '' ?>
                                    >
                                        <?= $e($sc['name']) ?> (<?= $e($sc['category_name']) ?>) — <?= $e($sc['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-fullname">Öğrencinin adı soyadı *</label>
                            <input id="sg-fullname" class="input" type="text" name="full_name" maxlength="200" required value="<?= $e($old('full_name', '', $studentCreatePath)) ?>">
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-no">Öğrenci numarası *</label>
                            <input id="sg-no" class="input" type="text" name="student_no" maxlength="50" required value="<?= $e($old('student_no', '', $studentCreatePath)) ?>">
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-email">Öğrencinin e-posta adresi *</label>
                            <input id="sg-email" class="input" type="email" name="email" maxlength="200" required value="<?= $e($old('email', '', $studentCreatePath)) ?>">
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-phone">Öğrencinin cep telefonu (isteğe bağlı)</label>
                            <input id="sg-phone" class="input mono" type="tel" name="phone" maxlength="20" placeholder="5XXXXXXXXX" data-phone-input value="<?= $e($old('phone', '', $studentCreatePath)) ?>">
                        </div>

                        <div class="field field--span-2">
                            <label class="field__label" for="sg-password">Öğrenci şifresi</label>
                            <div class="input-group">
                                <input id="sg-password" class="input mono" type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Boş bırakın veya üretin" data-auto-password>
                                <button type="button" class="btn btn--outline btn--sm" data-generate-password="sg-password">Şifre Üret</button>
                                <button type="button" class="btn btn--outline btn--sm" data-copy-from="sg-password">Kopyala</button>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="fieldset fieldset--guardian">
                    <legend class="fieldset__legend">Veli bilgileri</legend>
                    <div class="guardian-lookup-banner is-hidden" data-guardian-banner role="status" aria-live="polite"></div>
                    <div class="form-grid">
                        <div class="field">
                            <label class="field__label" for="sg-guardian-phone">Veli cep telefonu *</label>
                            <input
                                id="sg-guardian-phone"
                                class="input mono"
                                type="tel"
                                name="guardian_phone"
                                maxlength="20"
                                placeholder="5XXXXXXXXX"
                                required
                                data-phone-input
                                data-guardian-lookup
                                value="<?= $e($old('guardian_phone', '', $studentCreatePath)) ?>"
                            >
                            <span class="field__hint">Başında 0 olmadan 10 hane girin. Kayıtlı veli otomatik olarak bulunur.</span>
                        </div>

                        <div class="field">
                            <label class="field__label" for="sg-guardian-name">Velinin adı soyadı *</label>
                            <input
                                id="sg-guardian-name"
                                class="input"
                                type="text"
                                name="guardian_full_name"
                                maxlength="200"
                                required
                                data-guardian-name
                                value="<?= $e($old('guardian_full_name', '', $studentCreatePath)) ?>"
                            >
                        </div>

                        <div class="field field--span-2" data-guardian-password-wrap>
                            <label class="field__label" for="sg-guardian-pass">Yeni veli şifresi</label>
                            <div class="input-group">
                                <input id="sg-guardian-pass" class="input mono" type="text" name="guardian_password" maxlength="72" autocomplete="new-password" placeholder="Boş bırakın veya üretin" data-auto-password>
                                <button type="button" class="btn btn--outline btn--sm" data-generate-password="sg-guardian-pass">Şifre Üret</button>
                                <button type="button" class="btn btn--outline btn--sm" data-copy-from="sg-guardian-pass">Kopyala</button>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <div class="field field--checkbox account-mail-opt-in">
                    <label class="checkbox-label">
                        <input type="checkbox" name="send_mail" value="1"<?= $old('send_mail', '', $studentCreatePath) === '1' ? ' checked' : '' ?>>
                        <span>Kullanıcı adı ve ilk parolayı öğrenciye e-postayla gönder<small>Kayıt tamamlanınca formdaki e-posta adresine gönderilir.</small></span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">Öğrenci ve Veliyi Kaydet</button>
                </div>
            </form>
        </div>
    </details>
<?php endif; ?>

<section class="panel">
    <div class="panel__head panel__head--toolbar">
        <div class="heading-with-guide">
            <h2 class="panel__title">Öğrenci listesi (<?= $e(count($roster)) ?>)</h2>
            <?php
            $guide = ['Öğrenci durumları', 'İşletmesiz, bu öğrencinin aktif bir staj yerinin olmadığını gösterir. Arşivli bir öğrenci eski kayıtlarda görünmeye devam eder.', 'class-roster-status-guide'];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
        <div class="toolbar-search no-print" data-filter-control hidden>
            <label class="sr-only" for="roster-search">Öğrenci, numara, işletme veya durum ara</label>
            <input
                id="roster-search"
                class="input input--sm"
                type="search"
                placeholder="Ad, no, işletme veya durum ara…"
                data-table-filter="class-roster-table"
            >
        </div>
    </div>

    <p class="filter-status" data-filter-status="class-roster-table" role="status"></p>
    <?php if ($roster === []): ?>
        <div class="empty-state">
            <p>Bu sınıfta henüz kayıtlı öğrenci bulunmamaktadır.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table data-mobile-records class="data-table" id="class-roster-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>No</th>
                        <th>İşletme</th>
                        <th>Koordinatör</th>
                        <th>Velisi</th>
                        <th>Veli Telefon</th>
                        <th class="col-actions no-print">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roster as $row): ?>
                        <?php
                        $isArchived = $row['archived_at'] !== null;
                        $isInactive = empty($row['active']) && !$isArchived;
                        $st = $statusMeta((string) $row['internship_status']);
                        $searchBlob = implode(' ', [
                            $row['full_name'],
                            $row['student_no'],
                            $row['workplace_name'] ?? 'İşletmesiz',
                            $row['teacher_name'] ?? '',
                            $row['guardian_name'],
                            $row['guardian_phone'],
                            $st['label'],
                        ]);
                        ?>
                        <tr class="<?= $isArchived ? 'row-archived' : '' ?>" data-filter-text="<?= $e($searchBlob) ?>">
                            <td>
                                <a class="table-link" href="/students/<?= $e((int) $row['student_id']) ?>"><?= $e($row['full_name']) ?></a>
                                <?php if ($isArchived): ?>
                                    <span class="pill pill--neutral">Arşivli</span>
                                <?php elseif ($isInactive): ?>
                                    <span class="pill pill--warning">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td class="mono"><?= $e($row['student_no']) ?></td>
                            <td>
                                <?php if (!empty($row['active_internship_id'])): ?>
                                    <a class="table-link" href="/internships/<?= $e((int) $row['active_internship_id']) ?>"><?= $e($row['workplace_name']) ?></a>
                                    <div><span class="pill <?= $e($st['class']) ?>"><?= $e($st['label']) ?></span></div>
                                <?php else: ?>
                                    <span class="pill pill--warning">İşletmesiz</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $e($row['teacher_name'] ?: '—') ?></td>
                            <td><?= $e($row['guardian_name']) ?></td>
                            <td class="mono"><?= $e($phoneFmt($row['guardian_phone'])) ?></td>
                            <td class="col-actions no-print">
                                <?php if (empty($row['active_internship_id']) && $isAdmin): ?>
                                    <a class="btn btn--outline btn--sm" href="/students/<?= $e((int) $row['student_id']) ?>#assign">İşletme Ata</a>
                                <?php endif; ?>
                                <a class="btn btn--primary btn--sm" href="/students/<?= $e((int) $row['student_id']) ?>">Detay / Düz.</a>
                                <?php if ($isAdmin): ?>
                                    <form method="post" action="/admin/users/<?= $e((int) $row['user_id']) ?>/state" class="inline-form">
                                        <?= $csrfField ?>
                                        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                        <input type="hidden" name="state" value="<?= $isArchived ? 'active' : 'archived' ?>">
                                        <button type="submit" class="btn btn--outline btn--sm"><?= $isArchived ? 'Geri Al' : 'Arşiv' ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
