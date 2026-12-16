<?php
/** Author: TARHub Team (Module 1 - Society Creation & Edit Wizard) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<string> $categories */
/** @var ?\App\Entity\Auth\Society $editingSociety */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';

$editing = $editingSociety ?? null;
$isEditing = $editing !== null;
$formAction = $isEditing ? '/societies/' . (int) $editing->getId() . '/edit' : '/societies/create';
$initCat = $isEditing ? $editing->getCategory() : 'Academic & Computing';
$initName = $isEditing ? $editing->getName() : '';
$initDesc = $isEditing ? $editing->getDescription() : '';
$initLocation = $editing?->getLocation() ?? \App\Entity\Auth\Society::DEFAULT_LOCATION;
$photoPreview = $editing?->getCoverUrl() ?? tarhub_society_cover($initCat);
?>
<form action="<?= $e($formAction) ?>" method="POST" enctype="multipart/form-data" class="wizard-stage" data-society-wizard data-editing="<?= $isEditing ? '1' : '0' ?>">
    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">

    <nav class="wizard-linebar" aria-label="Proposal steps" data-wizard-progress>
        <div class="wizard-linebar-track" aria-hidden="true">
            <div class="wizard-linebar-fill" data-wiz-fill style="width:0%;"></div>
        </div>
        <div class="wizard-linebar-nodes">
            <?php foreach ([1 => 'Name', 2 => 'Category', 3 => 'Campus', 4 => 'About', 5 => 'Review'] as $stepIdx => $stepLabel): ?>
                <button type="button" class="wizard-node <?= $stepIdx === 1 ? 'active' : '' ?>" data-seg="<?= $stepIdx ?>">
                    <span class="wizard-node-dot" aria-hidden="true"></span>
                    <span class="wizard-node-label"><?= $e($stepLabel) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </nav>

    <div class="wizard-layout">
        <div class="wizard-form-col">
            <!-- STEP 1: Name Your Society -->
            <section class="wizard-pane" data-wiz-step="1">
                <div class="wizard-kicker">
                    <span>Step 1 of 5 · Identity</span>
                    <?php if ($isEditing): ?><span class="wizard-edit-pill">Editing Draft</span><?php endif; ?>
                </div>
                <h1 class="wizard-title">Name your society</h1>
                <p class="wizard-sub">Pick a clear, memorable name that tells TAR UMT students what your community is about.</p>
                <div class="wizard-input-box">
                    <input type="text" name="name" required maxlength="120" value="<?= $e($initName) ?>" placeholder="e.g. TAR UMT Robotics &amp; AI Society" data-wiz-name>
                </div>
                <div class="auth-field-hint auth-hint-err" data-wiz-name-err></div>
                <div class="wizard-foot-actions">
                    <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Continue →</button>
                    <?php if ($isEditing): ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save Draft</button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- STEP 2: Choose Category -->
            <section class="wizard-pane" data-wiz-step="2" hidden>
                <button type="button" class="wizard-back" data-wiz-prev>← Back to Name</button>
                <div class="wizard-kicker">Step 2 of 5 · Category</div>
                <h1 class="wizard-title">Choose a category</h1>
                <p class="wizard-sub">Click a category below, or type in the box to filter or enter your own custom topic.</p>

                <div class="wizard-input-box">
                    <span class="wizard-input-icon"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                    <input id="categoryInput" type="text" name="category" required minlength="2" maxlength="80" value="<?= $e($initCat) ?>" placeholder="Search or type a custom category..." autocomplete="off" data-wiz-category-input>
                    <button type="button" class="wizard-clear-x" data-wiz-cat-clear title="Clear to browse all" aria-label="Clear category">×</button>
                </div>
                <div class="auth-field-hint auth-hint-err" data-wiz-cat-err></div>

                <div class="wizard-cat-grid" data-wiz-topic-list>
                    <?php foreach ($categories as $tName): ?>
                        <button type="button" class="wizard-cat-chip" data-wiz-topic="<?= $e($tName) ?>">
                            <img src="<?= $e(tarhub_category_icon($tName)) ?>" alt="" width="20" height="20" loading="lazy">
                            <span><?= $e($tName) ?></span>
                            <em data-topic-mark>+</em>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="wizard-foot-actions">
                    <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Continue →</button>
                    <?php if ($isEditing): ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save Draft</button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- STEP 3: Campus / Location -->
            <section class="wizard-pane" data-wiz-step="3" hidden>
                <button type="button" class="wizard-back" data-wiz-prev>← Back to Category</button>
                <div class="wizard-kicker">Step 3 of 5 · Campus</div>
                <h1 class="wizard-title">Where does your society meet?</h1>
                <p class="wizard-sub">Choose your primary TAR UMT campus branch or enter a custom location.</p>

                <div class="wizard-input-box">
                    <span class="wizard-input-icon" style="color:var(--brand-primary);"><?= tarhub_icon('map-pin', 'icon icon-sm') ?></span>
                    <input type="text" name="location" aria-label="Base campus or location" required maxlength="180" value="<?= $e($initLocation) ?>" placeholder="e.g. TARUMT, Setapak, Kuala Lumpur" data-wiz-location>
                </div>
                <div class="auth-field-hint auth-hint-err" data-wiz-location-err></div>

                <div class="wizard-topics">
                    <?php foreach ([
                        'TARUMT, Setapak, Kuala Lumpur' => 'TARUMT Setapak (KL)',
                        'TARUMT Penang Branch'          => 'Penang Branch',
                        'TARUMT Perak Branch'           => 'Perak Branch',
                        'TARUMT Johor Branch'           => 'Johor Branch',
                        'Online / Hybrid'               => 'Online / Hybrid',
                    ] as $locVal => $locLabel): ?>
                        <button type="button" class="topic-pill" data-wiz-loc-pick="<?= $e($locVal) ?>"><?= $e($locLabel) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="wizard-foot-actions">
                    <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Continue →</button>
                    <?php if ($isEditing): ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save Draft</button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- STEP 4: About & Cover Photo -->
            <section class="wizard-pane" data-wiz-step="4" hidden>
                <button type="button" class="wizard-back" data-wiz-prev>← Back to Campus</button>
                <div class="wizard-kicker">Step 4 of 5 · Story &amp; Cover</div>
                <h1 class="wizard-title">Describe your society</h1>
                <p class="wizard-sub">Share your mission, regular activities, and who is welcome to join.</p>

                <div class="wizard-desc-head">
                    <button type="button" class="wizard-ai-btn" data-wiz-autofill>✦ Generate Starter Description</button>
                    <span class="wizard-char-count mono" data-wiz-char-count>0 chars</span>
                </div>
                <textarea name="description" class="form-control wizard-textarea" rows="5" required placeholder="Tell students what your society is about..." data-wiz-desc><?= $e($initDesc) ?></textarea>
                <div class="auth-field-hint auth-hint-err" data-wiz-desc-err></div>

                <?php require dirname(__DIR__) . '/_component/cover_field.php'; ?>

                <div class="wizard-foot-actions">
                    <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Review Proposal →</button>
                    <?php if ($isEditing): ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save Draft</button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- STEP 5: Review & Submit -->
            <section class="wizard-pane" data-wiz-step="5" hidden>
                <button type="button" class="wizard-back" data-wiz-prev>← Back to About</button>
                <div class="wizard-kicker">Step 5 of 5 · Final Check</div>
                <h1 class="wizard-title">Review &amp; submit</h1>
                <p class="wizard-sub">Double-check your society details below. Save as a draft anytime, or submit directly for TAR UMT Admin approval.</p>

                <div class="wizard-review-box">
                    <div class="wizard-review-row">
                        <div><small>Society Name</small><div data-rev-name>—</div></div>
                        <button type="button" class="wizard-rev-edit" data-wiz-jump="1">Edit</button>
                    </div>
                    <div class="wizard-review-row">
                        <div><small>Category</small><div data-rev-category>—</div></div>
                        <button type="button" class="wizard-rev-edit" data-wiz-jump="2">Edit</button>
                    </div>
                    <div class="wizard-review-row">
                        <div><small>Base Campus / Location</small><div data-rev-location>—</div></div>
                        <button type="button" class="wizard-rev-edit" data-wiz-jump="3">Edit</button>
                    </div>
                    <div class="wizard-review-row">
                        <div><small>About Your Society</small><div data-rev-desc class="wizard-rev-desc">—</div></div>
                        <button type="button" class="wizard-rev-edit" data-wiz-jump="4">Edit</button>
                    </div>
                </div>

                <div class="wizard-foot-actions">
                    <button type="submit" name="submit_mode" value="submit" class="btn btn-primary btn-pill">Submit for Admin Approval</button>
                    <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save as Draft</button>
                </div>
            </section>
        </div>

        <!-- Sticky Live Society Preview Card -->
        <aside class="wizard-preview-col" aria-label="Live society card preview">
            <div class="wizard-preview-card">
                <div class="wizard-preview-label">Live Discover Preview</div>
                <div class="wizard-preview-cover">
                    <img src="<?= $e($photoPreview) ?>" alt="Society cover preview" data-prev-cover>
                    <span class="wizard-preview-cat" data-prev-cat><?= $e($initCat) ?></span>
                </div>
                <div class="wizard-preview-body">
                    <h3 class="wizard-preview-name" data-prev-name><?= $e($initName !== '' ? $initName : 'Your Society Name') ?></h3>
                    <div class="wizard-preview-loc">
                        <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
                        <span data-prev-loc><?= $e($initLocation) ?></span>
                    </div>
                    <p class="wizard-preview-desc" data-prev-desc><?= $e($initDesc !== '' ? $initDesc : 'Your society mission and regular campus activities will appear here.') ?></p>
                </div>
            </div>

            <div class="wizard-tip-card">
                <div class="wizard-tip-title">Quick Tip</div>
                <p data-wiz-tip>Choose an official, clear name — TAR UMT Admin reviews your proposal before publishing it on Discover.</p>
            </div>
        </aside>
    </div>
</form>
