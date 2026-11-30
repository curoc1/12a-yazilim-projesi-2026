<?php $infoId = $guide[2] ?? 'page-guide'; ?>
<button type="button" class="page-guide__button no-print" popovertarget="<?= $e($infoId) ?>" aria-label="<?= $e('Bilgi: ' . $guide[0]) ?>">
    <span aria-hidden="true">i</span>
</button>
<div id="<?= $e($infoId) ?>" class="page-guide no-print" popover="auto">
    <strong><?= $e($guide[0]) ?></strong>
    <p><?= $e($guide[1]) ?></p>
</div>
