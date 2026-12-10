<?php
/**
 * Society Community Tab 3: Approved Members Directory.
 * @var callable(mixed): string $e
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 */
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Approved Roster · <?= count($members) ?> Members</div>
        <h1>Society Members</h1>
        <p>Connect with approved members, Co-Organizers, and the Society Owner of <?= $e($society->getName()) ?>.</p>
    </div>
    <div class="portal-actions">
        <input type="search" class="input" placeholder="Search member name or ID..." data-member-search style="width:230px;padding:7px 12px;font-size:0.84rem;">
    </div>
</div>

<div class="comm-members-grid" data-member-grid>
    <?php foreach ($members as $m):
        $u = $m->getUser();
        $role = $m->getMemberRole();
        $roleLabel = $role === 'owner' ? 'Society Owner' : ($role === 'co_organizer' ? 'Co-Organizer' : 'Member');
        $pillCls = $role === 'owner' ? 'red' : ($role === 'co_organizer' ? 'blue' : 'green');
    ?>
        <div class="comm-member-card" data-member-item="<?= $e(strtolower($u->getName() . ' ' . $u->getStudentId() . ' ' . $roleLabel)) ?>">
            <span class="comm-member-avatar"><?= $e(strtoupper(substr($u->getName(), 0, 1))) ?></span>
            <div style="min-width:0;flex:1;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                    <strong style="font-size:0.92rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($u->getName()) ?></strong>
                    <span class="kpi-pill <?= $pillCls ?>"><?= $e($roleLabel) ?></span>
                </div>
                <div class="mono muted" style="font-size:0.76rem;margin-top:2px;"><?= $e($u->getStudentId()) ?></div>
                <div class="muted" style="font-size:0.74rem;margin-top:4px;">Joined <?= $e($m->getJoinedAt()->format('d M Y')) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
