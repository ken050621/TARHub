<?php
/** Author: TARHub Team (Module 1) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<string> $categories */
/** @var ?\App\Entity\Auth\Society $editingSociety */
require_once dirname(__DIR__) . '/_component/icons.php';

$editing = $editingSociety ?? null;
$formAction = $editing !== null ? '/societies/' . (int) $editing->getId() . '/edit' : '/societies/create';
$initCat = $editing !== null ? $editing->getCategory() : 'Academic & Computing';
$initName = $editing !== null ? $editing->getName() : '';
$initDesc = $editing !== null ? $editing->getDescription() : '';
$initLocation = $editing?->getLocation() ?? \App\Entity\Auth\Society::DEFAULT_LOCATION;

$topicList = $categories;
?>
<form action="<?= $e($formAction) ?>" method="POST" enctype="multipart/form-data" class="wizard-stage" data-society-wizard>
    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">

    <!-- STEP 1: Name Your Society -->
    <section class="wizard-step" data-wiz-step="1">
        <div>
            <h1 class="wizard-title">Name your society</h1>
            <p class="wizard-sub">Choose a clear, memorable name that tells TAR UMT students what your society does.</p>
            <div class="wizard-input-box">
                <input type="text" name="name" required value="<?= $e($initName) ?>" placeholder="e.g. TAR UMT Robotics & AI Society" data-wiz-name>
            </div>
            <div class="auth-field-hint auth-hint-err" data-wiz-name-err></div>
            <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Next</button>
        </div>
        <aside class="wizard-tip-card">
            <div class="wizard-tip-title">Tip</div>
            <p>Choose a suitable official name now, as your society proposal will be reviewed by TAR UMT Admin before going live.</p>
        </aside>
    </section>

    <!-- STEP 2: Choose Category -->
    <section class="wizard-step" data-wiz-step="2" hidden>
        <div>
            <button type="button" class="wizard-back" data-wiz-prev>← Back</button>
            <h1 class="wizard-title">Choose a category for your society</h1>
            <p class="wizard-sub">Pick the primary topic that best represents what your student society is all about.</p>
            <div class="wizard-input-box">
                <span style="color:var(--ink-faint);display:inline-flex;"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                <input type="text" placeholder="Search for categories..." data-wiz-topic-filter>
            </div>
            <label for="categoryInput" class="wizard-sub" style="display:block;margin:12px 0 6px;">Choose a suggested category or enter your own</label>
            <div class="wizard-input-box">
                <input id="categoryInput" type="text" name="category" required minlength="2" maxlength="80" value="<?= $e($initCat) ?>" placeholder="e.g. Robotics &amp; AI" data-wiz-category-input>
            </div>
            <div class="wizard-topics" data-wiz-topic-list>
                <?php foreach ($topicList as $tName): ?>
                    <button type="button"
                            class="topic-pill category-chip"
                            data-category="<?= $e($tName) ?>"
                            data-wiz-topic="<?= $e($tName) ?>">
                        <span><?= $e($tName) ?></span>
                        <span data-category-indicator>+</span>
                    </button>
                <?php endforeach; ?>
                <button type="button" id="custom-category-chip" class="topic-pill">
                    <span data-custom-topic-label>Custom +</span>
                </button>
            </div>
            <script>
                (() => {
                    const categoryInput = document.getElementById('categoryInput');
                    const presetChips = Array.from(document.querySelectorAll('.category-chip:not(#custom-category-chip)'));
                    const customChip = document.getElementById('custom-category-chip');
                    const customLabel = customChip?.querySelector('[data-custom-topic-label]');
                    if (!categoryInput || !customChip || !customLabel) return;

                    const syncCategoryChips = () => {
                        const raw = categoryInput.value.trim();
                        const lower = raw.toLowerCase();
                        let matchedAnyPreset = false;

                        presetChips.forEach((chip) => {
                            const isMatch = lower !== '' && chip.dataset.category.toLowerCase() === lower;
                            chip.classList.toggle('selected', isMatch);
                            const indicator = chip.querySelector('[data-category-indicator]');
                            if (indicator) indicator.textContent = isMatch ? '✓' : '+';
                            matchedAnyPreset ||= isMatch;
                        });

                        const isCustom = raw !== '' && !matchedAnyPreset;
                        customChip.classList.toggle('selected', isCustom);
                        customLabel.textContent = isCustom ? `Custom: ${raw} ✓` : 'Custom +';
                    };

                    presetChips.forEach((chip) => {
                        chip.addEventListener('click', () => {
                            categoryInput.value = chip.dataset.category;
                            syncCategoryChips();
                        });
                    });
                    customChip.addEventListener('click', () => {
                        const lower = categoryInput.value.trim().toLowerCase();
                        const matchesPreset = presetChips.some((chip) => chip.dataset.category.toLowerCase() === lower);
                        if (matchesPreset) categoryInput.value = '';
                        syncCategoryChips();
                        categoryInput.focus();
                    });
                    categoryInput.addEventListener('input', syncCategoryChips);
                    categoryInput.addEventListener('change', syncCategoryChips);
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', syncCategoryChips, { once: true });
                    } else {
                        syncCategoryChips();
                    }
                })();
            </script>
            <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Next</button>
        </div>
        <aside class="wizard-tip-card">
            <div class="wizard-tip-title">Tip</div>
            <p>Be specific! Choosing the right category helps TARHub feature your society and upcoming events in the right Discover category rail.</p>
        </aside>
    </section>

    <!-- STEP 3: Campus / Location -->
    <section class="wizard-step" data-wiz-step="3" hidden>
        <div>
            <button type="button" class="wizard-back" data-wiz-prev>← Back</button>
            <h1 class="wizard-title">Set your campus or location</h1>
            <p class="wizard-sub">Your society meets on campus or online. Setting a base location helps TAR UMT students nearby discover you.</p>
            <div class="wizard-input-box">
                <span style="color:var(--brand-primary);display:inline-flex;"><?= tarhub_icon('map-pin', 'icon icon-sm') ?></span>
                <input type="text" name="location" aria-label="Base campus or location" required maxlength="180" value="<?= $e($initLocation) ?>" placeholder="e.g. TARUMT, Setapak, Kuala Lumpur" data-wiz-location>
            </div>
            <div class="auth-field-hint auth-hint-err" data-wiz-location-err></div>
            <div class="wizard-topics" style="margin-top:12px;">
                <button type="button" class="topic-pill" data-wiz-loc-pick="TARUMT, Setapak, Kuala Lumpur">TARUMT Setapak</button>
                <button type="button" class="topic-pill" data-wiz-loc-pick="TARUMT Penang Branch">Penang Branch</button>
                <button type="button" class="topic-pill" data-wiz-loc-pick="TARUMT Perak Branch">Perak Branch</button>
                <button type="button" class="topic-pill" data-wiz-loc-pick="Online / Hybrid">Online / Hybrid</button>
            </div>
            <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Next</button>
        </div>
        <aside class="wizard-tip-card">
            <div class="wizard-tip-title">Tip</div>
            <p>TARHub societies connect students locally on campus or virtually. You can host events at any campus venue or online once approved.</p>
        </aside>
    </section>

    <!-- STEP 4: Describe Your Society -->
    <section class="wizard-step" data-wiz-step="4" hidden>
        <div>
            <button type="button" class="wizard-back" data-wiz-prev>← Back</button>
            <h1 class="wizard-title">Describe your society</h1>
            <p class="wizard-sub">Students will see this on your society page. Explain your mission, regular meetups, and who is welcome to join.</p>
            <button type="button" class="wizard-ai-btn" data-wiz-autofill>✦ Generate Starter Description</button>
            <textarea name="description" class="form-control" rows="6" required placeholder="Tell students what your society is about..." data-wiz-desc><?= $e($initDesc) ?></textarea>
            <?php $photoPreview = $editing?->getCoverUrl() ?? tarhub_event_cover($initCat); require dirname(__DIR__) . '/_component/cover_field.php'; ?>
            <div class="auth-field-hint auth-hint-err" data-wiz-desc-err></div>
            <button type="button" class="btn btn-dark btn-pill wizard-next-btn" data-wiz-next>Review Proposal</button>
        </div>
        <aside>
            <div class="wizard-callout">
                <div class="wizard-tip-title" style="color:var(--brand-accent);">Review before you submit</div>
                <p style="font-size:0.84rem;color:var(--ink-secondary);margin:0;">Once approved by TAR UMT Admin, your society goes live on Discover and unlocks the Manage Society portal, Events, Group Chat, and Treasury.</p>
            </div>
            <div class="wizard-tip-card">
                <div class="wizard-tip-title">What makes a strong proposal?</div>
                <ul>
                    <li>What is your society's main goal?</li>
                    <li>Which students should join?</li>
                    <li>What workshops or events will you host?</li>
                </ul>
            </div>
        </aside>
    </section>

    <!-- STEP 5: Review & Submit -->
    <section class="wizard-step" data-wiz-step="5" hidden>
        <div>
            <button type="button" class="wizard-back" data-wiz-prev>← Back to edit</button>
            <h1 class="wizard-title">Review your society proposal</h1>
            <p class="wizard-sub">Save as a draft to finish later, or submit now for TAR UMT Admin approval. You can track its live status anytime in My Proposals.</p>

            <div class="wizard-review-box">
                <div class="wizard-review-row"><small>Society Name</small><div data-rev-name>—</div></div>
                <div class="wizard-review-row"><small>Category</small><div data-rev-category>Technology</div></div>
                <div class="wizard-review-row"><small>Base Campus / Location</small><div data-rev-location>TARUMT, Setapak, Kuala Lumpur</div></div>
                <div class="wizard-review-row"><small>About Your Society</small><div data-rev-desc style="font-weight:400;color:var(--ink-secondary);white-space:pre-line;">—</div></div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px;">
                <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-pill">Save as Draft</button>
                <button type="submit" name="submit_mode" value="submit" class="btn btn-primary btn-pill">Submit for Admin Approval</button>
            </div>
        </div>
        <aside class="wizard-tip-card">
            <div class="wizard-tip-title">What happens next?</div>
            <ul>
                <li>Your proposal appears in <strong>My Society Proposals</strong> immediately.</li>
                <li>TAR UMT Admin reviews your submission and logs approval remarks.</li>
                <li>Once approved, <strong>Manage Society</strong> unlocks automatically in your header.</li>
            </ul>
        </aside>
    </section>
</form>
