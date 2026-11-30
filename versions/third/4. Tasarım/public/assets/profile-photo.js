const uploadForm = document.querySelector('[data-profile-photo-upload]');

async function prepareProfilePhoto(file, uploadLimit) {
    const image = await createImageBitmap(file);
    try {
        const longestEdge = Math.max(image.width, image.height);
        if (longestEdge <= 4096 && file.size <= uploadLimit) return null;

        const scale = Math.min(1, 768 / longestEdge);
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.width * scale));
        canvas.height = Math.max(1, Math.round(image.height * scale));
        const context = canvas.getContext('2d', {alpha: false});
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        const resized = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));
        if (!resized || resized.size > uploadLimit) throw new Error();
        return resized;
    } finally {
        image.close();
    }
}

if (uploadForm && typeof createImageBitmap === 'function' && typeof FormDataEvent !== 'undefined') {
    const input = uploadForm.elements.namedItem('photo');
    const submit = uploadForm.querySelector('button[type="submit"]');
    const status = uploadForm.querySelector('[role="status"]');
    const uploadLimit = Number(uploadForm.elements.namedItem('MAX_FILE_SIZE').value);
    const photoTypes = ['image/jpeg', 'image/png', 'image/webp'];
    let prepared = null;
    let resubmitting = false;

    uploadForm.addEventListener('formdata', event => {
        if (prepared) event.formData.set('photo', prepared, 'profil.jpg');
    });

    uploadForm.addEventListener('submit', async event => {
        if (resubmitting) return;
        const file = input.files[0];
        if (!file) return;
        event.preventDefault();
        if (submit.disabled) return;
        if (file.type && !photoTypes.includes(file.type)) {
            status.textContent = 'JPG, PNG veya WebP biçiminde bir fotoğraf seçin.';
            return;
        }

        submit.disabled = true;
        input.disabled = true;
        status.textContent = 'Fotoğraf hazırlanıyor…';
        try {
            prepared = await prepareProfilePhoto(file, uploadLimit);
        } catch {
            if (file.size > uploadLimit) {
                status.textContent = 'Bu fotoğraf tarayıcıda hazırlanamadı. Başka bir fotoğraf seçin.';
                return;
            }
        } finally {
            submit.disabled = false;
            input.disabled = false;
        }

        resubmitting = true;
        try {
            status.textContent = 'Fotoğraf yükleniyor…';
            uploadForm.requestSubmit(submit);
        } finally {
            resubmitting = false;
            prepared = null;
        }
    });

    input.addEventListener('change', () => {
        status.textContent = '';
    });
}
