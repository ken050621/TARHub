<?php
/**
 * Manage Society Portal — Member Roster, Edit Society Details, and Capacity & Committee Roles.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var \App\Entity\Auth\SocietyMembership $myRole
 * @var list<\App\Entity\Auth\SocietyMembership> $roster
 * @var list<\App\Entity\Proposal\Event> $events
 * @var list<string> $categories
 * @var string $activeSection
 * @var string $earningsTotal
 */
require_once dirname(__DIR__) . '/_component/icons.php';
$sid = (int) $society->getId();
$activeCount = count(array_filter($roster, static fn ($m): bool => $m->getStatus() === 'active'));
$pendingCount = count(array_filter($roster, static fn ($m): bool => $m->getStatus() === 'pending'));
$roleQuotas = $society->getRoleQuotas();
$roleNames = array_keys($roleQuotas);
$roleFieldCount = max(5, count($roleNames));
$albumPhotos = $albumPhotos ?? [];
$sec = in_array($activeSection ?? 'roster', ['roster', 'profile', 'photos', 'roles'], true) ? $activeSection : 'roster';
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
                <p>Manage members, update your society's public profile &amp; cover photo, and configure committee roles for <?= $e($society->getName()) ?>.</p>
            </div>
            <div class="portal-actions">
                <a href="/societies/<?= $sid ?>" class="btn btn-outline btn-sm">View Public Page ↗</a>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Total Society Earnings</div>
                <div class="kpi-value" style="color:var(--sem-success);">RM <?= $e(number_format((float) $earningsTotal, 2)) ?></div>
                <div class="kpi-sub"><a href="/manage/<?= $sid ?>/treasury?tab=overview" style="color:var(--brand-accent);font-weight:700;">Open Treasury →</a></div>
            </div>
            <div class="kpi-card <?= $pendingCount > 0 ? 'kpi-alert' : '' ?>">
                <div class="kpi-label">Active Members</div>
                <div class="kpi-value"><?= $activeCount ?></div>
                <div class="kpi-sub"><span><?= $pendingCount ?> pending join request<?= $pendingCount === 1 ? '' : 's' ?> · Limit: <?= $society->getMaxMembers() === null ? 'No limit' : $e($society->getMaxMembers()) ?></span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Society Events</div>
                <div class="kpi-value"><?= count($events) ?></div>
                <div class="kpi-sub"><a href="/manage/<?= $sid ?>/events" style="color:var(--brand-accent);font-weight:700;">Manage Events →</a></div>
            </div>
        </div>

        <nav class="ms-tabs" aria-label="Manage society sections">
            <a href="/manage/<?= $sid ?>" class="ms-tab <?= $sec === 'roster' ? 'active' : '' ?>">
                <span>Member Roster</span>
                <?php if ($pendingCount > 0): ?><span class="ms-tab-badge is-alert"><?= $pendingCount ?></span><?php else: ?><span class="ms-tab-badge"><?= count($roster) ?></span><?php endif; ?>
            </a>
            <a href="/manage/<?= $sid ?>?section=profile" class="ms-tab <?= $sec === 'profile' ? 'active' : '' ?>">
                <span>Edit Society Details</span>
            </a>
            <a href="/manage/<?= $sid ?>?section=photos" class="ms-tab <?= $sec === 'photos' ? 'active' : '' ?>">
                <span>Photo Album</span>
                <span class="ms-tab-badge"><?= count($albumPhotos) ?></span>
            </a>
            <a href="/manage/<?= $sid ?>?section=roles" class="ms-tab <?= $sec === 'roles' ? 'active' : '' ?>">
                <span>Capacity &amp; Roles</span>
            </a>
        </nav>

        <?php if ($sec === 'profile'): ?>
            <?php require __DIR__ . '/_manage_profile.php'; ?>
        <?php elseif ($sec === 'photos'): ?>
            <?php require __DIR__ . '/_manage_photos.php'; ?>
        <?php elseif ($sec === 'roles'): ?>
            <div class="card ms-form-card">
                <div class="ms-card-head">
                    <div>
                        <h2>Membership Capacity &amp; Committee Roles</h2>
                        <p class="muted">Set an optional active-member cap and define custom committee roles with available slots.</p>
                    </div>
                </div>
                <form action="/manage/<?= $sid ?>/settings" method="POST">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="ms-field" style="max-width:260px;">
                        <label for="max-members">Maximum Active Members</label>
                        <input id="max-members" class="form-control" type="number" min="1" name="max_members" value="<?= $e($society->getMaxMembers()) ?>" placeholder="No limit">
                    </div>
                    <div class="ms-role-grid">
                        <?php for ($i = 0; $i < $roleFieldCount; $i++): $rName = $roleNames[$i] ?? ''; $rSlots = $rName !== '' ? $roleQuotas[$rName] : ''; ?>
                            <div class="ms-role-card">
                                <label>Role name</label>
                                <input class="form-control" name="role_name[]" maxlength="80" value="<?= $e($rName) ?>" placeholder="e.g. Secretary">
                                <label>Available slots</label>
                                <input class="form-control" type="number" min="1" name="role_slots[]" value="<?= $e($rSlots) ?>" placeholder="e.g. 2">
                            </div>
                        <?php endfor; ?>
                    </div>
                    <div class="ms-form-foot">
                        <span class="muted" style="font-size:0.78rem;">Leave blank rows empty to remove unused roles.</span>
                        <button class="btn btn-primary btn-sm btn-pill">Save Capacity &amp; Roles</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card" style="padding:0;overflow:hidden;">
                <div class="ms-roster-head">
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
                                <td>
                                    <span class="badge"><?= $e(str_replace('_', ' ', ucfirst($m->getMemberRole()))) ?></span>
                                    <?php if ($m->getStatus() === 'active' && $m->getMemberRole() !== 'owner'): ?>
                                        <form action="/manage/<?= $sid ?>/members/<?= (int) $m->getId() ?>/role" method="POST" class="ms-role-assign">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                            <select class="form-control" name="member_role" aria-label="Committee role for <?= $e($m->getUser()->getName()) ?>">
                                                <option value="member" <?= $m->getMemberRole() === 'member' ? 'selected' : '' ?>>Member</option>
                                                <?php if ($m->getMemberRole() === 'co_organizer' || $myRole->isOwner()): ?><option value="co_organizer" <?= $m->getMemberRole() === 'co_organizer' ? 'selected' : '' ?>>Co-Organizer</option><?php endif; ?>
                                                <?php foreach ($roleQuotas as $roleName => $quota): ?>
                                                    <option value="<?= $e($roleName) ?>" <?= $m->getMemberRole() === $roleName ? 'selected' : '' ?>><?= $e($roleName) ?> (<?= $e($quota) ?> slots)</option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-outline btn-sm">Set</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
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
        <?php endif; ?>
    </section>
</div>
