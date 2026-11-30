<?php declare(strict_types=1); ?>
<div class="login-spread">
    <section class="login-cover">
        <div class="cover-copy">
            <h1>İşletmelerde<br>mesleki eğitim</h1>
            <p>Öğrencilerin işletmelerdeki mesleki eğitimini, devam durumunu ve staj raporlarını takip edin.</p>
        </div>

    </section>
    <section class="auth-card" aria-labelledby="login-title">

        <img src="/assets/sts-logo-full.png" width="90" height="52" alt="STS" class="login-logo">
        <h2 id="login-title">Hesabınıza giriş yapın</h2>
        <p class="auth-card__desc">Okulunuzun verdiği hesap bilgilerini kullanın.</p>
        <?php if ($flash !== null): ?>
            <div class="auth-card__notice">
                <?php require __DIR__ . '/flash_alert.php'; ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <div class="alert alert--error" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="/login" class="form-stack">
            <?= $csrfField ?>
            <div class="field">
                <label for="login-identifier">Kullanıcı adı, e-posta veya veli telefonu</label>
                <input id="login-identifier" class="input" name="identifier" value="<?= $e($identifier) ?>"
                       autocomplete="username" aria-describedby="login-phone-hint" required>
                <small id="login-phone-hint">Veliler, cep telefonu numarasını başında 0 olmadan girebilir.</small>
            </div>
            <div class="field">
                <label for="login-password">Şifre</label>
                <div class="password-control">
                    <input id="login-password" class="input" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="reveal-button" data-reveal-password aria-controls="login-password" aria-pressed="false" aria-label="Şifreyi göster" hidden>
                        <span class="icon icon--eye" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn--primary login-submit">Giriş yap <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-card__foot"><i class="icon icon--lock" aria-hidden="true"></i>Şifrenizi unuttuysanız okul yöneticinize başvurun.</p>
    </section>
</div>
