<?php
/**
 * Profile Tab 2: My Societies & Roles.
 * @var callable(mixed): string $e
 * @var list<\App\Entity\Auth\SocietyMembership> $activeSocieties
 * @var list<\App\Entity\Auth\SocietyMembership> $pendingSocieties
 */
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Campus Memberships · Roles &amp; Access</div>
        <h1>My Societies &amp; Roles</h1>
        <p>Jump straight into your joined Society Communities or open the Manage Society portal where you organize.</p>
    </div>
    <div class="portal-actions">
        <a href="/societies" class="btn btn-outline btn-sm btn-pill">Explore Societies</a>
        <a href="/societies/create" class="btn btn-primary btn-sm btn-pill">+ Start a Society</a>
    </div>
</div>

<?php if ($activeSocieties === []): ?>
    <div class="card" style="text-align:center;padding:44px 20px;">
        <h3 style="margin:0 0 6px;">No active society memberships yet</h3>
        <p class="muted" style="margin:0 auto 16px;max-width:420px;font-size:0.88rem;">Join an approved TAR UMT society to unlock its group chat, members-only events, and reimbursement claims.</p>
        <a href="/societies" class="btn btn-dark btn-sm btn-pill">Browse Campus Societies →</a>
    </div>
<?php else: ?>
    <div class="grid-2" style="margin-bottom:22px;">
        <?php foreach ($activeSocieties as $m):
            $soc = $m->getSociety();
            $sid = (int) $soc->getId();
            $role = $m->getMemberRole();
            $roleLbl = $role === 'owner' ? 'Society Owner' : ($role === 'co_organizer' ? 'Co-Organizer' : 'Approved Member');
            $pillCls = $role === 'owner' ? 'red' : ($role === 'co_organizer' ? 'blue' : 'green');
        ?>
            <div class="card profile-soc-item">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                    <span class="comm-member-avatar"><?= $e(strtoupper(substr($soc->getName(), 0, 1))) ?></span>
                    <div style="min-width:0;flex:1;">
                        <strong style="display:block;font-size:0.98rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($soc->getName()) ?></strong>
                        <div class="muted" style="font-size:0.78rem;"><?= $e($soc->getCategory()) ?> · Joined <?= $e($m->getJoinedAt()->format('d M Y')) ?></div>
                    </div>
                    <span class="kpi-pill <?= $pillCls ?>"><?= $e($roleLbl) ?></span>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:10px;border-top:1px solid var(--border-subtle);">
                    <a href="/community/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Enter Community →</a>
                    <?php if ($m->isOrganizer()): ?>
                        <a href="/manage/<?= $sid ?>" class="btn btn-outline btn-sm btn-pill">Manage Portal</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($pendingSocieties !== []): ?>
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1rem;">Pending Join Requests (<?= count($pendingSocieties) ?>)</h2>
        <?php foreach ($pendingSocieties as $m): $soc = $m->getSociety(); ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid var(--border-subtle);gap:10px;">
                <div>
                    <a href="/societies/<?= (int) $soc->getId() ?>" style="font-weight:700;color:var(--ink);"><?= $e($soc->getName()) ?></a>
                    <div class="muted" style="font-size:0.78rem;">Requested <?= $e($m->getJoinedAt()->format('d M Y')) ?> · Awaiting Society Owner approval</div>
                </div>
                <span class="kpi-pill amber">Pending</span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
