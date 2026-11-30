<?php
declare(strict_types=1);
/**
 * @var string $title
 * @var string $content
 * @var ?array $actor
 * @var callable $e
 * @var callable $roleLabel
 * @var string $csrfField
 * @var ?array $flash
 * @var ?array $credentials
 * @var int $unreadCount
 * @var string $activeNav
 * @var array $breadcrumbs
 * @var string $screen
 */
$navigation = [];
$role = '';
$avatarMonogram = 'ST';
if ($actor !== null) {
    $role = (string) $actor['role'];
    if ($role !== 'admin') {
        $navigation['dashboard'] = ['/', 'Panelim', 'grid'];
    }
    if (in_array($role, ['admin', 'teacher'], true)) {
        $navigation['schools'] = ['/schools', 'Okullar', 'school'];
        $navigation['reports'] = ['/reports', 'Raporlar', 'chart'];
    }
    $navigation['notifications'] = ['/notifications', 'Bildirimler', 'bell'];
    if ($role === 'admin') {
        $navigation['audit'] = ['/admin/audit', 'Denetim Günlüğü', 'book'];
    }

    $rawUser = trim((string) ($actor['username'] ?? ''));
    if ($rawUser !== '' && preg_match('/^([\p{L}\p{N}])/u', $rawUser, $m) === 1) {
        $avatarMonogram = strtoupper(strtr($m[1], [
            'i' => 'İ', 'ı' => 'I', 'ğ' => 'Ğ', 'ü' => 'Ü', 'ş' => 'Ş', 'ö' => 'Ö', 'ç' => 'Ç',
        ]));
    }
}
$homeUrl = $role === 'admin' ? '/schools' : '/';
$withTree = $role === 'admin';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> — Staj Takip Sistemi</title>
    <link rel="icon" type="image/png" href="/assets/sts-logo-icon.png">
    <link rel="apple-touch-icon" href="/assets/sts-logo-icon.png">
    <link rel="stylesheet" href="/assets/app.css?v=v5-d5-2">
    <link rel="stylesheet" href="/assets/account-mail.css?v=v5-d5-2">
    <script src="/assets/app.js?v=v5-d5-2" defer></script>
    <?php if (!empty($flash['remaining_seconds'])): ?>
        <script src="/assets/mail-cooldown.js?v=v5-d5-2" defer></script>
    <?php endif; ?>
    <?php if ($screen === 'audit'): ?>
        <link rel="stylesheet" href="/assets/audit-live.css?v=v5-d5-2">
        <script src="/assets/audit-live.js?v=v5-d5-2" defer></script>
    <?php endif; ?>
</head>
<body class="<?= $actor === null ? 'page-auth' : 'page-app screen-' . $e($screen) . ($withTree ? ' with-tree' : '') ?>">
    <a href="#main-content" class="skip-link">İçeriğe geç</a>
    <header class="site-header no-print">
        <div class="container masthead">
            <a class="brand" href="<?= $e($homeUrl) ?>">
                <span class="brand__mark">
                    <img src="/assets/sts-logo-icon.png" alt="STS" width="48" height="28">
                </span>
                <span class="brand__text">
                    <span class="brand__title">Staj Takip Sistemi</span>
                    <span class="brand__sub">SBİST MTAL</span>
                </span>
            </a>
            <?php if ($actor !== null): ?>
                <nav class="topnav topnav--inline" aria-label="Ana menü">
                    <?php foreach ($navigation as $key => [$url, $label, $icon]): ?>
                        <a class="topnav__link" href="<?= $e($url) ?>"<?= ($key === $activeNav && ($key !== 'schools' || $screen === 'schools')) ? ' aria-current="page"' : '' ?>>
                            <i class="icon icon--<?= $e($icon) ?>" aria-hidden="true"></i><?= $e($label) ?>
                            <?php if ($key === 'notifications' && $unreadCount > 0): ?>
                                <span class="badge-count" aria-label="<?= $e($unreadCount . ' okunmamış bildirim') ?>"><?= $e($unreadCount) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="account">
                    <span class="account__avatar" aria-hidden="true"><?= $e($avatarMonogram) ?></span>
                    <div class="account__meta">
                        <strong><?= $e($actor['username']) ?></strong>
                        <small><?= $e($roleLabel($role)) ?></small>
                    </div>
                    <form method="post" action="/logout">
                        <?= $csrfField ?>
                        <button class="btn btn--outline btn--logout" type="submit">Çıkış</button>
                    </form>
                </div>
            <?php else: ?>
                <span class="masthead__context">
                    <i class="icon icon--school" aria-hidden="true"></i>
                    Salihli Borsa İstanbul MTAL · Mesleki Eğitim Portalı
                </span>
            <?php endif; ?>
        </div>
    </header>

    <div class="print-brand" aria-hidden="true">
        <img src="/assets/sts-logo-icon.png" alt="" width="47" height="27">
        <span>Staj Takip Sistemi — Salihli Borsa İstanbul Mesleki ve Teknik Anadolu Lisesi (SBİST MTAL)</span>
    </div>

    <div class="workspace-shell">
        <div class="container workspace-grid">
            <?php if ($withTree): require __DIR__ . '/navigation_tree.php'; endif; ?>

            <main id="main-content" tabindex="-1" class="main-shell">
                <?php if ($actor !== null && $breadcrumbs !== []): ?>
                    <div class="breadcrumb-bar no-print">
                        <nav class="breadcrumbs" aria-label="Konum yolu">
                            <?php $parent = $breadcrumbs[count($breadcrumbs) - 2]['href'] ?? null; ?>
                            <?php if ($parent): ?>
                                <a class="back-link" aria-label="Bir üst sayfaya dön" title="Bir üst sayfaya dön" href="<?= $e($parent) ?>">←</a>
                            <?php endif; ?>
                            <ol class="breadcrumbs__list">
                                <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                                    <li class="breadcrumbs__item">
                                        <?php if (!empty($crumb['href'])): ?>
                                            <a class="breadcrumbs__link" href="<?= $e($crumb['href']) ?>"><?= $e($crumb['label']) ?></a>
                                        <?php else: ?>
                                            <span class="breadcrumbs__current" aria-current="page"><?= $e($crumb['label']) ?></span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </nav>
                    </div>
                <?php endif; ?>

                <?php require __DIR__ . '/flash_alert.php'; ?>

                <?php if ($credentials !== null && !empty($credentials['items'])): ?>
                    <section class="cred-banner no-print" aria-label="Tek seferlik giriş bilgileri">
                        <div class="cred-banner__head">
                            <div>
                                <h2 class="cred-banner__title"><?= $e($credentials['title'] ?? 'Yeni Hesap Giriş Bilgileri') ?></h2>
                                <p class="cred-banner__warn">Bu bilgiler yalnızca bir kez gösterilir. Sayfadan ayrılmadan önce kopyalayın.</p>
                            </div>
                        </div>
                        <div class="cred-grid">
                            <?php foreach ($credentials['items'] as $item): ?>
                                <div class="cred-card">
                                    <div class="cred-card__head">
                                        <span class="pill pill--info"><?= $e($item['role_label'] ?? '') ?></span>
                                        <strong class="cred-card__name"><?= $e($item['full_name'] ?? '') ?></strong>
                                    </div>
                                    <dl class="cred-dl">
                                        <div class="cred-dl__row">
                                            <dt><?= $e($item['login_label'] ?? 'Giriş') ?></dt>
                                            <dd>
                                                <code class="cred-code"><?= $e($item['login_value'] ?? '') ?></code>
                                                <button type="button" class="btn btn--outline btn--xs" data-copy-text="<?= $e($item['login_value'] ?? '') ?>">Kopyala</button>
                                            </dd>
                                        </div>
                                        <?php if (!empty($item['password'])): ?>
                                            <div class="cred-dl__row">
                                                <dt>Parola</dt>
                                                <dd>
                                                    <code class="cred-code cred-code--pass"><?= $e($item['password']) ?></code>
                                                    <button type="button" class="btn btn--primary btn--xs" data-copy-text="<?= $e($item['password']) ?>">Parolayı Kopyala</button>
                                                </dd>
                                            </div>
                                        <?php endif; ?>
                                    </dl>
                                    <?php if (!empty($item['note'])): ?>
                                        <p class="cred-card__note"><?= $e($item['note']) ?></p>
                                    <?php endif; ?>
                                    <?php if (($actor['role'] ?? null) === 'admin' && ($tab ?? null) === 'teachers'
                                        && isset($item['teacher_mail_id'], $item['teacher_mail_department_id'])
                                        && (int) ($department['id'] ?? 0) === $item['teacher_mail_department_id']): ?>
                                        <form method="post" action="/departments/<?= $e($item['teacher_mail_department_id']) ?>/teachers/<?= $e($item['teacher_mail_id']) ?>/enrollment-mail" class="inline-form">
                                            <?= $csrfField ?>
                                            <button type="submit" class="btn btn--outline btn--xs">Bilgi e-postası gönder</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>

    <footer class="footer no-print">
        <div class="container footer__inner">
            <span><strong>Staj Takip Sistemi</strong> · Salihli Borsa İstanbul Mesleki ve Teknik Anadolu Lisesi (SBİST MTAL)</span>
            <span>İşletmelerde Mesleki Eğitim Yönetim Portalı</span>
        </div>
    </footer>
</body>
</html>
