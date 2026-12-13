<?php
/**
 * TARHub Personal Profile & Account Hub (4-Tab Impeccable Workspace).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\User $user
 * @var \App\Pattern\Factory\AccountContextInterface $context
 * @var list<array<string, mixed>> $history
 * @var list<\App\Entity\Auth\SocietyMembership> $memberships
 * @var list<\App\Entity\Discovery\Category> $categories
 * @var int $upcomingCount
 * @var int $savedCount
 * @var string $activeTab
 */
require_once dirname(__DIR__) . '/_component/icons.php';
$activeSocieties = array_values(array_filter(
    $memberships,
    static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->getStatus() === 'active'
));
$pendingSocieties = array_values(array_filter(
    $memberships,
    static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->getStatus() === 'pending'
));
$ctxLabel = match ($context->getContextType()) {
    'admin'         => 'TAR UMT Admin',
    'society_owner' => 'Society Organizer',
    default         => 'TAR UMT Member',
};
$initials = strtoupper(substr($user->getName(), 0, 1));
?>
<div class="profile-hero">
    <div class="profile-hero-top">
        <div class="profile-identity">
            <span class="profile-avatar-xl"><?= $e($initials) ?></span>
            <div style="min-width:0;">
                <div class="profile-badges-row">
                    <span class="profile-role-pill"><?= $e($ctxLabel) ?></span>
                    <span class="profile-status-dot">● <?= $e(ucfirst($user->getStatus())) ?></span>
                </div>
                <h1 class="profile-hero-name"><?= $e($user->getName()) ?></h1>
                <div class="profile-hero-meta mono">
                    <span><?= $e($user->getStudentId()) ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?= $e($user->getEmail()) ?></span>
                    <span aria-hidden="true">·</span>
                    <span>Joined <?= $e($user->getCreatedAt()->format('M Y')) ?></span>
                </div>
            </div>
        </div>
        <div class="profile-hero-actions">
            <a href="/tickets" class="btn btn-outline btn-sm btn-pill"><?= tarhub_icon('ticket', 'icon icon-sm') ?> My Tickets</a>
            <a href="/community" class="btn btn-dark btn-sm btn-pill"><?= tarhub_icon('users', 'icon icon-sm') ?> Communities</a>
        </div>
    </div>

    <div class="profile-stats-bar">
        <a href="/profile?tab=societies" class="profile-stat">
            <span class="profile-stat-val mono"><?= count($activeSocieties) ?></span>
            <span class="profile-stat-lbl">Joined Societies</span>
        </a>
        <a href="/home?tab=going" class="profile-stat">
            <span class="profile-stat-val mono"><?= $upcomingCount ?></span>
            <span class="profile-stat-lbl">Upcoming Events</span>
        </a>
        <a href="/profile?tab=participation" class="profile-stat">
            <span class="profile-stat-val mono"><?= count($history) ?></span>
            <span class="profile-stat-lbl">Verified Attended</span>
        </a>
        <a href="/home?tab=saved" class="profile-stat">
            <span class="profile-stat-val mono"><?= $savedCount ?></span>
            <span class="profile-stat-lbl">Saved Events</span>
        </a>
    </div>
</div>

<div class="portal-shell">
    <aside class="portal-sidebar" aria-label="Profile sections">
        <div class="portal-rail">
            <div class="portal-rail-section">
                <div class="portal-nav-label">Account &amp; Profile</div>
                <a href="/profile?tab=general" class="portal-nav-item <?= $activeTab === 'general' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <?= tarhub_icon('user', 'icon icon-sm') ?>
                        <span>Personal Details</span>
                    </span>
                </a>
                <a href="/profile?tab=societies" class="portal-nav-item <?= $activeTab === 'societies' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <?= tarhub_icon('users', 'icon icon-sm') ?>
                        <span>My Societies</span>
                    </span>
                    <span class="comm-nav-count"><?= count($activeSocieties) ?></span>
                </a>
                <?php if (!$user->isAdmin()): ?>
                    <a href="/profile?tab=participation" class="portal-nav-item <?= $activeTab === 'participation' ? 'active' : '' ?>">
                        <span class="portal-nav-left">
                            <?= tarhub_icon('check', 'icon icon-sm') ?>
                            <span>Event Participation</span>
                        </span>
                        <span class="comm-nav-count"><?= count($history) ?></span>
                    </a>
                <?php endif; ?>
                <a href="/profile?tab=security" class="portal-nav-item <?= $activeTab === 'security' ? 'active' : '' ?>">
                    <span class="portal-nav-left">
                        <?= tarhub_icon('shield', 'icon icon-sm') ?>
                        <span>Account &amp; Security</span>
                    </span>
                </a>
            </div>
            <div class="portal-rail-foot">
                <form action="/logout" method="POST">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="portal-nav-item" style="color:var(--brand-primary);">
                        <span class="portal-nav-left">
                            <?= tarhub_icon('logout', 'icon icon-sm') ?>
                            <span>Sign out</span>
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <section class="portal-main">
        <?php if ($activeTab === 'societies'): ?>
            <?= $view->renderPartial('_component/profile_societies', [
                'activeSocieties'  => $activeSocieties,
                'pendingSocieties' => $pendingSocieties,
            ]) ?>
        <?php elseif ($activeTab === 'participation' && !$user->isAdmin()): ?>
            <?= $view->renderPartial('_component/profile_participation', [
                'history' => $history,
            ]) ?>
        <?php elseif ($activeTab === 'security'): ?>
            <?= $view->renderPartial('_component/profile_security', [
                'user'    => $user,
                'context' => $context,
            ]) ?>
        <?php else: ?>
            <?= $view->renderPartial('_component/profile_general', [
                'user'       => $user,
                'categories' => $categories,
            ]) ?>
        <?php endif; ?>
    </section>
</div>
