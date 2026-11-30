<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $school
 * @var string $tab
 * @var bool $includeArchived
 * @var array $departments
 * @var array $terms
 * @var array $categories
 * @var callable $e
 * @var callable $dateFmt
 * @var string $csrfField
 */
$isAdmin = ($actor['role'] ?? '') === 'admin';
$schoolId = (int) $school['id'];
$stats = $school['stats'] ?? [];
$archivedQuery = $includeArchived ? '&archived=1' : '';
?>

<div class="page-head">
    <div>
        <p class="entity-label">Okul yönetimi</p>
        <?php
        $guide = match ($tab) {
            'terms' => ['Dönem nedir?', 'Staj tarihlerini tanımlayan zaman aralığıdır. Dönem eklerken başlangıç ve bitiş tarihini girin.'],
            'categories' => ['Program türü ne işe yarar?', 'ATP ve AMP gibi programlar sınıf açarken seçilir. Eksik bir programı Program türü ekle ile tanımlayın.'],
            'settings' => ['Okul bilgileri ve arşiv', 'Kurum adı, kodu ve adresi buradan güncellenir. Arşivleme okulu aktif listeden kaldırır. Önceki kayıtlara Arşivlenenleri göster ile ulaşabilirsiniz.'],
            default => ['Bu okulda ne yapabilirim?', $isAdmin
                ? 'Örneğin Bilişim Teknolojileri bir alandır. Sınıflarını görmek için Alana Gir’e basın. Yeni bir sınıf açmadan önce Dönemler ve Program türleri sekmelerini kontrol edin.'
                : 'Sınıfları ve öğrencileri görmek için ilgili alanı açın. Dönemler sekmesinden staj tarihlerini inceleyebilirsiniz.'],
        };
        ?>
        <div class="heading-with-guide">
            <h1 class="page-head__title">
                <?= $e($school['name']) ?>
                <?php if ($school['archived_at'] !== null): ?>
                    <span class="pill pill--neutral">Arşivli</span>
                <?php endif; ?>
            </h1>
            <?php require __DIR__ . '/page_guide.php'; ?>
        </div>
        <p class="page-head__sub">
            <?php if (($school['code'] ?? '') !== ''): ?>Kurum Kodu: <strong class="mono"><?= $e($school['code']) ?></strong> · <?php endif; ?>
            <?= $e(trim(($school['district'] ?? '') . ($school['district'] && $school['city'] ? ' / ' : '') . ($school['city'] ?? ''))) ?>
            <span class="school-scope"><?= $e($stats['departments'] ?? 0) ?> alan · <?= $e($stats['classes'] ?? 0) ?> sınıf · <?= $e($stats['active_workplaces'] ?? 0) ?> işletme</span>
        </p>
    </div>
    <div class="page-head__actions">
        <?php if ($includeArchived): ?>
            <a class="btn btn--outline btn--sm" href="/schools/<?= $e($schoolId) ?>?tab=<?= $e($tab) ?>">Yalnızca aktif kayıtlar</a>
        <?php else: ?>
            <a class="btn btn--outline btn--sm" href="/schools/<?= $e($schoolId) ?>?tab=<?= $e($tab) ?>&archived=1">Arşivlenenleri Göster</a>
        <?php endif; ?>
        <a class="btn btn--outline btn--sm" href="/reports?school_id=<?= $e($schoolId) ?>">Okul Raporu</a>
    </div>
</div>

<?php require __DIR__ . '/placement_stats.php'; ?>

<?php
$activeRecords = static fn(array $rows): array => array_filter($rows, static fn(array $row): bool => $row['archived_at'] === null);
$setup = [
    'Dönem' => (bool) $activeRecords($terms),
    'Program türü' => (bool) $activeRecords($categories),
    'Alan' => (bool) $activeRecords($departments),
    'Öğretmen' => array_sum(array_column(array_column($activeRecords($departments), 'stats'), 'teachers')) > 0,
    'İşletme' => ($stats['active_workplaces'] ?? 0) > 0,
];
?>
<?php if ($isAdmin && $school['archived_at'] === null && in_array(false, $setup, true)): ?>
    <section class="panel" aria-label="Kurulum durumu">
        <h2 class="panel__title">Okul kurulumu · <?= count(array_filter($setup)) ?>/5</h2>
        <p>Dönemler sekmesinde eğitim tarihlerini, Program türleri sekmesinde okulunuzdaki programları tanımlayın. Ardından bir alan açıp sınıf, öğretmen ve işletme ekleyin.</p>
        <div class="section-links">
            <?php foreach ($setup as $label => $done): ?>
                <span class="pill <?= $done ? 'pill--success' : 'pill--neutral' ?>"><?= $e($label) ?> · <?= $done ? 'Hazır' : 'Eksik' ?></span>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<nav class="tab-bar" aria-label="Okul sekmeleri">
    <a class="tab-bar__item"<?= $tab === 'departments' ? ' aria-current="page"' : '' ?> href="/schools/<?= $e($schoolId) ?>?tab=departments<?= $e($archivedQuery) ?>">
        Alanlar <span class="tab-bar__count"><?= $e(count($departments)) ?></span>
    </a>
    <a class="tab-bar__item"<?= $tab === 'terms' ? ' aria-current="page"' : '' ?> href="/schools/<?= $e($schoolId) ?>?tab=terms<?= $e($archivedQuery) ?>">
        Dönemler <span class="tab-bar__count"><?= $e(count($terms)) ?></span>
    </a>
    <a class="tab-bar__item"<?= $tab === 'categories' ? ' aria-current="page"' : '' ?> href="/schools/<?= $e($schoolId) ?>?tab=categories<?= $e($archivedQuery) ?>">
        Program türleri <span class="tab-bar__count"><?= $e(count($categories)) ?></span>
    </a>
    <?php if ($isAdmin): ?>
        <a class="tab-bar__item"<?= $tab === 'settings' ? ' aria-current="page"' : '' ?> href="/schools/<?= $e($schoolId) ?>?tab=settings<?= $e($archivedQuery) ?>">
            Okul Ayarları
        </a>
    <?php endif; ?>
</nav>

<?php if ($tab === 'departments'): ?>
    <?php $deptFormPath = '/schools/' . $schoolId . '/departments/create'; ?>
    <?php if ($isAdmin && $school['archived_at'] === null): ?>
        <details class="panel collapsible-panel"<?= ($oldForm ?? '') === $deptFormPath ? ' open' : '' ?>>
            <summary class="collapsible-panel__summary btn btn--primary btn--sm">+ Alan Ekle</summary>
            <div class="collapsible-panel__body">
                <p class="disclosure-help">Bu okulda eğitim verilen yeni alan / bölüm tanımlayınız.</p>
                <form method="post" action="/schools/<?= $e($schoolId) ?>/departments/create" class="form-grid">
                    <?= $csrfField ?>
                    <div class="field field--span-2">
                        <label class="field__label" for="dept-name">Alan / Bölüm Adı *</label>
                        <input id="dept-name" class="input" type="text" name="name" maxlength="150" required placeholder="Alan adı" value="<?= $e($old('name', '', $deptFormPath)) ?>">
                    </div>
                    <div class="field">
                        <label class="field__label" for="dept-code">Alan Kodu</label>
                        <input id="dept-code" class="input" type="text" name="code" maxlength="40" placeholder="İsteğe bağlı kısa kod" value="<?= $e($old('code', '', $deptFormPath)) ?>">
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary">Alanı Kaydet</button>
                    </div>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Alanlar / Bölümler</h2>
        </div>
        <?php if ($departments === []): ?>
            <div class="empty-state">
                <p>Bu okulda henüz tanımlı alan bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="area-cards">
                <?php foreach ($departments as $dept): ?>
                    <?php $ds = $dept['stats'] ?? []; ?>
                    <article class="area-card">
                        <header><h3><a href="/departments/<?= $e((int) $dept['id']) ?>"><?= $e($dept['name']) ?></a></h3>
                            <small><?= $e($dept['code']) ?> <?= $dept['archived_at'] !== null ? '· Arşivli' : '' ?></small>
                        </header>
                        <dl>
                            <?php foreach (['classes'=>'Sınıf', 'teachers'=>'Öğretmen', 'workplaces'=>'İşletme', 'total_students'=>'Toplam öğrenci', 'placed_students'=>'Staja yerleştirilen', 'unplaced_students'=>'Staja yerleşmeyen'] as $stat => $label): ?>
                                <div><dt><?= $e($label) ?></dt><dd><?= $e((int) ($ds[$stat] ?? 0)) ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                        <div class="area-actions">
                            <a class="btn btn--primary btn--sm" href="/departments/<?= $e((int) $dept['id']) ?>">Alana Gir</a>
                                    <?php if ($isAdmin): ?>
                                        <details class="inline-details">
                                            <summary class="btn btn--outline btn--sm">Düzenle</summary>
                                            <form method="post" action="/schools/<?= $e($schoolId) ?>/departments/<?= $e((int) $dept['id']) ?>/update" class="inline-edit-card form-stack">
                                                <?= $csrfField ?>
                                                <div class="field">
                                                    <label class="field__label" for="dept-ed-name-<?= $e((int) $dept['id']) ?>">Alan / Bölüm Adı *</label>
                                                    <input id="dept-ed-name-<?= $e((int) $dept['id']) ?>" class="input input--sm" type="text" name="name" maxlength="150" required value="<?= $e($dept['name']) ?>">
                                                </div>
                                                <div class="field">
                                                    <label class="field__label" for="dept-ed-code-<?= $e((int) $dept['id']) ?>">Alan Kodu</label>
                                                    <input id="dept-ed-code-<?= $e((int) $dept['id']) ?>" class="input input--sm mono" type="text" name="code" maxlength="40" value="<?= $e($dept['code']) ?>">
                                                </div>
                                                <div class="form-actions">
                                                    <button type="submit" class="btn btn--primary btn--xs">Kaydet</button>
                                                </div>
                                            </form>
                                        </details>
                                        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive-entity" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="entity" value="department">
                                            <input type="hidden" name="id" value="<?= $e((int) $dept['id']) ?>">
                                            <input type="hidden" name="archived" value="<?= $dept['archived_at'] === null ? '1' : '0' ?>">
                                            <input type="hidden" name="redirect" value="/schools/<?= $e($schoolId) ?>?tab=departments<?= $e($archivedQuery) ?>">
                                            <button type="submit" class="btn btn--outline btn--sm"><?= $dept['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
                                        </form>
                                    <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($tab === 'terms'): ?>
    <?php $termFormPath = '/schools/' . $schoolId . '/terms/create'; ?>
    <?php if ($isAdmin && $school['archived_at'] === null): ?>
        <details class="panel collapsible-panel"<?= ($oldForm ?? '') === $termFormPath ? ' open' : '' ?>>
            <summary class="collapsible-panel__summary btn btn--primary btn--sm">+ Dönem Ekle</summary>
            <div class="collapsible-panel__body">
                <p class="disclosure-help">Eğitim-öğretim yılı / staj dönem tarih aralığını tanımlayınız.</p>
                <form method="post" action="/schools/<?= $e($schoolId) ?>/terms/create" class="form-grid">
                    <?= $csrfField ?>
                    <div class="field">
                        <label class="field__label" for="term-name">Dönem Adı *</label>
                        <input id="term-name" class="input" type="text" name="name" maxlength="120" required placeholder="Örn. 2026–2027" value="<?= $e($old('name', '', $termFormPath)) ?>">
                    </div>
                    <div class="field">
                        <label class="field__label" for="term-start">Başlangıç Tarihi *</label>
                        <input id="term-start" class="input" type="date" name="start_date" required value="<?= $e($old('start_date', '', $termFormPath)) ?>">
                    </div>
                    <div class="field">
                        <label class="field__label" for="term-end">Bitiş Tarihi *</label>
                        <input id="term-end" class="input" type="date" name="end_date" required value="<?= $e($old('end_date', '', $termFormPath)) ?>">
                    </div>
                    <div class="field field--checkbox field--full">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_current" value="1" checked>
                            <span>Aktif / geçerli dönem olarak işaretle</span>
                        </label>
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary">Dönemi Kaydet</button>
                    </div>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <div class="heading-with-guide">
            <h2 class="panel__title">Staj Dönemleri</h2>
            <?php
            $guide = ['Aktif ve arşivli dönem farkı', 'Aktif dönem yeni staj yerleştirmelerinde seçilebilir. Arşivlenen dönemin eski kayıtlarını Dönem Raporu ile görebilirsiniz.', 'term-status-guide'];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
        </div>
        <?php if ($terms === []): ?>
            <div class="empty-state">
                <p>Bu okul için henüz dönem tanımlanmamıştır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Dönem Adı</th>
                            <th>Başlangıç</th>
                            <th>Bitiş</th>
                            <th>Durum</th>
                            <th class="col-actions">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($terms as $term): ?>
                            <tr class="<?= $term['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td><strong><?= $e($term['name']) ?></strong></td>
                                <td><?= $e($dateFmt($term['start_date'])) ?></td>
                                <td><?= $e($dateFmt($term['end_date'])) ?></td>
                                <td>
                                    <?php if ($term['archived_at'] !== null): ?>
                                        <span class="pill pill--neutral">Arşivli</span>
                                    <?php elseif (!empty($term['is_current'])): ?>
                                        <span class="pill pill--success">Geçerli Dönem</span>
                                    <?php else: ?>
                                        <span class="pill pill--info">Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-actions">
                                    <a class="btn btn--outline btn--sm" href="/reports?school_id=<?= $e($schoolId) ?>&amp;term_id=<?= $e((int) $term['id']) ?>&amp;archived=all" aria-label="<?= $e($term['name'] . ' dönem raporunu aç') ?>">Dönem Raporu</a>
                                    <?php if ($isAdmin): ?>
                                        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive-entity" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="entity" value="term">
                                            <input type="hidden" name="id" value="<?= $e((int) $term['id']) ?>">
                                            <input type="hidden" name="archived" value="<?= $term['archived_at'] === null ? '1' : '0' ?>">
                                            <input type="hidden" name="redirect" value="/schools/<?= $e($schoolId) ?>?tab=terms<?= $e($archivedQuery) ?>">
                                            <button type="submit" class="btn btn--outline btn--sm"><?= $term['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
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

<?php elseif ($tab === 'categories'): ?>
    <?php $catFormPath = '/schools/' . $schoolId . '/categories/create'; ?>
    <?php if ($isAdmin && $school['archived_at'] === null): ?>
        <details class="panel collapsible-panel"<?= ($oldForm ?? '') === $catFormPath ? ' open' : '' ?>>
            <summary class="collapsible-panel__summary btn btn--primary btn--sm">+ Program türü ekle</summary>
            <div class="collapsible-panel__body">
                <p class="disclosure-help">Sınıf açarken seçilecek programları tanımlayın.</p>
                <form method="post" action="/schools/<?= $e($schoolId) ?>/categories/create" class="form-grid">
                    <?= $csrfField ?>
                    <div class="field field--span-2">
                        <div class="heading-with-guide">
                            <strong>Program / Sınıf Türü (AMP, ATP)</strong>
                            <?php
                            $guide = ['Program ile sınıf arasındaki fark', 'AMP ve ATP birer program türüdür. 12-A ise o programdaki sınıfın adıdır.', 'program-type-guide'];
                            require __DIR__ . '/page_guide.php';
                            ?>
                        </div>
                        <label class="field__label" for="cat-name">Program / sınıf türü adı *</label>
                        <input id="cat-name" class="input" type="text" name="name" maxlength="80" required placeholder="Örn. Anadolu Meslek Programı (AMP)" value="<?= $e($old('name', '', $catFormPath)) ?>">
                    </div>
                    <div class="form-actions field--full">
                        <button type="submit" class="btn btn--primary">Program türünü kaydet</button>
                    </div>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Program türleri</h2>
        </div>
        <?php if ($categories === []): ?>
            <div class="empty-state">
                <p>İlk sınıfı açmadan önce okulda uygulanan bir program türü ekleyin.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table data-mobile-records class="data-table">
                    <thead>
                        <tr>
                            <th>Program türü</th>
                            <th>Durum</th>
                            <?php if ($isAdmin): ?><th class="col-actions">İşlem</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr class="<?= $cat['archived_at'] !== null ? 'row-archived' : '' ?>">
                                <td><strong><?= $e($cat['name']) ?></strong></td>
                                <td>
                                    <span class="pill <?= $cat['archived_at'] === null ? 'pill--success' : 'pill--neutral' ?>">
                                        <?= $cat['archived_at'] === null ? 'Aktif' : 'Arşivli' ?>
                                    </span>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="col-actions">
                                        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive-entity" class="inline-form">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="entity" value="category">
                                            <input type="hidden" name="id" value="<?= $e((int) $cat['id']) ?>">
                                            <input type="hidden" name="archived" value="<?= $cat['archived_at'] === null ? '1' : '0' ?>">
                                            <input type="hidden" name="redirect" value="/schools/<?= $e($schoolId) ?>?tab=categories<?= $e($archivedQuery) ?>">
                                            <button type="submit" class="btn btn--outline btn--sm"><?= $cat['archived_at'] === null ? 'Arşivle' : 'Geri Al' ?></button>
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

<?php elseif ($tab === 'settings' && $isAdmin): ?>
    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Okul Bilgilerini Güncelle</h2>
        </div>
        <form method="post" action="/schools/<?= $e($schoolId) ?>/update" class="form-grid">
            <?= $csrfField ?>
            <div class="field field--span-2">
                <label class="field__label" for="edit-school-name">Okul Adı *</label>
                <input id="edit-school-name" class="input" type="text" name="name" maxlength="200" required value="<?= $e($school['name']) ?>">
            </div>
            <div class="field">
                <label class="field__label" for="edit-school-code">Kurum Kodu</label>
                <input id="edit-school-code" class="input" type="text" name="code" maxlength="50" value="<?= $e($school['code']) ?>">
            </div>
            <div class="field">
                <label class="field__label" for="edit-school-city">İl</label>
                <input id="edit-school-city" class="input" type="text" name="city" maxlength="80" value="<?= $e($school['city']) ?>">
            </div>
            <div class="field">
                <label class="field__label" for="edit-school-district">İlçe</label>
                <input id="edit-school-district" class="input" type="text" name="district" maxlength="80" value="<?= $e($school['district']) ?>">
            </div>
            <div class="field field--span-2">
                <label class="field__label" for="edit-school-address">Adres</label>
                <input id="edit-school-address" class="input" type="text" name="address" maxlength="400" value="<?= $e($school['address']) ?>">
            </div>
            <div class="form-actions field--full">
                <button type="submit" class="btn btn--primary">Değişiklikleri Kaydet</button>
            </div>
        </form>
    </section>

    <section class="panel panel--danger-zone">
        <div class="panel__head">
            <div class="heading-with-guide">
            <h2 class="panel__title">Okul Arşiv Durumu</h2>
            <?php
            $guide = ['Okul arşivlenirse ne olur?', 'Okul aktif listeden çıkar. Öğrenci ve staj geçmişi saklanır. Okullar ekranında Arşivdekileri göster ile okulu bulabilirsiniz.', 'school-archive-guide'];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
        </div>
        <p class="muted-text">Okul kayıtları kalıcı olarak silinmez; gerektiğinde arşivlenebilir veya arşivden çıkarılabilir.</p>
        <form method="post" action="/schools/<?= $e($schoolId) ?>/archive" class="inline-form">
            <?= $csrfField ?>
            <input type="hidden" name="archived" value="<?= $school['archived_at'] === null ? '1' : '0' ?>">
            <button type="submit" class="btn <?= $school['archived_at'] === null ? 'btn--danger' : 'btn--primary' ?>">
                <?= $school['archived_at'] === null ? 'Okulu Arşivle' : 'Okulu Arşivden Çıkar' ?>
            </button>
        </form>
    </section>
<?php endif; ?>
