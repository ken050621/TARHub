<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Auth\User $user */
/** @var \App\Pattern\Factory\AccountContextInterface $context */
/** @var list<array<string, mixed>> $history */
?>
<div class="page-header">
    <div style="display:flex;align-items:center;gap:16px;">
        <span class="avatar-circle" style="width:56px;height:56px;font-size:1.35rem;"><?= $e(strtoupper(substr($user->getName(), 0, 1))) ?></span>
        <div>
            <h1 style="margin:0 0 4px;"><?= $e($user->getName()) ?></h1>
            <p class="muted mono" style="margin:0;font-size:0.84rem;"><?= $e($user->getStudentId()) ?> · <?= $e($user->getEmail()) ?> · <?= $e(strtoupper($user->getAccountRole())) ?></p>
        </div>
    </div>
    <span class="badge badge-teal">Context: <?= $e($context->getContextType()) ?></span>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Profile & Interest Tags</h2>
        <form action="/profile" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="form-group"><label for="name">Full Name</label><input id="name" name="name" class="form-control" value="<?= $e($user->getName()) ?>" required></div>
            <div class="form-group"><label for="phone">Phone</label><input id="phone" name="phone" class="form-control" value="<?= $e($user->getPhone() ?? '') ?>"></div>
            <div class="form-group"><label for="bio">Bio</label><textarea id="bio" name="bio" class="form-control" rows="3"><?= $e($user->getBio() ?? '') ?></textarea></div>
            <div class="form-group"><label for="interest_tags">Interest Tags (comma-separated)</label><input id="interest_tags" name="interest_tags" class="form-control" value="<?= $e(implode(', ', $user->getInterestTags())) ?>"></div>
            <button type="submit" class="btn btn-teal">Save Profile</button>
        </form>
    </div>

    <div class="card">
        <?php if ($user->getAccountRole() !== 'admin'): ?>
            <h2>Verified Event Participation</h2>
            <?php if ($history === []): ?>
                <p class="muted">No verified event attendance yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Event</th><th>Checked In At</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr><td><?= $e($h['eventTitle'] ?? '') ?></td><td class="mono"><?= $e($h['checkedInAt'] ?? '') ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--border-rule);">
        <?php else: ?>
            <div>
        <?php endif; ?>
            <strong style="font-size:0.84rem;">Active Capabilities:</strong>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                <?php foreach ($context->getCapabilities() as $cap): ?><span class="badge mono"><?= $e($cap) ?></span><?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
