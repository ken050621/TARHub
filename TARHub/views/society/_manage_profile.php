<?php
/**
 * Manage Society — Live Society Profile & Branding Editor + Live Discover Preview.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var list<string> $categories
 */
$sid = (int) $society->getId();
$photoPreview = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
$currentLoc = trim($society->getLocation() ?: \App\Entity\Auth\Society::DEFAULT_LOCATION);
$campuses = [
    'TARUMT, Setapak, Kuala Lumpur' => 'TARUMT Setapak (KL)',
    'TARUMT Penang Branch'          => 'Penang Branch',
    'TARUMT Perak Branch'           => 'Perak Branch',
    'TARUMT Johor Branch'           => 'Johor Branch',
    'Online / Hybrid'               => 'Online / Hybrid',
];
?>
<div class="ms-profile-grid" data-ms-profile-editor>
    <form action="/manage/<?= $sid ?>/profile" method="POST" enctype="multipart/form-data" class="card ms-form-card">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">

        <div class="ms-card-head">
            <div>
                <h2>Society Profile &amp; Branding</h2>
                <p class="muted">Changes go live immediately on your public society page and Discover directory.</p>
            </div>
            <a href="/societies/<?= $sid ?>" class="btn btn-outline btn-sm btn-pill">View Live Page ↗</a>
        </div>

        <div class="ms-field">
            <label for="ms-name">Society Name</label>
            <input id="ms-name" name="name" type="text" class="form-control" required minlength="3" maxlength="120" value="<?= $e($society->getName()) ?>" data-ms-name>
        </div>

        <div class="ms-field">
            <label for="ms-category">Category</label>
            <input id="ms-category" name="category" type="text" class="form-control" required minlength="2" maxlength="80" value="<?= $e($society->getCategory()) ?>" data-ms-cat>
            <div class="ms-chip-row">
                <?php foreach ($categories as $catName): ?>
                    <button type="button" class="ms-chip <?= strcasecmp($society->getCategory(), $catName) === 0 ? 'is-on' : '' ?>" data-ms-cat-pick="<?= $e($catName) ?>"><?= $e($catName) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ms-field">
            <label for="ms-location">Base Campus / Location</label>
            <input id="ms-location" name="location" type="text" class="form-control" required maxlength="180" value="<?= $e($currentLoc) ?>" data-ms-loc>
            <div class="ms-chip-row">
                <?php foreach ($campuses as $locVal => $locLbl): ?>
                    <button type="button" class="ms-chip <?= strcasecmp($currentLoc, $locVal) === 0 ? 'is-on' : '' ?>" data-ms-loc-pick="<?= $e($locVal) ?>"><?= $e($locLbl) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ms-field">
            <div class="ms-field-top">
                <label for="ms-desc">About / Description</label>
                <span class="mono muted" style="font-size:0.74rem;" data-ms-chars><?= mb_strlen($society->getDescription()) ?> chars</span>
            </div>
            <textarea id="ms-desc" name="description" class="form-control" rows="5" required minlength="15" data-ms-desc><?= $e($society->getDescription()) ?></textarea>
        </div>

        <div class="ms-field">
            <label>Society Cover Photo</label>
            <?php require dirname(__DIR__) . '/_component/cover_field.php'; ?>
        </div>

        <div class="ms-form-foot">
            <span class="muted" style="font-size:0.78rem;">Slug: <code class="mono">/societies/<?= $sid ?></code></span>
            <button type="submit" class="btn btn-primary btn-sm btn-pill">Save Society Details</button>
        </div>
    </form>

    <aside class="ms-preview-col" aria-label="Live public card preview">
        <div class="ms-preview-card">
            <div class="ms-preview-bar">Live Discover Preview</div>
            <div class="ms-preview-cover">
                <img src="<?= $e($photoPreview) ?>" alt="Society cover preview" data-ms-prev-cover>
                <span class="ms-preview-cat" data-ms-prev-cat><?= $e($society->getCategory()) ?></span>
            </div>
            <div class="ms-preview-body">
                <div class="ms-preview-loc">
                    <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
                    <span data-ms-prev-loc><?= $e($currentLoc) ?></span>
                </div>
                <h3 class="ms-preview-name" data-ms-prev-name><?= $e($society->getName()) ?></h3>
                <p class="ms-preview-desc" data-ms-prev-desc><?= $e($society->getDescription()) ?></p>
            </div>
        </div>
    </aside>
</div>

<script>
(() => {
    const root = document.querySelector('[data-ms-profile-editor]');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    const nameIn = root.querySelector('[data-ms-name]');
    const catIn = root.querySelector('[data-ms-cat]');
    const locIn = root.querySelector('[data-ms-loc]');
    const descIn = root.querySelector('[data-ms-desc]');
    const coverIn = root.querySelector('[data-cover-input]');
    const charsEl = root.querySelector('[data-ms-chars]');
    const pName = root.querySelector('[data-ms-prev-name]');
    const pCat = root.querySelector('[data-ms-prev-cat]');
    const pLoc = root.querySelector('[data-ms-prev-loc]');
    const pDesc = root.querySelector('[data-ms-prev-desc]');
    const pCover = root.querySelector('[data-ms-prev-cover]');

    const sync = () => {
        if (pName) pName.textContent = nameIn?.value.trim() || 'Society Name';
        if (pCat) pCat.textContent = catIn?.value.trim() || 'Category';
        if (pLoc) pLoc.textContent = locIn?.value.trim() || 'TARUMT Campus';
        if (pDesc) pDesc.textContent = descIn?.value.trim() || '';
        if (charsEl) charsEl.textContent = `${(descIn?.value || '').length} chars`;
        const cLow = (catIn?.value.trim() || '').toLowerCase();
        root.querySelectorAll('[data-ms-cat-pick]').forEach((b) => b.classList.toggle('is-on', (b.dataset.msCatPick || '').toLowerCase() === cLow));
        const lLow = (locIn?.value.trim() || '').toLowerCase();
        root.querySelectorAll('[data-ms-loc-pick]').forEach((b) => b.classList.toggle('is-on', (b.dataset.msLocPick || '').toLowerCase() === lLow));
    };
    const syncCover = () => {
        const img = root.querySelector('.cover-field img');
        if (pCover && img?.src) pCover.src = img.src;
    };

    root.querySelectorAll('[data-ms-cat-pick]').forEach((b) => b.addEventListener('click', () => { if (catIn) catIn.value = b.dataset.msCatPick || ''; sync(); }));
    root.querySelectorAll('[data-ms-loc-pick]').forEach((b) => b.addEventListener('click', () => { if (locIn) locIn.value = b.dataset.msLocPick || ''; sync(); }));
    [nameIn, catIn, locIn, descIn].forEach((el) => el?.addEventListener('input', sync));
    coverIn?.addEventListener('change', () => setTimeout(syncCover, 40));
    root.querySelector('[data-cover-clear]')?.addEventListener('click', () => setTimeout(syncCover, 40));
})();
</script>
