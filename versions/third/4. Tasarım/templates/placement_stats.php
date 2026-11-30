<?php
declare(strict_types=1);
/** @var array $stats Counts within the current hierarchy level. */
$indicators = [
    ['total_students', 'Toplam Öğrenci', 'people', 'total'],
    ['placed_students', 'Staja yerleştirilen', 'briefcase', 'placed'],
    ['unplaced_students', 'Staja yerleşmeyen', 'clock', 'waiting'],
];
?>
<section class="kpi-strip" aria-label="Öğrenci yerleştirme durumu">
    <?php foreach ($indicators as [$key, $label, $icon, $tone]): ?>
        <div class="kpi-card kpi-card--<?= $e($tone) ?>">
            <span class="metric-icon"><i class="icon icon--<?= $e($icon) ?>" aria-hidden="true"></i></span>
            <span class="kpi-card__label"><?= $e($label) ?></span>
            <strong class="kpi-card__value"><?= $e((int) ($stats[$key] ?? 0)) ?></strong>
        </div>
    <?php endforeach; ?>
</section>
