<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
$eyeSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
?>
<div class="auth-shell">
    <div class="auth-form-pane">
        <div class="auth-form-inner">
            <div class="auth-head">
                <h1>Create an Account</h1>
                <p class="auth-lead">Join now to discover events and societies from day one.</p>
            </div>

            <form action="/register" method="POST" data-register-form>
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">

                <div class="form-group">
                    <label for="reg_name">Name</label>
                    <div class="auth-input-wrap">
                        <input id="reg_name" name="name" type="text" class="form-control" required autocomplete="name" placeholder="Your name">
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_email">Email</label>
                    <div class="auth-input-wrap">
                        <input id="reg_email" name="email" type="email" class="form-control" required autocomplete="email" placeholder="you@example.com" data-check-email>
                    </div>
                    <div class="auth-field-hint" data-email-hint></div>
                </div>

                <div class="form-group">
                    <label for="reg_password">Password</label>
                    <div class="auth-input-wrap">
                        <input id="reg_password" name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters" data-reg-pass>
                        <button type="button" class="auth-eye-btn" data-toggle-pass="reg_password" aria-label="Show password"><?= $eyeSvg ?></button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_confirm">Confirm Password</label>
                    <div class="auth-input-wrap">
                        <input id="reg_confirm" name="confirm_password" type="password" class="form-control" required minlength="8" autocomplete="new-password" placeholder="Re-enter your password" data-reg-confirm>
                        <button type="button" class="auth-eye-btn" data-toggle-pass="reg_confirm" aria-label="Show confirm password"><?= $eyeSvg ?></button>
                    </div>
                    <div class="auth-field-hint" data-confirm-hint></div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn" data-reg-submit>Register</button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="/login">Sign In.</a>
            </p>
        </div>
    </div>

    <div class="auth-visual-pane">
        <img src="/static/images/illustrations/signup_people.webp" alt="TARHub sign up illustration">
    </div>
</div>
