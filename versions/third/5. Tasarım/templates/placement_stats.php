<?php
declare(strict_types=1);
/** @var array $stats Counts within the current hierarchy level. */
$totalStudents = (int) ($stats['total_students'] ?? 0);
$placedStudents = (int) ($stats['placed_students'] ?? 0);
$unplacedStudents = (int) ($stats['unplaced_students'] ?? 0);
$placementPct = $totalStudents > 0 ? (int) round(($placedStudents / $totalStudents) * 100) : 0;

$indicators = [
    ['total_students', 'Toplam Öğrenci', 'people', 'total', $totalStudents],
    ['placed_students', 'Staja yerleştirilen', 'briefcase', 'placed', $placedStudents],
    ['unplaced_students', 'Staja yerleşmeyen', 'clock', 'waiting', $unplacedStudents],
];
?>
<section class="kpi-block" aria-label="Öğrenci yerleştirme durumu">
    <div class="kpi-strip">
        <?php foreach ($indicators as [$key, $label, $icon, $tone, $val]): ?>
            <div class="kpi-card kpi-card--<?= $e($tone) ?>">
                <span class="metric-icon"><i class="icon icon--<?= $e($icon) ?>" aria-hidden="true"></i></span>
                <span class="kpi-card__label"><?= $e($label) ?></span>
                <strong class="kpi-card__value"><?= $e($val) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($totalStudents > 0): ?>
        <div class="placement-bar">
            <span class="placement-bar__label">Yerleştirme oranı</span>
            <progress class="placement-meter" value="<?= $e($placedStudents) ?>" max="<?= $e($totalStudents) ?>"><?= $e($placementPct) ?>%</progress>
            <span class="placement-bar__pct">%<?= $e($placementPct) ?> (<?= $e($placedStudents) ?>/<?= $e($totalStudents) ?>)</span>
        </div>
    <?php endif; ?>
</section>
