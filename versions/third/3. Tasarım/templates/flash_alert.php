<?php if ($flash !== null): ?>
    <?php $remaining = (int) ($flash['remaining_seconds'] ?? 0); ?>
    <div class="alert alert--<?= $e($flash['type'] ?? 'info') ?> no-print" role="status"<?= $remaining > 0 ? ' data-mail-cooldown="' . $e($remaining) . '"' : '' ?>>
        <?php if ($remaining > 0): ?>
            <span class="alert__text">Aynı türde e-posta göndermek için kalan süre
                <strong data-mail-cooldown-clock aria-hidden="true"><?= $e(sprintf('%d:%02d', intdiv($remaining, 60), $remaining % 60)) ?></strong>
                <span class="sr-only"><?= $e($remaining) ?> saniye.</span>
            </span>
        <?php else: ?>
            <span class="alert__text"><?= $e($flash['message'] ?? '') ?></span>
        <?php endif; ?>
    </div>
<?php endif; ?>
