<?php
/** @var array<string, mixed>|null $authUser */
require_once __DIR__ . '/icons.php';
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand-tagline">
                <?= tarhub_logo(true, 28) ?>
                <span class="footer-tagline-text">
                    The <span style="color:var(--brand-primary);">people</span> platform
                    <svg class="footer-sparkle" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15z"/></svg>
                </span>
            </div>
            <div class="footer-top-cta">
                <span>Create your own TARHub society.</span>
                <a href="<?= $authUser !== null ? '/societies/create' : '/register' ?>" class="footer-cta-link">
                    <?= $authUser !== null ? 'Get Started' : 'Sign Up' ?> →
                </a>
            </div>
        </div>

        <div class="footer-cols">
            <div>
                <h4>Your account</h4>
                <?php if ($authUser !== null): ?>
                    <a href="/home">My Home Feed</a>
                    <a href="/profile">Profile &amp; Interests</a>
                    <a href="/tickets">My Tickets &amp; QR</a>
                    <a href="/claims/my">My Expense Claims</a>
                    <a href="/chat">Society Group Chat</a>
                    <a href="/notifications">Notifications</a>
                <?php else: ?>
                    <a href="/register">Sign up</a>
                    <a href="/login">Log in</a>
                    <a href="/events">Browse Events</a>
                    <a href="/societies">Browse Societies</a>
                <?php endif; ?>
            </div>

            <div>
                <h4>Discover</h4>
                <a href="/events">All Events</a>
                <a href="/societies">Campus Societies</a>
                <a href="/events?location=TARUMT">TAR UMT Setapak</a>
                <a href="/events?mode=online&location=Online+Events">Online Events</a>
                <a href="/events?category=Technology&location=All+Locations">Technology</a>
                <a href="/events?category=Music&location=All+Locations">Music</a>
                <a href="/events?category=Career+%26+Business&location=All+Locations">Career &amp; Business</a>
            </div>

            <div>
                <h4>Organize</h4>
                <a href="/societies/create">Start a Society</a>
                <a href="/manage">Manage Society Portal</a>
                <a href="/events?access=members_only&location=All+Locations">Members-Only Events</a>
                <?php if ($authUser !== null && ($authUser['account_role'] ?? '') === 'admin'): ?>
                    <a href="/admin">Admin Console</a>
                <?php endif; ?>
            </div>

            <div>
                <h4>Campus Hubs</h4>
                <div class="footer-badges" style="flex-direction:column;">
                    <a href="/events?location=TARUMT" class="footer-store-badge">
                        <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
                        <span>
                            <small>Main Campus</small>
                            <strong>TAR UMT Setapak, KL</strong>
                        </span>
                    </a>
                    <a href="/events?mode=online&location=Online+Events" class="footer-store-badge">
                        <?= tarhub_icon('calendar', 'icon icon-sm') ?>
                        <span>
                            <small>Virtual Access</small>
                            <strong>Online Events Hub</strong>
                        </span>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-bottom footer-bottom-clean">
            <div>
                <p class="footer-copyright">
                    © <?= date('Y') ?> TARHub · Tunku Abdul Rahman University of Management and Technology · Jalan Genting Kelang, Setapak, 53300 Kuala Lumpur.
                </p>
                <div class="footer-made" style="margin-top:6px;">
                    Made with <span style="color:var(--brand-primary);" aria-hidden="true">♥</span> for <strong>TAR UMT Students</strong>
                </div>
            </div>
            <span class="footer-tech-pill mono">Pure PHP 8.4 · Doctrine ORM 3 · IFA REST v1</span>
        </div>
    </div>
</footer>
