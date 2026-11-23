<section class="card error-page">
    <p class="eyebrow">İstek sonucu · <?= $e($status) ?></p>
    <h1><?= $e($title) ?></h1>
    <p role="alert"><?= $e($message) ?></p>
    <p class="muted">Form bilgilerinizi kontrol ederek işlemi yeniden deneyebilirsiniz.</p>
    <div class="actions">
        <?php if (!empty($backHref) && !empty($backLabel)): ?><a class="button" href="<?= $e($backHref) ?>"><?= $e($backLabel) ?></a><?php endif; ?>
        <a class="button <?= !empty($backHref) ? 'secondary' : '' ?>" href="<?= $actor ? '/' : '/login' ?>"><?= $actor ? 'Stajlarıma dön' : 'Giriş sayfasına dön' ?></a>
    </div>
</section>
