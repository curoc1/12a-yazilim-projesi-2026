<div class="page-heading"><div><p class="eyebrow">Hesabınız</p><h1>Bildirimler</h1><p class="muted">Size bağlı stajlardaki güncellemeler.</p></div></div>
<?php if (!$notifications): ?><div class="card empty">Henüz bildirim yok.</div><?php endif; ?>
<div class="stack">
<?php foreach ($notifications as $notification): ?>
<article class="card notification">
    <div><span class="badge <?= $notification['read_at'] ? '' : 'positive' ?>"><?= $notification['read_at'] ? 'Okundu' : 'Yeni' ?></span><p><?= $e($notification['message']) ?></p><small class="muted"><?= $e($dateTime($notification['created_at'])) ?></small></div>
    <div class="actions"><a class="button secondary" href="/internships/<?= $e($notification['internship_id']) ?>">Stajı aç</a>
    <?php if (!$notification['read_at']): ?><form action="/notifications/read" method="post"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($notification['id']) ?>"><button type="submit">Okundu işaretle</button></form><?php endif; ?></div>
</article>
<?php endforeach; ?>
</div>
