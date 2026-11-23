<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title ?? 'Staj Takip Sistemi') ?> · STS</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<a class="skip-link" href="#main">İçeriğe geç</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="/"><span class="brand-mark">S</span><span>Staj Takip Sistemi<small>Okul · Öğrenci · İşletme</small></span></a>
        <?php if ($actor): ?>
        <div class="account"><span><?= $e($actor['username']) ?><small><?= $e($roleNames[$actor['role']] ?? $actor['role']) ?></small></span>
            <form action="/logout" method="post"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button class="button-quiet" type="submit">Çıkış yap</button></form>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($actor): ?>
    <nav class="shell nav" aria-label="Ana menü">
        <a href="/" <?= ($currentPath === '/' || str_starts_with($currentPath, '/internships/')) ? 'aria-current="page"' : '' ?>>Stajlarım</a>
        <?php if ($canReport): ?><a href="/reports" <?= str_starts_with($currentPath, '/reports') ? 'aria-current="page"' : '' ?>>Raporlar</a><?php endif; ?>
        <a href="/notifications" <?= str_starts_with($currentPath, '/notifications') ? 'aria-current="page"' : '' ?>>Bildirimler<?= ($unreadCount ?? 0) > 0 ? ' (' . $e($unreadCount) . ')' : '' ?></a>
        <?php if ($isAdmin): ?><a href="/admin" <?= ($currentPath === '/admin' || (str_starts_with($currentPath, '/admin/') && !str_starts_with($currentPath, '/admin/audit'))) ? 'aria-current="page"' : '' ?>>Yönetim</a><a href="/admin/audit" <?= str_starts_with($currentPath, '/admin/audit') ? 'aria-current="page"' : '' ?>>Denetim günlüğü</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</header>
<main id="main" class="shell main">
    <?php if ($flash): ?><div class="notice success" role="status"><?= $e($flash) ?></div><?php endif; ?>
    <?php require $templateFile; ?>
</main>
<footer class="shell footer">STS · Staj sürecini birlikte takip edin.</footer>
</body>
</html>
