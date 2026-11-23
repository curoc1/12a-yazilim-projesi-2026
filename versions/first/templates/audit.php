<div class="page-heading"><div><p class="eyebrow">Yönetim</p><h1>Denetim günlüğü</h1><p class="muted">Kritik işlemlerin zaman, kullanıcı ve kayıt bilgileri.</p></div></div>
<?php if (!$entries): ?><div class="card empty">Henüz denetim kaydı yok.</div><?php else: ?>
<div class="card table-card"><div class="table-scroll"><table><caption class="sr-only">Denetim kayıtları</caption><thead><tr><th>Zaman</th><th>Kullanıcı</th><th>İşlem</th><th>Kayıt</th><th>Değişiklik</th></tr></thead><tbody>
<?php foreach ($entries as $entry): ?><tr><td><?= $e($dateTime($entry['created_at'])) ?></td><td><?= $e($entry['actor_name'] ?? $entry['username'] ?? $entry['actor_id'] ?? 'Sistem') ?></td><td><?= $e($entry['action']) ?></td><td><?= $e($entry['entity']) ?> #<?= $e($entry['entity_id']) ?></td><td><details><summary>Görüntüle</summary><strong>Önce</strong><pre><?= $e($entry['before_json']) ?></pre><strong>Sonra</strong><pre><?= $e($entry['after_json']) ?></pre></details></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
