<?php
/**
 * Redesigned Impeccable Notifications Center.
 * @var callable(mixed): string $e
 * @var list<\App\Entity\Discovery\Notification> $notifications
 * @var array<int, bool> $newlyReadIds
 * @var array<int, string> $linksById
 */
require_once dirname(__DIR__) . '/_component/icons.php';
$newlyReadIds = $newlyReadIds ?? [];
$linksById = $linksById ?? [];
$newCount = count($newlyReadIds);
?>
<div class="notif-page-shell" data-notif-page>
    <div class="portal-header" style="margin-bottom:18px;">
        <div>
            <div class="portal-eyebrow">Inbox · Campus Activity</div>
            <h1>Notifications</h1>
            <p>Stay up to date with society approvals, event RSVPs, waitlist promotions, and expense claim reviews.</p>
        </div>
        <div class="portal-actions">
            <a href="/home" class="btn btn-outline btn-sm btn-pill">← Home Feed</a>
            <a href="/events" class="btn btn-dark btn-sm btn-pill">Explore Events</a>
        </div>
    </div>

    <?php if ($notifications !== []): ?>
        <div class="notif-toolbar">
            <div class="claims-filter-pills">
                <button type="button" class="claims-pill active" data-notif-filter="all">All (<?= count($notifications) ?>)</button>
                <button type="button" class="claims-pill" data-notif-filter="new">New (<?= $newCount ?>)</button>
            </div>
            <span class="muted" style="font-size:0.78rem;">Showing latest <?= count($notifications) ?> updates</span>
        </div>

        <div class="notif-feed">
            <?php foreach ($notifications as $n):
                $nid = (int) $n->getId();
                $isNew = isset($newlyReadIds[$nid]);
                $title = $n->getTitle();
                $lower = strtolower($title);
                $link = $linksById[$nid] ?? '/notifications';
                $iconName = 'bell';
                $tone = 'slate';
                $ctaLabel = '';
                if (str_contains($lower, 'proposal')) {
                    $iconName = 'building';
                    $tone = 'indigo';
                    $ctaLabel = 'Track proposal →';
                } elseif (str_contains($lower, 'ticket') || str_contains($lower, 'waitlist') || str_contains($lower, 'rsvp') || str_contains($lower, 'event')) {
                    $iconName = 'ticket';
                    $tone = 'rose';
                    $ctaLabel = 'View my tickets →';
                } elseif (str_contains($lower, 'claim') || str_contains($lower, 'society') || str_contains($lower, 'member')) {
                    $iconName = 'users';
                    $tone = 'emerald';
                    $ctaLabel = 'Open community →';
                }
            ?>
                <article class="notif-card <?= $isNew ? 'is-new' : '' ?>" data-notif-row="<?= $isNew ? 'new' : 'read' ?>">
                    <span class="notif-icon-badge tone-<?= $tone ?>" aria-hidden="true">
                        <?= tarhub_icon($iconName, 'icon icon-sm') ?>
                    </span>
                    <div class="notif-card-body">
                        <div class="notif-card-top">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong class="notif-card-title"><?= $e($title) ?></strong>
                                <?php if ($isNew): ?><span class="kpi-pill red">New</span><?php endif; ?>
                            </div>
                            <span class="mono muted notif-card-time"><?= $e($n->getCreatedAt()->format('d M Y · H:i')) ?></span>
                        </div>
                        <p class="notif-card-msg"><?= $e($n->getMessage()) ?></p>
                        <?php if ($ctaLabel !== '' && $link !== '/notifications'): ?>
                            <a href="<?= $e($link) ?>" class="notif-card-link"><?= $e($ctaLabel) ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card notif-empty-card">
            <span class="notif-empty-icon"><?= tarhub_icon('bell', 'icon icon-lg') ?></span>
            <h2 style="margin:0 0 6px;font-size:1.15rem;">You're all caught up</h2>
            <p class="muted" style="margin:0 auto 18px;max-width:380px;font-size:0.88rem;">
                When your society proposals are reviewed, event waitlists move, or claims are updated, they will appear right here.
            </p>
            <a href="/events" class="btn btn-primary btn-sm btn-pill">Discover Campus Events</a>
        </div>
    <?php endif; ?>
</div>
