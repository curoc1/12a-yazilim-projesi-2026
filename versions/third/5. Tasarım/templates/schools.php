<?php
declare(strict_types=1);
/**
 * @var array $actor
 * @var array $globalStats
 * @var array $schools
 * @var bool $includeArchived
 * @var callable $e
 * @var string $csrfField
 */
$stats = $globalStats;
$isAdmin = ($actor['role'] ?? '') === 'admin';
?>

<header class="schools-cover">
    <div class="cover-copy">
        <p class="schools-cover__eyebrow">Salihli Borsa İstanbul Mesleki ve Teknik Anadolu Lisesi · SBİST MTAL</p>
        <h1>Okullar</h1>
        <p>Tümden gelim yönetim akışıyla okul seçerek alanlara, sınıflara, işletmelere ve öğrenci staj dosyalarına ulaşın.</p>
        <div class="scope-summary">
            <span><strong><?= $e($stats['schools'] ?? 0) ?></strong> okul</span>
            <span><strong><?= $e($stats['departments'] ?? 0) ?></strong> alan</span>
            <span><strong><?= $e($stats['active_workplaces'] ?? 0) ?></strong> aktif işletme</span>
        </div>
    </div>
</header>

<?php require __DIR__ . '/placement_stats.php'; ?>

<?php if ($isAdmin): ?>
    <details class="panel collapsible-panel"<?= ($oldForm ?? '') === '/schools/create' ? ' open' : '' ?>>
        <summary class="collapsible-panel__summary">
            <span class="btn btn--primary btn--sm">+ Okul ekle</span>
            <span class="collapsible-panel__hint">Yeni mesleki ve teknik eğitim kurumu kaydı oluşturun.</span>
        </summary>
        <div class="collapsible-panel__body">
            <form method="post" action="/schools/create" class="form-grid">
                <?= $csrfField ?>
                <div class="field field--span-2">
                    <label class="field__label" for="school-name">Okul Adı *</label>
                    <input id="school-name" class="input" type="text" name="name" maxlength="200" required placeholder="Örn. Salihli Borsa İstanbul Mesleki ve Teknik Anadolu Lisesi" value="<?= $e($old('name', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-code">Kurum Kodu</label>
                    <input id="school-code" class="input mono" type="text" name="code" maxlength="50" placeholder="Örn. 964120" value="<?= $e($old('code', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-city">İl</label>
                    <input id="school-city" class="input" type="text" name="city" maxlength="80" placeholder="Örn. Manisa" value="<?= $e($old('city', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-district">İlçe</label>
                    <input id="school-district" class="input" type="text" name="district" maxlength="80" placeholder="Örn. Salihli" value="<?= $e($old('district', '', '/schools/create')) ?>">
                </div>
                <div class="field field--span-2">
                    <label class="field__label" for="school-address">Adres</label>
                    <input id="school-address" class="input" type="text" name="address" maxlength="400" placeholder="Kurum açık adresi" value="<?= $e($old('address', '', '/schools/create')) ?>">
                </div>
                <div class="form-actions field--full">
                    <button type="submit" class="btn btn--primary">Okulu Kaydet</button>
                </div>
            </form>
        </div>
    </details>
<?php endif; ?>

<section class="panel directory">
    <div class="panel__head">
        <h2 class="panel__title">Okul dizini <span class="count"><?= $e(count($schools)) ?></span></h2>
        <div class="directory-tools">
            <?php if ($schools !== []): ?>
                <label class="search-box" data-filter-control hidden>
                    <i class="icon icon--search" aria-hidden="true"></i>
                    <span class="sr-only">Okul adı, kurum kodu veya konumla ara</span>
                    <input type="search" placeholder="Okul ara…" data-table-filter="school-directory">
                </label>
            <?php endif; ?>
            <a class="btn btn--outline btn--sm" href="<?= $includeArchived ? '/schools' : '/schools?archived=1' ?>">
                <?= $includeArchived ? 'Yalnızca aktif okullar' : 'Arşivdekileri göster' ?>
            </a>
        </div>
    </div>
    <?php if ($schools === []): ?>
        <p class="empty-state"><?= $isAdmin && !$includeArchived ? 'Henüz aktif okul yok. İlk okulunuzu ekleyerek alan ve sınıfları tanımlayabilirsiniz.' : 'Görüntülenecek okul kaydı yok.' ?></p>
    <?php else: ?>
        <div id="school-directory" class="school-list">
            <?php foreach ($schools as $school): ?>
                <?php
                $recordStats = $school['stats'] ?? [];
                $location = implode(' / ', array_filter([$school['district'], $school['city']]));
                ?>
                <article class="school-record" data-filter-row>
                    <div class="school-identity">
                        <span class="school-mark"><i class="icon icon--school" aria-hidden="true"></i></span>
                        <div>
                            <h3><a href="/schools/<?= $e($school['id']) ?>"><?= $e($school['name']) ?></a></h3>
                            <p><?= $e(implode(' · ', array_filter([$school['code'], $location]))) ?></p>
                        </div>
                        <?php if ($school['archived_at'] !== null): ?><span class="pill pill--neutral">Arşivli</span><?php endif; ?>
                    </div>
                    <dl class="record-counts">
                        <?php foreach (['departments' => 'Alan', 'classes' => 'Sınıf', 'total_students' => 'Öğrenci', 'placed_students' => 'Staja yerleştirilen', 'unplaced_students' => 'Bekleyen', 'active_workplaces' => 'İşletme'] as $key => $label): ?>
                            <div><dt><?= $e($label) ?></dt><dd><?= $e((int) ($recordStats[$key] ?? 0)) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <a class="record-link" href="/schools/<?= $e($school['id']) ?>" aria-label="<?= $e($school['name'] . ' okulunu aç') ?>">Okulu aç <span aria-hidden="true">→</span></a>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="filter-status" data-filter-status="school-directory" role="status"></p>
    <?php endif; ?>
</section>
