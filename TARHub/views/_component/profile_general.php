<?php
/**
 * Profile Tab 1: Personal Details & Interactive Interest Tag Picker.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\User $user
 * @var list<\App\Entity\Discovery\Category> $categories
 */
$selectedTags = $user->getInterestTags();
$selectedMap = array_fill_keys(array_map('strtolower', $selectedTags), true);
$categoryNames = array_map(static fn ($c): string => $c->getName(), $categories);
$categoryMap = array_fill_keys(array_map('strtolower', $categoryNames), true);
$customTags = array_values(array_filter(
    $selectedTags,
    static fn (string $t): bool => !isset($categoryMap[strtolower($t)])
));
$bioText = (string) ($user->getBio() ?? '');
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Profile Settings · Personalization</div>
        <h1>Personal Details &amp; Interests</h1>
        <p>Keep your campus profile up to date and pick topics to personalize your Home feed.</p>
    </div>
</div>

<form action="/profile" method="POST" class="profile-form-stack">
    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">

    <div class="card">
        <h2 style="margin:0 0 16px;font-size:1.06rem;">Basic Information</h2>
        <div class="grid-2">
            <div class="form-row">
                <label for="pf-name">Full Name</label>
                <input id="pf-name" name="name" class="input" value="<?= $e($user->getName()) ?>" maxlength="120" required>
            </div>
            <div class="form-row">
                <label for="pf-phone">Phone Number</label>
                <input id="pf-phone" name="phone" class="input mono" value="<?= $e($user->getPhone() ?? '') ?>" maxlength="30" placeholder="e.g. 012-3456789">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-row">
                <label>Verified TAR UMT Email</label>
                <input class="input profile-readonly" value="<?= $e($user->getEmail()) ?>" readonly tabindex="-1">
            </div>
            <div class="form-row">
                <label>Student / Staff ID</label>
                <input class="input mono profile-readonly" value="<?= $e($user->getStudentId()) ?>" readonly tabindex="-1">
            </div>
        </div>

        <div class="form-row" style="margin-bottom:0;">
            <div style="display:flex;justify-content:space-between;align-items:baseline;">
                <label for="pf-bio">Short Bio</label>
                <span class="muted mono" style="font-size:0.74rem;" data-bio-counter><?= strlen($bioText) ?> / 280</span>
            </div>
            <textarea id="pf-bio" name="bio" class="textarea" rows="3" maxlength="280" data-bio-input placeholder="Tell fellow students about your course, skills, or what events you enjoy..."><?= $e($bioText) ?></textarea>
        </div>
    </div>

    <div class="card" data-interest-picker>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
            <div>
                <h2 style="margin:0 0 3px;font-size:1.06rem;">Interest Topics</h2>
                <p class="muted" style="margin:0;font-size:0.83rem;">Select up to 15 topics to tailor your <strong>For You</strong> recommendations on Home.</p>
            </div>
            <span class="kpi-pill blue" data-interest-count><?= count($selectedTags) ?> selected</span>
        </div>

        <input type="hidden" name="interest_tags" value="<?= $e(implode(', ', $selectedTags)) ?>" data-interest-hidden>

        <div class="interest-grid" data-interest-chips>
            <?php foreach ($categories as $cat):
                $cName = $cat->getName();
                $isSel = isset($selectedMap[strtolower($cName)]);
            ?>
                <button type="button" class="interest-chip <?= $isSel ? 'is-selected' : '' ?>" data-interest-chip="<?= $e($cName) ?>" aria-pressed="<?= $isSel ? 'true' : 'false' ?>">
                    <span><?= $e($cName) ?></span>
                </button>
            <?php endforeach; ?>
            <?php foreach ($customTags as $ct): ?>
                <button type="button" class="interest-chip is-selected" data-interest-chip="<?= $e($ct) ?>" aria-pressed="true">
                    <span><?= $e($ct) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="interest-custom-row">
            <input type="text" class="input" data-interest-custom placeholder="Add a custom interest (e.g. Robotics, UI/UX)..." style="max-width:320px;">
            <button type="button" class="btn btn-outline btn-sm" data-interest-add>+ Add Topic</button>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:10px;">
        <a href="/home" class="btn btn-outline btn-sm btn-pill">Cancel</a>
        <button type="submit" class="btn btn-primary btn-sm btn-pill" style="padding:10px 22px;">Save Profile Changes</button>
    </div>
</form>
