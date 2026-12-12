document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches('[data-cover-input]')) return;
    const file = input.files[0];
    const preview = input.closest('.cover-field').querySelector('img');
    const invalid = file && (file.size > 2097152 || !['image/jpeg', 'image/png'].includes(file.type));
    input.setCustomValidity(invalid ? 'Choose a JPEG or PNG up to 2 MB.' : '');
    if (invalid) input.reportValidity();
    if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
    preview.src = file && !invalid ? URL.createObjectURL(file) : preview.dataset.defaultCover;
});
