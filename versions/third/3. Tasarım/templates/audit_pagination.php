<?php
$firstRecord = $totalRecords === 0 ? 0 : ($currentPage - 1) * $perPage + 1;
$lastRecord = min($totalRecords, $currentPage * $perPage);
$firstPageLink = max(1, min($currentPage - 2, $totalPages - 4));
?>
<div class="audit-footer" data-audit-footer data-per-page="<?= $e($perPage) ?>">
    <span class="audit-footer__range"><?= $e($firstRecord) ?>–<?= $e($lastRecord) ?> / <?= $e($totalRecords) ?> kayıt</span>
    <div class="audit-footer__controls">
        <nav class="audit-footer__sizes" aria-label="Sayfa başına kayıt">
            <span>Sayfa başına</span>
            <?php foreach ([20, 50, 100] as $size): ?>
                <?php if ($size === $perPage): ?>
                    <span class="audit-footer__button is-current" aria-current="true" tabindex="-1"><?= $e($size) ?></span>
                <?php else: ?>
                    <a class="audit-footer__button" data-audit-size="<?= $e($size) ?>" href="<?= $e($buildAuditUrl(['per_page' => $size, 'page' => ''])) ?>" aria-label="Sayfa başına <?= $e($size) ?> kayıt"><?= $e($size) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <nav class="audit-footer__pages" aria-label="<?= $e($paginationLabel ?? 'Denetim günlüğü sayfaları') ?>">
            <?php if ($currentPage > 1): ?>
                <a class="audit-footer__button audit-footer__arrow" data-audit-page href="<?= $e($buildAuditUrl(['page' => $currentPage - 1])) ?>" aria-label="Önceki sayfa">‹</a>
            <?php else: ?>
                <span class="audit-footer__button audit-footer__arrow" aria-disabled="true" aria-label="Önceki sayfa">‹</span>
            <?php endif; ?>
            <?php for ($number = $firstPageLink; $number <= min($totalPages, $firstPageLink + 4); $number++): ?>
                <?php if ($number === $currentPage): ?>
                    <span class="audit-footer__button is-current" aria-current="page" tabindex="-1"><?= $e($number) ?></span>
                <?php else: ?>
                    <a class="audit-footer__button" data-audit-page href="<?= $e($buildAuditUrl(['page' => $number])) ?>" aria-label="Sayfa <?= $e($number) ?>"><?= $e($number) ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($currentPage < $totalPages): ?>
                <a class="audit-footer__button audit-footer__arrow" data-audit-page href="<?= $e($buildAuditUrl(['page' => $currentPage + 1])) ?>" aria-label="Sonraki sayfa">›</a>
            <?php else: ?>
                <span class="audit-footer__button audit-footer__arrow" aria-disabled="true" aria-label="Sonraki sayfa">›</span>
            <?php endif; ?>
        </nav>
    </div>
</div>
