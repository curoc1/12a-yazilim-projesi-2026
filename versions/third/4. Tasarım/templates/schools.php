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

<header class="schools-cover overview-intro">
    <div class="cover-copy">
        <?php
        $guide = ['Nereden başlamalı?', $isAdmin
            ? 'Var olan bir okulu yönetmek için Okulu aç’a basın. Okul listede yoksa Okul ekle’yi kullanın. Öğrenciye ulaşmak için okul, alan ve sınıfı sırayla seçin.'
            : 'Öğrenciye ulaşmak için önce Okulu aç’a basın. Ardından öğrencinin alanını ve sınıfını seçin.'];
        ?>
        <div class="heading-with-guide">
            <h1>Okullar</h1>
            <?php require __DIR__ . '/page_guide.php'; ?>
        </div>
        <p>Okulların staj yerleştirme durumuna bakın ve sınıf kayıtlarına ulaşın.</p>
        <div class="scope-summary">
            <span><strong><?= $e($stats['schools'] ?? 0) ?></strong> okul</span>
            <span><strong><?= $e($stats['departments'] ?? 0) ?></strong> alan</span>
            <span><strong><?= $e($stats['active_workplaces'] ?? 0) ?></strong> işletme</span>
        </div>
    </div>

</header>
<?php require __DIR__ . '/placement_stats.php'; ?>

<?php if ($isAdmin): ?>
    <details class="panel collapsible-panel"<?= ($oldForm ?? '') === '/schools/create' ? ' open' : '' ?>>
        <summary class="collapsible-panel__summary btn btn--primary btn--sm">+ Okul ekle</summary>
        <div class="collapsible-panel__body">
            <form method="post" action="/schools/create" class="form-grid">
                <?= $csrfField ?>
                <?= $formError('/schools/create') ?>
                <div class="field field--span-2">
                    <label class="field__label" for="school-name">Okul Adı *</label>
                    <input id="school-name" class="input" type="text" name="name" maxlength="200" required placeholder="Örn. Salih İsteme Mesleki ve Teknik Anadolu Lisesi" value="<?= $e($old('name', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-code">Kurum Kodu</label>
                    <input id="school-code" class="input" type="text" name="code" maxlength="50" placeholder="Örn. 340120" value="<?= $e($old('code', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-city">İl</label>
                    <input id="school-city" class="input" type="text" name="city" maxlength="80" value="<?= $e($old('city', '', '/schools/create')) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="school-district">İlçe</label>
                    <input id="school-district" class="input" type="text" name="district" maxlength="80" value="<?= $e($old('district', '', '/schools/create')) ?>">
                </div>
                <div class="field field--span-2">
                    <label class="field__label" for="school-address">Adres</label>
                    <input id="school-address" class="input" type="text" name="address" maxlength="400" value="<?= $e($old('address', '', '/schools/create')) ?>">
                </div>
                <div class="form-actions field--full">
                    <button type="submit" class="btn btn--primary">Okulu Kaydet</button>
                </div>
            </form>
        </div>
    </details>
<?php endif; ?>

<section id="school-directory-panel" class="panel directory">
    <div class="panel__head">
        <div class="heading-with-guide">
            <h2 class="panel__title">Okul dizini <span class="count"><?= $e(count($schools)) ?></span></h2>
            <?php
            $guide = [
                'Okul dizinindeki sayılar',
                'Alan ve Sınıf sütunları okulun yapısını gösterir. Staja yerleştirilen, aktif staj kaydı bulunan öğrenci sayısıdır. Bekleyen, henüz aktif staj kaydı bulunmayan öğrenci sayısıdır.',
                'school-directory-guide',
            ];
            require __DIR__ . '/page_guide.php';
            ?>
        </div>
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
