<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var string|null $redirect */
$eyeSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
?>
<div class="auth-shell">
    <div class="auth-form-pane">
        <div class="auth-form-inner">
            <div class="auth-head">
                <h1>Welcome Back</h1>
                <p class="auth-lead">Sign in to access your TARHub events, societies, and chats.</p>
            </div>

            <form action="/login" method="POST">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <input type="hidden" name="redirect" value="<?= $e($redirect ?? '/home') ?>">

                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="auth-input-wrap">
                        <input id="email" name="email" type="email" class="form-control" required autocomplete="email" placeholder="you@example.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="auth-input-wrap">
                        <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password" placeholder="Enter your password">
                        <button type="button" class="auth-eye-btn" data-toggle-pass="password" aria-label="Show password"><?= $eyeSvg ?></button>
                    </div>
                </div>

                <div class="auth-row-between">
                    <label class="auth-check">
                        <input type="checkbox" checked> Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn">Sign In</button>
            </form>

            <p class="auth-switch">
                Don't have an account? <a href="/register">Sign Up.</a>
            </p>
        </div>
    </div>

    <div class="auth-visual-pane">
        <img src="/static/images/illustrations/step_people.jpg" alt="TARHub campus community illustration">
    </div>
</div>
