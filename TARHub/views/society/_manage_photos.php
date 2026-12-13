<?php
/**
 * Manage Society — Multi-Photo Album Upload (Accumulative Drop / Paste / Browse) & Lightbox Gallery.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Discovery\SocietyPhoto> $albumPhotos
 */
$sid = (int) $society->getId();
?>
<div class="ms-album-stack">
    <form action="/manage/<?= $sid ?>/photos" method="POST" enctype="multipart/form-data" data-no-ajax class="card ms-form-card" data-multi-photo-upload>
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <div class="ms-card-head">
            <div>
                <h2>Upload to Photo Album</h2>
                <p class="muted">Select multiple photos, drag &amp; drop, or press <kbd>Ctrl+V</kbd> repeatedly to queue up to 12 photos at once.</p>
            </div>
            <a href="/societies/<?= $sid ?>?tab=photos" class="btn btn-outline btn-sm btn-pill">View Public Gallery ↗</a>
        </div>

        <label class="ms-multi-drop" tabindex="0" data-multi-dropzone>
            <input type="file" name="album_photos[]" accept="image/jpeg,image/png" multiple data-multi-input hidden>
            <span class="ms-multi-drop-ico" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            </span>
            <strong>Drop photos here, paste with <kbd>Ctrl+V</kbd>, or click to browse</strong>
            <span class="muted" style="font-size:0.78rem;">JPEG or PNG · up to 2 MB per photo · keep pasting to add more images</span>
        </label>

        <div class="ms-queue-wrap" data-multi-queue-wrap hidden>
            <div class="ms-queue-head">
                <span class="ms-queue-count" data-multi-count>0 photos queued</span>
                <button type="button" class="ms-photo-del" data-multi-clear-all>Clear queue</button>
            </div>
            <div class="ms-queue-grid" data-multi-preview></div>
        </div>

        <div class="grid-2">
            <div class="ms-field">
                <label for="ms-album-title">Album / Collection Name</label>
                <input id="ms-album-title" name="album_title" type="text" class="form-control" maxlength="120" placeholder="e.g. Semester Welcome Night 2026">
            </div>
            <div class="ms-field">
                <label for="ms-album-caption">Caption (Optional · applied to batch)</label>
                <input id="ms-album-caption" name="caption" type="text" class="form-control" maxlength="240" placeholder="Short description of these moments...">
            </div>
        </div>

        <div class="ms-form-foot">
            <span class="muted" style="font-size:0.78rem;">Magic-byte verified · Up to 12 photos per upload</span>
            <button type="submit" class="btn btn-primary btn-sm btn-pill" data-multi-submit>+ Add Photos to Album</button>
        </div>
    </form>

    <div class="card ms-form-card">
        <div class="ms-card-head">
            <div>
                <h2>Uploaded Album Photos <span class="ms-tab-badge" style="margin-left:6px;"><?= count($albumPhotos) ?></span></h2>
                <p class="muted">Click any photo to preview full size, or remove photos from your society gallery.</p>
            </div>
        </div>

        <?php if ($albumPhotos === []): ?>
            <div class="ms-photo-empty">
                <p class="muted">No album photos uploaded yet. Drop or paste your first society highlights above!</p>
            </div>
        <?php else: ?>
            <div class="ms-photo-grid">
                <?php foreach ($albumPhotos as $ph):
                    $capTitle = $ph->getCaption() !== '' ? $ph->getCaption() : $ph->getAlbumTitle();
                    $lbCaption = $capTitle . ' · ' . $ph->getAlbumTitle() . ' (' . $ph->getCreatedAt()->format('d M Y') . ')';
                ?>
                    <article class="ms-photo-card">
                        <button type="button" class="ms-photo-media ms-photo-media-btn" data-ms-lb-open data-lb-src="<?= $e($ph->getImageUrl()) ?>" data-lb-caption="<?= $e($lbCaption) ?>" aria-label="Preview <?= $e($capTitle) ?>">
                            <img src="<?= $e($ph->getImageUrl()) ?>" alt="<?= $e($capTitle) ?>" loading="lazy">
                            <span class="ms-photo-album-pill"><?= $e($ph->getAlbumTitle()) ?></span>
                        </button>
                        <div class="ms-photo-body">
                            <strong><?= $e($capTitle) ?></strong>
                            <div class="ms-photo-foot">
                                <span class="mono muted"><?= $e($ph->getCreatedAt()->format('d M Y')) ?></span>
                                <form action="/manage/<?= $sid ?>/photos/<?= (int) $ph->getId() ?>/delete" method="POST" data-no-ajax data-confirm="Remove this photo from the society album?">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button type="submit" class="ms-photo-del">Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="soc-lightbox" data-ms-lightbox hidden>
    <div class="soc-lightbox-backdrop" data-ms-lb-close></div>
    <figure class="soc-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Album photo preview">
        <button type="button" class="soc-lightbox-close" data-ms-lb-close aria-label="Close preview">&times;</button>
        <img src="" alt="" data-ms-lb-img>
        <figcaption data-ms-lb-caption></figcaption>
    </figure>
</div>
