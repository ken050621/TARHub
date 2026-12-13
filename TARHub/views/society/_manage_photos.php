<?php
/**
 * Manage Society — Photo Album Upload (Drop / Paste / Browse) & Gallery Manager.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Discovery\SocietyPhoto> $albumPhotos
 */
$sid = (int) $society->getId();
$photoPreview = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
?>
<div class="ms-album-stack">
    <form action="/manage/<?= $sid ?>/photos" method="POST" enctype="multipart/form-data" data-no-ajax class="card ms-form-card">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <div class="ms-card-head">
            <div>
                <h2>Upload to Photo Album</h2>
                <p class="muted">Uploaded photos appear on your public society page's Photos tab and About overview.</p>
            </div>
            <a href="/societies/<?= $sid ?>?tab=photos" class="btn btn-outline btn-sm btn-pill">View Public Gallery ↗</a>
        </div>

        <label class="cover-field" tabindex="0" data-dropzone style="margin:0;">
            <img src="<?= $e($photoPreview) ?>" data-default-cover="<?= $e($photoPreview) ?>" alt="Album photo preview">
            <span class="cover-controls">
                <span class="cover-title-row">
                    <strong>Album Photo</strong>
                    <span class="cover-badge">Drop · Paste · Browse</span>
                </span>
                <span class="cover-help">Drag &amp; drop, press <kbd>Ctrl+V</kbd> to paste a screenshot, or click to select a JPEG/PNG (up to 2 MB).</span>
                <span class="cover-file-row">
                    <input type="file" name="cover_photo" accept="image/jpeg,image/png" data-cover-input required>
                    <button type="button" class="cover-clear-btn" data-cover-clear hidden>Reset</button>
                </span>
            </span>
        </label>

        <div class="grid-2">
            <div class="ms-field">
                <label for="ms-album-title">Album / Collection Name</label>
                <input id="ms-album-title" name="album_title" type="text" class="form-control" maxlength="120" placeholder="e.g. Semester Welcome Night 2026">
            </div>
            <div class="ms-field">
                <label for="ms-album-caption">Caption (Optional)</label>
                <input id="ms-album-caption" name="caption" type="text" class="form-control" maxlength="240" placeholder="Short description of this moment...">
            </div>
        </div>

        <div class="ms-form-foot">
            <span class="muted" style="font-size:0.78rem;">Magic-byte verified · JPEG or PNG ≤ 2 MB</span>
            <button type="submit" class="btn btn-primary btn-sm btn-pill">+ Add Photo to Album</button>
        </div>
    </form>

    <div class="card ms-form-card">
        <div class="ms-card-head">
            <div>
                <h2>Uploaded Album Photos <span class="ms-tab-badge" style="margin-left:6px;"><?= count($albumPhotos) ?></span></h2>
                <p class="muted">Manage your society's gallery photos below.</p>
            </div>
        </div>

        <?php if ($albumPhotos === []): ?>
            <div class="ms-photo-empty">
                <p class="muted">No album photos uploaded yet. Drop or paste your first society highlight above!</p>
            </div>
        <?php else: ?>
            <div class="ms-photo-grid">
                <?php foreach ($albumPhotos as $ph): ?>
                    <article class="ms-photo-card">
                        <a href="<?= $e($ph->getImageUrl()) ?>" target="_blank" rel="noopener" data-no-ajax class="ms-photo-media">
                            <img src="<?= $e($ph->getImageUrl()) ?>" alt="<?= $e($ph->getCaption() ?: $ph->getAlbumTitle()) ?>" loading="lazy">
                            <span class="ms-photo-album-pill"><?= $e($ph->getAlbumTitle()) ?></span>
                        </a>
                        <div class="ms-photo-body">
                            <strong><?= $e($ph->getCaption() !== '' ? $ph->getCaption() : $ph->getAlbumTitle()) ?></strong>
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
