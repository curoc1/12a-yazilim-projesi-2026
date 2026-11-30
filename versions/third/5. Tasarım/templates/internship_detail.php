<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $internship
 * @var array $tracking
 * @var bool $writable
 * @var bool $canAttendance
 * @var bool $canWeeklyWrite
 * @var bool $canWeeklyReview
 * @var bool $canVisit
 * @var bool $canEvalStudent
 * @var bool $canEvalWorkplace
 * @var bool $canEvalTeacher
 * @var bool $canRiskReview
 * @var string $today
 * @var callable $e
 * @var callable $dateTime
 * @var callable $dateFmt
 * @var callable $statusMeta
 * @var string $csrfField
 */
$role = (string) $actor['role'];
$iid = (int) $internship['id'];
$st = $statusMeta((string) $internship['status']);
$evalLabels = [
    'student' => 'İşletme Değerlendirmesi (Öğrenci Görüşü)',
    'workplace' => 'Öğrenci Değerlendirmesi (İşletme)',
    'teacher' => 'Okul Değerlendirmesi (Koordinatör Öğretmen)',
];
?>

<div class="page-head">
    <div>
        <p class="entity-label">Staj Dosyası · <?= $e($internship['term_name']) ?></p>
        <h1 class="page-head__title">
            Staj Dosyası #<?= $e($iid) ?> — <?= $e($internship['student_name']) ?>
            <span class="pill <?= $e($st['class']) ?>"><?= $e($st['label']) ?></span>
        </h1>
        <p class="page-head__sub">
            <?= $e($internship['school_name']) ?> · <?= $e($internship['department_name']) ?> · <?= $e($internship['class_name']) ?>
            (No: <?= $e($internship['student_no']) ?>)
        </p>
    </div>
    <div class="page-head__actions no-print">
        <?php if (in_array($role, ['admin', 'teacher'], true)): ?>
            <a class="btn btn--outline btn--sm" href="/students/<?= $e((int) $internship['student_id']) ?>">Öğrenci Detay Kartı</a>
        <?php endif; ?>
        <button type="button" class="btn btn--outline btn--sm" data-print-page>Yazdır</button>
    </div>
</div>

<section class="panel panel--compact">
    <dl class="meta-list meta-list--four">
        <div><dt>İşletme</dt><dd><strong><?= $e($internship['workplace_name']) ?></strong></dd></div>
        <div><dt>Koordinatör Öğretmen</dt><dd><?= $e($internship['teacher_name']) ?></dd></div>
        <div><dt>Dönem</dt><dd><?= $e($internship['term_name']) ?></dd></div>
        <div><dt>Staj Tarihleri</dt><dd><?= $e($dateFmt($internship['start_date'])) ?> – <?= $e($dateFmt($internship['end_date'])) ?></dd></div>
    </dl>
    <?php if (!$writable && $role !== 'guardian'): ?>
        <div class="alert alert--info alert--inline">
            <span class="alert__text">Bu staj kaydı salt okunur durumdadır (kapanmış, nakledilmiş veya arşivlenmiş).</span>
        </div>
    <?php endif; ?>
</section>

<?php if ($role === 'guardian'): ?>
    <?php $counts = $tracking['attendance_counts'] ?? ['days_present' => 0, 'days_absent' => 0, 'days_excused' => 0, 'days_late' => 0]; ?>
    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Devam Özeti (Veli Görünümü)</h2>
        </div>
        <div class="mini-kpi">
            <div class="mini-kpi__item mini-kpi__item--ok"><span>Geldi</span><strong><?= $e((int) $counts['days_present']) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--danger"><span>Gelmedi</span><strong><?= $e((int) $counts['days_absent']) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--info"><span>İzinli</span><strong><?= $e((int) $counts['days_excused']) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--warn"><span>Geç Geldi</span><strong><?= $e((int) $counts['days_late']) ?></strong></div>
        </div>
        <p class="muted-text">Gizlilik ilkeleri gereği veli görünümünde yalnızca yerleştirme özeti ve toplam devam sayıları paylaşılır.</p>
    </section>

<?php else: ?>
    <?php $ind = $tracking['indicators'] ?? []; ?>
    <section class="panel panel--compact">
        <div class="mini-kpi">
            <div class="mini-kpi__item mini-kpi__item--ok"><span>Geldi</span><strong><?= $e((int) ($ind['days_present'] ?? 0)) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--danger"><span>Gelmedi</span><strong><?= $e((int) ($ind['days_absent'] ?? 0)) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--info"><span>İzinli</span><strong><?= $e((int) ($ind['days_excused'] ?? 0)) ?></strong></div>
            <div class="mini-kpi__item mini-kpi__item--warn"><span>Geç Geldi</span><strong><?= $e((int) ($ind['days_late'] ?? 0)) ?></strong></div>
        </div>
        <?php if (!empty($ind['message'])): ?>
            <div class="alert <?= !empty($ind['requires_human_review']) ? 'alert--warning' : 'alert--info' ?> alert--inline">
                <span class="alert__text"><?= $e($ind['message']) ?></span>
            </div>
        <?php endif; ?>
    </section>

    <nav class="section-links no-print" aria-label="Staj dosyası bölümleri">
        <a href="#attendance">Devam</a>
        <a href="#weekly">Haftalık raporlar</a>
        <?php if (in_array($role, ['admin', 'teacher'], true)): ?><a href="#visits">Ziyaretler</a><?php endif; ?>
        <a href="#evaluations">Değerlendirmeler</a>
        <?php if (in_array($role, ['admin', 'teacher'], true)): ?><a href="#risk">İncelemeler</a><?php endif; ?>
    </nav>
    <section class="panel" id="attendance">
        <div class="panel__head">
            <h2 class="panel__title">Devam Kayıtları (<?= $e(count($tracking['attendance'])) ?>)</h2>
        </div>

        <?php if ($canAttendance): ?>
            <form method="post" action="/internships/<?= $e($iid) ?>/attendance" class="form-grid form-bottom-gap no-print">
                <?= $csrfField ?>
                <div class="field">
                    <label class="field__label" for="att-date">Tarih *</label>
                    <input id="att-date" class="input" type="date" name="date" value="<?= $e($today) ?>" required>
                </div>
                <div class="field">
                    <label class="field__label" for="att-status">Durum *</label>
                    <select id="att-status" class="input" name="status" required>
                        <option value="present">Geldi</option>
                        <option value="absent">Gelmedi</option>
                        <option value="excused">İzinli</option>
                        <option value="late">Geç Geldi</option>
                    </select>
                </div>
                <div class="field field--span-2">
                    <label class="field__label" for="att-note">Açıklama</label>
                    <input id="att-note" class="input" type="text" name="note" maxlength="500" placeholder="İsteğe bağlı devam açıklaması">
                </div>
                <div class="form-actions field--full">
                    <button type="submit" class="btn btn--primary btn--sm">Devam Kaydını Kaydet</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($tracking['attendance'] === []): ?>
            <div class="empty-state empty-state--compact"><p>Henüz devam kaydı girilmemiştir.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Tarih</th>
                            <th>Durum</th>
                            <th>Açıklama</th>
                            <th>Güncelleme</th>
                            <?php if ($canAttendance): ?><th class="col-actions no-print">İşlem</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracking['attendance'] as $att): ?>
                            <?php $ast = $statusMeta((string) $att['status']); ?>
                            <tr class="<?= $att['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td class="mono"><?= $e($dateFmt($att['date'])) ?></td>
                                <td>
                                    <span class="pill <?= $e($ast['class']) ?>"><?= $e($ast['label']) ?></span>
                                    <?php if ($att['archived_at'] !== null): ?><span class="pill pill--neutral">Arşivli</span><?php endif; ?>
                                </td>
                                <td><?= $e($att['note'] ?: '—') ?></td>
                                <td class="cell-sub"><?= $e($dateTime($att['updated_at'])) ?></td>
                                <?php if ($canAttendance): ?>
                                    <td class="col-actions no-print">
                                        <?php if ($att['archived_at'] === null): ?>
                                            <details class="inline-details">
                                                <summary class="btn btn--outline btn--xs">Düzenle</summary>
                                                <form method="post" action="/internships/<?= $e($iid) ?>/attendance" class="inline-edit-card form-stack">
                                                    <?= $csrfField ?>
                                                    <input type="hidden" name="id" value="<?= $e((int) $att['id']) ?>">
                                                    <input type="hidden" name="version" value="<?= $e((int) $att['version']) ?>">
                                                    <div class="field">
                                                        <label class="field__label" for="att-ed-date-<?= $e((int) $att['id']) ?>">Tarih *</label>
                                                        <input id="att-ed-date-<?= $e((int) $att['id']) ?>" class="input input--xs" type="date" name="date" value="<?= $e($att['date']) ?>" required>
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="att-ed-status-<?= $e((int) $att['id']) ?>">Durum *</label>
                                                        <select id="att-ed-status-<?= $e((int) $att['id']) ?>" class="input input--xs" name="status" required>
                                                            <option value="present" <?= $att['status'] === 'present' ? 'selected' : '' ?>>Geldi</option>
                                                            <option value="absent" <?= $att['status'] === 'absent' ? 'selected' : '' ?>>Gelmedi</option>
                                                            <option value="excused" <?= $att['status'] === 'excused' ? 'selected' : '' ?>>İzinli</option>
                                                            <option value="late" <?= $att['status'] === 'late' ? 'selected' : '' ?>>Geç Geldi</option>
                                                        </select>
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="att-ed-note-<?= $e((int) $att['id']) ?>">Açıklama</label>
                                                        <input id="att-ed-note-<?= $e((int) $att['id']) ?>" class="input input--xs" type="text" name="note" maxlength="500" value="<?= $e($att['note']) ?>">
                                                    </div>
                                                    <div class="form-actions">
                                                        <button type="submit" class="btn btn--primary btn--xs">Güncelle</button>
                                                    </div>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                        <form method="post" action="/internships/<?= $e($iid) ?>/attendance/archive" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="id" value="<?= $e((int) $att['id']) ?>">
                                            <input type="hidden" name="version" value="<?= $e((int) $att['version']) ?>">
                                            <input type="hidden" name="archived" value="<?= $att['archived_at'] === null ? '1' : '0' ?>">
                                            <button type="submit" class="btn btn--outline btn--xs"><?= $att['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. Weekly Reports -->
    <section class="panel" id="weekly">
        <div class="panel__head">
            <h2 class="panel__title">Haftalık Çalışma Raporları (<?= $e(count($tracking['weekly_reports'])) ?>)</h2>
        </div>

        <?php if ($canWeeklyWrite): ?>
            <form method="post" action="/internships/<?= $e($iid) ?>/weekly" class="form-grid form-bottom-gap no-print">
                <?= $csrfField ?>
                <div class="field">
                    <label class="field__label" for="wk-start">Hafta Başlangıcı (Pazartesi) *</label>
                    <input id="wk-start" class="input" type="date" name="week_start" required>
                </div>
                <div class="field field--full">
                    <label class="field__label" for="wk-body">Haftalık Çalışma Özeti *</label>
                    <textarea id="wk-body" class="input input--textarea" name="body" rows="3" maxlength="20000" required placeholder="Bu hafta işletmede yapılan çalışmaları yazınız…"></textarea>
                </div>
                <div class="form-actions field--full">
                    <button type="submit" class="btn btn--primary btn--sm">Taslak Olarak Kaydet</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($tracking['weekly_reports'] === []): ?>
            <div class="empty-state empty-state--compact"><p>Henüz haftalık rapor eklenmemiştir.</p></div>
        <?php else: ?>
            <div class="report-list">
                <?php foreach ($tracking['weekly_reports'] as $wr): ?>
                    <?php $wst = $statusMeta((string) $wr['state']); ?>
                    <article class="report-card <?= $wr['archived_at'] !== null ? 'row-archived' : '' ?>">
                        <div class="report-card__head">
                            <div>
                                <strong>Hafta: <?= $e($dateFmt($wr['week_start'])) ?></strong>
                                <span class="pill <?= $e($wst['class']) ?>"><?= $e($wst['label']) ?></span>
                                <?php if ($wr['archived_at'] !== null): ?><span class="pill pill--neutral">Arşivli</span><?php endif; ?>
                            </div>
                            <span class="cell-sub">Son güncelleme: <?= $e($dateTime($wr['updated_at'])) ?></span>
                        </div>
                        <p class="report-card__body"><?= $e($wr['body']) ?></p>
                        <?php if (($wr['feedback'] ?? '') !== ''): ?>
                            <div class="report-card__feedback">
                                <strong>Öğretmen Geri Bildirimi:</strong> <?= $e($wr['feedback']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="report-card__actions no-print">
                            <?php if ($canWeeklyWrite && $wr['archived_at'] === null && in_array($wr['state'], ['draft', 'correction_requested'], true)): ?>
                                <form method="post" action="/internships/<?= $e($iid) ?>/weekly/transition" class="inline-form">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= $e((int) $wr['id']) ?>">
                                    <input type="hidden" name="version" value="<?= $e((int) $wr['version']) ?>">
                                    <input type="hidden" name="action" value="submit">
                                    <button type="submit" class="btn btn--primary btn--xs">İncelemeye Gönder</button>
                                </form>
                                <details class="inline-details">
                                    <summary class="btn btn--outline btn--xs">Düzenle</summary>
                                    <form method="post" action="/internships/<?= $e($iid) ?>/weekly" class="form-stack form-top-gap">
                                        <?= $csrfField ?>
                                        <input type="hidden" name="id" value="<?= $e((int) $wr['id']) ?>">
                                        <input type="hidden" name="version" value="<?= $e((int) $wr['version']) ?>">
                                        <input type="hidden" name="week_start" value="<?= $e($wr['week_start']) ?>">
                                        <textarea class="input input--textarea" name="body" rows="3" required><?= $e($wr['body']) ?></textarea>
                                        <button type="submit" class="btn btn--primary btn--xs">Güncelle</button>
                                    </form>
                                </details>
                            <?php endif; ?>

                            <?php if ($canWeeklyReview && $wr['archived_at'] === null && $wr['state'] === 'submitted'): ?>
                                <form method="post" action="/internships/<?= $e($iid) ?>/weekly/transition" class="inline-form">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= $e((int) $wr['id']) ?>">
                                    <input type="hidden" name="version" value="<?= $e((int) $wr['version']) ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input class="input input--xs" type="text" name="feedback" placeholder="Onay notu (isteğe bağlı)">
                                    <button type="submit" class="btn btn--primary btn--xs">Onayla</button>
                                </form>
                                <form method="post" action="/internships/<?= $e($iid) ?>/weekly/transition" class="inline-form">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= $e((int) $wr['id']) ?>">
                                    <input type="hidden" name="version" value="<?= $e((int) $wr['version']) ?>">
                                    <input type="hidden" name="action" value="correction">
                                    <input class="input input--xs" type="text" name="feedback" placeholder="Düzeltme nedeni *" required>
                                    <button type="submit" class="btn btn--outline btn--xs">Düzeltme İste</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($writable && $role === 'admin'): ?>
                                <form method="post" action="/internships/<?= $e($iid) ?>/weekly/archive" class="inline-form">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= $e((int) $wr['id']) ?>">
                                    <input type="hidden" name="version" value="<?= $e((int) $wr['version']) ?>">
                                    <input type="hidden" name="archived" value="<?= $wr['archived_at'] === null ? '1' : '0' ?>">
                                    <button type="submit" class="btn btn--outline btn--xs"><?= $wr['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 3. Teacher Visits (Admin & Teacher only) -->
    <?php if (in_array($role, ['admin', 'teacher'], true)): ?>
        <section class="panel" id="visits">
            <div class="panel__head">
                <h2 class="panel__title">İşletme Ziyaret Gözlemleri (<?= $e(count($tracking['visits'])) ?>)</h2>
            </div>

            <?php if ($canVisit): ?>
                <form method="post" action="/internships/<?= $e($iid) ?>/visits" class="form-grid form-bottom-gap no-print">
                    <?= $csrfField ?>
                    <div class="field">
                        <label class="field__label" for="vs-date">Ziyaret Tarihi *</label>
                        <input id="vs-date" class="input" type="date" name="date" value="<?= $e($today) ?>" required>
                    </div>
                    <div class="field field--span-2">
                        <label class="field__label" for="vs-note">Gözlem Notu *</label>
                        <input id="vs-note" class="input" type="text" name="note" maxlength="5000" required placeholder="İşletme ziyareti sırasındaki gözlemleri yazınız">
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary btn--sm">Ziyaret Kaydını Ekle</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($tracking['visits'] === []): ?>
                <div class="empty-state empty-state--compact"><p>Henüz ziyaret gözlemi kaydedilmemiştir.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table data-mobile-records class="data-table">
                        <thead>
                            <tr>
                                <th>Ziyaret Tarihi</th>
                                <th>Gözlem Notu</th>
                                <th>Kayıt Zamanı</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tracking['visits'] as $v): ?>
                                <tr>
                                    <td class="mono"><?= $e($dateFmt($v['date'])) ?></td>
                                    <td><?= $e($v['note']) ?></td>
                                    <td class="cell-sub"><?= $e($dateTime($v['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- 4. Evaluations -->
    <section class="panel" id="evaluations">
        <div class="panel__head">
            <h2 class="panel__title">Değerlendirmeler</h2>
        </div>

        <?php
        $evalByKind = [];
        foreach ($tracking['evaluations'] as $ev) {
            $evalByKind[(string) $ev['kind']] = $ev;
        }
        $writableKinds = [];
        if ($canEvalStudent) {
            $writableKinds[] = 'student';
        }
        if ($canEvalWorkplace) {
            $writableKinds[] = 'workplace';
        }
        if ($canEvalTeacher) {
            $writableKinds[] = 'teacher';
        }
        ?>

        <?php foreach ($writableKinds as $kind): ?>
            <?php $existing = $evalByKind[$kind] ?? null; ?>
            <form method="post" action="/internships/<?= $e($iid) ?>/evaluations" class="form-grid form-bottom-gap no-print">
                <?= $csrfField ?>
                <input type="hidden" name="kind" value="<?= $e($kind) ?>">
                <?php if ($existing !== null): ?>
                    <input type="hidden" name="id" value="<?= $e((int) $existing['id']) ?>">
                    <input type="hidden" name="version" value="<?= $e((int) $existing['version']) ?>">
                <?php endif; ?>
                <div class="field">
                    <label class="field__label" for="ev-score-<?= $e($kind) ?>"><?= $e($evalLabels[$kind]) ?> — Puan (0–100) *</label>
                    <input id="ev-score-<?= $e($kind) ?>" class="input" type="number" name="score" min="0" max="100" step="0.5" value="<?= $existing !== null ? $e($existing['score']) : '' ?>" required>
                </div>
                <div class="field field--span-2">
                    <label class="field__label" for="ev-note-<?= $e($kind) ?>">Değerlendirme Notu</label>
                    <input id="ev-note-<?= $e($kind) ?>" class="input" type="text" name="note" maxlength="5000" value="<?= $existing !== null ? $e($existing['note']) : '' ?>">
                </div>
                <div class="form-actions field--full">
                    <button type="submit" class="btn btn--primary btn--sm"><?= $existing !== null ? 'Değerlendirmeyi Güncelle' : 'Değerlendirmeyi Kaydet' ?></button>
                </div>
            </form>
        <?php endforeach; ?>

        <?php if ($tracking['evaluations'] === []): ?>
            <div class="empty-state empty-state--compact"><p>Kapsamınızda kayıtlı değerlendirme bulunmamaktadır.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Tür</th>
                            <th class="col-num">Puan</th>
                            <th>Not</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracking['evaluations'] as $ev): ?>
                            <tr>
                                <td><strong><?= $e($evalLabels[$ev['kind']] ?? $ev['kind']) ?></strong></td>
                                <td class="col-num"><span class="pill <?= (float) $ev['score'] >= 50 ? 'pill--success' : 'pill--danger' ?>"><?= $e($ev['score']) ?> / 100</span></td>
                                <td><?= $e($ev['note'] ?: '—') ?></td>
                                <td class="mono"><?= $e($dateFmt($ev['date'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 5. Human Risk Review (Admin & Teacher only) -->
    <?php if (in_array($role, ['admin', 'teacher'], true)): ?>
        <section class="panel" id="risk">
            <div class="panel__head">
                <h2 class="panel__title">İnceleme kayıtları (<?= $e(count($tracking['risk_reviews'])) ?>)</h2>
            </div>

            <?php if ($canRiskReview): ?>
                <form method="post" action="/internships/<?= $e($iid) ?>/risk" class="form-grid form-bottom-gap no-print">
                    <?= $csrfField ?>
                    <div class="field field--full">
                        <label class="field__label" for="risk-note">Öğretmen / Yönetici İnceleme Notu *</label>
                        <input id="risk-note" class="input" type="text" name="note" maxlength="5000" required placeholder="İncelemenizi ve aldığınız önlemleri yazın">
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary btn--sm">İnceleme Notunu Kaydet</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($tracking['risk_reviews'] === []): ?>
                <div class="empty-state empty-state--compact"><p>Henüz inceleme notu yok.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table data-mobile-records class="data-table">
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>İnceleme Notu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tracking['risk_reviews'] as $rr): ?>
                                <tr>
                                    <td class="cell-sub"><?= $e($dateTime($rr['created_at'])) ?></td>
                                    <td><?= $e($rr['note']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
