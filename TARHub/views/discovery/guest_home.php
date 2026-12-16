<?php
/** @var callable(mixed): string $e */
/** @var \App\Core\View $view */
/** @var list<array<string, mixed>> $inPerson */
/** @var list<array<string, mixed>> $online */
/** @var list<\App\Entity\Discovery\Category> $categories */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';
?>
<section class="hero-editorial">
    <div class="hero-collage">
        <div class="hero-photo-card">
            <img src="/static/images/event_hackathon.jpg" alt="TAR UMT students collaborating at a campus hackathon">
            <span class="hero-sticker"><span class="hero-sticker-dot"></span> Setapak · 24h Buildathon</span>
        </div>
    </div>
    <div class="hero-center">
        <h1>The <?= tarhub_inline_illust('people') ?> campus platform. Where <?= tarhub_inline_illust('heart') ?> interests become friendships.</h1>
        <p>Discover TAR UMT student societies, hands-on workshops, hackathons, and club nights happening across Setapak campus and online.</p>
        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
            <a href="/register" class="btn btn-dark btn-pill">Join TARHub</a>
            <a href="/events" class="btn btn-outline btn-pill">Explore Events</a>
        </div>
    </div>
    <div class="hero-collage">
        <div class="hero-photo-card">
            <img src="/static/images/event_acoustic.jpg" alt="TAR UMT students at an evening acoustic jam session">
            <span class="hero-sticker"><span class="hero-sticker-dot hero-sticker-dot-indigo"></span> Acoustic &amp; Music Club</span>
        </div>
    </div>
</section>

<section class="section-space" data-card-slider-wrap>
    <div class="page-header" style="margin-bottom:14px;">
        <div>
            <h2>Events near TAR UMT, Setapak</h2>
            <p class="muted" style="margin:0;">In-person workshops, hackathons, and society meetups on campus.</p>
        </div>
        <div class="slider-head-actions">
            <a href="/events?mode=on-campus" class="slider-see-all">See all <?= tarhub_icon('arrow-right', 'icon icon-sm') ?></a>
            <div class="slider-pill-ctrl">
                <button type="button" class="card-slider-nav" aria-label="Scroll events left" data-slider-prev disabled>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <span class="slider-pill-div" aria-hidden="true"></span>
                <button type="button" class="card-slider-nav" aria-label="Scroll events right" data-slider-next>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>
    </div>
    <div class="card-slider-stage" data-slider-stage>
        <div class="card-slider-track" data-card-slider>
            <?php foreach (array_slice($inPerson, 0, 15) as $ev): ?>
                <div class="card-slider-item"><?= $view->renderPartial('_component/event_card', ['ev' => $ev]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="slider-progress" data-slider-bar hidden><div class="slider-progress-fill" data-slider-fill></div></div>
</section>

<?php if ($online !== []): ?>
<section class="section-space" data-card-slider-wrap>
    <div class="page-header" style="margin-bottom:14px;">
        <div>
            <h2>Upcoming online events</h2>
            <p class="muted" style="margin:0;">Live alumni AMAs, career clinics, and virtual tech talks.</p>
        </div>
        <div class="slider-head-actions">
            <a href="/events?mode=online" class="slider-see-all">See all <?= tarhub_icon('arrow-right', 'icon icon-sm') ?></a>
            <div class="slider-pill-ctrl">
                <button type="button" class="card-slider-nav" aria-label="Scroll online events left" data-slider-prev disabled>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <span class="slider-pill-div" aria-hidden="true"></span>
                <button type="button" class="card-slider-nav" aria-label="Scroll online events right" data-slider-next>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>
    </div>
    <div class="card-slider-stage" data-slider-stage>
        <div class="card-slider-track" data-card-slider>
            <?php foreach (array_slice($online, 0, 12) as $ev): ?>
                <div class="card-slider-item"><?= $view->renderPartial('_component/event_card', ['ev' => $ev]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="slider-progress" data-slider-bar hidden><div class="slider-progress-fill" data-slider-fill></div></div>
</section>
<?php endif; ?>

<section class="section-space cta-band" style="justify-content:center;text-align:center;flex-direction:column;gap:14px;padding:44px 28px;">
    <div style="display:inline-flex;align-items:center;gap:8px;"><?= tarhub_inline_illust('spark') ?></div>
    <h2 style="font-size:1.85rem;margin:0;">Join TARHub with your TAR UMT email</h2>
    <p class="muted" style="margin:0;max-width:52ch;">RSVP in one click, unlock society group chats, and get signed QR passes for campus entry — completely free for TAR UMT students.</p>
    <a href="/register" class="btn btn-dark btn-pill" style="margin-top:6px;">Sign up — it's free</a>
</section>

<section class="section-space">
    <div class="page-header" style="margin-bottom:16px;">
        <h2 style="margin:0;">Explore top categories</h2>
        <a href="/events?location=All+Locations" style="font-weight:700;font-size:0.9rem;display:inline-flex;align-items:center;gap:5px;">
            See all categories <?= tarhub_icon('arrow-right', 'icon icon-sm') ?>
        </a>
    </div>
    <div class="cat-carousel-wrap" data-cat-rail-wrap>
        <button type="button" class="cat-rail-nav prev" aria-label="Scroll categories left" data-rail-prev hidden>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div class="cat-illust-carousel" data-cat-rail>
            <?php
            $skipAliases = ['career', 'cultural', 'sports', 'design'];
            foreach ($categories as $cat):
                if (in_array(strtolower($cat->getName()), $skipAliases, true)) {
                    continue;
                }
                $art = tarhub_category_illust($cat->getName());
            ?>
                <a class="cat-illust-card" style="--cat-accent:<?= $e($art['accent']) ?>;" href="/events?category=<?= urlencode($cat->getName()) ?>&location=All+Locations">
                    <span class="cat-illust-title"><?= $e($cat->getName()) ?></span>
                    <span class="cat-illust-art"><?= $art['svg'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <button type="button" class="cat-rail-nav next" aria-label="Scroll categories right" data-rail-next>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </button>
    </div>
</section>

<section class="section-space" style="border-top:1px solid var(--border-rule);padding-top:36px;">
    <h2 style="margin-bottom:20px;text-align:center;">How TARHub works</h2>
    <div class="grid-3">
        <div class="how-card">
            <div style="flex-shrink:0;"><?= tarhub_step_illust('discover') ?></div>
            <div>
                <h3>Discover events and societies</h3>
                <p>Browse upcoming campus events and official TAR UMT societies freely before signing in.</p>
            </div>
        </div>
        <div class="how-card">
            <div style="flex-shrink:0;"><?= tarhub_step_illust('people') ?></div>
            <div>
                <h3>Find your campus people</h3>
                <p>Join societies, chat with approved members, and check in smoothly with signed QR passes.</p>
            </div>
        </div>
        <div class="how-card">
            <div style="flex-shrink:0;"><?= tarhub_step_illust('group') ?></div>
            <div>
                <h3>Start &amp; manage a society</h3>
                <p>Submit a society draft for Admin approval to unlock the Manage Society portal, events, and treasury.</p>
            </div>
        </div>
    </div>
</section>
