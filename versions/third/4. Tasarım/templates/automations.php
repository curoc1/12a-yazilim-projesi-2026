<?php
declare(strict_types=1);
$formKey = '/admin/automations';
$currentEvent = $old('event', $editing['event'] ?? '', $formKey);
$roles = explode(',', $editing['recipient_roles'] ?? '');
$value = static fn(string $key): string => $old($key, (string) ($editing[$key] ?? ''), $formKey);
$scopeType = $old('scope_type', !empty($editing['multiple_schools']) ? 'schools' : ($editing['scope_type'] ?? 'school'), $formKey);
$selectedSchool = $value('school_id');
$postedScope = $oldData[$scopeType . '_ids'] ?? [];
$choices = $oldForm === $formKey ? (is_array($postedScope) ? $postedScope : []) : $selectedScopeIds;
$selectedGroups = array_map(strval(...), array_filter($choices, is_scalar(...)));
$schoolChoices = $oldForm === $formKey ? ($oldData['school_ids'] ?? []) : $selectedSchoolIds;
$checkedSchools = array_map(strval(...), array_filter(is_array($schoolChoices) ? $schoolChoices : [], is_scalar(...)));
$states = \STS\Automation\Automation::STATES;
$recipientRoles = \STS\Automation\Automation::ROLES;
$personRoles = \STS\Automation\Automation::PERSON_ROLES;
$postedPeople = $oldForm === $formKey ? ($oldData['recipient_user_ids'] ?? []) : $selectedUserIds;
$checkedPeople = array_map(strval(...), array_filter(is_array($postedPeople) ? $postedPeople : [], is_scalar(...)));
$recipientSummary = static function (array $names): string {
    $count = count($names);
    if ($count === 0) return '';
    $shown = implode(', ', array_slice($names, 0, 3));
    return $count . ' kayıtlı kişi — ' . $shown . ($count > 3 ? ' ve ' . ($count - 3) . ' kişi daha' : '');
};
?>
<header class="page-head">
    <div>
        <p class="entity-label">Yönetim · E-posta kuralları</p>
        <h1 class="page-head__title">Otomasyon</h1>
        <p class="page-head__sub">Bir olay olduğunda kimlerin e-posta alacağını belirleyin.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--outline" href="/admin/automations/logs">Gönderim günlüğü</a>
        <a class="btn btn--primary" href="/admin/automations#rule-editor">Yeni kural</a>
    </div>
</header>
<?php $automationTab = 'rules'; require __DIR__ . '/automation_tabs.php'; ?>

<section id="rules" class="panel automation-rules">
    <div class="panel__head">
        <h2 class="panel__title">Kurallar</h2>
        <span class="pill pill--info"><?= $e(count(array_filter($rules, static fn(array $r): bool => (bool) $r['enabled']))) ?> etkin</span>
    </div>
    <?php if (!$rules): ?>
        <div class="automation-empty">
            <strong>Henüz kural yok</strong>
            <p>Örneğin bir öğrenci devamsız işaretlendiğinde koordinatör öğretmenine e-posta gönderebilirsiniz.</p>
            <a class="table-link" href="#rule-editor">İlk kuralı oluşturun</a>
        </div>
    <?php endif; ?>
    <?php foreach ($rules as $rule): ?>
        <article class="automation-rule">
            <div class="automation-rule__text">
                <h3><?= $e($rule['name']) ?></h3>
                <p><?= $e($events[$rule['event']][0] ?? $rule['event']) ?> · <?= $e($rule['multiple_schools'] ? ($rule['school_names'] ?? 'Kapsamda okul kalmadı') : ($rule['school_name'] ?? 'Tüm okullar')) ?></p>
                <?php if ($rule['scope_type'] !== 'school'): ?>
                    <p><strong><?= $rule['scope_type'] === 'department' ? 'Alanlar' : 'Sınıflar' ?></strong> <?= $e($rule['group_names'] ?? 'Kapsamdaki grup artık bulunamıyor.') ?></p>
                <?php endif; ?>
                <?php
                $roleLabels = array_filter(array_map(
                    static fn(string $role): string => $recipientRoles[$role][0] ?? '',
                    explode(',', $rule['recipient_roles'])
                ));
                $peopleSummary = $recipientSummary($rule['recipient_names']);
                ?>
                <?php if ($roleLabels): ?><p>Otomatik roller <strong><?= $e(implode(' · ', $roleLabels)) ?></strong></p><?php endif; ?>
                <?php if ($peopleSummary !== ''): ?><p><strong><?= $e($peopleSummary) ?></strong></p><?php endif; ?>
                <?php if (!$roleLabels && $peopleSummary === ''): ?><p>Etkinleştirmek için kuralı düzenleyip alıcı ekleyin.</p><?php endif; ?>
            </div>
            <div class="automation-rule__actions">
                <span class="pill <?= $rule['enabled'] ? 'pill--success' : 'pill--neutral' ?>"><?= $rule['enabled'] ? 'Etkin' : 'Kapalı' ?></span>
                <a class="btn btn--outline btn--sm" href="?edit=<?= $e($rule['id']) ?>#rule-editor">Düzenle</a>
                <form class="inline-form" action="<?= $e($formKey) ?>" method="post">
                    <?= $csrfField ?>
                    <input type="hidden" name="id" value="<?= $e($rule['id']) ?>">
                    <button class="btn <?= $rule['enabled'] ? 'btn--outline' : 'btn--primary' ?> btn--sm" name="operation" value="<?= $rule['enabled'] ? 'pause' : 'enable' ?>"<?= !$rule['enabled'] && !$roleLabels && $peopleSummary === '' ? ' disabled' : '' ?>>
                        <?= $rule['enabled'] ? 'Duraklat' : 'Etkinleştir' ?>
                    </button>
                    <?php if (!$rule['enabled']): ?><button class="btn btn--link btn--sm" name="operation" value="archive">Arşivle</button><?php endif; ?>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section id="rule-editor" class="automation-workbench">
    <form class="panel automation-editor" action="<?= $e($formKey) ?>" method="post" data-automation-editor>
        <?= $csrfField ?>
        <input type="hidden" name="operation" value="save">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= $e($editing['id']) ?>"><?php endif; ?>
        <div class="panel__head">
            <h2 class="panel__title"><?= $editing ? 'Kuralı düzenle' : 'Yeni e-posta kuralı' ?></h2>
            <?php if ($editing): ?><a class="table-link" href="<?= $e($formKey) ?>#rule-editor">Vazgeç</a><?php endif; ?>
        </div>
        <?= $formError($formKey) ?>
        <fieldset class="automation-step">
            <legend><span>1</span> Ne zaman çalışsın?</legend>
            <div class="form-grid">
                <label class="field field--full"><span class="field__label">Kural adı</span>
                    <input class="input" name="name" required maxlength="90" placeholder="Örn. Devamsızlığı öğretmene bildir" value="<?= $e($value('name')) ?>">
                </label>
                <label class="field"><span class="field__label" id="automation-event-label">Olay</span>
                    <select class="input" name="event" aria-labelledby="automation-event-label" required>
                        <option value="">Bir olay seçin</option>
                        <?php foreach ($events as $code => [$label, $allowedRoles]): ?>
                            <option value="<?= $e($code) ?>" data-roles="<?= $e(implode(' ', $allowedRoles)) ?>"<?= $code === $currentEvent ? ' selected' : '' ?>><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field" data-single-school><span class="field__label" id="automation-school-label">Okul</span>
                    <select class="input" name="school_id" aria-labelledby="automation-school-label">
                        <option value="">Tüm okullar</option>
                        <?php if ($selectedSchool !== '' && !in_array($selectedSchool, array_map(strval(...), array_column($schoolOptions, 'id')), true)): ?>
                            <option value="<?= $e($selectedSchool) ?>" selected>Artık etkin olmayan okul</option>
                        <?php endif; ?>
                        <?php foreach ($schoolOptions as $school): ?>
                            <option value="<?= $e($school['id']) ?>"<?= (string) $school['id'] === $selectedSchool ? ' selected' : '' ?>><?= $e($school['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="field--full automation-scope" data-automation-scope>
                    <label class="field" for="automation-scope-type">
                        <span class="field__label">Kural nerede çalışsın?</span>
                        <select class="input" id="automation-scope-type" name="scope_type">
                            <?php foreach (['school' => 'Tüm okullar veya tek okul', 'schools' => 'Seçili okullar', 'department' => 'Seçili alanlar', 'class' => 'Seçili sınıflar'] as $key => $label): ?>
                                <option value="<?= $e($key) ?>"<?= $key === $scopeType ? ' selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <fieldset class="automation-scope__list" data-scope-list="schools">
                        <legend>Okulları seçin</legend>
                        <?php foreach ($schoolOptions as $school): ?>
                            <label class="automation-scope__choice" data-scope-school="<?= $e($school['id']) ?>">
                                <input type="checkbox" name="school_ids[]" value="<?= $e($school['id']) ?>"<?= in_array((string) $school['id'], $checkedSchools, true) ? ' checked' : '' ?>>
                                <span><?= $e($school['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <small data-scope-empty hidden>Seçilebilecek etkin okul yok.</small>
                    </fieldset>
                    <small data-scope-needs-school hidden>Alan veya sınıf seçmek için önce bir okul seçin.</small>
                    <?php foreach (['department' => 'Alan seçin', 'class' => 'Sınıf seçin'] as $kind => $label): ?>
                        <fieldset class="automation-scope__list" data-scope-list="<?= $e($kind) ?>">
                            <legend><?= $e($label) ?></legend>
                            <?php foreach ($scopeOptions[$kind] as $group): ?>
                                <label class="automation-scope__choice" data-scope-school="<?= $e($group['school_id']) ?>">
                                    <input type="checkbox" name="<?= $e($kind) ?>_ids[]" value="<?= $e($group['id']) ?>"<?= $scopeType === $kind && (string) $group['school_id'] === $selectedSchool && in_array((string) $group['id'], $selectedGroups, true) ? ' checked' : '' ?>>
                                    <span><?= $e($group['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                            <small data-scope-empty hidden>Bu okulda seçilebilecek aktif grup yok.</small>
                        </fieldset>
                    <?php endforeach; ?>
                    <small>Seçilen okul, alan veya sınıfa sonradan katılan öğrenciler de kurala dahil olur.</small>
                </div>
            </div>
        </fieldset>
        <fieldset class="automation-step">
            <legend><span>2</span> Kime gönderilsin?</legend>
            <p class="automation-step__hint">Otomatik roller, alıcıları olayın kaydına göre bulur. Her olayda aynı kişilere göndermek için aşağıdaki listeden seçin.</p>
            <div class="automation-recipients">
                <?php foreach ($recipientRoles as $role => [$label, $hint]): ?>
                    <label class="automation-recipient">
                        <input type="checkbox" name="to_<?= $e($role) ?>" data-recipient-role="<?= $e($role) ?>" value="1"<?= $old('to_' . $role, in_array($role, $roles, true) ? '1' : '', $formKey) === '1' ? ' checked' : '' ?>>
                        <span><strong><?= $e($label) ?></strong><small><?= $e($hint) ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <section class="automation-people" aria-labelledby="automation-people-title" data-people-picker>
                <div class="automation-people__head">
                    <h3 id="automation-people-title">Kayıtlı kişiler</h3>
                    <span class="pill pill--info" data-people-count role="status">0 kişi seçildi</span>
                </div>
                <div class="automation-people__chips" data-people-chips aria-label="Seçilen kişiler"></div>
                <input type="hidden" name="recipient_user_ids" value="<?= $e(json_encode($checkedPeople, JSON_THROW_ON_ERROR)) ?>">
                <div class="automation-people__filters">
                    <label class="field automation-people__search">
                        <span class="field__label">Kişi ara</span>
                        <input class="input" type="search" data-people-search placeholder="Ad soyad, alan veya e-posta">
                    </label>
                    <label class="field">
                        <span class="field__label" id="automation-people-role-label">Rol</span>
                        <select class="input" data-people-role aria-labelledby="automation-people-role-label">
                            <option value="">Tümü</option>
                            <option value="admin">Yöneticiler</option>
                            <option value="teacher">Öğretmenler</option>
                            <option value="workplace">İşletme</option>
                        </select>
                    </label>
                    <label class="field">
                        <span class="field__label" id="automation-people-school-label">Kişilerin okulu</span>
                        <select class="input" data-people-school aria-labelledby="automation-people-school-label">
                            <option value="">Kuralın okul kapsamı</option>
                            <?php foreach ($schoolOptions as $school): ?>
                                <option value="<?= $e($school['id']) ?>"><?= $e($school['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="automation-people__tools">
                    <button class="btn btn--outline btn--sm" type="button" data-people-select>Görünenleri seç</button>
                    <button class="btn btn--link btn--sm" type="button" data-people-clear>Seçimi temizle</button>
                    <small data-people-results role="status"></small>
                </div>
                <div class="automation-people__list" role="group" aria-label="Kayıtlı alıcı listesi">
                    <?php foreach ($recipientPeople as $person): ?>
                        <?php
                        $hasEmail = \STS\Infrastructure\GmailSmtp::acceptsRecipient(trim((string) $person['email']));
                        $departments = str_replace(',', ', ', (string) $person['departments']);
                        $personRole = $personRoles[$person['role']];
                        ?>
                        <label class="automation-person" data-person-role="<?= $e($person['role']) ?>" data-person-schools="<?= $e($person['school_ids'] ?? '') ?>">
                            <input type="checkbox" value="<?= $e($person['id']) ?>"<?= in_array((string) $person['id'], $checkedPeople, true) ? ' checked' : '' ?><?= $hasEmail ? '' : ' disabled' ?>>
                            <span>
                                <strong data-person-name><?= $e($person['name']) ?></strong>
                                <small><span data-person-role-label><?= $e($personRole) ?></span><?= $departments === '' ? '' : ' · ' . $e($departments) ?></small>
                                <small><?= $hasEmail ? $e($person['email']) : 'E-posta yok' ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <p class="muted-text" data-people-empty hidden>Bu filtrelere uyan kişi bulunamadı.</p>
                </div>
                <p class="muted-text" data-people-invalid hidden>Kapsam dışında kalan veya e-postası bulunmayan seçimleri çıkarın.</p>
            </section>
        </fieldset>
        <fieldset class="automation-step">
            <legend><span>3</span> E-postada ne yazsın?</legend>
            <div class="form-stack">
                <label class="field"><span class="field__label">Konu (isteğe bağlı)</span>
                    <input class="input" name="subject" maxlength="110" placeholder="Boşsa olayın adı kullanılır" value="<?= $e($value('subject')) ?>">
                </label>
                <label class="field"><span class="field__label">Ek mesaj (isteğe bağlı)</span>
                    <textarea class="input" name="message" rows="3" maxlength="1000" placeholder="Örn. Lütfen yoklama kaydını kontrol edin."><?= $e($value('message')) ?></textarea>
                </label>
            </div>
        </fieldset>
        <div class="automation-save">
            <small>Taslak kaydedildiğinde e-posta gönderilmez. Gönderim kuralı etkinleştirildikten sonraki olaylar için başlar.</small>
            <button class="btn btn--primary" type="submit">Taslak kaydet</button>
        </div>
    </form>

    <aside class="panel automation-preview" aria-label="E-posta önizlemesi">
        <h2 class="panel__title">E-posta önizlemesi</h2>
        <p>Seçimlerinizle oluşacak örnek e-posta.</p>
        <dl>
            <div><dt>Kural kapsamı</dt><dd data-preview-scope>Tüm okullar</dd></div>
            <div><dt>Otomatik roller</dt><dd data-preview-recipient>Seçili rol yok</dd></div>
            <div><dt>Kayıtlı kişiler</dt><dd data-preview-people>Seçili kişi yok</dd></div>
            <div><dt>Konu</dt><dd data-preview-subject>Staj Takip Sistemi</dd></div>
        </dl>
        <div class="automation-preview__letter">
            <p>Merhaba,</p>
            <p><strong>Olay</strong> <span data-preview-event>Bir olay seçin</span><br><strong>Okul</strong> <span data-preview-school>Olayın gerçekleştiği okul</span><br><strong>Zaman</strong> Olayın tarihi ve saati</p>
            <p data-preview-message hidden></p>
        </div>
        <small>Parola, öğrenci adı ve not bilgisi otomatik olarak eklenmez. Konuya ve ek mesaja kişisel bilgi yazmayın.</small>
    </aside>
</section>

<section class="panel automation-recent">
    <div class="panel__head">
        <h2 class="panel__title">Son gönderimler</h2>
        <a class="table-link" href="/admin/automations/logs">Tüm gönderimleri gör <span aria-hidden="true">→</span></a>
    </div>
    <?php if (!$deliveries): ?>
        <p class="muted-text">Henüz otomasyon gönderimi yok.</p>
    <?php else: ?>
        <ul class="automation-recent__list">
            <?php foreach ($deliveries as $delivery): ?>
                <?php [$statusLabel, $tone] = $states[$delivery['state']]; ?>
                <li>
                    <div><strong><?= $e($delivery['rule_name']) ?></strong><small><?= $e($delivery['subject']) ?></small></div>
                    <time datetime="<?= $e(gmdate(DATE_ATOM, (int) ($delivery['attempted_at'] ?? $delivery['created_at']))) ?>"><?= $e($dateTime($delivery['attempted_at'] ?? $delivery['created_at'])) ?></time>
                    <span class="pill pill--<?= $e($tone) ?>"><?= $e($statusLabel) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
