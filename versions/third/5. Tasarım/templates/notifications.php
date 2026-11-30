<?php
declare(strict_types=1);
/**
 * @var array $items
 * @var callable $e
 * @var callable $dateTime
 * @var string $csrfField
 */
?>

<div class="page-head">
    <div>
        <p class="entity-label">Bildirim Merkezi</p>
        <h1 class="page-head__title">Bildirimler</h1>
        <p class="page-head__sub">Kapsamınızdaki staj yerleştirmeleri, devam güncellemeleri ve haftalık rapor bildirimleri.</p>
    </div>
</div>

<section class="panel">
    <?php if ($items === []): ?>
        <div class="empty-state">
            <p>Henüz kayıtlı bildiriminiz bulunmamaktadır.</p>
        </div>
    <?php else: ?>
        <ul class="inbox">
            <?php foreach ($items as $item): ?>
                <?php $unread = $item['read_at'] === null; ?>
                <li class="inbox-entry<?= $unread ? ' inbox-entry--unread' : '' ?>">
                    <span class="inbox-icon"><i class="icon icon--bell" aria-hidden="true"></i></span>
                    <div>
                        <span class="pill <?= $unread ? 'pill--info' : 'pill--neutral' ?>"><?= $unread ? 'Yeni' : 'Okundu' ?></span>
                        <span class="cell-sub inbox-date"><?= $e($dateTime($item['created_at'])) ?></span>
                        <p><?= $e($item['message']) ?></p>
                        <a class="table-link" href="/internships/<?= $e($item['internship_id']) ?>">Staj dosyası #<?= $e($item['internship_id']) ?></a>
                    </div>
                    <?php if ($unread): ?>
                        <form method="post" action="/notifications/read" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="id" value="<?= $e($item['id']) ?>">
                            <button type="submit" class="btn btn--outline btn--sm">Okundu olarak işaretle</button>
                        </form>
                    <?php else: ?>
                        <small>Okunma zamanı · <?= $e($dateTime($item['read_at'])) ?></small>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
