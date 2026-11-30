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
        <h1 class="page-head__title">Bildirimler</h1>
        <p class="page-head__sub">Öğrenciyi, işletmeyi ve değişikliği bildirim özetinden görün.</p>
    </div>
</div>

<section class="panel" aria-label="Bildirim listesi">
    <?php if ($items !== []): ?>
        <div class="panel__head"><h2 class="panel__title"><?= $unreadCount > 0 ? $e($unreadCount) . ' okunmamış bildirim' : 'Tüm bildirimler okundu' ?></h2></div>
    <?php endif; ?>
    <?php if ($items === []): ?>
        <div class="empty-state">
            <p>Henüz kayıtlı bildiriminiz bulunmamaktadır.</p>
        </div>
    <?php else: ?>
        <ul class="inbox">
            <?php foreach ($items as $item): ?>
                <?php
                $unread = $item['read_at'] === null;
                [$notificationTitle, $anchor] = match ($item['kind']) {
                    'attendance' => ['Devam kaydı', ($actor['role'] ?? '') === 'guardian' ? '' : '#attendance'],
                    'weekly' => ['Haftalık rapor', '#weekly'],
                    'evaluation' => ['Değerlendirme', '#evaluations'],
                    'placement' => ['Yeni staj yerleştirmesi', ''],
                    'transfer' => ['İşletme nakli', ''],
                    default => ['Staj güncellemesi', ''],
                };
                ?>
                <li class="inbox-entry">
                    <span class="inbox-icon"><i class="icon icon--bell" aria-hidden="true"></i></span>
                    <div>
                        <span class="pill <?= $unread ? 'pill--info' : 'pill--neutral' ?>"><?= $unread ? 'Yeni' : 'Okundu' ?></span>
                        <span class="cell-sub inbox-date"><?= $e($dateTime($item['created_at'])) ?></span>
                        <h3 class="inbox-entry__title"><?= $e($notificationTitle) ?></h3>
                        <p class="inbox-entry__context"><?= $e($item['student_name']) ?> · <?= $e($item['workplace_name']) ?></p>
                        <p class="inbox-entry__summary"><?= $e($item['message']) ?></p>
                        <a class="table-link" href="/internships/<?= $e($item['internship_id']) . $e($anchor) ?>">Ayrıntıyı aç <span class="sr-only">(staj dosyası <?= $e($item['internship_id']) ?>)</span></a>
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
