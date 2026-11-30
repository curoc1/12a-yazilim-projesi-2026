const editor = document.querySelector('[data-automation-editor]');

if (editor) {
    const fields = editor.elements;
    const event = fields.namedItem('event');
    const school = fields.namedItem('school_id');
    const scope = fields.namedItem('scope_type');
    const scopePanel = editor.querySelector('[data-automation-scope]');
    const scopeLists = [...scopePanel.querySelectorAll('[data-scope-list]')];
    const recipients = [...editor.querySelectorAll('[data-recipient-role]')];
    const setPreview = (key, text) => {
        const target = document.querySelector('[data-preview-' + key + ']');
        target.textContent = text;
        if (key === 'message') target.hidden = !text;
    };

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
        const addresses = fields.namedItem('addresses').value.trim();
        if (addresses) selected.push(addresses);
        setPreview('recipient', selected.join(' · ') || 'Alıcı seçin');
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

    editor.addEventListener('input', refreshPreview);
    refreshPreview();
}
