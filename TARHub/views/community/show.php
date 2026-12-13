<?php
/**
 * Society Community Hub — Unified Member Workspace (Chat, Events, Members, Expense Claims).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var array<string, mixed> $authUser
 * @var \App\Entity\Auth\Society $society
 * @var ?\App\Entity\Auth\SocietyMembership $myMembership
 * @var list<\App\Entity\Auth\Society> $joinedSocieties
 * @var string $activeTab
 * @var array{messages: list<\App\Entity\Discovery\ChatMessage>, hasOlder: bool, beforeId: ?int}|null $messagePage
 * @var string|null $searchTerm
 * @var list<\App\Entity\Proposal\Event> $events
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var array<int, list<string>> $categoriesByBudget
 * @var list<\App\Entity\Treasury\ExpenseClaim> $myClaims
 * @var int $pendingMyClaims
 * @var array<int, list<\App\Entity\Treasury\ClaimReceipt>> $receiptsByClaim
 * @var array<int, list<\App\Entity\Treasury\ClaimStatusHistory>> $historyByClaim
 */
$sid = (int) $society->getId();
$isOrganizer = $myMembership !== null && $myMembership->isOrganizer();
$roleLabel = $myMembership === null
    ? 'Admin'
    : ($myMembership->isOwner() ? 'Society Owner' : ($myMembership->getMemberRole() === 'co_organizer' ? 'Co-Organizer' : 'Approved Member'));
?>
<div class="portal-shell">
    <aside class="portal-sidebar" aria-label="Society Community Navigation">
        <div class="portal-rail">
            <div class="portal-rail-head">
                <div class="portal-rail-top">
                    <span class="portal-rail-badge tone-indigo"><?= $e(strtoupper(substr($society->getName(), 0, 1))) ?></span>
                    <div style="min-width:0;flex:1;">
                        <div class="portal-rail-kicker"><?= $e($society->getCategory()) ?></div>
                        <div class="portal-rail-title"><?= $e($society->getName()) ?></div>
                        <div class="portal-rail-sub"><?= count($members) ?> member<?= count($members) === 1 ? '' : 's' ?> · <?= $e($roleLabel) ?></div>
                    </div>
                </div>

                <?php if (count($joinedSocieties) > 1): ?>
                    <div class="portal-rail-switch">
                        <select aria-label="Switch society community" data-portal-switch>
                            <?php foreach ($joinedSocieties as $js): ?>
                                <option value="/community/<?= (int) $js->getId() ?>?tab=<?= $e($activeTab) ?>" <?= (int) $js->getId() === $sid ? 'selected' : '' ?>>
                                    <?= $e($js->getName()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($isOrganizer): ?>
                    <a href="/manage/<?= $sid ?>" class="portal-rail-cta subtle">Manage Society Portal →</a>
                <?php endif; ?>
            </div>

            <div class="portal-rail-section">
                <div class="portal-nav-label">Community Spaces</div>
                <a href="/community/<?= $sid ?>?tab=chat" class="portal-nav-item <?= $activeTab === 'chat' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span>Group Chat</span>
                    </span>
                </a>
                <a href="/community/<?= $sid ?>?tab=events" class="portal-nav-item <?= $activeTab === 'events' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Events</span>
                    </span>
                    <span class="comm-nav-count"><?= count($events) ?></span>
                </a>
                <a href="/community/<?= $sid ?>?tab=members" class="portal-nav-item <?= $activeTab === 'members' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Members</span>
                    </span>
                    <span class="comm-nav-count"><?= count($members) ?></span>
                </a>
                <a href="/community/<?= $sid ?>?tab=claims" class="portal-nav-item <?= $activeTab === 'claims' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Expense Claims</span>
                    </span>
                    <?php if ($pendingMyClaims > 0): ?>
                        <span class="portal-nav-badge"><?= $pendingMyClaims ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="portal-rail-foot" style="display:flex;flex-direction:column;gap:2px;">
                <a href="/societies/<?= $sid ?>" class="portal-nav-item" style="justify-content:center;font-size:0.82rem;color:var(--brand-accent);">View Public Society Page ↗</a>
                <a href="/home" class="portal-nav-item" style="justify-content:center;font-size:0.82rem;color:var(--ink-muted);">← Back to Home Feed</a>
            </div>
        </div>
    </aside>

    <section class="portal-main">
        <?php if ($activeTab === 'chat'): ?>
            <?= $view->renderPartial('_component/community_chat', [
                'society'  => $society,
                'messagePage' => $messagePage,
                'searchTerm' => $searchTerm,
                'authUser' => $authUser,
                'members'  => $members,
            ]) ?>
        <?php elseif ($activeTab === 'events'): ?>
            <?= $view->renderPartial('_component/community_events', [
                'society'       => $society,
                'eventCards'    => $eventCards ?? [],
                'savedEventIds' => $savedEventIds ?? [],
            ]) ?>
        <?php elseif ($activeTab === 'members'): ?>
            <?= $view->renderPartial('_component/community_members', [
                'society' => $society,
                'members' => $members,
            ]) ?>
        <?php else: ?>
            <?= $view->renderPartial('_component/community_claims', [
                'society'            => $society,
                'budgets'            => $budgets,
                'categoriesByBudget' => $categoriesByBudget,
                'myClaims'           => $myClaims,
                'receiptsByClaim'    => $receiptsByClaim,
                'historyByClaim'     => $historyByClaim,
            ]) ?>
        <?php endif; ?>
    </section>
</div>
