<?php declare(strict_types=1); ?>
<div class="login-spread">
    <section class="login-cover" aria-label="Kurumsal tanıtım">
        <span class="login-cover__badge">
            <span class="login-cover__dot" aria-hidden="true"></span>
            SBİST MTAL · Kurumsal Staj Koordinasyon Sistemi
        </span>

        <div class="cover-copy">
            <div class="cover-copy__rule" aria-hidden="true"></div>
            <h1>İşletmelerde<br>mesleki eğitim</h1>
            <p>Öğrencilerin işletmelerdeki mesleki eğitim süreçlerini, günlük devam kayıtlarını, haftalık raporlarını ve değerlendirmelerini güvenle tek merkezden yönetin.</p>
        </div>

        <ul class="login-pillars" aria-label="Sistem modülleri">
            <li>
                <strong><i class="icon icon--school" aria-hidden="true"></i>Tümden Gelim Yapı</strong>
                <span>Okul, alan, sınıf ve öğrenci kayıtları arasında kesintisiz geçiş.</span>
            </li>
            <li>
                <strong><i class="icon icon--calendar" aria-hidden="true"></i>Günlük Devam Takibi</strong>
                <span>İşletme yoklamaları, aylık devam takvimi ve anlık uyarılar.</span>
            </li>
            <li>
                <strong><i class="icon icon--book" aria-hidden="true"></i>Haftalık Rapor &amp; Onay</strong>
                <span>Öğrenci çalışma raporları, düzeltme döngüsü ve koordinatör onayı.</span>
            </li>
            <li>
                <strong><i class="icon icon--shield" aria-hidden="true"></i>Rol Bazlı Şeffaflık</strong>
                <span>Yönetici, öğretmen, işletme, öğrenci ve veli için özel erişim sınırları.</span>
            </li>
        </ul>

        <div class="login-cover__school">
            <strong>Salihli Borsa İstanbul Mesleki ve Teknik Anadolu Lisesi</strong>
            <span>İşletmelerde Mesleki Eğitim</span>
        </div>
    </section>

    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-card__brand">
            <img src="/assets/sts-logo-full.png" width="160" height="86" alt="Staj Takip Sistemi Resmi Logosu" class="login-logo">
            <span class="auth-card__tag">Güvenli Giriş</span>
        </div>

        <h2 id="login-title">Hesabınıza giriş yapın</h2>
        <p class="auth-card__desc">Okulunuz tarafından tanımlanan hesap bilgilerinizle portala erişin.</p>

        <div class="role-strip" aria-label="Desteklenen roller">
            <span>Okul Yöneticisi</span>
            <span>Koordinatör Öğretmen</span>
            <span>İşletme Yetkilisi</span>
            <span>Öğrenci</span>
            <span>Veli</span>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert--error" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/login" class="form-stack">
            <?= $csrfField ?>
            <div class="field">
                <label for="login-identifier">Kullanıcı adı, e-posta veya veli telefonu</label>
                <input id="login-identifier" class="input" name="identifier" value="<?= $e($identifier) ?>"
                       autocomplete="username" aria-describedby="login-phone-hint"
                       placeholder="Kullanıcı adı, e-posta veya 5XXXXXXXXX" required>
                <small id="login-phone-hint">Veliler, kayıtlı cep telefonu numarasını başında 0 olmadan 10 hane (5XXXXXXXXX) olarak girebilir.</small>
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
            <button type="submit" class="btn btn--primary login-submit">
                <span>Giriş yap</span>
                <span class="login-submit__arrow" aria-hidden="true">→</span>
            </button>
        </form>

        <p class="auth-card__foot">
            <i class="icon icon--lock" aria-hidden="true"></i>
            <span>Şifrenizi unuttuysanız veya hesabınız kilitlendiyse SBİST MTAL okul yöneticinize başvurun.</span>
        </p>
    </section>
</div>
