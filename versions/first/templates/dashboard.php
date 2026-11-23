<div class="page-heading"><div><p class="eyebrow"><?= $e($roleNames[$actor['role']] ?? '') ?></p><h1>Stajlarım</h1><p class="muted"><?= $summaryOnly ? 'Bağlı öğrencilerinizin staj ve devam durumunu izleyin.' : 'Size bağlı stajları ve çalışma kayıtlarını takip edin.' ?></p></div><span class="count"><?= $e(count($internships)) ?> staj</span></div>
<?php if (!$internships): ?>
<div class="card empty"><h2>Henüz atanmış staj yok</h2><p>Staj ataması ve hesap bağlantıları okul yöneticisi tarafından oluşturulur.</p><?php if ($isAdmin): ?><a class="button" href="/admin#assignments">Staj ataması oluştur</a><?php endif; ?></div>
<?php else: ?>
<div class="placement-grid">
    <?php foreach ($internships as $internship): ?>
    <article class="card placement">
        <div class="card-heading"><span class="eyebrow"><?= $e($internship['term_name']) ?></span><?php if ($internship['archived_at'] !== null): ?><span class="badge">Arşiv</span><?php else: ?><span class="badge positive">Aktif</span><?php endif; ?></div>
        <h2><a href="/internships/<?= $e($internship['id']) ?>"><?= $e($internship['student_name']) ?></a></h2>
        <p class="workplace-name"><?= $e($internship['workplace_name']) ?></p>
        <dl class="metadata"><div><dt>Koordinatör</dt><dd><?= $e($internship['teacher_name']) ?></dd></div><div><dt>Staj tarihleri</dt><dd><?= $e($internship['start_date']) ?> — <?= $e($internship['end_date']) ?></dd></div></dl>
        <a class="text-link" href="/internships/<?= $e($internship['id']) ?>">Stajı görüntüle <span aria-hidden="true">→</span></a>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
