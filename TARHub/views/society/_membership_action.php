<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Auth\Society $society */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
/** @var bool $isSaved */
$sid = (int) $society->getId();
?>
<?php if ($authUser !== null): ?>
    <button type="button"
            class="soc-save-pill <?= $isSaved ? 'is-saved' : '' ?>"
            data-save-society="<?= $sid ?>"
            data-csrf="<?= $e($csrf()) ?>"
            aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
            title="<?= $isSaved ? 'Saved' : 'Save society' ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
        </svg>
        <span><?= $isSaved ? 'Saved' : 'Save' ?></span>
    </button>
<?php endif; ?>

<?php if ($authUser === null): ?>
    <a href="/login?redirect=<?= urlencode('/societies/' . $sid) ?>" class="btn btn-dark btn-sm btn-pill">Join this society</a>
<?php elseif ($myMembership === null): ?>
    <form action="/societies/<?= $sid ?>/join" method="POST">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <button type="submit" class="btn btn-dark btn-sm btn-pill">Join this society</button>
    </form>
<?php elseif ($myMembership->isOrganizer()): ?>
    <a href="/community/<?= $sid ?>" class="btn btn-outline btn-sm btn-pill">Community</a>
    <a href="/manage/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Manage Society →</a>
<?php elseif ($myMembership->getStatus() === 'active'): ?>
    <a href="/community/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Open Community →</a>
<?php else: ?>
    <span class="badge badge-warning" style="padding:7px 14px;font-size:0.8rem;">Request Pending</span>
<?php endif; ?>
