<p><a class="text-link" href="/">← Stajlarıma dön</a></p>
<div class="page-heading"><div><p class="eyebrow">STAJ DOSYASI</p><h1><?= $e($internship['student_name']) ?></h1><p class="workplace-name"><?= $e($internship['workplace_name']) ?> · Koordinatör: <?= $e($internship['teacher_name']) ?></p><?php if (!$summaryOnly && (!empty($internship['student_no']) || !empty($internship['class_name']) || !empty($internship['department']))): ?><p class="muted">Öğrenci no: <?= $e($internship['student_no'] ?? '—') ?> · Sınıf: <?= $e($internship['class_name'] ?? '—') ?> · Alan: <?= $e($internship['department'] ?? '—') ?></p><?php endif; ?><p class="muted"><?= $e($internship['term_name']) ?> · <?= $e($internship['start_date']) ?> — <?= $e($internship['end_date']) ?></p></div><span class="badge <?= $internship['archived_at']!==null?'':'positive' ?>"><?= $internship['archived_at']!==null?'Arşiv':'Aktif' ?></span></div>
<?php if (!$writable): ?><p class="notice">Bu kayıt arşivlenmiş veya bağlantılarından biri pasif. Geçmiş bilgiler korunmaktadır.</p><?php endif; ?>
<?php $base='/internships/'.(int)$internship['id']; ?>
<?php if ($summaryOnly): ?>
<section class="card"><h2>Devam özeti</h2><p>Yalnız bağlı öğrencinin staj ve devam özeti gösterilir.</p><div class="metrics"><?php foreach (['present','absent','excused','late'] as $status): ?><div><strong><?= $e($internship['attendance_counts'][$status]??0) ?></strong><span><?= $e($statusNames[$status]) ?></span></div><?php endforeach; ?></div></section>
<?php else: ?>
<section class="card"><h2>Devam göstergeleri</h2><div class="metrics"><?php foreach (['present','absent','excused','late'] as $status): ?><div><strong><?= $e($detail['indicators']['days_'.$status]) ?></strong><span><?= $e($statusNames[$status]) ?></span></div><?php endforeach; ?></div><p><?= $e($detail['indicators']['message']) ?></p></section>
<?php require __DIR__.'/attendance.php'; require __DIR__.'/weekly.php'; require __DIR__.'/assessments.php'; ?>
<?php endif; ?>
