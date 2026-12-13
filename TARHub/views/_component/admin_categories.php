<?php
/**
 * Admin Console Section 4: Global Event Categories & Custom Icons.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<\App\Entity\Discovery\Category> $categories
 */
require_once __DIR__ . '/illustrations.php';
?>
<section class="card admin-section" id="admin-categories" data-admin-section="categories">
    <div class="admin-section-heading">
        <div>
            <h2>Global Event Categories</h2>
            <p class="muted"><?= count($categories) ?> categories · Click any icon to upload a custom PNG, JPG, or WEBP (≤ 2 MB)</p>
        </div>
    </div>
    <form action="/admin/categories" method="POST" enctype="multipart/form-data" class="admin-cat-add-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <label class="admin-cat-field" style="flex:1;min-width:200px;">
            <span>Category Name</span>
            <input name="name" class="input" placeholder="e.g. Robotics & AI" required>
        </label>
        <label class="admin-cat-field" style="min-width:220px;">
            <span>Category Icon (Optional)</span>
            <input name="icon" type="file" accept="image/png,image/jpeg,image/webp" class="input" style="padding:6px 10px;font-size:0.8rem;">
        </label>
        <button class="btn btn-primary btn-sm btn-pill" style="height:40px;align-self:flex-end;">+ Add Category</button>
    </form>
    <div class="admin-cat-grid" aria-label="Existing global categories">
        <?php foreach ($categories as $c): ?>
            <div class="admin-cat-card">
                <form action="/admin/categories/<?= (int) $c->getId() ?>/icon" method="POST" enctype="multipart/form-data" style="display:contents;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <label class="admin-cat-icon-trigger" title="Click to upload a new icon for <?= $e($c->getName()) ?>">
                        <img src="<?= $e(tarhub_category_icon($c->getName())) ?>" alt="" width="40" height="40" class="admin-cat-thumb" loading="lazy">
                        <span class="admin-cat-icon-overlay" aria-hidden="true">✎</span>
                        <input type="file" name="icon" accept="image/png,image/jpeg,image/webp" onchange="this.form.requestSubmit()" hidden>
                    </label>
                </form>
                <div style="min-width:0;flex:1;">
                    <strong class="admin-cat-name"><?= $e($c->getName()) ?></strong>
                    <span class="admin-cat-hint">Click or drop icon to change</span>
                </div>
                <form action="/admin/categories/<?= (int) $c->getId() ?>/delete" method="POST" data-confirm="Delete category '<?= $e($c->getName()) ?>'?">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="admin-cat-del" title="Delete <?= $e($c->getName()) ?>" aria-label="Delete <?= $e($c->getName()) ?>">×</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>
