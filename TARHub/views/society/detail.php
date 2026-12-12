<?php
/** Author: TARHub Team (Module 1) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Auth\Society $society */
/** @var list<\App\Entity\Auth\SocietyMembership> $members */
/** @var list<\App\Entity\Proposal\Event> $events */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
$cover = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
?>
<style>
    .society-hero-body {
        padding: 22px 26px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        flex-wrap: wrap;
    }
    .society-hero-title {
        margin: 0 0 6px;
        font-size: clamp(1.45rem, 2.6vw, 1.9rem);
    }
    .society-detail-row {
        padding: 11px 0;
        border-bottom: 1px solid var(--border-rule);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .society-detail-row:last-child {
        border-bottom: 0;
        padding-bottom: 2px;
    }
    @media (max-width: 640px) {
        .society-hero-body {
            padding: 18px;
            align-items: stretch;
        }
    }
</style>
<div class="card" style="padding:0;overflow:hidden;margin-bottom:26px;">
    <div style="height:180px;position:relative;overflow:hidden;">
        <img src="<?= $e($cover) ?>" alt="<?= $e($society->getName()) ?>" style="width:100%;height:100%;object-fit:cover;">
        <div style="position:absolute;inset:0;background:linear-gradient(to top, oklch(16% 0.012 260 / 0.72), transparent 65%);"></div>
        <span class="cover-tag" style="position:absolute;top:16px;left:18px;"><?= $e($society->getCategory()) ?></span>
    </div>
    <div class="society-hero-body">
        <div>
            <h1 class="society-hero-title"><?= $e($society->getName()) ?></h1>
            <p class="muted" style="margin:0 0 8px;max-width:64ch;"><?= $e($society->getDescription()) ?></p>
            <div class="muted mono" style="font-size:0.82rem;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <span><?= $e($society->getLocation()) ?></span>
                <span>·</span>
                <span><?= count($members) ?> approved member(s)</span>
                <span>·</span>
                <span>Organized by <strong style="color:var(--ink);"><?= $e($society->getOwner()->getName()) ?></strong></span>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if ($authUser === null): ?>
                <a href="/login?redirect=<?= urlencode('/societies/' . $society->getId()) ?>" class="btn btn-primary btn-pill">Log in to Join Society</a>
            <?php elseif ($myMembership === null): ?>
                <form action="/societies/<?= $e($society->getId()) ?>/join" method="POST">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="btn btn-primary btn-pill">Join this Society</button>
                </form>
            <?php elseif ($myMembership->isOrganizer()): ?>
                <a href="/manage/<?= $e($society->getId()) ?>" class="btn btn-dark btn-pill">Manage Society Portal</a>
                <a href="/chat/<?= $e($society->getId()) ?>" class="btn btn-outline btn-pill"><?= tarhub_icon('chat', 'icon icon-sm') ?> Group Chat</a>
            <?php elseif ($myMembership->getStatus() === 'active'): ?>
                <a href="/chat/<?= $e($society->getId()) ?>" class="btn btn-dark btn-pill"><?= tarhub_icon('chat', 'icon icon-sm') ?> Open Group Chat</a>
                <a href="/claims/my" class="btn btn-outline btn-pill">My Claims</a>
            <?php else: ?>
                <span class="badge badge-warning" style="padding:7px 14px;font-size:0.82rem;">Membership: <?= $e($myMembership->getStatus()) ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin-bottom:14px;">Upcoming Events (<?= count($events) ?>)</h2>
        <?php if ($events === []): ?>
            <p class="muted" style="margin:0;">No upcoming published events yet.</p>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <div class="society-detail-row">
                    <div>
                        <div class="mono" style="font-size:0.76rem;font-weight:700;color:var(--brand-primary);"><?= $e($ev->getStartTime()->format('D, d M Y · H:i')) ?></div>
                        <a href="/events/<?= $e($ev->getId()) ?>" style="font-weight:700;color:var(--ink);font-size:0.96rem;"><?= $e($ev->getTitle()) ?></a>
                    </div>
                    <span class="badge <?= $ev->isMembersOnly() ? 'badge-coral' : 'badge-success' ?>"><?= $ev->isMembersOnly() ? 'Members Only' : 'Public' ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin-bottom:14px;">Members (<?= count($members) ?>)</h2>
        <?php foreach ($members as $m): ?>
            <div class="society-detail-row">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="avatar-circle" style="width:34px;height:34px;font-size:0.82rem;"><?= $e(strtoupper(substr($m->getUser()->getName(), 0, 1))) ?></span>
                    <div>
                        <strong style="font-size:0.92rem;"><?= $e($m->getUser()->getName()) ?></strong>
                    </div>
                </div>
                <span class="badge <?= $m->isOrganizer() ? 'badge-coral' : 'badge-teal' ?>"><?= $e($m->getMemberRole()) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
