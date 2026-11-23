<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $department
 * @var string $tab
 * @var bool $includeArchived
 * @var array $classes
 * @var array $categories
 * @var array $teachers
 * @var array $workplaces
 * @var array $guardians
 * @var int $now
 * @var callable $e
 * @var callable $phoneFmt
 * @var string $csrfField
 */
$isAdmin = ($actor['role'] ?? '') === 'admin';
$deptId = (int) $department['id'];
$schoolId = (int) $department['school_id'];
$stats = $department['stats'] ?? [];
$archivedQuery = $includeArchived ? '&archived=1' : '';
$currentUrl = '/departments/' . $deptId . '?tab=' . $tab . $archivedQuery;
?>

<div class="page-head">
    <div>
        <p class="entity-label">Alan</p>
        <h1 class="page-head__title">
            <?= $e($department['name']) ?>
            <?php if (($department['code'] ?? '') !== ''): ?>
                <span class="pill pill--neutral mono"><?= $e($department['code']) ?></span>
            <?php endif; ?>
        </h1>
        <p class="page-head__sub"><?= $e($department['school_name']) ?> · <?= $e($stats['classes'] ?? 0) ?> sınıf · <?= $e($stats['teachers'] ?? 0) ?> öğretmen · <?= $e($stats['workplaces'] ?? 0) ?> işletme</p>
    </div>
    <div class="page-head__actions">
        <?php if ($includeArchived): ?>
            <a class="btn btn--outline btn--sm" href="/departments/<?= $e($deptId) ?>?tab=<?= $e($tab) ?>">Yalnızca aktif kayıtlar</a>
        <?php else: ?>
            <a class="btn btn--outline btn--sm" href="/departments/<?= $e($deptId) ?>?tab=<?= $e($tab) ?>&archived=1">Arşivlenenleri Göster</a>
        <?php endif; ?>
        <a class="btn btn--outline btn--sm" href="/reports?department_id=<?= $e($deptId) ?>">Alan Raporu</a>
    </div>
</div>

<?php require __DIR__ . '/placement_stats.php'; ?>

<nav class="tab-bar" aria-label="Alan sekmeleri">
    <a class="tab-bar__item"<?= $tab === 'classes' ? ' aria-current="page"' : '' ?> href="/departments/<?= $e($deptId) ?>?tab=classes<?= $e($archivedQuery) ?>">
        Sınıflar <span class="tab-bar__count"><?= $e(count($classes)) ?></span>
    </a>
    <a class="tab-bar__item"<?= $tab === 'teachers' ? ' aria-current="page"' : '' ?> href="/departments/<?= $e($deptId) ?>?tab=teachers<?= $e($archivedQuery) ?>">
        Öğretmenler <span class="tab-bar__count"><?= $e(count($teachers)) ?></span>
    </a>
    <a class="tab-bar__item"<?= $tab === 'workplaces' ? ' aria-current="page"' : '' ?> href="/departments/<?= $e($deptId) ?>?tab=workplaces<?= $e($archivedQuery) ?>">
        İşletmeler <span class="tab-bar__count"><?= $e(count($workplaces)) ?></span>
    </a>
    <a class="tab-bar__item"<?= $tab === 'guardians' ? ' aria-current="page"' : '' ?> href="/departments/<?= $e($deptId) ?>?tab=guardians<?= $e($archivedQuery) ?>">
        Veliler <span class="tab-bar__count"><?= $e(count($guardians)) ?></span>
    </a>
</nav>

<?php if ($tab === 'classes'): ?>
    <?php if ($isAdmin && $department['archived_at'] === null): ?>
        <details class="panel collapsible-panel"<?= ($_GET['new_class'] ?? '') === '1' ? ' open' : '' ?>>
            <summary class="collapsible-panel__summary">
                <span class="btn btn--primary btn--sm">+ Sınıf Ekle</span>
                <span class="collapsible-panel__hint">Okulda tanımlı dinamik kategorilerden birini seçerek yeni sınıf açınız.</span>
            </summary>
            <div class="collapsible-panel__body">
                <?php if ($categories === []): ?>
                    <form method="post" action="/schools/<?= $e($schoolId) ?>/categories/create" class="form-stack">
                        <?= $csrfField ?>
                        <input type="hidden" name="return_department" value="<?= $e($deptId) ?>">
                        <label for="first-category">Önce bir sınıf kategorisi oluşturun</label>
                        <input id="first-category" class="input" name="name" maxlength="80" required placeholder="Örn. ATP">
                        <button class="btn btn--primary" type="submit">Kategoriyi ekle ve devam et</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="/departments/<?= $e($deptId) ?>/classes/create" class="form-grid">
                        <?= $csrfField ?>
                        <div class="field">
                            <label class="field__label" for="class-category">Sınıf Kategorisi *</label>
                            <select id="class-category" class="input" name="category_id" required>
                                <option value="">Kategori seçiniz…</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $e((int) $cat['id']) ?>"><?= $e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field field--span-2">
                            <label class="field__label" for="class-name">Sınıf Adı *</label>
                            <input id="class-name" class="input" type="text" name="name" maxlength="80" required placeholder="Örn. 12/A">
                        </div>
                        <div class="form-actions field--full">
                            <button type="submit" class="btn btn--primary">Sınıfı Oluştur</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </details>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Sınıflar</h2>
        </div>
        <?php if ($classes === []): ?>
            <div class="empty-state">
                <p>Bu alanda henüz sınıf tanımlanmamıştır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Sınıf</th>
                            <th>Kategori</th>
                            <th class="col-num">Toplam Öğrenci</th>
                            <th class="col-num">İşletmede</th>
                            <th class="col-num">İşletmesiz</th>
                            <th class="col-actions">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $cls): ?>
                            <?php $cs = $cls['stats'] ?? []; ?>
                            <tr class="<?= $cls['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td>
                                    <a class="table-link" href="/classes/<?= $e((int) $cls['id']) ?>"><?= $e($cls['name']) ?></a>
                                    <?php if ($cls['archived_at'] !== null): ?>
                                        <span class="pill pill--neutral">Arşivli</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="pill pill--info"><?= $e($cls['category_name']) ?></span></td>
                                <td class="col-num"><strong><?= $e((int) ($cs['total_students'] ?? 0)) ?></strong></td>
                                <td class="col-num"><span class="pill pill--success"><?= $e((int) ($cs['placed_students'] ?? 0)) ?></span></td>
                                <td class="col-num"><span class="pill <?= (int) ($cs['unplaced_students'] ?? 0) > 0 ? 'pill--warning' : 'pill--neutral' ?>"><?= $e((int) ($cs['unplaced_students'] ?? 0)) ?></span></td>
                                <td class="col-actions">
                                    <a class="btn btn--primary btn--sm" href="/classes/<?= $e((int) $cls['id']) ?>">Öğrenci Listesi</a>
                                    <?php if ($isAdmin): ?>
                                        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive-entity" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="entity" value="class">
                                            <input type="hidden" name="id" value="<?= $e((int) $cls['id']) ?>">
                                            <input type="hidden" name="archived" value="<?= $cls['archived_at'] === null ? '1' : '0' ?>">
                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                            <button type="submit" class="btn btn--outline btn--sm"><?= $cls['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($tab === 'teachers'): ?>
    <?php if ($isAdmin && $department['archived_at'] === null): ?>
        <details class="panel collapsible-panel">
            <summary class="collapsible-panel__summary">
                <span class="btn btn--primary btn--sm">+ Öğretmen Ekle</span>
                <span class="collapsible-panel__hint">Koordinatör öğretmen hesabı oluşturunuz; parola boş bırakılırsa otomatik üretilir.</span>
            </summary>
            <div class="collapsible-panel__body">
                <form method="post" action="/departments/<?= $e($deptId) ?>/teachers/create" class="form-grid">
                    <?= $csrfField ?>
                    <div class="field">
                        <label class="field__label" for="teacher-name">Adı soyadı *</label>
                        <input id="teacher-name" class="input" type="text" name="full_name" maxlength="200" required>
                    </div>
                    <div class="field">
                        <label class="field__label" for="teacher-email">E-posta *</label>
                        <input id="teacher-email" class="input" type="email" name="email" maxlength="200" required>
                    </div>
                    <div class="field">
                        <label class="field__label" for="teacher-phone">Cep Telefonu (5XXXXXXXXX)</label>
                        <input id="teacher-phone" class="input" type="tel" name="phone" maxlength="20" placeholder="5XXXXXXXXX" data-phone-input>
                    </div>
                    <div class="field">
                        <label class="field__label" for="teacher-username">Kullanıcı Adı (İsteğe bağlı)</label>
                        <input id="teacher-username" class="input" type="text" name="username" maxlength="80" placeholder="Boşsa otomatik üretilir">
                    </div>
                    <div class="field field--span-2">
                        <label class="field__label" for="teacher-password">Parola (Boşsa Otomatik Üretilir, 0 ile Başlayamaz)</label>
                        <div class="input-group">
                            <input id="teacher-password" class="input mono" type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Boş bırakın veya üretin" data-auto-password>
                            <button type="button" class="btn btn--outline btn--sm" data-generate-password="teacher-password">Şifre Üret</button>
                            <button type="button" class="btn btn--outline btn--sm" data-copy-from="teacher-password">Kopyala</button>
                        </div>
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary">Öğretmeni Kaydet</button>
                    </div>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Koordinatör Öğretmenler</h2>
        </div>
        <?php if ($teachers === []): ?>
            <div class="empty-state">
                <p>Bu alanda kayıtlı koordinatör öğretmen bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Adı soyadı</th>
                            <th>Kullanıcı Adı / E-posta</th>
                            <th>Telefon</th>
                            <th>Durum</th>
                            <?php if ($isAdmin): ?><th class="col-actions">Hesap İşlemleri</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $t): ?>
                            <?php $isLocked = $t['locked_until'] !== null && (int) $t['locked_until'] > $now; ?>
                            <tr class="<?= $t['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td><strong><?= $e($t['full_name']) ?></strong></td>
                                <td>
                                    <span class="mono"><?= $e($t['username']) ?></span>
                                    <div class="cell-sub"><?= $e($t['email']) ?></div>
                                </td>
                                <td class="mono"><?= $e($phoneFmt($t['phone'])) ?></td>
                                <td>
                                    <?php if ($t['archived_at'] !== null): ?>
                                        <span class="pill pill--neutral">Arşivli</span>
                                    <?php elseif (empty($t['active'])): ?>
                                        <span class="pill pill--warning">Pasif</span>
                                    <?php else: ?>
                                        <span class="pill pill--success">Aktif</span>
                                    <?php endif; ?>
                                    <?php if ($isLocked): ?>
                                        <span class="pill pill--danger">Kilitli</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="col-actions">
                                        <form method="post" action="/admin/users/<?= $e((int) $t['user_id']) ?>/reset" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                            <button type="submit" class="btn btn--outline btn--xs">Parola Sıfırla</button>
                                        </form>
                                        <?php if ($isLocked): ?>
                                            <form method="post" action="/admin/users/<?= $e((int) $t['user_id']) ?>/unlock" class="inline-form">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                                <button type="submit" class="btn btn--outline btn--xs">Kilit Aç</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="/admin/users/<?= $e((int) $t['user_id']) ?>/state" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                            <input type="hidden" name="state" value="<?= !empty($t['active']) && $t['archived_at'] === null ? 'inactive' : 'active' ?>">
                                            <button type="submit" class="btn btn--outline btn--xs"><?= !empty($t['active']) && $t['archived_at'] === null ? 'Pasifleştir' : 'Aktifleştir' ?></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($tab === 'workplaces'): ?>
    <?php if ($isAdmin && $department['archived_at'] === null): ?>
        <div class="dual-panels">
            <details class="panel collapsible-panel">
                <summary class="collapsible-panel__summary">
                    <span class="btn btn--primary btn--sm">+ İşletme Ekle</span>
                    <span class="collapsible-panel__hint">Yeni staj işletmesi ve kontenjan bilgisi tanımlayınız.</span>
                </summary>
                <div class="collapsible-panel__body">
                    <form method="post" action="/departments/<?= $e($deptId) ?>/workplaces/create" class="form-grid">
                        <?= $csrfField ?>
                        <div class="field field--span-2">
                            <label class="field__label" for="wp-name">İşletme Adı *</label>
                            <input id="wp-name" class="input" type="text" name="name" maxlength="200" required>
                        </div>
                        <div class="field">
                            <label class="field__label" for="wp-sector">Sektör</label>
                            <input id="wp-sector" class="input" type="text" name="sector" maxlength="120">
                        </div>
                        <div class="field">
                            <label class="field__label" for="wp-quota">Kontenjan</label>
                            <input id="wp-quota" class="input" type="number" name="quota" min="0" value="2">
                        </div>
                        <div class="field">
                            <label class="field__label" for="wp-phone">İşletme Telefonu</label>
                            <input id="wp-phone" class="input" type="text" name="phone" maxlength="40">
                        </div>
                        <div class="field field--span-2">
                            <label class="field__label" for="wp-address">Adres</label>
                            <input id="wp-address" class="input" type="text" name="address" maxlength="400">
                        </div>
                        <div class="form-actions field--full">
                            <button type="submit" class="btn btn--primary">İşletmeyi Kaydet</button>
                        </div>
                    </form>
                </div>
            </details>

            <details class="panel collapsible-panel">
                <summary class="collapsible-panel__summary">
                    <span class="btn btn--outline btn--sm">+ İşletme Yetkilisi ekle ve bağla</span>
                    <span class="collapsible-panel__hint">Seçili işletme için yetkili kullanıcı hesabı oluşturur ve otomatik bağlar.</span>
                </summary>
                <div class="collapsible-panel__body">
                    <?php if ($workplaces === []): ?>
                        <p class="muted-text">Önce en az bir işletme ekleyiniz.</p>
                    <?php else: ?>
                        <form method="post" action="/departments/<?= $e($deptId) ?>/officials/create" class="form-grid">
                            <?= $csrfField ?>
                            <div class="field field--span-2">
                                <label class="field__label" for="off-wp">İşletme *</label>
                                <select id="off-wp" class="input" name="workplace_id" required>
                                    <option value="">İşletme seçiniz…</option>
                                    <?php foreach ($workplaces as $w): ?>
                                        <?php if ($w['archived_at'] === null): ?>
                                            <option value="<?= $e((int) $w['id']) ?>"><?= $e($w['name']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label class="field__label" for="off-name">Yetkilinin adı soyadı *</label>
                                <input id="off-name" class="input" type="text" name="full_name" maxlength="200" required>
                            </div>
                            <div class="field">
                                <label class="field__label" for="off-email">E-posta *</label>
                                <input id="off-email" class="input" type="email" name="email" maxlength="200" required>
                            </div>
                            <div class="field">
                                <label class="field__label" for="off-phone">Cep Telefonu (5XXXXXXXXX)</label>
                                <input id="off-phone" class="input" type="tel" name="phone" maxlength="20" placeholder="5XXXXXXXXX" data-phone-input>
                            </div>
                            <div class="field">
                                <label class="field__label" for="off-user">Kullanıcı Adı (İsteğe bağlı)</label>
                                <input id="off-user" class="input" type="text" name="username" maxlength="80" placeholder="Boşsa otomatik">
                            </div>
                            <div class="field field--span-2">
                                <label class="field__label" for="off-pass">Parola (Boşsa Otomatik Üretilir)</label>
                                <div class="input-group">
                                    <input id="off-pass" class="input mono" type="text" name="password" maxlength="72" autocomplete="new-password" data-auto-password>
                                    <button type="button" class="btn btn--outline btn--sm" data-generate-password="off-pass">Şifre Üret</button>
                                    <button type="button" class="btn btn--outline btn--sm" data-copy-from="off-pass">Kopyala</button>
                                </div>
                            </div>
                            <div class="form-actions field--full">
                                <button type="submit" class="btn btn--primary">Yetkiliyi Oluştur ve Bağla</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        </div>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">İşletmeler ve Yetkililer</h2>
        </div>
        <?php if ($workplaces === []): ?>
            <div class="empty-state">
                <p>Bu alanda kayıtlı işletme bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>İşletme</th>
                            <th>Sektör / İletişim</th>
                            <th class="col-num">Aktif Stajyer / Kontenjan</th>
                            <th>Bağlı Yetkililer</th>
                            <?php if ($isAdmin): ?><th class="col-actions">İşlem</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($workplaces as $wp): ?>
                            <?php
                            $activeCount = (int) ($wp['active_intern_count'] ?? 0);
                            $quota = (int) ($wp['quota'] ?? 0);
                            ?>
                            <tr class="<?= $wp['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td>
                                    <strong><?= $e($wp['name']) ?></strong>
                                    <?php if ($wp['archived_at'] !== null): ?>
                                        <span class="pill pill--neutral">Arşivli</span>
                                    <?php endif; ?>
                                    <?php if (($wp['address'] ?? '') !== ''): ?>
                                        <div class="cell-sub"><?= $e($wp['address']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $e($wp['sector'] ?: '—') ?>
                                    <?php if (($wp['phone'] ?? '') !== ''): ?>
                                        <div class="cell-sub mono"><?= $e($wp['phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-num">
                                    <span class="pill <?= ($quota > 0 && $activeCount >= $quota) ? 'pill--warning' : 'pill--info' ?>">
                                        <?= $e($activeCount) ?> / <?= $e($quota > 0 ? $quota : '∞') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (empty($wp['officials'])): ?>
                                        <span class="muted-text">Yetkili tanımlı değil</span>
                                    <?php else: ?>
                                        <ul class="compact-list">
                                            <?php foreach ($wp['officials'] as $off): ?>
                                                <li>
                                                    <strong><?= $e($off['full_name']) ?></strong>
                                                    <span class="mono cell-sub">(<?= $e($off['username']) ?>)</span>
                                                    <?php if ($isAdmin): ?>
                                                        <form method="post" action="/admin/users/<?= $e((int) $off['user_id']) ?>/reset" class="inline-form">
                                                            <?= $csrfField ?>
                                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                                            <button type="submit" class="btn btn--link btn--xs">Parola Sıfırla</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="col-actions">
                                        <details class="inline-details">
                                            <summary class="btn btn--outline btn--sm">Düzenle</summary>
                                            <form method="post" action="/departments/<?= $e($deptId) ?>/workplaces/<?= $e((int) $wp['id']) ?>/update" class="inline-edit-card form-stack">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="department_id" value="<?= $wp['department_id'] !== null ? (int) $wp['department_id'] : '' ?>">
                                                <div class="field">
                                                    <label class="field__label" for="wp-ed-name-<?= $e((int) $wp['id']) ?>">İşletme Adı *</label>
                                                    <input id="wp-ed-name-<?= $e((int) $wp['id']) ?>" class="input input--sm" type="text" name="name" maxlength="200" required value="<?= $e($wp['name']) ?>">
                                                </div>
                                                <div class="field">
                                                    <label class="field__label" for="wp-ed-sector-<?= $e((int) $wp['id']) ?>">Sektör</label>
                                                    <input id="wp-ed-sector-<?= $e((int) $wp['id']) ?>" class="input input--sm" type="text" name="sector" maxlength="120" value="<?= $e($wp['sector']) ?>">
                                                </div>
                                                <div class="field">
                                                    <label class="field__label" for="wp-ed-quota-<?= $e((int) $wp['id']) ?>">Kontenjan</label>
                                                    <input id="wp-ed-quota-<?= $e((int) $wp['id']) ?>" class="input input--sm" type="number" name="quota" min="0" value="<?= $e($quota) ?>">
                                                </div>
                                                <div class="field">
                                                    <label class="field__label" for="wp-ed-phone-<?= $e((int) $wp['id']) ?>">Telefon</label>
                                                    <input id="wp-ed-phone-<?= $e((int) $wp['id']) ?>" class="input input--sm mono" type="text" name="phone" maxlength="40" value="<?= $e($wp['phone']) ?>">
                                                </div>
                                                <div class="field">
                                                    <label class="field__label" for="wp-ed-address-<?= $e((int) $wp['id']) ?>">Adres</label>
                                                    <input id="wp-ed-address-<?= $e((int) $wp['id']) ?>" class="input input--sm" type="text" name="address" maxlength="400" value="<?= $e($wp['address']) ?>">
                                                </div>
                                                <div class="form-actions">
                                                    <button type="submit" class="btn btn--primary btn--xs">Kaydet</button>
                                                </div>
                                            </form>
                                        </details>
                                        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive-entity" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="entity" value="workplace">
                                            <input type="hidden" name="id" value="<?= $e((int) $wp['id']) ?>">
                                            <input type="hidden" name="archived" value="<?= $wp['archived_at'] === null ? '1' : '0' ?>">
                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                            <button type="submit" class="btn btn--outline btn--sm"><?= $wp['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($tab === 'guardians'): ?>
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2 class="panel__title">Kayıtlı veliler</h2>
                <p class="panel__meta">Veliler sisteme yalnızca başında 0 olmadan 10 haneli telefon numarası (5XXXXXXXXX) ile giriş yapar.</p>
            </div>
        </div>
        <?php if ($guardians === []): ?>
            <div class="empty-state">
                <p>Bu alanda kayıtlı öğrenci velisi bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Velinin adı soyadı</th>
                            <th>Giriş Telefonu (5XXXXXXXXX)</th>
                            <th>Bağlı Öğrenciler</th>
                            <th>Hesap Durumu</th>
                            <?php if ($isAdmin): ?><th class="col-actions">İşlemler</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($guardians as $g): ?>
                            <?php $isLocked = $g['locked_until'] !== null && (int) $g['locked_until'] > $now; ?>
                            <tr class="<?= $g['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td><strong><?= $e($g['full_name']) ?></strong></td>
                                <td>
                                    <code class="mono"><?= $e($g['phone']) ?></code>
                                    <div class="cell-sub"><?= $e($phoneFmt($g['phone'])) ?></div>
                                </td>
                                <td>
                                    <div class="chip-group">
                                        <?php foreach ($g['children'] as $child): ?>
                                            <a class="chip-link" href="/students/<?= $e((int) $child['student_id']) ?>">
                                                <?= $e($child['full_name']) ?> (<?= $e($child['class_name']) ?>)
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($g['archived_at'] !== null): ?>
                                        <span class="pill pill--neutral">Arşivli</span>
                                    <?php elseif (empty($g['active'])): ?>
                                        <span class="pill pill--warning">Pasif</span>
                                    <?php else: ?>
                                        <span class="pill pill--success">Aktif</span>
                                    <?php endif; ?>
                                    <?php if ($isLocked): ?>
                                        <span class="pill pill--danger">Kilitli</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="col-actions">
                                        <form method="post" action="/admin/users/<?= $e((int) $g['user_id']) ?>/reset" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                            <button type="submit" class="btn btn--outline btn--xs">Parola Sıfırla</button>
                                        </form>
                                        <?php if ($isLocked): ?>
                                            <form method="post" action="/admin/users/<?= $e((int) $g['user_id']) ?>/unlock" class="inline-form">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
                                                <button type="submit" class="btn btn--outline btn--xs">Kilit Aç</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
