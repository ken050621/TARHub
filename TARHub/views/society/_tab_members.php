<?php
/**
 * Society Members Tab: Role Filter Pills + Live Search + Member Directory Cards.
 * @var callable(mixed): string $e
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 */
$avatarColors = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
$leadCount = count(array_filter($members, static fn ($m): bool => $m->isOrganizer()));
$regCount = count($members) - $leadCount;
?>
<section class="soc-tab-panel" data-soc-members>
    <div class="soc-toolbar">
        <div class="soc-filter-pills" role="tablist" aria-label="Filter members by role">
            <button type="button" class="soc-pill active" data-mem-filter="all">All <span><?= count($members) ?></span></button>
            <button type="button" class="soc-pill" data-mem-filter="leader">Leadership <span><?= $leadCount ?></span></button>
            <button type="button" class="soc-pill" data-mem-filter="member">Members <span><?= $regCount ?></span></button>
        </div>
        <label class="soc-search-wrap">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" class="soc-search" placeholder="Search members..." data-mem-search aria-label="Search members">
        </label>
    </div>

    <?php if ($members === []): ?>
        <div class="soc-empty-box"><p class="muted">No active members yet.</p></div>
    <?php else: ?>
        <div class="soc-member-grid">
            <?php foreach ($members as $idx => $m):
                $name = $m->getUser()->getName();
                $isLeader = $m->isOrganizer();
                $roleLabel = $m->isOwner() ? 'Owner' : ($m->getMemberRole() === 'co_organizer' ? 'Co-Organizer' : 'Member');
                $roleCls = $m->isOwner() ? 'is-owner' : ($isLeader ? 'is-coorg' : '');
            ?>
                <div class="soc-member-card" data-mem-card data-role="<?= $isLeader ? 'leader' : 'member' ?>" data-search="<?= $e(strtolower($name . ' ' . $roleLabel)) ?>">
                    <span class="soc-av soc-av-lg <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($name, 0, 1))) ?></span>
                    <div class="soc-member-info">
                        <strong><?= $e($name) ?></strong>
                        <small>Joined <?= $e($m->getJoinedAt()->format('M Y')) ?></small>
                    </div>
                    <span class="soc-role-badge <?= $roleCls ?>"><?= $e($roleLabel) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="soc-empty-box" data-mem-empty hidden><p class="muted">No members match your filter.</p></div>
    <?php endif; ?>
</section>
