<details class="inline-details account-mail-resend no-print">
    <summary class="btn btn--outline btn--sm">Yeni parola gönder</summary>
    <form method="post" action="/admin/users/<?= $e($mailTargetId) ?>/send-mail" class="account-mail-resend__form">
        <?= $csrfField ?>
        <input type="hidden" name="mode" value="reset_and_send">
        <input type="hidden" name="redirect" value="<?= $e($currentUrl) ?>">
        <p>Alıcı <strong><?= $e($mailAddress) ?></strong></p>
        <p>Yeni parola oluşturulur, eski parola ve açık oturumlar geçersiz olur. Kullanıcı adı ve yeni parola kayıtlı adrese gönderilir.</p>
        <button type="submit" class="btn btn--primary btn--sm">Parolayı yenile ve gönder</button>
    </form>
</details>
