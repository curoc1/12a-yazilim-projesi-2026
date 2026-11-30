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
 */
$navigation = [];
if ($actor !== null) {
    $role = $actor['role'];
    if ($role !== 'admin') {
        $navigation['dashboard'] = ['/', 'Panelim', 'grid'];
    }
    if (in_array($role, ['admin', 'teacher'], true)) {
        $navigation['schools'] = [$schoolsNavUrl ?? '/schools', 'Okullar', 'school'];
        $navigation['reports'] = ['/reports', 'Raporlar', 'chart'];
    }
    $navigation['notifications'] = ['/notifications', 'Bildirimler', 'bell'];
    if ($role === 'admin') {
        $navigation['automation'] = ['/admin/automations', 'Otomasyon', 'bolt'];
        $navigation['audit'] = [$auditNavUrl ?? '/admin/audit', 'Denetim Günlüğü', 'book'];
    }
}
$homeUrl = ($actor['role'] ?? '') === 'admin' ? '/schools' : '/';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> — Staj Takip Sistemi</title>
    <link rel="icon" type="image/png" href="/assets/sts-logo-icon.png">
    <link rel="apple-touch-icon" href="/assets/sts-logo-icon.png">
    <link rel="stylesheet" href="/assets/app.css?v=design4-main-2">
    <link rel="stylesheet" href="/assets/design-2.css?v=bilgi-1">
    <link rel="stylesheet" href="/assets/design-4.css?v=login-notice">
    <link rel="stylesheet" href="/assets/account-mail.css">
    <script src="/assets/app.js?v=akiscilik-1" defer></script>
    <script src="/assets/sidebar.js?v=3" defer></script>
    <script src="/assets/attendance.js" defer></script>
    <script src="/assets/page-guide.js" defer></script>
    <?php if ($screen === 'student_detail' && $role === 'admin'): ?>
        <script src="/assets/profile-photo.js" defer></script>
    <?php endif; ?>
    <?php if (!empty($flash['remaining_seconds'])): ?>
        <script src="/assets/mail-cooldown.js" defer></script>
    <?php endif; ?>
    <?php if (in_array($screen, ['audit', 'automation_logs'], true)): ?>
        <link rel="stylesheet" href="/assets/audit-live.css">
        <script src="/assets/audit-live.js?v=automation-main" defer></script>
    <?php endif; ?>
    <?php if (in_array($screen, ['automations', 'automation_logs'], true)): ?>
        <link rel="stylesheet" href="/assets/automation.css?v=design4-recipients">
        <script src="/assets/automation.js?v=design4-recipients" defer></script>
    <?php endif; ?>
</head>
<body class="<?= $actor === null ? 'page-auth' : 'page-app screen-' . $e($screen) . ($showSchoolExplorer ? ' with-tree' : '') ?>"
    <?php if (($actor['role'] ?? null) === 'admin'): ?>
        data-navigation-scope="<?= $e($navigationScope) ?>" data-remember-branches="<?= $navigationPreferences['schools'] ? '1' : '0' ?>"
    <?php endif; ?>>
    <a href="#main-content" class="skip-link">İçeriğe geç</a>
    <header id="site-sidebar" class="site-header no-print">
        <div class="container masthead">
            <a class="brand" href="<?= $e($homeUrl) ?>">
                <img src="/assets/sts-logo-icon.png" alt="" width="62" height="36">
                <span>Staj Takip Sistemi</span>
            </a>
            <?php if ($actor === null): ?>
                <span class="masthead__context"><i class="icon icon--school" aria-hidden="true"></i> Mesleki Eğitim Portalı</span>
            <?php else: ?>
                <button type="button" class="btn btn--sm sidebar-close" aria-label="Menüyü kapat" hidden>×</button>
            <?php endif; ?>
        </div>
        <?php if ($actor !== null): ?>
            <nav class="container topnav" aria-label="Ana menü">
                <?php foreach ($navigation as $key => [$url, $label, $icon]): ?>
                    <a class="topnav__link<?= $key === 'schools' && $showSchoolExplorer ? ' topnav__link--section' : '' ?>" href="<?= $e($url) ?>"<?= ($key === $activeNav && ($key !== 'schools' || $screen === 'schools')) ? ' aria-current="page"' : '' ?>>
                        <i class="icon icon--<?= $e($icon) ?>" aria-hidden="true"></i><?= $e($label) ?>
                        <?php if ($key === 'notifications' && $unreadCount > 0): ?>
                            <span class="badge-count" aria-label="<?= $e($unreadCount . ' okunmamış bildirim') ?>"><?= $e($unreadCount) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </header>
    <?php if ($showSchoolExplorer): require __DIR__ . '/navigation_tree.php'; endif; ?>
    <?php if ($actor !== null): ?>
        <header class="workspace-header no-print">
            <div class="container workspace-header__inner">
                <button type="button" class="btn btn--outline sidebar-toggle" aria-controls="site-sidebar" aria-expanded="false" hidden>Menü</button>
                <?php if ($showSchoolExplorer): ?>
                    <button type="button" class="btn btn--outline sidebar-toggle" aria-controls="school-explorer" aria-expanded="false" hidden>Okul menüsü</button>
                <?php endif; ?>
            <?php if ($breadcrumbs !== []): ?>
                <nav class="breadcrumbs" aria-label="Konum yolu">
                    <?php $parent = $breadcrumbs[count($breadcrumbs) - 2]['href'] ?? null; ?>
                    <?php if ($parent): ?><a class="back-link workspace-back" aria-label="Bir üst sayfaya dön" href="<?= $e($parent) ?>"><span class="workspace-back__arrow" aria-hidden="true"></span>Geri</a><?php endif; ?>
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
            <?php else: ?>
                <span class="workspace-header__title"><?= $e($title) ?></span>
            <?php endif; ?>
                <div class="account">
                    <span class="account__icon icon icon--user" aria-hidden="true"></span>
                    <div><strong><?= $e($actor['username']) ?></strong><small><?= $e($roleLabel($role)) ?></small></div>
                    <?php if ($role === 'admin'): ?>
                        <button type="button" class="btn btn--outline btn--sm" data-open-navigation-settings aria-haspopup="dialog" hidden>Ayarlar</button>
                    <?php endif; ?>
                    <form method="post" action="/logout">
                        <?= $csrfField ?>
                        <button class="btn btn--outline btn--sm" type="submit">Çıkış</button>
                    </form>
                </div>
            </div>
        </header>
    <?php endif; ?>
    <?php if (($actor['role'] ?? null) === 'admin'): require __DIR__ . '/navigation_settings.php'; endif; ?>
    <div class="print-brand" aria-hidden="true"><img src="/assets/sts-logo-icon.png" alt="" width="47" height="27">Staj Takip Sistemi</div>
    <main id="main-content" tabindex="-1" class="main-shell">
        <div class="container">
            <?php if ($screen !== 'login') require __DIR__ . '/flash_alert.php'; ?>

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
        </div>
    </main>

    <footer class="footer no-print">
        <div class="container footer__inner">
            <span>Staj Takip Sistemi</span>
            <span>İşletmelerde Mesleki Eğitim</span>
        </div>
    </footer>
</body>
</html>
