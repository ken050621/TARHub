<?php
/**
 * Profile Tab 4: Account & Security (Argon2id Change Password + Capabilities).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\User $user
 * @var \App\Pattern\Factory\AccountContextInterface $context
 */
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Security · Argon2id + Session Regeneration</div>
        <h1>Account &amp; Security</h1>
        <p>Update your password and inspect your active TARHub role capabilities.</p>
    </div>
</div>

<div class="profile-form-stack">
    <div class="card">
        <h2 style="margin:0 0 4px;font-size:1.06rem;">Change Password</h2>
        <p class="muted" style="margin:0 0 16px;font-size:0.83rem;">Use at least 8 characters. Updating your password automatically rotates your session ID.</p>

        <form action="/profile/password" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="form-row">
                <label for="pw-cur">Current Password</label>
                <div class="profile-pw-wrap">
                    <input id="pw-cur" name="current_password" type="password" class="input" required autocomplete="current-password">
                    <button type="button" class="profile-pw-toggle" data-toggle-pass="pw-cur">Show</button>
                </div>
            </div>
            <div class="grid-2">
                <div class="form-row">
                    <label for="pw-new">New Password</label>
                    <div class="profile-pw-wrap">
                        <input id="pw-new" name="new_password" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Min. 8 characters">
                        <button type="button" class="profile-pw-toggle" data-toggle-pass="pw-new">Show</button>
                    </div>
                </div>
                <div class="form-row">
                    <label for="pw-cfm">Confirm New Password</label>
                    <div class="profile-pw-wrap">
                        <input id="pw-cfm" name="confirm_password" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Re-enter new password">
                        <button type="button" class="profile-pw-toggle" data-toggle-pass="pw-cfm">Show</button>
                    </div>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:6px;">
                <button type="submit" class="btn btn-dark btn-sm btn-pill">Update Password</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <div>
                <h2 style="margin:0 0 2px;font-size:1.04rem;">Active Role &amp; Capabilities</h2>
                <div class="muted" style="font-size:0.82rem;">Account Type: <strong><?= $e(strtoupper($user->getAccountRole())) ?></strong> · Context: <span class="mono"><?= $e($context->getContextType()) ?></span></div>
            </div>
            <form action="/logout" method="POST">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <button type="submit" class="btn btn-outline btn-sm btn-pill" style="color:var(--brand-primary);">Log out</button>
            </form>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:7px;">
            <?php foreach ($context->getCapabilities() as $cap): ?>
                <span class="kpi-pill blue"><?= $e(ucwords(str_replace('_', ' ', $cap))) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</div>
