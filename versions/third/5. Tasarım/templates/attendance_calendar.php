<?php
declare(strict_types=1);
$months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$states = ['present' => ['G', 'Geldi'], 'absent' => ['Y', 'Gelmedi'], 'excused' => ['İ', 'İzinli'], 'late' => ['GÇ', 'Geç geldi']];
?>
<section id="attendance-calendar" class="panel">
    <div class="panel__head">
        <h2 class="panel__title">Devam takvimi</h2>
    </div>
    <nav class="calendar-nav" aria-label="Takvim ayı">
        <a class="back-link" aria-label="Önceki ay" href="?month=<?= $e($monthStart->modify('-1 month')->format('Y-m')) ?>#attendance-calendar">‹</a>
        <strong><?= $e($months[(int) $monthStart->format('n') - 1] . ' ' . $monthStart->format('Y')) ?></strong>
        <a class="back-link" aria-label="Sonraki ay" href="?month=<?= $e($monthStart->modify('+1 month')->format('Y-m')) ?>#attendance-calendar">›</a>
    </nav>
    <div class="attendance-grid">
        <?php foreach (['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $weekday): ?><small><?= $weekday ?></small><?php endforeach; ?>
        <?php for ($i = 1; $i < (int) $monthStart->format('N'); $i++): ?><span></span><?php endfor; ?>
        <?php for ($day = 1; $day <= (int) $monthStart->format('t'); $day++): ?>
            <?php $date = sprintf('%s-%02d', $monthStart->format('Y-m'), $day); $state = $attendanceDays[$date] ?? ''; ?>
            <span class="cal-day <?= $e($state) ?>" title="<?= $e($states[$state][1] ?? 'Kayıt yok') ?>">
                <?= $day ?> <small aria-hidden="true"><?= $e($states[$state][0] ?? '') ?></small>
                <span class="sr-only"><?= $e($states[$state][1] ?? 'Kayıt yok') ?></span>
            </span>
        <?php endfor; ?>
    </div>
    <?php if ($attendanceDays): ?>
        <div class="calendar-legend" aria-label="Yoklama renk açıklamaları">
            <span class="calendar-legend__item pill--success">G · Geldi</span>
            <span class="calendar-legend__item pill--danger">Y · Gelmedi</span>
            <span class="calendar-legend__item pill--info">İ · İzinli</span>
            <span class="calendar-legend__item pill--warning">GÇ · Geç geldi</span>
        </div>
    <?php else: ?>
        <small>Bu ay için yoklama kaydı bulunmuyor.</small>
    <?php endif; ?>
</section>
