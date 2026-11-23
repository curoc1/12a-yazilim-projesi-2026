<section class="login-card card">
    <p class="eyebrow">Staj Takip Sistemi</p>
    <h1>Hesabınıza giriş yapın</h1>
    <p class="muted">Okulunuzun size tanımladığı hesap bilgilerini kullanın.</p>
    <?php if (isset($error)): ?><div class="notice error" role="alert"><?= $e($error) ?></div><?php endif; ?>
    <form action="/login" method="post" class="stack">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Kullanıcı adı veya e-posta<input name="identifier" autocomplete="username" required maxlength="254" autofocus></label>
        <label>Parola<input name="password" type="password" autocomplete="current-password" required maxlength="256"></label>
        <button type="submit">Giriş yap</button>
    </form>
    <p class="hint">Hesap açılışı ve parola yenileme için okul yöneticinize başvurun. Hareketsiz kalan oturumunuz 15 dakika sonra kapanır.</p>
</section>
