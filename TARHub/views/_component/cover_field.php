<label class="cover-field">
    <img src="<?= $e($photoPreview) ?>" data-default-cover="<?= $e($photoPreview) ?>" alt="Cover photo preview">
    <span class="cover-controls">
        <span><strong>Cover photo</strong> <small>Optional</small></span>
        <span class="cover-help">JPEG or PNG, up to 2 MB and 12 megapixels. Skip to use the existing or default cover.</span>
        <input type="file" name="cover_photo" accept="image/jpeg,image/png" data-cover-input>
    </span>
</label>
