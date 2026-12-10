<?php
/** @var callable(mixed): string $e */
/** @var \App\Core\View $view */
/** @var array<string, mixed> $authUser */
/** @var list<array<string, mixed>> $forYou */
/** @var list<array<string, mixed>> $fromSocieties */
/** @var list<\App\Entity\Proposal\Event> $going */
/** @var list<\App\Entity\Proposal\Event> $saved */
/** @var list<\App\Entity\Proposal\Event> $past */
/** @var list<\App\Entity\Auth\SocietyMembership> $myMemberships */
/** @var list<\App\Entity\Auth\Society> $pendingDrafts */
/** @var string $tab */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';
$activeList = match ($tab) {
    'saved' => $saved,
    'past'  => $past,
    default => $going,
};
?>
<div class="user-home-shell">
    <aside style="display:flex;flex-direction:column;gap:18px;position:sticky;top:92px;">
        <div class="card" style="padding:18px;">
            <a href="/profile" style="display:flex;align-items:center;gap:12px;color:var(--ink);text-decoration:none;">
                <span class="avatar-circle" style="width:44px;height:44px;font-size:1.05rem;">
                    <?= $e(strtoupper(substr((string) $authUser['name'], 0, 1))) ?>
                </span>
                <div>
                    <div style="font-weight:700;font-size:0.96rem;"><?= $e($authUser['name']) ?></div>
                    <div class="muted mono" style="font-size:0.76rem;"><?= $e($authUser['student_id']) ?> · Setapak</div>
                </div>
            </a>
        </div>

        <div class="card" style="padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;border-bottom:1px solid var(--border-rule);padding-bottom:10px;">
                <div style="display:flex;gap:12px;font-size:0.84rem;font-weight:700;">
                    <a href="/home?tab=going" style="color:<?= $tab === 'going' ? 'var(--brand-coral)' : 'var(--ink-muted)' ?>;">Going <span class="tabular">(<?= count($going) ?>)</span></a>
                    <a href="/home?tab=saved" style="color:<?= $tab === 'saved' ? 'var(--brand-coral)' : 'var(--ink-muted)' ?>;">Saved <span class="tabular">(<?= count($saved) ?>)</span></a>
                    <a href="/home?tab=past" style="color:<?= $tab === 'past' ? 'var(--brand-coral)' : 'var(--ink-muted)' ?>;">Past <span class="tabular">(<?= count($past) ?>)</span></a>
                </div>
            </div>
            <?php if ($activeList === []): ?>
                <p class="muted" style="font-size:0.85rem;margin-bottom:12px;">Looks like your schedule is open.</p>
                <a href="/events" class="btn btn-dark btn-sm btn-pill" style="width:100%;">Find events</a>
            <?php else: ?>
                <?php foreach (array_slice($activeList, 0, 4) as $ev): ?>
                    <div style="padding:8px 0;border-bottom:1px solid var(--border-rule);font-size:0.85rem;">
                        <a href="/events/<?= $e($ev->getId()) ?>" style="font-weight:600;color:var(--ink);"><?= $e($ev->getTitle()) ?></a>
                        <div class="muted mono" style="font-size:0.74rem;margin-top:2px;"><?= $e($ev->getStartTime()->format('D, d M · H:i')) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php
        $realMemberships = array_values(array_filter(
            $myMemberships,
            static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->getSociety()->getStatus() === 'approved'
        ));
        $activeCommunities = array_values(array_filter(
            $realMemberships,
            static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->getStatus() === 'active'
        ));
        $pendingCommunities = array_values(array_filter(
            $realMemberships,
            static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->getStatus() === 'pending'
        ));
        ?>
        <div class="card" style="padding:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h3 style="margin:0;font-size:0.95rem;">Society Communities <span class="muted tabular">(<?= count($activeCommunities) ?>)</span></h3>
                <a href="/societies" style="font-size:0.78rem;font-weight:600;color:var(--brand-accent);">Explore</a>
            </div>
            <?php if ($activeCommunities === [] && $pendingCommunities === []): ?>
                <p class="muted" style="font-size:0.84rem;margin:0 0 12px;">Join a campus society to unlock its group chat, members-only events, and expense claims.</p>
            <?php else: ?>
                <div class="home-comm-list">
                    <?php foreach ($activeCommunities as $m):
                        $soc = $m->getSociety();
                        $roleLbl = $m->isOwner() ? 'Owner' : ($m->getMemberRole() === 'co_organizer' ? 'Co-Org' : 'Member');
                    ?>
                        <a href="/community/<?= (int) $soc->getId() ?>" class="home-comm-item">
                            <span class="home-comm-avatar"><?= $e(strtoupper(substr($soc->getName(), 0, 1))) ?></span>
                            <span class="home-comm-info">
                                <span class="home-comm-name"><?= $e($soc->getName()) ?></span>
                                <span class="home-comm-sub"><?= $e($roleLbl) ?> · Enter community</span>
                            </span>
                            <span class="home-comm-arrow" aria-hidden="true">›</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($pendingCommunities !== []): ?>
                    <div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--border-subtle);">
                        <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--ink-faint);margin-bottom:6px;">Pending Approval</div>
                        <?php foreach ($pendingCommunities as $m): $soc = $m->getSociety(); ?>
                            <a href="/societies/<?= (int) $soc->getId() ?>" class="home-comm-pending">
                                <span><?= $e($soc->getName()) ?></span>
                                <span class="kpi-pill amber">Pending</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <a href="/societies" class="btn btn-outline btn-sm btn-pill" style="width:100%;margin-top:12px;">Find more societies</a>
        </div>
    </aside>

    <div style="display:flex;flex-direction:column;gap:28px;">
        <?php if ($pendingDrafts !== []):
            $draftCount = count(array_filter($pendingDrafts, static fn ($d): bool => $d->getStatus() === 'draft'));
            $reviewCount = count($pendingDrafts) - $draftCount;
            $firstDraft = $pendingDrafts[0];
        ?>
            <div class="cta-band" style="padding:16px 22px;border-radius:16px;background:var(--brand-accent-soft);border-color:oklch(44% 0.095 255 / 0.16);">
                <div style="display:flex;align-items:center;gap:14px;">
                    <span style="width:38px;height:38px;border-radius:11px;background:var(--bg-card);color:var(--brand-accent);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:var(--shadow-sm);">
                        <?= tarhub_icon('building', 'icon icon-sm') ?>
                    </span>
                    <div>
                        <?php if (count($pendingDrafts) === 1): ?>
                            <div style="font-weight:700;font-size:0.95rem;"><?= $e($firstDraft->getName()) ?></div>
                            <div class="muted" style="font-size:0.84rem;">
                                <?= $firstDraft->getStatus() === 'draft' ? 'Draft saved — finish and submit for Admin approval.' : 'Submitted and waiting for TAR UMT Admin review.' ?>
                            </div>
                        <?php else: ?>
                            <div style="font-weight:700;font-size:0.95rem;">You have <?= count($pendingDrafts) ?> society proposals in progress</div>
                            <div class="muted" style="font-size:0.84rem;">
                                <?= $draftCount > 0 ? "{$draftCount} draft(s)" : '' ?><?= $draftCount > 0 && $reviewCount > 0 ? ' · ' : '' ?><?= $reviewCount > 0 ? "{$reviewCount} under Admin review" : '' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="/societies/proposals" class="btn btn-dark btn-sm btn-pill">
                    <?= count($pendingDrafts) === 1 ? 'Track proposal →' : 'View all proposals →' ?>
                </a>
            </div>
        <?php endif; ?>

        <section>
            <div class="page-header" style="margin-bottom:14px;">
                <h2 style="margin:0;">For you</h2>
                <a href="/events" style="font-weight:600;font-size:0.9rem;">Browse all →</a>
            </div>
            <div class="grid-3">
                <?php foreach (array_slice($forYou, 0, 3) as $ev): ?>
                    <?= $view->renderPartial('_component/event_card', ['ev' => $ev]) ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section>
            <div class="page-header" style="margin-bottom:14px;">
                <h2 style="margin:0;">From your societies</h2>
            </div>
            <?php if ($fromSocieties === []): ?>
                <div class="card" style="text-align:center;padding:38px 24px;">
                    <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
                    <h3 style="font-size:1.1rem;">Your societies are quiet for now</h3>
                    <p class="muted" style="margin:0 auto 14px;font-size:0.9rem;">Explore fresh events happening across TAR UMT campus.</p>
                    <a href="/events" class="btn btn-dark btn-sm btn-pill">Discover events</a>
                </div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($fromSocieties as $ev): ?>
                        <?= $view->renderPartial('_component/event_card', ['ev' => $ev]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
