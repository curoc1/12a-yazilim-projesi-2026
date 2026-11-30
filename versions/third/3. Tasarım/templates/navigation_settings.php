<dialog class="navigation-settings" aria-labelledby="navigation-settings-title" aria-describedby="navigation-settings-description">
    <form method="post" action="/admin/navigation-settings">
        <?= $csrfField ?>
        <header class="navigation-settings__header">
            <div>
                <h2 id="navigation-settings-title">Gezinme ayarları</h2>
                <p id="navigation-settings-description">Bu tercihler çıkış yapana veya oturumun sona erene kadar geçerlidir.</p>
            </div>
            <button type="button" class="btn btn--outline btn--sm" data-close-navigation-settings aria-label="Ayarları kapat">×</button>
        </header>
        <label class="navigation-setting">
            <span><strong>Okullarda kaldığım yeri hatırla</strong><small>Okullar’a dönünce son sayfayı ve bu sekmede açtığın okul ve alanları geri yükle.</small></span>
            <input type="checkbox" name="remember_schools" value="1" role="switch"<?= $navigationPreferences['schools'] ? ' checked' : '' ?>>
        </label>
        <label class="navigation-setting">
            <span><strong>Denetim filtrelerini hatırla</strong><small>Denetim Günlüğü’ne dönünce uyguladığın filtreleri ve sayfa numarasını koru.</small></span>
            <input type="checkbox" name="remember_audit" value="1" role="switch"<?= $navigationPreferences['audit'] ? ' checked' : '' ?>>
        </label>
        <footer class="navigation-settings__actions">
            <button type="button" class="btn btn--outline" data-close-navigation-settings>Vazgeç</button>
            <button type="submit" class="btn btn--primary">Kaydet</button>
        </footer>
    </form>
</dialog>
