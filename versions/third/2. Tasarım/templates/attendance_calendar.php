<?php
declare(strict_types=1);
$months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$states = ['present' => ['G', 'Geldi'], 'absent' => ['Y', 'Gelmedi'], 'excused' => ['İ', 'İzinli'], 'late' => ['GÇ', 'Geç geldi']];
?>
<section id="attendance-calendar" class="panel">
    <h2 class="panel__title">Devam takvimi</h2>
    <nav class="calendar-nav" aria-label="Takvim ayı">
        <a class="calendar-arrow" data-attendance-month aria-label="Önceki ay" href="?month=<?= $e($monthStart->modify('-1 month')->format('Y-m')) ?>#attendance-calendar">‹</a>
        <strong aria-live="polite"><?= $e($months[(int) $monthStart->format('n') - 1] . ' ' . $monthStart->format('Y')) ?></strong>
        <a class="calendar-arrow" data-attendance-month aria-label="Sonraki ay" href="?month=<?= $e($monthStart->modify('+1 month')->format('Y-m')) ?>#attendance-calendar">›</a>
    </nav>
    <p class="calendar-status" role="status" hidden></p>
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
    <small><?= $attendanceDays ? 'G · Geldi　 Y · Gelmedi　 İ · İzinli　 GÇ · Geç geldi' : 'Bu ay için yoklama kaydı bulunmuyor.' ?></small>
</section>
