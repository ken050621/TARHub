<?php
/**
 * Manage Society Portal — Society Roster, Member Approvals & Co-Organizer Delegation.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var \App\Entity\Auth\SocietyMembership $myRole
 * @var list<\App\Entity\Auth\SocietyMembership> $roster
 * @var list<\App\Entity\Proposal\Event> $events
 * @var string $earningsTotal
 */
$sid = (int) $society->getId();
$activeCount = count(array_filter($roster, static fn ($m): bool => $m->getStatus() === 'active'));
$pendingCount = count(array_filter($roster, static fn ($m): bool => $m->getStatus() === 'pending'));
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'   => $society,
        'portalCtx' => $portalCtx,
        'activeNav' => 'society',
        'csrfToken' => $csrf(),
    ]) ?>

    <section class="portal-main">
        <div class="portal-header">
            <div>
                <div class="portal-eyebrow">Society Administration · <?= $e($society->getCategory()) ?></div>
                <h1>Manage Society</h1>
                <p>Review membership requests, delegate Co-Organizer permissions, and oversee <?= $e($society->getName()) ?>.</p>
            </div>
            <div class="portal-actions">
                <a href="/societies/<?= $sid ?>" class="btn btn-outline btn-sm">View Public Page</a>
                <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-create-event">+ Create Event</button>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Total Society Earnings (M4)</div>
                <div class="kpi-value" style="color:var(--sem-success);">RM <?= $e(number_format((float) $earningsTotal, 2)) ?></div>
                <div class="kpi-sub"><a href="/manage/<?= $sid ?>/treasury?tab=overview" style="color:var(--brand-accent);font-weight:700;">Open Treasury →</a></div>
            </div>
            <div class="kpi-card <?= $pendingCount > 0 ? 'kpi-alert' : '' ?>">
                <div class="kpi-label">Active Members</div>
                <div class="kpi-value"><?= $activeCount ?></div>
                <div class="kpi-sub"><span><?= $pendingCount ?> pending join request<?= $pendingCount === 1 ? '' : 's' ?></span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Society Events</div>
                <div class="kpi-value"><?= count($events) ?></div>
                <div class="kpi-sub"><a href="/manage/<?= $sid ?>/events" style="color:var(--brand-accent);font-weight:700;">Manage Events →</a></div>
            </div>
        </div>

        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:0.95rem;">Member Roster, Approvals &amp; Co-Organizer Delegation</strong>
                <span class="muted" style="font-size:0.78rem;"><?= count($roster) ?> total records</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Member</th><th>Status</th><th>Society Role</th><th style="text-align:right;">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($roster as $m): ?>
                        <tr>
                            <td>
                                <strong><?= $e($m->getUser()->getName()) ?></strong>
                                <div class="muted mono" style="font-size:0.76rem;"><?= $e($m->getUser()->getStudentId()) ?> · <?= $e($m->getUser()->getEmail()) ?></div>
                            </td>
                            <td>
                                <span class="kpi-pill <?= $m->getStatus() === 'active' ? 'green' : ($m->getStatus() === 'pending' ? 'amber' : 'red') ?>">
                                    <?= $e(ucfirst($m->getStatus())) ?>
                                </span>
                            </td>
                            <td><span class="badge"><?= $e(str_replace('_', ' ', ucfirst($m->getMemberRole()))) ?></span></td>
                            <td style="text-align:right;">
                                <?php if ($m->getStatus() === 'pending'): ?>
                                    <form action="/manage/<?= $sid ?>/members/<?= (int) $m->getId() ?>/review" method="POST" style="display:inline-flex;gap:6px;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <button name="decision" value="active" class="btn btn-primary btn-sm">Approve</button>
                                        <button name="decision" value="rejected" class="btn btn-outline btn-sm">Reject</button>
                                    </form>
                                <?php elseif ($myRole->isOwner() && $m->getStatus() === 'active' && $m->getMemberRole() !== 'owner'): ?>
                                    <form action="/manage/<?= $sid ?>/members/<?= (int) $m->getId() ?>/co-organizer" method="POST" style="display:inline;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <button name="grant" value="<?= $m->getMemberRole() === 'co_organizer' ? '0' : '1' ?>" class="btn btn-outline btn-sm">
                                            <?= $m->getMemberRole() === 'co_organizer' ? 'Revoke Co-Organizer' : 'Make Co-Organizer' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size:0.78rem;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
