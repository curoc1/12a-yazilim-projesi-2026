<?php
declare(strict_types=1);
/**
 * @var array $logs
 * @var ?array $audit
 * @var ?array $filters
 * @var callable $e
 * @var callable $dateTime
 */
$entityLabels = [
    'school' => 'Okul', 'department' => 'Alan', 'school_class' => 'Sınıf',
    'class_category' => 'Sınıf kategorisi', 'student' => 'Öğrenci', 'guardian' => 'Veli',
    'user' => 'Hesap', 'teacher' => 'Öğretmen', 'workplace' => 'İşletme',
    'official' => 'İşletme yetkilisi', 'term' => 'Dönem', 'internship' => 'Staj',
    'attendance' => 'Devam kaydı', 'weekly' => 'Haftalık rapor', 'evaluation' => 'Değerlendirme',
    'visit' => 'Ziyaret', 'risk_review' => 'İnceleme',
    'mail' => 'E-posta', 'report' => 'Rapor',
    'automation_rule' => 'Otomasyon kuralı', 'automation_delivery' => 'Otomasyon gönderimi',
];
$actionLabels = [
    'bootstrap_admin' => 'Yönetici hesabı açıldı', 'login_succeeded' => 'Giriş başarılı',
    'login_failed' => 'Giriş başarısız', 'login_locked' => 'Hesap kilitlendi',
    'logout' => 'Çıkış yapıldı', 'password_reset' => 'Şifre sıfırlandı',
    'student_photo_saved' => 'Öğrenci fotoğrafı kaydedildi', 'student_photo_removed' => 'Öğrenci fotoğrafı kaldırıldı',
    'user_unlocked' => 'Hesap kilidi açıldı', 'user_state' => 'Hesap durumu değişti',
    'internship_assigned' => 'İşletme atandı', 'internship_transferred' => 'Nakil yapıldı',
    'official_created_and_linked' => 'Yetkili oluşturuldu ve bağlandı',
    'official_linked' => 'Yetkili bağlandı', 'official_unlinked' => 'Yetkili bağlantısı kaldırıldı',
    'weekly_submit' => 'İncelemeye gönderildi', 'weekly_approve' => 'Onaylandı',
    'weekly_correction' => 'Düzeltme istendi', 'risk_reviewed' => 'İnceleme kaydedildi',
    'automation_rule_saved' => 'Otomasyon kuralı kaydedildi',
    'automation_rule_enabled' => 'Otomasyon kuralı etkinleştirildi',
    'automation_rule_paused' => 'Otomasyon kuralı duraklatıldı',
    'automation_rule_archived' => 'Otomasyon kuralı arşivlendi',
    'automation_retry_queued' => 'Otomasyon gönderimi yeniden sıraya alındı',
    'mail_sent' => 'E-posta gönderildi', 'mail_failed' => 'E-posta gönderilemedi',
    'mail_blocked' => 'E-posta hız sınırı', 'report_exported' => 'Rapor dışa aktarıldı',
];
$verbs = ['created' => 'Oluşturuldu', 'updated' => 'Güncellendi', 'saved' => 'Kaydedildi',
    'archived' => 'Arşivlendi', 'restored' => 'Arşivden çıkarıldı'];

$categoryLabels = [
    'all' => 'Tümü',
    'student' => 'Öğrenci',
    'guardian' => 'Veli',
    'teacher' => 'Öğretmen',
    'workplace' => 'İşletme / Yetkili',
    'internship' => 'Staj / Nakil',
    'tracking' => 'Devam / Rapor / Ziyaret',
    'mail' => 'E-posta',
    'automation' => 'Otomasyon',
    'user' => 'Giriş / Hesap',
    'school' => 'Okul / Alan / Dönem',
    'report' => 'Rapor Dışa Aktarım',
];

$filters = is_array($filters ?? null) ? $filters : [];
$auditMeta = is_array($audit ?? null) ? $audit : [
    'total' => count($logs),
    'page' => 1,
    'total_pages' => 1,
    'category_counts' => [],
    'actions' => [],
];
$totalRecords = (int) ($auditMeta['total'] ?? count($logs));
$perPage = (int) ($auditMeta['per_page'] ?? 50);
$currentPage = (int) ($auditMeta['page'] ?? 1);
$totalPages = (int) ($auditMeta['total_pages'] ?? 1);
$clearUrl = $perPage === 50 ? '/admin/audit' : '/admin/audit?per_page=' . $perPage;
$filters = array_intersect_key($filters, array_flip(['q', 'category', 'action', 'from', 'to', 'actor', 'page']));
$filters['per_page'] = $perPage === 50 ? '' : $perPage;
$catCounts = $auditMeta['category_counts'] ?? [];
$fVal = static fn(string $k): string => isset($filters[$k]) && is_scalar($filters[$k]) ? (string) $filters[$k] : '';
$selectedCat = $fVal('category') !== '' ? $fVal('category') : 'all';
$buildAuditUrl = static function (array $overrides) use ($filters): string {
    $merged = array_merge($filters, $overrides);
    $clean = array_filter($merged, static fn($v): bool => is_scalar($v) && trim((string) $v) !== '' && (string) $v !== 'all');
    $qs = http_build_query($clean);
    return '/admin/audit' . ($qs !== '' ? '?' . $qs : '');
};
?>

<div class="page-head">
    <div>
        <?php
        $guide = ['Bir işlemi bulun', 'Bir kaydı kimin ve ne zaman değiştirdiğini görmek için kullanıcı adı veya işlem türü seçin. Aramayı daraltmak için tarih aralığı ekleyin.'];
        ?>
        <div class="heading-with-guide">
            <h1 class="page-head__title">Denetim Günlüğü</h1>
            <?php require __DIR__ . '/page_guide.php'; ?>
        </div>
        <p class="page-head__sub">Tüm giriş, hesap, staj, e-posta ve rapor işlemlerini filtreleyip inceleyin.</p>
    </div>
</div>

<section class="panel no-print">
    <form method="get" action="/admin/audit" class="form-grid form-grid--four" data-audit-filters>
        <div class="field field--span-2">
            <label class="field__label" for="audit-q">Denetim kayıtlarında ara</label>
            <input id="audit-q" class="input" type="search" name="q" maxlength="120" value="<?= $e($fVal('q')) ?>" placeholder="Ad soyad, kullanıcı adı, e-posta veya işlem açıklaması">
        </div>
        <div class="field">
            <label class="field__label" for="audit-cat">Kategori</label>
            <select id="audit-cat" class="input" name="category">
                <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
                    <?php $cnt = $catCounts[$catKey] ?? null; ?>
                    <option value="<?= $e($catKey) ?>" <?= $selectedCat === $catKey ? 'selected' : '' ?>>
                        <?= $e($catLabel) ?><?= $cnt !== null ? ' (' . $e((int) $cnt) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="field__label" for="audit-action">İşlem Türü</label>
            <select id="audit-action" class="input" name="action">
                <option value="">Tüm İşlemler</option>
                <?php foreach (($auditMeta['actions'] ?? []) as $act): ?>
                    <?php
                    $actParts = explode('_', (string) $act);
                    $actText = $actionLabels[$act] ?? $verbs[end($actParts)] ?? (string) $act;
                    ?>
                    <option value="<?= $e($act) ?>" <?= $fVal('action') === $act ? 'selected' : '' ?>>
                        <?= $e($actText) ?> (<?= $e($act) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="field__label" for="audit-from">Başlangıç Tarihi</label>
            <input id="audit-from" class="input" type="date" name="from" value="<?= $e($fVal('from')) ?>">
        </div>
        <div class="field">
            <label class="field__label" for="audit-to">Bitiş Tarihi</label>
            <input id="audit-to" class="input" type="date" name="to" value="<?= $e($fVal('to')) ?>">
        </div>
        <div class="field">
            <label class="field__label" for="audit-actor">İşlemi Yapan Kullanıcı</label>
            <input id="audit-actor" class="input" type="text" name="actor" maxlength="80" value="<?= $e($fVal('actor')) ?>" placeholder="Kullanıcı adı">
        </div>
        <div class="form-actions field--full">
            <a class="btn btn--outline btn--sm" href="<?= $e($clearUrl) ?>" data-audit-clear>Filtreleri temizle</a>
            <noscript><button type="submit" class="btn btn--outline btn--sm">Filtreleri uygula</button></noscript>
            <span class="sr-only" role="status" data-audit-status></span>
        </div>
    </form>
</section>

<section class="panel" data-audit-results aria-busy="false">
    <p class="alert alert--error" role="alert" data-audit-error hidden>Kayıtlar yüklenemedi. Filtreleri kontrol edip tekrar deneyin.</p>
    <div class="audit-skeleton" data-audit-skeleton aria-hidden="true" hidden>
        <?php for ($row = 0; $row < 5; $row++): ?>
            <div class="audit-skeleton__row"><span></span><span></span><span></span><span></span></div>
        <?php endfor; ?>
    </div>
    <div data-audit-content>
        <div class="panel__head">
            <h2 class="panel__title" tabindex="-1">Kayıtlar</h2>
        </div>

        <?php if ($logs === []): ?>
            <div class="empty-state">
                <p>Seçilen filtrelere uygun denetim kaydı bulunmamaktadır.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table data-table--compact">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Zaman</th>
                            <th>Kullanıcı</th>
                            <th>İşlem</th>
                            <th>Varlık</th>
                            <th>Özet &amp; Kayıt Ayrıntıları</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $action = (string) $log['action'];
                            $parts = explode('_', $action);
                            $label = $actionLabels[$action] ?? $verbs[end($parts)] ?? 'Kayıt işlemi';
                            ?>
                            <tr>
                                <td class="mono">#<?= $e((int) $log['id']) ?></td>
                                <td class="cell-sub"><?= $e($dateTime($log['created_at'])) ?></td>
                                <td class="mono"><?= $e($log['actor_name'] ?: ('#' . (int) ($log['actor_id'] ?? 0))) ?></td>
                                <td><span class="pill pill--info"><?= $e($label) ?></span></td>
                                <td class="mono"><?= $e($entityLabels[$log['entity']] ?? 'Kayıt') ?> #<?= $e((int) $log['entity_id']) ?></td>
                                <td>
                                    <?php if (!empty($log['summary'])): ?>
                                        <div class="cell-sub"><?= $e($log['summary']) ?></div>
                                    <?php endif; ?>
                                    <details class="inline-details">
                                        <summary class="btn btn--outline btn--xs">Ayrıntılar</summary>
                                        <small>İşlem kodu</small>
                                        <code class="audit-json"><?= $e($action) ?></code>
                                        <small>İşlem sonrası kayıt</small>
                                        <code class="audit-json"><?= $e($log['after_json']) ?></code>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/audit_pagination.php'; ?>
</section>
