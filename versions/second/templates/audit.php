<?php
declare(strict_types=1);
/**
 * @var array $logs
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
];
$actionLabels = [
    'bootstrap_admin' => 'Yönetici hesabı açıldı', 'login_locked' => 'Hesap kilitlendi',
    'password_reset' => 'Şifre sıfırlandı', 'user_unlocked' => 'Hesap kilidi açıldı',
    'user_state' => 'Hesap durumu değişti', 'internship_assigned' => 'İşletme atandı',
    'internship_transferred' => 'Nakil yapıldı', 'official_created_and_linked' => 'Yetkili oluşturuldu ve bağlandı',
    'official_linked' => 'Yetkili bağlandı', 'official_unlinked' => 'Yetkili bağlantısı kaldırıldı',
    'weekly_submit' => 'İncelemeye gönderildi', 'weekly_approve' => 'Onaylandı',
    'weekly_correction' => 'Düzeltme istendi', 'risk_reviewed' => 'İnceleme kaydedildi',
];
$verbs = ['created' => 'Oluşturuldu', 'updated' => 'Güncellendi', 'saved' => 'Kaydedildi',
    'archived' => 'Arşivlendi', 'restored' => 'Arşivden çıkarıldı'];
?>

<div class="page-head">
    <div>
        <h1 class="page-head__title">Denetim Günlüğü</h1>
        <p class="page-head__sub">Kritik işlemleri tarih, kullanıcı ve etkilenen kayıt üzerinden inceleyin.</p>
    </div>
</div>

<section class="panel">
    <div class="panel__head">
        <h2 class="panel__title">Son İşlemler (<?= $e(count($logs)) ?>)</h2>
    </div>

    <?php if ($logs === []): ?>
        <div class="empty-state">
            <p>Henüz denetim kaydı bulunmamaktadır.</p>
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
                        <th>Kayıt ayrıntıları</th>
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
                            <td class="mono"><?= $e($entityLabels[$log['entity']] ?? 'Kayıt') ?> #<?= $e((int) $log['entity_id']) ?> <?= $e($log['target_name'] ?? '') ?></td>
                            <td>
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
</section>
