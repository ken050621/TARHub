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
    <aside class="portal-sidebar" aria-label="Home sidebar">
        <div class="portal-rail">
            <div class="portal-rail-head">
                <a href="/profile" class="portal-rail-top" style="text-decoration:none;color:inherit;">
                    <span class="portal-rail-badge"><?= $e(strtoupper(substr((string) $authUser['name'], 0, 1))) ?></span>
                    <div style="min-width:0;flex:1;">
                        <div class="portal-rail-title"><?= $e($authUser['name']) ?></div>
                        <div class="portal-rail-sub mono"><?= $e($authUser['student_id']) ?> · Setapak</div>
                    </div>
                    <span class="home-comm-arrow" aria-hidden="true">›</span>
                </a>
            </div>

            <div class="portal-rail-section" style="padding:14px;">
                <div class="portal-nav-label" style="padding:0 0 8px;">My Schedule</div>
                <?php $savedSocs = $savedSocieties ?? []; $savedTotal = count($saved) + count($savedSocs); ?>
                <div class="home-seg-tabs">
                    <a href="/home?tab=going" class="home-seg-tab <?= $tab === 'going' ? 'active' : '' ?>">Going (<?= count($going) ?>)</a>
                    <a href="/home?tab=saved" class="home-seg-tab <?= $tab === 'saved' ? 'active' : '' ?>">Saved (<?= $savedTotal ?>)</a>
                    <a href="/home?tab=past" class="home-seg-tab <?= $tab === 'past' ? 'active' : '' ?>">Past (<?= count($past) ?>)</a>
                </div>
                <?php if ($activeList === [] && ($tab !== 'saved' || $savedSocs === [])): ?>
                    <p class="muted" style="font-size:0.82rem;margin:6px 0 10px;text-align:center;">Your schedule is open.</p>
                    <a href="/events" class="portal-rail-cta subtle" style="margin-top:0;">Find events</a>
                <?php else: ?>
                    <div class="home-schedule-scroll">
                        <?php foreach (array_slice($activeList, 0, 10) as $ev): ?>
                            <a href="/events/<?= (int) $ev->getId() ?>" class="home-comm-item" style="padding:7px 8px;">
                                <div class="home-comm-info">
                                    <span class="home-comm-name" style="font-size:0.83rem;"><?= $e($ev->getTitle()) ?></span>
                                    <span class="home-comm-sub mono" style="font-size:0.72rem;"><?= $e($ev->getStartTime()->format('D, d M · H:i')) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if ($tab === 'saved'): ?>
                            <?php foreach (array_slice($savedSocs, 0, 10) as $ss): ?>
                                <a href="/societies/<?= (int) $ss->getId() ?>" class="home-comm-item" style="padding:7px 8px;">
                                    <div class="home-comm-info">
                                        <span class="home-comm-name" style="font-size:0.83rem;"><?= $e($ss->getName()) ?></span>
                                        <span class="home-comm-sub" style="font-size:0.72rem;">Society · <?= $e($ss->getCategory()) ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="portal-rail-divider"></div>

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
            <div class="portal-rail-section" style="padding:14px;" data-comm-sidebar>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:6px;">
                    <div style="display:inline-flex;align-items:center;gap:6px;">
                        <div class="portal-nav-label" style="padding:0;">Society Communities</div>
                        <span class="home-comm-count-pill mono"><?= count($activeCommunities) ?></span>
                    </div>
                    <a href="/societies" style="font-size:0.76rem;font-weight:700;color:var(--brand-accent);">Explore</a>
                </div>
                <?php if ($activeCommunities === [] && $pendingCommunities === []): ?>
                    <p class="muted" style="font-size:0.82rem;margin:4px 0 0;">Join a society to unlock its group chat, events, and claims.</p>
                <?php else: ?>
                    <?php if (count($activeCommunities) > 4): ?>
                        <div class="home-comm-search-wrap">
                            <span class="home-comm-search-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            </span>
                            <input type="search" class="home-comm-search" placeholder="Filter my communities..." aria-label="Filter joined communities" data-comm-filter>
                        </div>
                    <?php endif; ?>
                    <div class="home-comm-list home-comm-scroll" data-comm-list>
                        <?php foreach ($activeCommunities as $m):
                            $soc = $m->getSociety();
                            $roleLbl = $m->isOwner() ? 'Owner' : ($m->getMemberRole() === 'co_organizer' ? 'Co-Org' : 'Member');
                        ?>
                            <a href="/community/<?= (int) $soc->getId() ?>" class="home-comm-item" data-comm-item data-comm-name="<?= $e(strtolower($soc->getName() . ' ' . $soc->getCategory())) ?>">
                                <span class="home-comm-avatar"><?= $e(strtoupper(substr($soc->getName(), 0, 1))) ?></span>
                                <span class="home-comm-info">
                                    <span class="home-comm-name"><?= $e($soc->getName()) ?></span>
                                    <span class="home-comm-sub"><?= $e($roleLbl) ?> · Enter community</span>
                                </span>
                                <span class="home-comm-arrow" aria-hidden="true">›</span>
                            </a>
                        <?php endforeach; ?>
                        <p class="home-comm-empty" data-comm-empty hidden>No matching communities.</p>
                    </div>
                    <?php if ($pendingCommunities !== []): ?>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border-subtle);">
                            <div class="portal-nav-label" style="padding:0 0 4px;">Pending Approval</div>
                            <?php foreach ($pendingCommunities as $m): $soc = $m->getSociety(); ?>
                                <a href="/societies/<?= (int) $soc->getId() ?>" class="home-comm-pending">
                                    <span><?= $e($soc->getName()) ?></span>
                                    <span class="kpi-pill amber">Pending</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="portal-rail-foot">
                <a href="/societies" class="portal-nav-item" style="justify-content:center;font-size:0.82rem;color:var(--brand-accent);">Find more societies →</a>
            </div>
        </div>
    </aside>

    <div style="display:flex;flex-direction:column;gap:28px;min-width:0;">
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

        <section style="min-width:0;" data-card-slider-wrap>
            <div class="page-header" style="margin-bottom:12px;">
                <h2 style="margin:0;">For you</h2>
                <div class="slider-head-actions">
                    <a href="/events" class="slider-see-all">Browse all →</a>
                    <div class="slider-pill-ctrl">
                        <button type="button" class="card-slider-nav" aria-label="Slide recommended events left" data-slider-prev disabled>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <span class="slider-pill-div" aria-hidden="true"></span>
                        <button type="button" class="card-slider-nav" aria-label="Slide recommended events right" data-slider-next>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-slider-stage" data-slider-stage>
                <div class="card-slider-track" data-card-slider>
                    <?php $savedIdSet = $savedIds ?? []; ?>
                    <?php foreach (array_slice($forYou, 0, 15) as $ev): ?>
                        <div class="card-slider-item">
                            <?= $view->renderPartial('_component/event_card', ['ev' => $ev, 'isSaved' => in_array((int) $ev['id'], $savedIdSet, true), 'canSave' => true]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="slider-progress" data-slider-bar hidden><div class="slider-progress-fill" data-slider-fill></div></div>
        </section>

        <section style="min-width:0;" data-card-slider-wrap>
            <div class="page-header" style="margin-bottom:12px;">
                <h2 style="margin:0;">From your societies</h2>
                <?php if ($fromSocieties !== []): ?>
                    <div class="slider-head-actions">
                        <a href="/events?scope=my_societies" class="slider-see-all">See all →</a>
                        <div class="slider-pill-ctrl">
                            <button type="button" class="card-slider-nav" aria-label="Slide society events left" data-slider-prev disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                            </button>
                            <span class="slider-pill-div" aria-hidden="true"></span>
                            <button type="button" class="card-slider-nav" aria-label="Slide society events right" data-slider-next>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($fromSocieties === []): ?>
                <div class="card" style="text-align:center;padding:38px 24px;">
                    <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
                    <h3 style="font-size:1.1rem;">Your societies are quiet for now</h3>
                    <p class="muted" style="margin:0 auto 14px;font-size:0.9rem;">Explore fresh events happening across TAR UMT campus.</p>
                    <a href="/events" class="btn btn-dark btn-sm btn-pill">Discover events</a>
                </div>
            <?php else: ?>
                <div class="card-slider-stage" data-slider-stage>
                    <div class="card-slider-track" data-card-slider>
                        <?php foreach (array_slice($fromSocieties, 0, 15) as $ev): ?>
                            <div class="card-slider-item">
                                <?= $view->renderPartial('_component/event_card', ['ev' => $ev, 'isSaved' => in_array((int) $ev['id'], $savedIdSet, true), 'canSave' => true]) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="slider-progress" data-slider-bar hidden><div class="slider-progress-fill" data-slider-fill></div></div>
            <?php endif; ?>
        </section>
    </div>
</div>
