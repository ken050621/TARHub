<?php
/**
 * Shared Manage Society Portal Left Sidebar + Create Event Modal.
 * Author: TARHub Team
 * @var callable(mixed): string $e
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var string $activeNav  'society'|'events'|'overview'|'budgets'|'sponsorships'|'claims'|'reconciliation'
 * @var string $csrfToken
 */
require_once __DIR__ . '/icons.php';
$sid = (int) $society->getId();
$managed = $portalCtx['managed'] ?? [];
$liveBalance = (string) ($portalCtx['liveBalance'] ?? '0.00');
$pendingClaims = (int) ($portalCtx['pendingClaims'] ?? 0);
$pendingMembers = (int) ($portalCtx['pendingMembers'] ?? 0);
$roleLabel = (string) ($portalCtx['roleLabel'] ?? 'Organizer');
$venues = $portalCtx['venues'] ?? [];
$categories = $portalCtx['categories'] ?? [];
$editingEvent ??= null;
$eventFormAction = $editingEvent instanceof \App\Entity\Proposal\Event
    ? '/manage/' . $sid . '/events/' . (int) $editingEvent->getId() . '/edit'
    : '/manage/' . $sid . '/events';
$eventFormTitle = $editingEvent instanceof \App\Entity\Proposal\Event ? 'Edit Event Draft' : 'Create New Event';
$eventStartValue = $editingEvent?->getStartTime()->format('Y-m-d\TH:i') ?? '';
$eventEndValue = $editingEvent?->getEndTime()->format('Y-m-d\TH:i') ?? '';
$csrf = $csrfToken ?? \App\Security\CsrfGuard::token();
?>
<aside class="portal-sidebar" aria-label="Society Management Navigation">
    <div class="portal-rail">
        <div class="portal-rail-head">
            <div class="portal-rail-top">
                <span class="portal-rail-badge"><?= $e(strtoupper(substr($society->getName(), 0, 1))) ?></span>
                <div style="min-width:0;flex:1;">
                    <div class="portal-rail-kicker"><?= $e($society->getCategory()) ?></div>
                    <div class="portal-rail-title"><?= $e($society->getName()) ?></div>
                    <div class="portal-rail-sub"><?= $e($roleLabel) ?> · Society #<?= $sid ?></div>
                </div>
            </div>
            <div class="portal-rail-metric">
                <span>Treasury Balance</span>
                <strong>RM <?= $e(number_format((float) $liveBalance, 2)) ?></strong>
            </div>
            <?php if (count($managed) > 1): ?>
                <div class="portal-rail-switch">
                    <select aria-label="Switch managed society" data-portal-switch>
                        <?php foreach ($managed as $ms): ?>
                            <option value="/manage/<?= (int) $ms->getId() ?>" <?= (int) $ms->getId() === $sid ? 'selected' : '' ?>>
                                <?= $e($ms->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="button" class="portal-rail-cta" data-p-open="modal-create-event">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Create Event</span>
            </button>
        </div>

        <div class="portal-rail-section">
            <div class="portal-nav-label">Society &amp; Events</div>
            <a href="/manage/<?= $sid ?>" class="portal-nav-item <?= $activeNav === 'society' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Manage Society</span>
                </span>
                <?php if ($pendingMembers > 0): ?><span class="portal-nav-badge"><?= $pendingMembers ?></span><?php endif; ?>
            </a>
            <a href="/manage/<?= $sid ?>/events" class="portal-nav-item <?= $activeNav === 'events' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Manage Events</span>
                </span>
            </a>
            <a href="/manage/<?= $sid ?>/scanner" class="portal-nav-item <?= $activeNav === 'scanner' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
                    <span>QR Door Scanner</span>
                </span>
            </a>
            <a href="/community/<?= $sid ?>?tab=chat" class="portal-nav-item">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span>Society Community</span>
                </span>
            </a>
        </div>

        <div class="portal-rail-divider"></div>

        <div class="portal-rail-section">
            <div class="portal-nav-label">Treasury &amp; Earnings</div>
            <a href="/manage/<?= $sid ?>/treasury?tab=overview" class="portal-nav-item <?= $activeNav === 'overview' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    <span>Overview</span>
                </span>
            </a>
            <a href="/manage/<?= $sid ?>/treasury?tab=budgets" class="portal-nav-item <?= $activeNav === 'budgets' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                    <span>Event Budget Allocation</span>
                </span>
            </a>
            <a href="/manage/<?= $sid ?>/treasury?tab=sponsorships" class="portal-nav-item <?= $activeNav === 'sponsorships' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                    <span>Sponsorship Management</span>
                </span>
            </a>
            <a href="/manage/<?= $sid ?>/treasury?tab=claims" class="portal-nav-item <?= $activeNav === 'claims' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Expense Claims</span>
                </span>
                <?php if ($pendingClaims > 0): ?><span class="portal-nav-badge"><?= $pendingClaims ?></span><?php endif; ?>
            </a>
            <a href="/manage/<?= $sid ?>/treasury?tab=reconciliation" class="portal-nav-item <?= $activeNav === 'reconciliation' ? 'active' : '' ?>">
                <span class="portal-nav-left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Financial Reconciliation</span>
                </span>
            </a>
        </div>
    </div>
</aside>

<!-- Global Create / Edit Event Modal -->
<div class="p-modal-backdrop" id="modal-create-event" <?= $editingEvent instanceof \App\Entity\Proposal\Event ? '' : 'hidden' ?> aria-hidden="<?= $editingEvent instanceof \App\Entity\Proposal\Event ? 'false' : 'true' ?>">
    <div class="p-modal ce-modal" role="dialog" aria-modal="true" aria-labelledby="ce-modal-title">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow">Module 3 · Venue Clash &amp; Treasury Clearance</div>
                <h3 id="ce-modal-title" style="margin:2px 0 0;font-size:1.22rem;"><?= $e($eventFormTitle) ?></h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" data-no-ajax action="<?= $e($eventFormAction) ?>">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="p-modal-body ce-body">
                <div class="ce-section">
                    <div class="ce-sec-label">1 · Event Basics</div>
                    <div class="form-row">
                        <label for="event-title">Event Title</label>
                        <input id="event-title" class="form-control" type="text" name="title" maxlength="180" required placeholder="e.g. TAR UMT Cloud &amp; AI Hackathon 2026" value="<?= $e($editingEvent?->getTitle() ?? '') ?>">
                    </div>
                    <div class="grid-2">
                        <div class="form-row">
                            <label for="event-category">Category</label>
                            <select id="event-category" class="form-control" name="category_id">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c->getId() ?>" <?= $editingEvent !== null && $editingEvent->getCategory()->getId() === $c->getId() ? 'selected' : '' ?>><?= $e($c->getName()) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <label for="event-access-policy">Audience Access</label>
                            <select id="event-access-policy" class="form-control" name="access_policy">
                                <option value="public" <?= $editingEvent?->getAccessPolicy() === 'public' ? 'selected' : '' ?>>Public (All TAR UMT Students)</option>
                                <option value="members_only" <?= $editingEvent?->getAccessPolicy() === 'members_only' ? 'selected' : '' ?>>Members Only (Society Members)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="event-description">Description</label>
                        <textarea id="event-description" class="form-control" name="description" rows="3" required placeholder="Agenda, speakers, and what attendees will gain..."><?= $e($editingEvent?->getDescription() ?? '') ?></textarea>
                    </div>
                    <?php $photoPreview = $editingEvent?->getCoverUrl() ?? tarhub_event_cover($editingEvent?->getCategory()->getName() ?? '', $editingEvent?->getMode() ?? 'on-campus'); require __DIR__ . '/cover_field.php'; ?>
                </div>

                <div class="ce-section">
                    <div class="ce-sec-label">2 · Schedule &amp; Venue <span class="ce-tz">Malaysia Time (MYT)</span></div>
                    <div class="grid-2">
                        <div class="form-row">
                            <label for="event-mode">Event Mode</label>
                            <select id="event-mode" class="form-control" name="mode">
                                <option value="on-campus" <?= $editingEvent?->getMode() !== 'online' ? 'selected' : '' ?>>On-Campus (In Person)</option>
                                <option value="online" <?= $editingEvent?->getMode() === 'online' ? 'selected' : '' ?>>Online / Virtual</option>
                            </select>
                        </div>
                        <div class="form-row" data-event-venue-row>
                            <label for="event-campus-venue">Campus Venue</label>
                            <select id="event-campus-venue" class="form-control" name="venue_id" required>
                                <option value="">Choose a campus venue...</option>
                                <?php foreach ($venues as $v): ?>
                                    <option value="<?= (int) $v->getId() ?>" <?= $editingEvent?->getVenue()?->getId() === $v->getId() ? 'selected' : '' ?>><?= $e($v->getName()) ?> (Cap <?= $v->getCapacity() ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="form-row"><label for="event-start-time">Start Date &amp; Time</label><input id="event-start-time" class="form-control" type="datetime-local" name="start_time" value="<?= $e($eventStartValue) ?>" required></div>
                        <div class="form-row"><label for="event-end-time">End Date &amp; Time</label><input id="event-end-time" class="form-control" type="datetime-local" name="end_time" value="<?= $e($eventEndValue) ?>" required></div>
                    </div>
                </div>

                <div class="ce-section">
                    <div class="ce-sec-label">3 · Capacity, Ticketing &amp; Budget</div>
                    <div class="grid-3">
                        <div class="form-row"><label for="event-capacity">Seat Capacity</label><input id="event-capacity" class="form-control mono" type="number" name="capacity" value="<?= $e($editingEvent?->getCapacity() ?? 100) ?>" min="1" required></div>
                        <div class="form-row"><label for="event-ticket-price">Ticket Price (RM)</label><input id="event-ticket-price" class="form-control mono" type="number" step="0.01" name="ticket_price" value="<?= $e($editingEvent?->getTicketPrice() ?? '0.00') ?>" min="0"></div>
                        <div class="form-row"><label for="event-budget-ceiling">Budget Ceiling (RM)</label><input id="event-budget-ceiling" class="form-control mono" type="number" step="0.01" name="requested_budget" value="<?= $e($editingEvent?->getRequestedBudget() ?? '500.00') ?>" min="0"></div>
                    </div>
                </div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm btn-pill" data-p-close>Cancel</button>
                <div style="display:flex;gap:8px;margin-left:auto;">
                    <?php if ($editingEvent !== null && $editingEvent->getStatus() === 'published'): ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-primary btn-sm btn-pill">Save Changes</button>
                    <?php else: ?>
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-sm btn-pill"><?= $editingEvent !== null ? 'Save Changes' : 'Save Draft' ?></button>
                        <button type="submit" name="submit_mode" value="publish" class="btn btn-primary btn-sm btn-pill"><?= $editingEvent !== null ? 'Save &amp; Publish' : 'Validate &amp; Publish' ?></button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>
