<?php
/** Author: TARHub Team (Module 2 - Event Details Page) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Core\View $view */
/** @var \App\Entity\Proposal\Event $event */
/** @var bool $qaLocked */
/** @var bool $bookmarked */
/** @var bool $canReview */
/** @var bool $isOrganizer */
/** @var list<\App\Entity\Discovery\EventComment> $comments */
/** @var list<\App\Entity\Discovery\EventReview> $reviews */
/** @var list<\App\Entity\Ticketing\Registration> $confirmedRegs */
/** @var ?\App\Entity\Ticketing\Registration $myRegistration */
/** @var list<array<string, mixed>> $relatedEvents */
/** @var list<int> $savedIds */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';

$evId = (int) $event->getId();
$soc = $event->getSociety();
$sid = (int) $soc->getId();
$price = (float) $event->getTicketPrice();
$cover = $event->getCoverUrl() ?? tarhub_event_cover($event->getCategory()->getName(), $event->getMode());
$socCover = $soc->getCoverUrl() ?? tarhub_event_cover($soc->getCategory());
$ownerName = $soc->getOwner()->getName();
$confirmedCount = count($confirmedRegs);
$spotsLeft = max(0, $event->getCapacity() - $confirmedCount);
$sameDay = $event->getStartTime()->format('Y-m-d') === $event->getEndTime()->format('Y-m-d');
$dateLine = $event->getStartTime()->format('l, j M · g:i A') . ' – ' . $event->getEndTime()->format($sameDay ? 'g:i A' : 'j M, g:i A') . ' MYT';
$shortDate = $event->getStartTime()->format('D, j M · g:i A');
$myRegStatus = $myRegistration?->getStatus();
$isGoing = $myRegStatus === 'confirmed';
$isWaitlisted = $myRegStatus === 'waitlisted';
$avatarColors = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
$extraAttendees = max(0, $confirmedCount - 3);
?>
<article class="ed-page">
    <div class="ed-layout">
        <!-- Left Main Column -->
        <div class="ed-main">
            <header class="ed-header">
                <h1><?= $e($event->getTitle()) ?></h1>

                <div class="ed-host-by">
                    <span class="soc-av is-c0" style="width:28px;height:28px;font-size:0.74rem;"><?= $e(strtoupper(mb_substr($ownerName, 0, 1))) ?></span>
                    <span>Hosted by <strong><?= $e($ownerName) ?></strong></span>
                </div>

                <a href="/societies/<?= $sid ?>" class="ed-society-chip">
                    <img src="<?= $e($socCover) ?>" alt="" loading="lazy">
                    <div class="ed-society-chip-info">
                        <strong><?= $e($soc->getName()) ?></strong>
                        <span><?= $e($soc->getCategory()) ?> · View society →</span>
                    </div>
                </a>
            </header>

            <!-- Details -->
            <section class="ed-section" id="event-about">
                <h2>Details</h2>
                <div class="ed-description"><?= nl2br($e($event->getDescription())) ?></div>
            </section>

            <!-- Attendees -->
            <section class="ed-section" id="event-attendees">
                <div class="ed-sec-head">
                    <h2>Attendees <span class="ed-count"><?= $confirmedCount ?></span></h2>
                    <span class="ed-spots-note mono"><?= $spotsLeft > 0 ? $spotsLeft . ' spots left' : 'Waitlist open' ?></span>
                </div>
                <?php if ($confirmedRegs === []): ?>
                    <p class="muted" style="margin:0;font-size:0.88rem;">Be the first TAR UMT student to RSVP for this event!</p>
                <?php else: ?>
                    <div class="ed-attendee-grid">
                        <?php foreach (array_slice($confirmedRegs, 0, 3) as $idx => $reg):
                            $attName = $reg->getUser()->getName();
                            $isHost = (int) $reg->getUser()->getId() === (int) $soc->getOwner()->getId();
                        ?>
                            <div class="ed-att-card">
                                <span class="soc-av soc-av-lg <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($attName, 0, 1))) ?></span>
                                <strong><?= $e($attName) ?></strong>
                                <small><?= $isHost ? 'Host' : 'Attendee' ?></small>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($extraAttendees > 0): ?>
                            <div class="ed-att-card ed-att-more">
                                <div class="ed-att-stack" aria-hidden="true">
                                    <?php foreach (array_slice($confirmedRegs, 3, 4) as $j => $moreReg): ?>
                                        <span class="soc-av <?= $avatarColors[($j + 3) % 6] ?>"><?= $e(strtoupper(mb_substr($moreReg->getUser()->getName(), 0, 1))) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <strong>+<?= $extraAttendees ?> more</strong>
                                <small>Confirmed</small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Start the Conversation (Event Q&A) -->
            <section class="ed-section" id="event-qa">
                <div class="ed-sec-head">
                    <h2>Start the conversation <span class="ed-count"><?= count($comments) ?></span></h2>
                    <span class="badge <?= $qaLocked ? 'badge-danger' : 'badge-success' ?>"><?= $qaLocked ? 'Q&A Closed' : 'Q&A Open' ?></span>
                </div>
                <p class="muted" style="margin:-6px 0 14px;font-size:0.84rem;">Questions about logistics, prerequisites, or what to bring? Ask the organizers below.</p>

                <?php if ($authUser !== null && !$qaLocked): ?>
                    <form action="/events/<?= $evId ?>/qa" method="POST" class="ed-qa-form">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                        <span class="soc-av is-c0"><?= $e(strtoupper(mb_substr((string) $authUser['name'], 0, 1))) ?></span>
                        <div class="ed-qa-input-wrap">
                            <input type="text" name="body" class="ed-qa-input" required placeholder="Leave a question or comment..." aria-label="Your question">
                            <button type="submit" class="btn btn-dark btn-sm btn-pill">Post</button>
                        </div>
                    </form>
                <?php elseif ($authUser === null && !$qaLocked): ?>
                    <p class="muted" style="font-size:0.84rem;margin:0 0 12px;"><a href="/login?redirect=<?= urlencode('/events/' . $evId) ?>" style="font-weight:700;color:var(--brand-accent);">Log in</a> to ask a question.</p>
                <?php endif; ?>

                <?php if ($comments === []): ?>
                    <p class="muted" style="margin:0;font-size:0.86rem;">No questions posted yet.</p>
                <?php else:
                    $roots = [];
                    $repliesByParent = [];
                    foreach ($comments as $cm) {
                        $pid = $cm->getParent()?->getId();
                        if ($pid === null) {
                            $roots[] = $cm;
                        } else {
                            $repliesByParent[(int) $pid][] = $cm;
                        }
                    }
                    $ownerId = (int) $soc->getOwner()->getId();
                ?>
                    <div class="ed-comment-list">
                        <?php foreach ($roots as $idx => $c):
                            $cid = (int) $c->getId();
                            $replies = array_reverse($repliesByParent[$cid] ?? []);
                            $isHostAuthor = (int) $c->getAuthor()->getId() === $ownerId;
                        ?>
                            <div class="ed-thread">
                                <div class="ed-comment">
                                    <span class="soc-av <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($c->getAuthor()->getName(), 0, 1))) ?></span>
                                    <div class="ed-comment-body">
                                        <div class="ed-comment-meta">
                                            <strong><?= $e($c->getAuthor()->getName()) ?></strong>
                                            <?php if ($isHostAuthor): ?><span class="ed-host-tag">Host</span><?php endif; ?>
                                            <?php if ($c->isPinned()): ?><span class="badge badge-coral">Pinned</span><?php endif; ?>
                                            <span class="mono muted"><?= $e($c->getCreatedAt()->format('d M Y · H:i')) ?></span>
                                        </div>
                                        <p><?= $e($c->getBody()) ?></p>
                                        <?php if ($authUser !== null && !$qaLocked): ?>
                                            <div class="ed-comment-actions">
                                                <button type="button" class="ed-reply-btn" data-qa-reply-toggle="<?= $cid ?>">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                                    <span>Reply<?= $replies !== [] ? ' (' . count($replies) . ')' : '' ?></span>
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($replies !== []): ?>
                                    <div class="ed-replies">
                                        <?php foreach ($replies as $rIdx => $rep):
                                            $repIsHost = (int) $rep->getAuthor()->getId() === $ownerId;
                                        ?>
                                            <div class="ed-reply-item">
                                                <span class="soc-av <?= $avatarColors[($idx + $rIdx + 2) % 6] ?>" style="width:28px;height:28px;font-size:0.72rem;"><?= $e(strtoupper(mb_substr($rep->getAuthor()->getName(), 0, 1))) ?></span>
                                                <div class="ed-comment-body">
                                                    <div class="ed-comment-meta">
                                                        <strong><?= $e($rep->getAuthor()->getName()) ?></strong>
                                                        <?php if ($repIsHost): ?><span class="ed-host-tag">Host</span><?php endif; ?>
                                                        <span class="mono muted"><?= $e($rep->getCreatedAt()->format('d M · H:i')) ?></span>
                                                    </div>
                                                    <p><?= $e($rep->getBody()) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($authUser !== null && !$qaLocked): ?>
                                    <form action="/events/<?= $evId ?>/qa" method="POST" class="ed-reply-form" data-qa-reply-form="<?= $cid ?>" hidden>
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <input type="hidden" name="parent_id" value="<?= $cid ?>">
                                        <span class="soc-av is-c0" style="width:28px;height:28px;font-size:0.72rem;"><?= $e(strtoupper(mb_substr((string) $authUser['name'], 0, 1))) ?></span>
                                        <div class="ed-qa-input-wrap">
                                            <input type="text" name="body" class="ed-qa-input" required placeholder="Reply to <?= $e($c->getAuthor()->getName()) ?>..." aria-label="Reply to <?= $e($c->getAuthor()->getName()) ?>">
                                            <button type="submit" class="btn btn-dark btn-sm btn-pill">Reply</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Verified Attendee Reviews -->
            <?php if ($reviews !== [] || $canReview): ?>
                <section class="ed-section" id="event-reviews">
                    <div class="ed-sec-head">
                        <h2>Verified attendee reviews <span class="ed-count"><?= count($reviews) ?></span></h2>
                        <?php if ($reviews !== []):
                            $avg = array_sum(array_map(static fn ($r) => $r->getRating(), $reviews)) / count($reviews);
                        ?>
                            <span class="ed-review-avg">★ <?= number_format($avg, 1) ?> / 5</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($canReview): ?>
                        <form action="/events/<?= $evId ?>/reviews" method="POST" class="ed-review-form">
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
                            <button type="submit" class="btn btn-primary btn-sm btn-pill" style="margin-top:10px;">Submit Verified Review</button>
                        </form>
                    <?php endif; ?>
                    <div class="ed-comment-list">
                        <?php foreach ($reviews as $idx => $r): ?>
                            <div class="ed-comment">
                                <span class="soc-av <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($r->getReviewer()->getName(), 0, 1))) ?></span>
                                <div class="ed-comment-body">
                                    <div class="ed-comment-meta">
                                        <strong><?= $e($r->getReviewer()->getName()) ?></strong>
                                        <span class="ed-stars-inline"><?= str_repeat('★', $r->getRating()) ?></span>
                                    </div>
                                    <p><?= $e($r->getComment()) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Related Topics -->
            <section class="ed-section ed-topics-sec">
                <h2>Related topics</h2>
                <div class="ed-topic-pills">
                    <a href="/events?category=<?= rawurlencode($event->getCategory()->getName()) ?>" class="ed-topic-pill"><?= $e($event->getCategory()->getName()) ?></a>
                    <span class="ed-topic-pill is-static"><?= $event->isMembersOnly() ? 'Members Only' : 'Open to All Students' ?></span>
                    <span class="ed-topic-pill is-static"><?= $event->getMode() === 'online' ? 'Online Event' : 'In-Person Campus' ?></span>
                </div>
            </section>
        </div>

        <!-- Right Sticky Column (Cover + Date/Venue + Community + RSVP) -->
        <aside class="ed-side" id="event-tickets">
            <div class="ed-cover-card">
                <img src="<?= $e($cover) ?>" alt="<?= $e($event->getTitle()) ?>">
            </div>

            <div class="ed-info-card">
                <div class="ed-info-row">
                    <span class="ed-info-ico"><?= tarhub_icon('calendar', 'icon icon-sm') ?></span>
                    <div>
                        <strong><?= $e($dateLine) ?></strong>
                        <small>Malaysia Standard Time</small>
                    </div>
                </div>
                <div class="ed-info-row">
                    <span class="ed-info-ico"><?= tarhub_icon('map-pin', 'icon icon-sm') ?></span>
                    <div>
                        <strong><?= $e($event->getVenueName()) ?></strong>
                        <small><?= $e($event->getMode() === 'online' ? 'Online · Link provided to attendees' : ($event->getVenue()?->getBuilding() ?: 'TAR UMT Campus')) ?></small>
                    </div>
                </div>
                <div class="ed-info-row">
                    <span class="ed-info-ico"><?= tarhub_icon('users', 'icon icon-sm') ?></span>
                    <div>
                        <strong><?= $confirmedCount ?> / <?= $event->getCapacity() ?> confirmed</strong>
                        <small><?= $spotsLeft > 0 ? $spotsLeft . ' seats still available' : 'Full — new RSVPs join waitlist' ?></small>
                    </div>
                </div>
                <div class="ed-info-row ed-info-entry">
                    <span class="ed-info-ico"><?= tarhub_icon('ticket', 'icon icon-sm') ?></span>
                    <div>
                        <strong class="mono <?= $price > 0 ? '' : 'is-free' ?>"><?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free entry' ?></strong>
                        <small>
                            <?php if ($isGoing): ?>
                                <span style="color:var(--sem-success);font-weight:700;">You're going · QR pass ready</span>
                            <?php elseif ($isWaitlisted): ?>
                                <span style="color:var(--sem-warning);font-weight:700;">On waitlist</span>
                            <?php else: ?>
                                <?= $price > 0 ? 'Promo codes accepted below' : 'Instant signed QR pass' ?>
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
            </div>

            <a href="/community/<?= $sid ?>?tab=chat" class="ed-comm-card">
                <span class="ed-comm-ico"><?= tarhub_icon('chat', 'icon icon-sm') ?></span>
                <div>
                    <strong>Society Community Chat</strong>
                    <small>Connect with <?= $e($soc->getName()) ?> members before the event.</small>
                </div>
                <span aria-hidden="true">→</span>
            </a>

            <?php if ($isOrganizer): ?>
                <a href="/events/<?= $evId ?>/scanner" class="ed-comm-card">
                    <span class="ed-comm-ico" style="background:var(--sem-success-soft);color:var(--sem-success);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
                    </span>
                    <div>
                        <strong>Organizer QR Door Scanner</strong>
                        <small>Check in attendees &amp; export CSV.</small>
                    </div>
                    <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </aside>
    </div>

    <!-- You May Also Like -->
    <?php if ($relatedEvents !== []): ?>
        <section class="ed-related">
            <div class="ed-sec-head" style="margin-bottom:16px;">
                <h2>You may also like</h2>
                <a href="/events" class="soc-see-all">See all →</a>
            </div>
            <div class="grid-3">
                <?php foreach ($relatedEvents as $rel): ?>
                    <?= $view->renderPartial('_component/event_card', [
                        'ev'      => $rel,
                        'isSaved' => in_array((int) $rel['id'], $savedIds, true),
                        'canSave' => $authUser !== null,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</article>

<!-- Floating Sticky Bottom Action Bar -->
<div class="ed-sticky-bar" role="region" aria-label="Quick event registration bar">
    <div class="ed-sticky-inner">
        <div class="ed-sticky-meta">
            <span class="ed-sticky-date mono"><?= $e($shortDate) ?></span>
            <strong class="ed-sticky-title"><?= $e($event->getTitle()) ?></strong>
        </div>
        <div class="ed-sticky-actions">
            <span class="ed-sticky-price mono <?= $price > 0 ? '' : 'is-free' ?>"><?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free' ?></span>
            <?php if ($spotsLeft > 0 && $spotsLeft <= 20): ?>
                <span class="ed-sticky-spots"><?= $spotsLeft ?> spots left</span>
            <?php endif; ?>
            <?php if ($authUser !== null): ?>
                <button type="button" class="ed-sticky-icon <?= $bookmarked ? 'is-saved' : '' ?>" data-save-event="<?= $evId ?>" data-csrf="<?= $e($csrf()) ?>" aria-pressed="<?= $bookmarked ? 'true' : 'false' ?>" aria-label="<?= $bookmarked ? 'Remove from saved events' : 'Save event' ?>" title="<?= $bookmarked ? 'Saved' : 'Save event' ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                </button>
            <?php endif; ?>
            <?php if ($isGoing): ?>
                <span class="ed-sticky-going">Going ✓</span>
                <a href="/tickets" class="btn btn-dark btn-sm btn-pill">View QR Pass</a>
            <?php elseif ($isWaitlisted): ?>
                <a href="/tickets" class="btn btn-outline btn-sm btn-pill">On Waitlist</a>
            <?php elseif ($authUser !== null): ?>
                <form action="/events/<?= $evId ?>/rsvp" method="POST" data-no-ajax class="ed-sticky-rsvp-form">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <?php if ($price > 0): ?>
                        <input aria-label="Promo code" name="promo_code" class="ed-sticky-promo mono" placeholder="Promo code">
                        <button type="submit" class="btn btn-primary btn-sm btn-pill">Buy Ticket</button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-dark btn-sm btn-pill">Attend</button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <a href="/login?redirect=<?= urlencode('/events/' . $evId) ?>" class="btn btn-dark btn-sm btn-pill"><?= $price > 0 ? 'Log in to Buy' : 'Attend' ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
