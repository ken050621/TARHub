<?php
/**
 * Reusable Smart Receipt Dropzone (Click, Drag & Drop, Ctrl+V Paste + Auto-Extract OCR/PDF).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var bool|null $receiptRequired
 */
$req = ($receiptRequired ?? true) ? 'required' : '';
?>
<div class="form-row" data-receipt-scanner data-parse-url="/claims/parse-receipt" data-csrf="<?= $e($csrf()) ?>">
    <label>Supporting Tax Receipt / Invoice <span class="cover-badge" style="margin-left:6px;">Auto-Extract · Ctrl+V</span></label>
    <label class="rc-dropzone" tabindex="0" data-rc-dropzone>
        <input name="receipt" type="file" accept="application/pdf,image/jpeg,image/png" data-rc-input <?= $req ?> hidden>
        <div class="rc-preview-box" data-rc-preview hidden>
            <img src="" alt="Receipt preview" data-rc-img hidden>
            <span class="rc-pdf-badge" data-rc-pdf hidden>PDF</span>
        </div>
        <div class="rc-drop-text">
            <strong data-rc-filename>Drop receipt here, paste with <kbd>Ctrl+V</kbd>, or click to browse</strong>
            <span class="muted" style="font-size:0.76rem;" data-rc-hint>JPG, PNG, or PDF ≤ 5 MB · Automatically reads amount, vendor &amp; category</span>
        </div>
        <button type="button" class="cover-clear-btn" data-rc-clear hidden>Change</button>
    </label>
    <div class="rc-status" data-rc-status hidden role="status" aria-live="polite"></div>
</div>
