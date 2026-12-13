<label class="cover-field" tabindex="0" data-dropzone>
    <img src="<?= $e($photoPreview) ?>" data-default-cover="<?= $e($photoPreview) ?>" alt="Cover photo preview">
    <span class="cover-controls">
        <span class="cover-title-row">
            <strong>Cover photo</strong>
            <span class="cover-badge">Drop · Paste · Browse</span>
        </span>
        <span class="cover-help">Drag &amp; drop, press <kbd>Ctrl+V</kbd> to paste, or click to choose a JPEG/PNG (up to 2 MB).</span>
        <span class="cover-file-row">
            <input type="file" name="cover_photo" accept="image/jpeg,image/png" data-cover-input>
            <button type="button" class="cover-clear-btn" data-cover-clear hidden>Reset</button>
        </span>
    </span>
</label>
