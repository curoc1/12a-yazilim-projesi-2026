<?php
declare(strict_types=1);

use STS\Automation\Automation;

$route = '/admin/automations/logs';
$filters = $log['filters'];
$totalRecords = $log['total'];
$perPage = $log['perPage'];
$currentPage = $log['page'];
$totalPages = $log['pages'];
$paginationLabel = 'Otomasyon günlüğü sayfaları';
$value = static fn(string $key): string => (string) ($filters[$key] ?? '');
$buildAuditUrl = static function (array $changes) use ($filters, $route): string {
    $query = http_build_query(array_filter(array_replace($filters, $changes), static fn($item) => $item !== ''));
    return $route . ($query !== '' ? '?' . $query : '');
};
$searchOptions = [
    'rule' => ['Kural', 'Tüm kurallar', array_column(array_map(static fn($r) => [
        'id' => $r['id'], 'label' => $r['name'] . ($r['archived_at'] !== null ? ' (arşivli)' : ''),
    ], $ruleOptions), 'label', 'id')],
    'event' => ['Olay türü', 'Tüm olaylar', array_map(static fn($event) => $event[0], Automation::EVENTS)],
    'state' => ['Durum', 'Tüm durumlar', array_map(static fn($state) => $state[0], Automation::STATES)],
];
?>
<header class="page-head">
    <div>
        <h1 class="page-head__title">Otomasyon Günlüğü</h1>
        <p class="page-head__sub">Kural gönderimlerinin durumunu izle ve başarısız gönderimleri incele.</p>
    </div>
</header>
<?php $automationTab = 'logs'; require __DIR__ . '/automation_tabs.php'; ?>

<dl class="automation-log__summary" data-log-summary aria-label="Gönderim özeti">
    <div><dt>Gönderildi</dt><dd><?= $e($log['summary']['sent'] ?? 0) ?></dd></div>
    <div><dt>Sırada</dt><dd><?= $e($log['summary']['queued'] ?? 0) ?></dd></div>
    <div><dt>Başarısız</dt><dd><?= $e($log['summary']['failed'] ?? 0) ?></dd></div>
    <div><dt>Saatlik kota</dt><dd><?= $e($log['hourly']) ?> / <?= $e($log['quota']) ?></dd></div>
</dl>

<section class="panel no-print">
    <form method="get" action="<?= $e($route) ?>" class="form-grid form-grid--four automation-log__filters" data-audit-filters>
        <div class="field field--span-2">
            <label class="field__label" for="automation-log-q">Alıcı veya konu ara</label>
            <input class="input" id="automation-log-q" type="search" name="q" maxlength="150" value="<?= $e($value('q')) ?>">
        </div>
        <?php foreach ($searchOptions as $key => [$label, $defaultLabel, $options]): ?>
            <div class="field">
                <label class="field__label" for="automation-log-<?= $e($key) ?>"><?= $e($label) ?></label>
                <select class="input" id="automation-log-<?= $e($key) ?>" name="<?= $e($key) ?>">
                    <option value=""><?= $e($defaultLabel) ?></option>
                    <?php foreach ($options as $code => $optionLabel): ?>
                        <option value="<?= $e($code) ?>"<?= $value($key) === (string) $code ? ' selected' : '' ?>><?= $e($optionLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>
        <?php foreach (['from' => 'Başlangıç tarihi', 'to' => 'Bitiş tarihi'] as $key => $label): ?>
            <div class="field">
                <label class="field__label" for="automation-log-<?= $e($key) ?>"><?= $e($label) ?></label>
                <input class="input" id="automation-log-<?= $e($key) ?>" type="date" name="<?= $e($key) ?>" value="<?= $e($value($key)) ?>">
            </div>
        <?php endforeach; ?>
        <div class="form-actions field--full">
            <a class="btn btn--outline btn--sm" href="<?= $e($route . ($perPage === 50 ? '' : '?per_page=' . $perPage)) ?>" data-audit-clear>Filtreleri temizle</a>
            <noscript><button class="btn btn--outline btn--sm" type="submit">Filtreleri uygula</button></noscript>
            <span class="sr-only" role="status" data-audit-status></span>
        </div>
    </form>
</section>

<section class="panel automation-log" data-audit-results aria-busy="false" aria-label="Otomasyon gönderimleri">
    <p class="alert alert--error" role="alert" data-audit-error hidden>Kayıtlar yüklenemedi. Filtreleri kontrol edip tekrar deneyin.</p>
    <?php require __DIR__ . '/audit_skeleton.php'; ?>
    <div data-audit-content>
        <?php if (!$log['rows']): ?>
            <div class="empty-state"><p>Bu filtrelere uygun gönderim kaydı yok.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table data-table--compact automation-log__table" role="table" aria-label="Otomasyon gönderim kayıtları">
                    <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Oluşturulma</th><th role="columnheader" scope="col">Kural ve olay</th><th role="columnheader" scope="col">Alıcı ve konu</th><th role="columnheader" scope="col">Durum</th><th role="columnheader" scope="col">İşlem</th></tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($log['rows'] as $row): ?>
                            <?php [$label, $tone] = Automation::STATES[$row['state']]; ?>
                            <tr role="row">
                                <td role="cell" class="cell-sub">
                                    <?= $e($dateTime($row['created_at'])) ?>
                                    <?php if ($row['attempted_at'] !== null): ?><div class="cell-sub">Son deneme <?= $e($dateTime($row['attempted_at'])) ?></div><?php endif; ?>
                                </td>
                                <td role="cell"><strong><?= $e($row['rule_name']) ?></strong><div class="cell-sub"><?= $e(Automation::EVENTS[$row['event_type']][0] ?? 'Olay türü bilinmiyor') ?></div></td>
                                <td role="cell"><?= $e($row['recipient'] ?: '—') ?><div class="cell-sub"><?= $e($row['subject']) ?></div></td>
                                <td role="cell">
                                    <span class="pill pill--<?= $e($tone) ?>"><?= $e($label) ?></span>
                                    <?php if ($row['note'] !== ''): ?><div class="cell-sub"><?= $e($row['note']) ?></div><?php endif; ?>
                                    <?php if ($row['retry_count']): ?><div class="cell-sub"><?= $e($row['retry_count']) ?> yeniden deneme</div><?php endif; ?>
                                </td>
                                <td role="cell">
                                    <?php if ($row['can_retry']): ?>
                                        <form method="post" action="<?= $e($route) ?>">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="id" value="<?= $e($row['id']) ?>">
                                            <button class="btn btn--outline btn--sm" type="submit">Yeniden dene</button>
                                        </form>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/audit_pagination.php'; ?>
</section>
