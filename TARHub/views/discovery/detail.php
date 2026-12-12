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
<div class="page-header">
    <div>
        <h1 style="font-size:2.1rem;"><?= $e($event->getTitle()) ?></h1>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:6px;">
            <span class="muted">Hosted by <a href="/societies/<?= $e($event->getSociety()->getId()) ?>" style="font-weight:700;"><?= $e($event->getSociety()->getName()) ?></a></span>
            <span class="badge badge-teal"><?= $e($event->getCategory()->getName()) ?></span>
            <span class="badge <?= $event->isMembersOnly() ? 'badge-coral' : 'badge-success' ?>"><?= $event->isMembersOnly() ? 'Members Only' : 'Open to All Users' ?></span>
        </div>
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

<div class="split-detail">
    <div style="display:flex;flex-direction:column;gap:24px;">
        <div style="border-radius:var(--radius-xl);overflow:hidden;border:1px solid var(--border-rule);aspect-ratio:16/9;">
            <img src="<?= $e($cover) ?>" alt="<?= $e($event->getTitle()) ?>" style="width:100%;height:100%;object-fit:cover;">
        </div>

        <section>
            <h2>Details</h2>
            <p style="font-size:0.98rem;color:var(--ink-secondary);"><?= nl2br($e($event->getDescription())) ?></p>
        </section>

        <section class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="margin:0;">Event Q&A</h2>
                <span class="badge <?= $qaLocked ? 'badge-danger' : 'badge-success' ?>"><?= $qaLocked ? 'Auto-Locked (+24h)' : 'Open' ?></span>
            </div>
            <?php if ($authUser !== null && !$qaLocked): ?>
                <form action="/events/<?= $e($event->getId()) ?>/qa" method="POST" style="margin-bottom:16px;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="form-group"><textarea name="body" class="form-control" rows="2" required placeholder="Ask the organizer a question..."></textarea></div>
                    <button type="submit" class="btn btn-teal btn-sm">Post question</button>
                </form>
            <?php endif; ?>
            <?php if ($comments === []): ?>
                <p class="muted" style="margin:0;">No questions yet. Start the conversation!</p>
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

        <section class="card">
            <h2>Verified attendee reviews</h2>
            <p class="muted" style="font-size:0.86rem;">Only QR-checked-in attendees (verified via Module 4 API) can submit a review.</p>
            <?php if ($canReview): ?>
                <form action="/events/<?= $e($event->getId()) ?>/reviews" method="POST" style="margin-bottom:16px;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="grid-2" style="gap:10px;">
                        <select name="rating" class="form-control">
                            <option value="5">5 / 5 — Excellent</option>
                            <option value="4">4 / 5 — Good</option>
                            <option value="3">3 / 5 — Average</option>
                            <option value="2">2 / 5 — Fair</option>
                            <option value="1">1 / 5 — Poor</option>
                        </select>
                        <input name="comment" class="form-control" required maxlength="2000" placeholder="Share your takeaway...">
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

    <aside class="card" style="position:sticky;top:92px;">
        <div style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <span style="color:var(--brand-teal);margin-top:2px;"><?= tarhub_icon('calendar') ?></span>
                <div class="mono" style="font-size:0.86rem;">
                    <strong><?= $e($event->getStartTime()->format('D, d M Y')) ?></strong><br>
                    <?= $e($event->getStartTime()->format('H:i')) ?> – <?= $e($event->getEndTime()->format('H:i')) ?> MYT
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
                    <div class="form-group"><input name="promo_code" class="form-control mono" placeholder="Promo code (e.g. TARUMT20)"></div>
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
