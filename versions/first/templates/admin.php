<div class="page-heading"><div><p class="eyebrow">Okul yönetimi</p><h1>Hesaplar ve staj düzeni</h1><p class="muted">Önce hesapları, işletmeleri ve dönemi oluşturun; ardından bağlantıları ve staj atamalarını tamamlayın.</p></div></div>
<nav class="section-nav" aria-label="Yönetim bölümleri"><a href="#users">Hesaplar</a><a href="#workplaces">İşletmeler</a><a href="#terms">Dönemler</a><a href="#links">Bağlantılar</a><a href="#assignments">Staj atamaları</a></nav>

<section id="users" class="section">
<div class="section-heading"><h2>Kullanıcı hesapları</h2><span class="count"><?= $e(count($users)) ?> hesap</span></div>
<details class="card" open><summary>Yeni hesap oluştur</summary>
<form action="/admin/users/create" method="post" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label>Rol<select name="role" required><?php foreach ($roles as $code => $label): ?><option value="<?= $e($code) ?>"><?= $e($label) ?></option><?php endforeach; ?></select></label>
    <label>Ad soyad<input name="full_name" required maxlength="150"></label>
    <label>Kullanıcı adı<input name="username" autocomplete="off" required maxlength="100"></label>
    <label>E-posta<input name="email" type="email" required maxlength="254"></label>
    <label>İlk parola<input name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="72"><small>12–72 karakter. Kullanıcıya güvenli bir yolla iletin.</small></label>
    <label>Telefon<input name="phone" type="tel" maxlength="40"></label>
    <label>Öğrenci numarası<input name="student_no" maxlength="50"><small>Öğrenci hesabında gereklidir.</small></label>
    <label>Sınıf<input name="class_name" maxlength="80"></label>
    <label>Alan / bölüm<input name="department" maxlength="150"></label>
    <div class="form-end"><button type="submit">Hesap oluştur</button></div>
</form></details>
<div class="stack compact-list">
<?php foreach ($users as $user): ?>
<details class="card"><summary><span><?= $e($user['full_name'] ?? $user['username']) ?> <small>· <?= $e($user['username']) ?> · <?= $e($roles[$user['role']] ?? $user['role']) ?></small></span><span class="badge"><?= $user['archived_at'] !== null ? 'Arşiv' : ($user['active'] ? 'Aktif' : 'Pasif') ?></span></summary>
    <form action="/admin/users/update" method="post" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($user['id']) ?>">
        <label>Ad soyad<input name="full_name" value="<?= $e($user['full_name'] ?? $user['username']) ?>" required maxlength="150"></label>
        <label>Kullanıcı adı<input name="username" value="<?= $e($user['username']) ?>" required maxlength="100"></label>
        <label>E-posta<input name="email" type="email" value="<?= $e($user['email']) ?>" required maxlength="254"></label>
        <label>Telefon<input name="phone" value="<?= $e($user['phone'] ?? '') ?>" maxlength="40"></label>
        <label>Öğrenci numarası<input name="student_no" value="<?= $e($user['student_no'] ?? '') ?>" maxlength="50"></label>
        <label>Sınıf<input name="class_name" value="<?= $e($user['class_name'] ?? '') ?>" maxlength="80"></label>
        <label>Alan / bölüm<input name="department" value="<?= $e($user['department'] ?? '') ?>" maxlength="150"></label>
        <div class="form-end"><button type="submit">Profili güncelle</button></div>
    </form>
    <div class="subforms">
        <form action="/admin/users/reset" method="post" class="stack"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($user['id']) ?>"><label>Yeni parola<input name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="72"></label><small>Mevcut oturumları kapatır.</small><button class="secondary" type="submit">Parolayı yenile</button></form>
        <form action="/admin/users/state" method="post" class="stack"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($user['id']) ?>"><label>Hesap durumu<select name="state"><option value="active">Aktifleştir / arşivden çıkar</option><option value="inactive">Pasifleştir</option><option value="archived">Arşivle</option></select></label><small>Arşivleme geçmiş kayıtları korur.</small><button class="secondary" type="submit">Durumu uygula</button></form>
        <form action="/admin/users/unlock" method="post" class="stack"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($user['id']) ?>"><p>Başarısız giriş sayısı: <?= $e($user['failed_attempts'] ?? 0) ?></p><small>Kilit bitişi: <?= $e($dateTime($user['locked_until'] ?? null)) ?></small><button class="secondary" type="submit">Giriş kilidini kaldır</button></form>
    </div>
</details>
<?php endforeach; ?>
</div>
</section>

<section id="workplaces" class="section"><div class="section-heading"><h2>İşletmeler</h2></div>
<details class="card"><summary>Yeni işletme ekle</summary><form action="/admin/workplaces/create" method="post" class="form-grid"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><label>İşletme adı<input name="name" required maxlength="200"></label><label>Sektör<input name="sector" maxlength="150"></label><label>Telefon<input name="phone" type="tel" maxlength="40"></label><label class="span-all">Adres<textarea name="address" rows="2" maxlength="1000"></textarea></label><div class="form-end"><button type="submit">İşletme ekle</button></div></form></details>
<div class="stack compact-list">
<?php foreach ($catalog['workplaces'] as $workplace): ?><details class="card"><summary><span><?= $e($workplace['name']) ?></span><span class="badge"><?= $workplace['archived_at'] !== null ? 'Arşiv' : 'Aktif' ?></span></summary>
<form action="/admin/workplaces/update" method="post" class="form-grid"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= $e($workplace['id']) ?>"><label>İşletme adı<input name="name" value="<?= $e($workplace['name']) ?>" required maxlength="200"></label><label>Sektör<input name="sector" value="<?= $e($workplace['sector']) ?>" maxlength="150"></label><label>Telefon<input name="phone" value="<?= $e($workplace['phone']) ?>" maxlength="40"></label><label class="span-all">Adres<textarea name="address" rows="2" maxlength="1000"><?= $e($workplace['address']) ?></textarea></label><div class="form-end"><button type="submit">İşletmeyi güncelle</button></div></form>
<form action="/admin/archive" method="post" class="actions separated"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="entity" value="workplace"><input type="hidden" name="id" value="<?= $e($workplace['id']) ?>"><input type="hidden" name="archived" value="<?= $workplace['archived_at'] !== null ? '0' : '1' ?>"><button class="secondary" type="submit"><?= $workplace['archived_at'] !== null ? 'Arşivden çıkar' : 'İşletmeyi arşivle' ?></button></form>
</details><?php endforeach; ?></div></section>

<section id="terms" class="section"><div class="section-heading"><h2>Akademik dönemler</h2></div>
<details class="card"><summary>Dönem oluştur</summary><form action="/admin/terms/create" method="post" class="form-grid"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><label>Dönem adı<input name="name" required maxlength="150" placeholder="2026–2027 Güz"></label><label>Başlangıç<input name="start_date" type="date" required></label><label>Bitiş<input name="end_date" type="date" required></label><div class="form-end"><button type="submit">Dönem oluştur</button></div></form></details>
<div class="card table-card compact-list"><div class="table-scroll"><table><thead><tr><th>Dönem</th><th>Tarihler</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>
<?php foreach ($catalog['terms'] as $term): ?><tr><td><?= $e($term['name']) ?></td><td><?= $e($term['start_date']) ?> — <?= $e($term['end_date']) ?></td><td><?= $term['archived_at'] !== null ? 'Arşiv' : 'Aktif' ?></td><td><form action="/admin/archive" method="post"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="entity" value="term"><input type="hidden" name="id" value="<?= $e($term['id']) ?>"><input type="hidden" name="archived" value="<?= $term['archived_at'] !== null ? '0' : '1' ?>"><button class="secondary small" type="submit"><?= $term['archived_at'] !== null ? 'Arşivden çıkar' : 'Arşivle' ?></button></form></td></tr><?php endforeach; ?>
<?php if (!$catalog['terms']): ?><tr><td colspan="4">Henüz dönem tanımlanmadı.</td></tr><?php endif; ?></tbody></table></div></div></section>

<section id="links" class="section"><div class="section-heading"><h2>Hesap bağlantıları</h2></div><div class="two-columns">
<div class="card"><h3>Veli ve öğrenci</h3><form action="/admin/links/guardian" method="post" class="stack"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><label>Veli<select name="guardian_id" required><option value="">Seçin</option><?php foreach ($catalog['guardians'] as $guardian): ?><option value="<?= $e($guardian['id']) ?>"><?= $e($guardian['full_name']) ?></option><?php endforeach; ?></select></label><label>Öğrenci<select name="student_id" required><option value="">Seçin</option><?php foreach ($catalog['students'] as $student): ?><option value="<?= $e($student['id']) ?>"><?= $e($student['full_name']) ?> · <?= $e($student['student_no']) ?></option><?php endforeach; ?></select></label><div class="actions"><button type="submit">Bağlantı kur</button><button class="secondary" type="submit" formaction="/admin/links/guardian/remove">Bağlantıyı kaldır</button></div></form>
<?php if (!empty($catalog['guardian_links'])): ?><ul class="link-list"><?php foreach ($catalog['guardian_links'] as $link): ?><li><?= $e($link['guardian_name']) ?> → <?= $e($link['student_name']) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="card"><h3>İşletme ve yetkili</h3><form action="/admin/links/official" method="post" class="stack"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><label>İşletme<select name="workplace_id" required><option value="">Seçin</option><?php foreach ($catalog['workplaces'] as $workplace): ?><option value="<?= $e($workplace['id']) ?>"><?= $e($workplace['name']) ?></option><?php endforeach; ?></select></label><label>Yetkili<select name="user_id" required><option value="">Seçin</option><?php foreach ($catalog['officials'] as $official): ?><option value="<?= $e($official['user_id']) ?>"><?= $e($official['full_name']) ?></option><?php endforeach; ?></select></label><div class="actions"><button type="submit">Yetkilendir</button><button class="secondary" type="submit" formaction="/admin/links/official/remove">Bağlantıyı kaldır</button></div></form>
<?php if (!empty($catalog['official_links'])): ?><ul class="link-list"><?php foreach ($catalog['official_links'] as $link): ?><li><?= $e($link['workplace_name']) ?> → <?= $e($link['official_name']) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
</div></section>

<section id="assignments" class="section"><div class="section-heading"><h2>Staj atamaları</h2></div>
<details class="card"><summary>Yeni staj ataması</summary>
<?php $assignment = []; $assignmentAction = '/admin/internships/create'; require __DIR__ . '/assignment-form.php'; ?>
</details>
<div class="stack compact-list">
<?php foreach ($catalog['internships'] as $assignment): ?><details class="card"><summary><span><?= $e($assignment['student_name'] ?? ('Staj #' . $assignment['id'])) ?> · <?= $e($assignment['workplace_name'] ?? '') ?><small> · <?= $e($assignment['term_name'] ?? '') ?></small></span><span class="badge"><?= $assignment['archived_at'] !== null ? 'Arşiv' : 'Aktif' ?></span></summary>
<p><a href="/internships/<?= $e($assignment['id']) ?>">Staj kayıtlarını görüntüle →</a></p><p class="hint">Takip kaydı bulunan atamaların öğrenci, öğretmen, işletme ve dönem bilgileri değiştirilemez.</p>
<?php $assignmentAction = '/admin/internships/update'; require __DIR__ . '/assignment-form.php'; ?>
<form action="/admin/archive" method="post" class="actions separated"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="entity" value="internship"><input type="hidden" name="id" value="<?= $e($assignment['id']) ?>"><input type="hidden" name="archived" value="<?= $assignment['archived_at'] !== null ? '0' : '1' ?>"><button class="secondary" type="submit"><?= $assignment['archived_at'] !== null ? 'Arşivden çıkar' : 'Stajı arşivle' ?></button></form>
</details><?php endforeach; ?></div></section>
