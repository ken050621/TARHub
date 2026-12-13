<?php
/** Author: TARHub Team (Module 2) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Proposal\Event $event */
/** @var bool $qaLocked */
/** @var bool $bookmarked */
/** @var list<\App\Entity\Discovery\EventComment> $comments */
/** @var list<\App\Entity\Discovery\EventReview> $reviews */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
$price = (float) $event->getTicketPrice();
$cover = $event->getCoverUrl() ?? tarhub_event_cover($event->getCategory()->getName(), $event->getMode());
?>
<article class="event-story">
<header class="event-story-hero">
    <figure><img src="<?= $e($cover) ?>" alt=""></figure>
    <div class="event-story-intro">
        <p class="event-story-date"><?= $e($event->getStartTime()->format('l, j F Y')) ?></p>
        <h1><?= $e($event->getTitle()) ?></h1>
        <p>Hosted by <a href="/societies/<?= $e($event->getSociety()->getId()) ?>"><?= $e($event->getSociety()->getName()) ?></a></p>
        <div class="event-story-tags">
            <span><?= $e($event->getCategory()->getName()) ?></span>
            <span><?= $event->isMembersOnly() ? 'Members only' : 'Open to all' ?></span>
        </div>
    <?php if ($authUser !== null): ?>
        <form action="/events/<?= $e($event->getId()) ?>/bookmark" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <button type="submit" class="btn btn-outline btn-pill">
                <?= tarhub_icon('heart', 'icon icon-sm') ?> <?= $bookmarked ? 'Saved' : 'Save event' ?>
            </button>
        </form>
    <?php endif; ?>
    </div>
</header>
<nav class="event-story-nav" aria-label="Event sections">
    <a href="#event-about" data-no-ajax>About</a>
    <a href="#event-qa" data-no-ajax>Q&amp;A <small><?= count($comments) ?></small></a>
    <a href="#event-reviews" data-no-ajax>Reviews <small><?= count($reviews) ?></small></a>
    <a href="#event-tickets" data-no-ajax>Tickets <?= tarhub_icon('ticket', 'icon icon-sm') ?></a>
</nav>
<div class="event-story-layout">
    <div class="event-story-content">
        <section id="event-about">
            <h2>About this event</h2>
            <p style="font-size:0.98rem;color:var(--ink-secondary);"><?= nl2br($e($event->getDescription())) ?></p>
        </section>

        <section id="event-qa">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="margin:0;">Event Q&A</h2>
                <span class="badge <?= $qaLocked ? 'badge-danger' : 'badge-success' ?>"><?= $qaLocked ? 'Closed' : 'Open' ?></span>
            </div>
            <?php if ($authUser !== null && !$qaLocked): ?>
                <form action="/events/<?= $e($event->getId()) ?>/qa" method="POST" style="margin-bottom:16px;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="form-group"><textarea aria-label="Your question" name="body" class="form-control" rows="2" required placeholder="Ask the organizer a question..."></textarea></div>
                    <button type="submit" class="btn btn-teal btn-sm">Post question</button>
                </form>
            <?php endif; ?>
            <?php if ($comments === []): ?>
                <p class="muted" style="margin:0;">No questions yet.</p>
            <?php else: ?>
                <?php foreach ($comments as $c): ?>
                    <div style="padding:11px 0;border-bottom:1px solid var(--border-rule);">
                        <strong><?= $e($c->getAuthor()->getName()) ?></strong>
                        <?php if ($c->isPinned()): ?><span class="badge badge-coral">Pinned</span><?php endif; ?>
                        <span class="muted mono" style="font-size:0.75rem;margin-left:6px;"><?= $e($c->getCreatedAt()->format('d M Y · H:i')) ?></span>
                        <p style="margin:4px 0 0;"><?= $e($c->getBody()) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section id="event-reviews">
            <h2>Verified attendee reviews</h2>
            <p class="muted" style="font-size:0.86rem;">Reviews come from attendees who checked in at this event.</p>
            <?php if ($reviews !== []): ?>
                <p class="event-story-score"><strong><?= number_format(array_sum(array_map(static fn ($review) => $review->getRating(), $reviews)) / count($reviews), 1) ?> / 5</strong> · <?= count($reviews) ?> verified <?= count($reviews) === 1 ? 'review' : 'reviews' ?></p>
            <?php else: ?>
                <p class="muted">No reviews yet.</p>
            <?php endif; ?>
            <?php if ($canReview): ?>
                <form action="/events/<?= $e($event->getId()) ?>/reviews" method="POST" style="margin-bottom:16px;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="grid-2" style="gap:10px;">
                        <select aria-label="Rating" name="rating" class="form-control">
                            <option value="5">5 / 5 — Excellent</option>
                            <option value="4">4 / 5 — Good</option>
                            <option value="3">3 / 5 — Average</option>
                            <option value="2">2 / 5 — Fair</option>
                            <option value="1">1 / 5 — Poor</option>
                        </select>
                        <input aria-label="Your review" name="comment" class="form-control" required maxlength="2000" placeholder="Share your takeaway...">
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-top:8px;">Submit verified review</button>
                </form>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
                <div style="padding:10px 0;border-bottom:1px solid var(--border-rule);">
                    <strong><?= $e($r->getReviewer()->getName()) ?></strong>
                    <span class="badge badge-warning mono"><?= $e($r->getRating()) ?>/5</span>
                    <p style="margin:4px 0 0;"><?= $e($r->getComment()) ?></p>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <aside id="event-tickets" class="card event-story-tickets">
        <h2>Tickets &amp; attendance</h2>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <span style="color:var(--brand-teal);margin-top:2px;"><?= tarhub_icon('calendar') ?></span>
                <div class="mono" style="font-size:0.86rem;">
                    <strong><?= $e($event->getStartTime()->format('D, d M Y')) ?></strong><br>
                    <?= $e($event->getStartTime()->format('H:i')) ?> – <?= $e($event->getEndTime()->format($event->getStartTime()->format('Y-m-d') === $event->getEndTime()->format('Y-m-d') ? 'H:i' : 'D, d M Y H:i')) ?> MYT
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <span style="color:var(--brand-teal);margin-top:2px;"><?= tarhub_icon('map-pin') ?></span>
                <div>
                    <strong><?= $e($event->getVenueName()) ?></strong><br>
                    <span class="muted" style="font-size:0.85rem;"><?= $e($event->getMode() === 'online' ? 'Online event' : ($event->getVenue()?->getBuilding() ?? '')) ?></span>
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <span style="color:var(--brand-teal);"><?= tarhub_icon('users') ?></span>
                <span class="tabular" style="font-size:0.88rem;">Capacity: <strong><?= $e($event->getCapacity()) ?> seats</strong></span>
            </div>
        </div>

        <div style="margin:18px 0;padding-top:16px;border-top:1px solid var(--border-rule);display:flex;justify-content:space-between;align-items:baseline;">
            <span class="muted" style="font-size:0.86rem;">Entry</span>
            <span class="mono" style="font-size:1.35rem;font-weight:800;color:<?= $price > 0 ? 'var(--ink)' : 'var(--sem-success)' ?>;">
                <?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free' ?>
            </span>
        </div>

        <?php if ($authUser !== null): ?>
            <form action="/events/<?= $e($event->getId()) ?>/rsvp" method="POST" data-no-ajax>
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <?php if ($price > 0): ?>
                    <div class="form-group"><input aria-label="Promo code" name="promo_code" class="form-control mono" placeholder="Promo code (e.g. TARUMT20)"></div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Buy ticket & attend</button>
                <?php else: ?>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Attend event (Free)</button>
                <?php endif; ?>
            </form>
            <a href="/events/<?= $e($event->getId()) ?>/scanner" class="btn btn-outline btn-sm" style="width:100%;margin-top:8px;">Organizer QR scanner</a>
        <?php else: ?>
            <a href="/login?redirect=<?= urlencode('/events/' . $event->getId()) ?>" class="btn btn-primary" style="width:100%;">
                <?= $price > 0 ? 'Log in to buy ticket' : 'Log in to attend' ?>
            </a>
        <?php endif; ?>
    </aside>
</div>
</article>
