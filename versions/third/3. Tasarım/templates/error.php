<?php
declare(strict_types=1);
/**
 * @var callable $e
 * @var int $status
 * @var string $message
 * @var ?array $actor
 */
?>
<section class="panel error-panel">
    <div class="error-panel__code"><?= $e((int) $status) ?></div>
    <h1 class="error-panel__title">İşlem tamamlanamadı</h1>
    <p class="error-panel__msg"><?= $e($message) ?></p>
    <div class="form-actions">
        <a class="btn btn--primary" href="<?= $actor !== null && $actor['role'] === 'admin' ? '/schools' : '/' ?>">Ana sayfaya dön</a>
    </div>
</section>
