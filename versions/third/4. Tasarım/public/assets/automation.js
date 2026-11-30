const editor = document.querySelector('[data-automation-editor]');

if (editor) {
    const fields = editor.elements;
    const event = fields.namedItem('event');
    const school = fields.namedItem('school_id');
    const scope = fields.namedItem('scope_type');
    const scopePanel = editor.querySelector('[data-automation-scope]');
    const scopeLists = [...scopePanel.querySelectorAll('[data-scope-list]')];
    const recipients = [...editor.querySelectorAll('[data-recipient-role]')];
    const picker = editor.querySelector('[data-people-picker]');
    const search = picker.querySelector('[data-people-search]');
    const roleFilter = picker.querySelector('[data-people-role]');
    const schoolFilter = picker.querySelector('[data-people-school]');
    const chips = picker.querySelector('[data-people-chips]');
    const selectVisible = picker.querySelector('[data-people-select]');
    const clearSelection = picker.querySelector('[data-people-clear]');
    const normalize = text => text.toLocaleLowerCase('tr').normalize('NFD')
        .replace(/\p{M}/gu, '').replace(/ı/g, 'i');
    const people = [...picker.querySelectorAll('[data-person-role]')].map(row => ({
        row,
        checkbox: row.querySelector('input'),
        name: row.querySelector('[data-person-name]').textContent,
        role: row.dataset.personRole,
        roleLabel: row.querySelector('[data-person-role-label]').textContent,
        schools: row.dataset.personSchools.split(','),
        searchable: normalize(row.textContent).replace(/\s+/g, ' '),
    }));

    const setPreview = (key, text) => {
        const target = document.querySelector('[data-preview-' + key + ']');
        target.textContent = text;
        if (key === 'message') target.hidden = !text;
    };

    function refreshPeople(scopeSchools) {
        for (const option of schoolFilter.options) {
            option.disabled = Boolean(option.value && scopeSchools && !scopeSchools.has(option.value));
            option.hidden = option.disabled;
        }
        if (schoolFilter.selectedOptions[0]?.disabled) schoolFilter.value = '';

        const terms = normalize(search.value.trim()).split(/\s+/).filter(Boolean);
        const chosen = [];
        let visible = 0;
        let selectable = false;
        let invalid = false;
        for (const person of people) {
            const global = person.role === 'admin';
            const inScope = !scopeSchools || global || person.schools.some(id => scopeSchools.has(id));
            const matches = inScope && (!schoolFilter.value || global || person.schools.includes(schoolFilter.value))
                && (!roleFilter.value || roleFilter.value === person.role)
                && terms.every(term => person.searchable.includes(term));
            person.row.hidden = !matches;
            if (matches) {
                visible++;
                selectable ||= !person.checkbox.disabled && !person.checkbox.checked;
            }
            if (person.checkbox.checked) {
                chosen.push(person);
                invalid ||= !inScope || person.checkbox.disabled;
            }
        }

        const ids = JSON.stringify(chosen.map(person => person.checkbox.value));
        const values = fields.namedItem('recipient_user_ids');
        if (ids !== values.value || chips.childElementCount !== chosen.length) {
            values.value = ids;
            const fragment = document.createDocumentFragment();
            for (const person of chosen) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'automation-people__chip';
                button.textContent = person.name + ' · ' + person.roleLabel + ' ×';
                button.setAttribute('aria-label', person.name + ' · ' + person.roleLabel + ' seçimden çıkar');
                button.addEventListener('click', () => {
                    const index = [...chips.children].indexOf(button);
                    person.checkbox.checked = false;
                    refreshPreview();
                    (chips.children[index] ?? chips.lastElementChild ?? search).focus();
                });
                fragment.append(button);
            }
            chips.replaceChildren(fragment);
        }
        const count = chosen.length;
        picker.querySelector('[data-people-count]').textContent = count + ' kişi seçildi';
        picker.querySelector('[data-people-results]').textContent = visible + ' kişi görünüyor';
        picker.querySelector('[data-people-empty]').hidden = visible > 0;
        picker.querySelector('[data-people-invalid]').hidden = !invalid;
        selectVisible.disabled = !selectable;
        clearSelection.disabled = count === 0;
        const names = chosen.slice(0, 3).map(person => person.name);
        setPreview('people', count ? count + ' kayıtlı kişi — ' + names.join(', ')
            + (count > 3 ? ' ve ' + (count - 3) + ' kişi daha' : '') : 'Seçili kişi yok');
    }

    function refreshPreview() {
        const option = event.selectedOptions[0];
        const label = option.value ? option.textContent.trim() : '';
        const allowed = option.dataset.roles?.split(' ') ?? [];
        const multiple = scope.value === 'schools';
        const hasSchool = Boolean(school.value);
        school.closest('[data-single-school]').hidden = multiple;
        school.disabled = multiple;
        const needsSchool = scope.value === 'department' || scope.value === 'class';
        scopePanel.querySelector('[data-scope-needs-school]').hidden = !needsSchool || hasSchool;
        scope.setCustomValidity(needsSchool && !hasSchool
            ? 'Önce bir okul seçin.'
            : scope.value === 'class' && event.value === 'teacher_created'
                ? 'Öğretmen kaydı için okulun tamamını veya alanları seçin.' : '');
        const groups = [];
        for (const list of scopeLists) {
            const active = (multiple || hasSchool) && scope.value === list.dataset.scopeList;
            list.hidden = !active;
            let hasChoices = false;
            for (const choice of list.querySelectorAll('[data-scope-school]')) {
                const visible = active && (multiple || choice.dataset.scopeSchool === school.value);
                choice.hidden = !visible;
                const input = choice.querySelector('input');
                input.disabled = !visible;
                if (visible) {
                    hasChoices = true;
                    if (input.checked) groups.push(choice.querySelector('span').textContent.trim());
                }
            }
            list.querySelector('[data-scope-empty]').hidden = hasChoices;
        }
        for (const recipient of recipients) {
            recipient.disabled = !allowed.includes(recipient.dataset.recipientRole);
            recipient.closest('label').classList.toggle('is-unavailable', recipient.disabled);
        }
        const selected = recipients.filter(input => !input.disabled && input.checked)
            .map(input => input.closest('label').querySelector('strong').textContent.trim());
        const scopeSchools = multiple
            ? new Set([...scopePanel.querySelectorAll('[data-scope-list="schools"] input:checked')].map(input => input.value))
            : (hasSchool ? new Set([school.value]) : null);
        refreshPeople(scopeSchools);
        setPreview('recipient', selected.join(' · ') || 'Seçili rol yok');
        setPreview('event', label || 'Bir olay seçin');
        setPreview('school', !multiple && hasSchool ? school.selectedOptions[0].textContent.trim() : 'Olayın gerçekleştiği okul');
        const groupLabel = {class: 'sınıf', department: 'alan', schools: 'okul'}[scope.value];
        const scopeText = scope.value === 'school'
            ? school.selectedOptions[0].textContent.trim()
            : (groups.length > 2 ? groups.length + ' ' + groupLabel + ' seçildi' : groups.join(' · ') || 'Seçili ' + groupLabel + ' yok');
        setPreview('scope', multiple || needsSchool || hasSchool ? scopeText : 'Tüm okullar');
        setPreview('subject', fields.namedItem('subject').value.trim() || 'Staj Takip Sistemi' + (label ? ' · ' + label : ''));
        setPreview('message', fields.namedItem('message').value.trim());
    }

    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
    selectVisible.addEventListener('click', () => {
        for (const person of people) {
            if (!person.row.hidden && !person.checkbox.disabled) person.checkbox.checked = true;
        }
        refreshPreview();
        clearSelection.focus();
    });
    clearSelection.addEventListener('click', () => {
        for (const person of people) person.checkbox.checked = false;
        refreshPreview();
        search.focus();
    });
    editor.addEventListener('input', refreshPreview);
    refreshPreview();
}
