<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $internships
 * @var array $guardianChildren
 * @var ?array $studentProfile
 * @var ?array $teacherProfile
 * @var callable $e
 * @var callable $dateFmt
 * @var callable $statusMeta
 */
$role = (string) $actor['role'];
?>

<div class="page-head">
    <div>
        <h1 class="page-head__title">
            <?php if ($role === 'guardian'): ?>
                Veli Bilgilendirme Paneli
            <?php elseif ($role === 'student'): ?>
                Öğrenci Staj Paneli
            <?php elseif ($role === 'workplace'): ?>
                İşletme Stajyer Takip Paneli
            <?php else: ?>
                Koordinatör Öğretmen Paneli
            <?php endif; ?>
        </h1>
        <p class="page-head__sub">
            <?php if ($role === 'guardian'): ?>
                Öğrencilerinizin staj yerlerini ve devam durumlarını görüntüleyin.
            <?php elseif ($role === 'student'): ?>
                Aktif staj yerleştirmeleriniz, haftalık raporlarınız ve değerlendirme kayıtlarınıza erişebilirsiniz.
            <?php elseif ($role === 'workplace'): ?>
                İşletmenize yerleştirilmiş öğrencilerin günlük devam ve değerlendirme işlemlerini yönetebilirsiniz.
            <?php else: ?>
                Öğrencilerinizin stajlarını izleyin, haftalık raporları inceleyin ve işletme ziyaretlerini kaydedin.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($role === 'teacher'): ?>
        <div class="page-head__actions">
            <a class="btn btn--outline" href="/schools">Okul ve Sınıf Görünümü</a>
            <a class="btn btn--primary" href="/reports">Raporları Aç</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($role !== 'guardian'): ?>
    <?php
    $statusLabels = ['active' => 'Aktif staj', 'completed' => 'Tamamlanan staj'];
    $statusCounts = array_count_values(array_column($internships, 'status'));
    ?>
    <dl class="dashboard-metrics" aria-label="Staj özeti">
        <div><dt>Toplam staj kaydı</dt><dd><?= $e(count($internships)) ?></dd></div>
        <?php foreach ($statusLabels as $status => $label): ?>
            <div><dt><?= $e($label) ?></dt><dd><?= $e($statusCounts[$status] ?? 0) ?></dd></div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>

<?php if ($role === 'guardian'): ?>
    <?php
    $byStudent = [];
    foreach ($internships as $row) {
        $byStudent[(int) $row['student_id']][] = $row;
    }
    ?>
    <?php if ($guardianChildren === [] && $internships === []): ?>
        <section class="panel empty-state">
            <p>Hesabınıza bağlı öğrenci kaydı bulunmamaktadır.</p>
        </section>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($guardianChildren as $child): ?>
                <?php
                $cid = (int) $child['student_id'];
                $childInternships = $byStudent[$cid] ?? [];
                $active = null;
                foreach ($childInternships as $ci) {
                    if (($ci['status'] ?? '') === 'active') {
                        $active = $ci;
                        break;
                    }
                }
                ?>
                <article class="panel child-card">
                    <div class="panel__head">
                        <div>
                            <h2 class="panel__title"><?= $e($child['full_name']) ?></h2>
                            <p class="panel__meta">
                                No: <?= $e($child['student_no']) ?> · <?= $e($child['school_name']) ?> / <?= $e($child['department_name']) ?> · <?= $e($child['class_name']) ?> (<?= $e($child['category_name']) ?>)
                            </p>
                        </div>
                        <?php if ($active !== null): ?>
                            <span class="pill pill--success">İşletmede</span>
                        <?php else: ?>
                            <span class="pill pill--warning">İşletmesiz</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($active !== null): ?>
                        <?php $counts = $active['attendance_counts'] ?? ['days_present' => 0, 'days_absent' => 0, 'days_excused' => 0, 'days_late' => 0]; ?>
                        <dl class="meta-list">
                            <div><dt>İşletme</dt><dd><?= $e($active['workplace_name']) ?></dd></div>
                            <div><dt>Koordinatör</dt><dd><?= $e($active['teacher_name']) ?></dd></div>
                            <div><dt>Dönem</dt><dd><?= $e($active['term_name']) ?> (<?= $e($dateFmt($active['start_date'])) ?> – <?= $e($dateFmt($active['end_date'])) ?>)</dd></div>
                        </dl>
                        <div class="mini-kpi">
                            <div class="mini-kpi__item mini-kpi__item--ok"><span>Geldi</span><strong><?= $e((int) $counts['days_present']) ?></strong></div>
                            <div class="mini-kpi__item mini-kpi__item--danger"><span>Gelmedi</span><strong><?= $e((int) $counts['days_absent']) ?></strong></div>
                            <div class="mini-kpi__item mini-kpi__item--info"><span>İzinli</span><strong><?= $e((int) $counts['days_excused']) ?></strong></div>
                            <div class="mini-kpi__item mini-kpi__item--warn"><span>Geç</span><strong><?= $e((int) $counts['days_late']) ?></strong></div>
                        </div>
                        <div class="panel__foot">
                            <a class="btn btn--outline btn--sm" href="/internships/<?= $e((int) $active['id']) ?>">Staj Özetini Görüntüle</a>
                        </div>
                    <?php else: ?>
                        <p class="muted-text">Öğrenci için henüz aktif işletme yerleştirmesi yapılmamıştır.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <?php if ($role === 'student' && $studentProfile !== null): ?>
        <section class="panel panel--compact">
            <div class="summary-strip">
                <div><span class="summary-strip__label">Öğrenci</span><strong><?= $e($studentProfile['full_name']) ?> (No: <?= $e($studentProfile['student_no']) ?>)</strong></div>
                <div><span class="summary-strip__label">Okul / Alan</span><strong><?= $e($studentProfile['school_name']) ?> · <?= $e($studentProfile['department_name']) ?></strong></div>
                <div><span class="summary-strip__label">Sınıf</span><strong><?= $e($studentProfile['class_name']) ?> (<?= $e($studentProfile['category_name']) ?>)</strong></div>
                <div><a class="btn btn--outline btn--sm" href="/students/<?= $e((int) $studentProfile['id']) ?>">Profil ve Staj Geçmişim</a></div>
            </div>
        </section>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Staj Kayıtları (<?= $e(count($internships)) ?>)</h2>
        </div>

        <?php if ($internships === []): ?>
            <div class="empty-state">
                <p>Şu anda kapsamınızda aktif bir staj kaydı bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Öğrenci</th>
                            <th>Okul / Sınıf</th>
                            <th>İşletme</th>
                            <th>Koordinatör</th>
                            <th>Dönem</th>
                            <th>Durum</th>
                            <th class="col-actions">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($internships as $row): ?>
                            <?php $st = $statusMeta((string) $row['status']); ?>
                            <tr>
                                <td>
                                    <strong><?= $e($row['student_name']) ?></strong>
                                    <div class="cell-sub">No: <?= $e($row['student_no']) ?></div>
                                </td>
                                <td>
                                    <?= $e($row['school_name']) ?>
                                    <div class="cell-sub"><?= $e($row['department_name']) ?> · <?= $e($row['class_name']) ?></div>
                                </td>
                                <td><?= $e($row['workplace_name']) ?></td>
                                <td><?= $e($row['teacher_name']) ?></td>
                                <td>
                                    <?= $e($row['term_name']) ?>
                                    <div class="cell-sub"><?= $e($dateFmt($row['start_date'])) ?> – <?= $e($dateFmt($row['end_date'])) ?></div>
                                </td>
                                <td><span class="pill <?= $e($st['class']) ?>"><?= $e($st['label']) ?></span></td>
                                <td class="col-actions">
                                    <a class="btn btn--primary btn--sm" href="/internships/<?= $e((int) $row['id']) ?>">Dosyayı Aç</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
