<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Auth\Society $society */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
/** @var bool $isSaved */
$sid = (int) $society->getId();
?>
<div class="soc-action-bar">
    <?php if ($authUser === null): ?>
        <a href="/login?redirect=<?= urlencode('/societies/' . $sid) ?>" class="btn btn-primary btn-sm btn-pill">Log in to Join</a>
    <?php elseif ($myMembership === null): ?>
        <form action="/societies/<?= $sid ?>/join" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <button type="submit" class="btn btn-primary btn-sm btn-pill">Join this Society</button>
        </form>
    <?php elseif ($myMembership->isOrganizer()): ?>
        <a href="/manage/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Manage Society Portal</a>
        <a href="/community/<?= $sid ?>" class="btn btn-outline btn-sm btn-pill">Open Community</a>
    <?php elseif ($myMembership->getStatus() === 'active'): ?>
        <a href="/community/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Open Community</a>
        <a href="/community/<?= $sid ?>?tab=claims" class="btn btn-outline btn-sm btn-pill">Expense Claims</a>
    <?php else: ?>
        <span class="soc-pending-pill">Join Request Pending</span>
    <?php endif; ?>

    <?php if ($authUser !== null): ?>
        <button type="button"
                class="soc-util-btn <?= $isSaved ? 'is-saved' : '' ?>"
                data-save-society="<?= $sid ?>"
                data-csrf="<?= $e($csrf()) ?>"
                aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
                aria-label="<?= $isSaved ? 'Remove from saved societies' : 'Save society' ?>"
                title="<?= $isSaved ? 'Saved' : 'Save society' ?>">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
            </svg>
            <span class="soc-save-label"><?= $isSaved ? 'Saved' : 'Save' ?></span>
        </button>
    <?php endif; ?>

    <button type="button" class="soc-util-btn" data-soc-share aria-label="Copy society link">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
        </svg>
        <span data-soc-share-label>Share</span>
    </button>
</div>
