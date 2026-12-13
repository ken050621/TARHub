<?php
/**
 * Society Community Tab 3: Approved Members Directory (Role Filter Pills + Live Search).
 * @var callable(mixed): string $e
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 */
$tones = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
$leadCount = count(array_filter($members, static fn ($m): bool => $m->isOrganizer()));
$regCount = count($members) - $leadCount;
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Approved Roster · <?= count($members) ?> Members</div>
        <h1>Society Members</h1>
        <p>Connect with approved members, Co-Organizers, and the Society Owner of <?= $e($society->getName()) ?>.</p>
    </div>
</div>

<div data-comm-members>
    <div class="me-toolbar">
        <div class="ms-tabs" style="margin:0;border:0;padding:0;" role="tablist" aria-label="Filter members by role">
            <button type="button" class="ms-tab active" data-cm-filter="all">All <span class="ms-tab-badge"><?= count($members) ?></span></button>
            <button type="button" class="ms-tab" data-cm-filter="leader">Leadership <span class="ms-tab-badge"><?= $leadCount ?></span></button>
            <button type="button" class="ms-tab" data-cm-filter="member">Members <span class="ms-tab-badge"><?= $regCount ?></span></button>
        </div>
        <label class="me-search-wrap">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" class="me-search" placeholder="Search name or student ID..." data-cm-search aria-label="Search members">
        </label>
    </div>

    <div class="comm-members-grid" data-member-grid>
        <?php foreach ($members as $idx => $m):
            $u = $m->getUser();
            $role = $m->getMemberRole();
            $isLeader = $m->isOrganizer();
            $roleLabel = $role === 'owner' ? 'Owner' : ($role === 'co_organizer' ? 'Co-Organizer' : 'Member');
            $roleCls = $role === 'owner' ? 'is-owner' : ($isLeader ? 'is-coorg' : '');
        ?>
            <div class="comm-member-card" data-cm-card data-role="<?= $isLeader ? 'leader' : 'member' ?>" data-search="<?= $e(strtolower($u->getName() . ' ' . $u->getStudentId() . ' ' . $roleLabel)) ?>">
                <span class="soc-av soc-av-lg <?= $tones[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($u->getName(), 0, 1))) ?></span>
                <div style="min-width:0;flex:1;">
                    <strong style="display:block;font-size:0.92rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($u->getName()) ?></strong>
                    <div class="mono muted" style="font-size:0.75rem;"><?= $e($u->getStudentId()) ?> · Joined <?= $e($m->getJoinedAt()->format('M Y')) ?></div>
                </div>
                <span class="soc-role-badge <?= $roleCls ?>"><?= $e($roleLabel) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card ms-photo-empty" data-cm-empty hidden style="margin-top:12px;">
        <p class="muted">No members match your filter or search.</p>
    </div>
</div>
