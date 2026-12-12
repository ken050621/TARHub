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
    <div class="portal-soc-card">
        <div class="portal-soc-top">
            <span class="portal-soc-campus">TARUMT · <?= $e($society->getCategory()) ?></span>
            <span class="portal-soc-shield" title="Verified Approved Society">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
        </div>
        <div class="portal-soc-name"><?= $e($society->getName()) ?></div>
        <div class="portal-soc-term">FY 2026/2027 · Active Portal</div>
        <div class="portal-soc-bal">
            <span>Treasury<br>Balance</span>
            <strong>RM <?= $e(number_format((float) $liveBalance, 2)) ?></strong>
        </div>
        <?php if (count($managed) > 1): ?>
            <div class="portal-soc-switch">
                <select aria-label="Switch managed society" data-portal-switch>
                    <?php foreach ($managed as $ms): ?>
                        <option value="/manage/<?= (int) $ms->getId() ?>" <?= (int) $ms->getId() === $sid ? 'selected' : '' ?>>
                            <?= $e($ms->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <div class="portal-nav-group">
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
        <button type="button" class="portal-nav-item portal-nav-cta" data-p-open="modal-create-event">
            <span class="portal-nav-left">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                <span>Create Event</span>
            </span>
        </button>
        <a href="/community/<?= $sid ?>?tab=chat" class="portal-nav-item">
            <span class="portal-nav-left">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Society Community</span>
            </span>
        </a>
    </div>

    <div class="portal-nav-group">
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

    <div class="portal-sec-box">
        <div class="portal-sec-title">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Security Context
        </div>
        Signed in as <strong><?= $e($roleLabel) ?></strong> (Society #<?= $sid ?>).
        <?php if (!($portalCtx['isOwner'] ?? false)): ?>
            <div style="margin-top:4px;font-size:0.74rem;color:var(--brand-accent);">Vault decrypt &amp; Owner sign-off require Society Owner.</div>
        <?php endif; ?>
    </div>
</aside>

<!-- Global Create Event Modal -->
<div class="p-modal-backdrop" id="modal-create-event" <?= $editingEvent instanceof \App\Entity\Proposal\Event ? '' : 'hidden' ?> aria-hidden="<?= $editingEvent instanceof \App\Entity\Proposal\Event ? 'false' : 'true' ?>">
    <div class="p-modal" role="dialog" aria-modal="true" aria-labelledby="ce-modal-title">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow">Module 3 · Event Proposal &amp; Venue Clash Check</div>
                <h3 id="ce-modal-title" style="margin:2px 0 0;font-size:1.18rem;"><?= $e($eventFormTitle) ?></h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" action="<?= $e($eventFormAction) ?>">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="p-modal-body">
                <div class="form-row">
                    <label for="event-title">Event Title</label>
                    <input id="event-title" class="input" type="text" name="title" maxlength="180" required placeholder="e.g. TAR UMT Cloud & AI Hackathon 2026" value="<?= $e($editingEvent?->getTitle() ?? '') ?>">
                </div>
                <div class="form-row">
                    <label for="event-description">Description</label>
                    <textarea id="event-description" class="textarea" name="description" rows="2" required placeholder="Agenda, speakers, and what attendees will gain..."><?= $e($editingEvent?->getDescription() ?? '') ?></textarea>
                </div>
                <?php $photoPreview = $editingEvent?->getCoverUrl() ?? tarhub_event_cover($editingEvent?->getCategory()->getName() ?? '', $editingEvent?->getMode() ?? 'on-campus'); require __DIR__ . '/cover_field.php'; ?>
                <div class="grid-2">
                    <div class="form-row">
                        <label for="event-category">Category</label>
                        <select id="event-category" class="select" name="category_id">
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c->getId() ?>" <?= $editingEvent !== null && $editingEvent->getCategory()->getId() === $c->getId() ? 'selected' : '' ?>><?= $e($c->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="event-access-policy">Audience Access</label>
                        <select id="event-access-policy" class="select" name="access_policy">
                            <option value="public" <?= $editingEvent?->getAccessPolicy() === 'public' ? 'selected' : '' ?>>Public (All TAR UMT Students)</option>
                            <option value="members_only" <?= $editingEvent?->getAccessPolicy() === 'members_only' ? 'selected' : '' ?>>Members Only (Approved Society Members)</option>
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-row">
                        <label for="event-mode">Mode</label>
                        <select id="event-mode" class="select" name="mode">
                            <option value="on-campus" <?= $editingEvent?->getMode() !== 'online' ? 'selected' : '' ?>>On-Campus</option>
                            <option value="online" <?= $editingEvent?->getMode() === 'online' ? 'selected' : '' ?>>Online</option>
                        </select>
                    </div>
                    <div class="form-row" data-event-venue-row>
                        <label for="event-campus-venue">Campus Venue</label>
                        <select id="event-campus-venue" class="select" name="venue_id" required>
                            <option value="">Choose a venue</option>
                            <?php foreach ($venues as $v): ?>
                                <option value="<?= (int) $v->getId() ?>" <?= $editingEvent?->getVenue()?->getId() === $v->getId() ? 'selected' : '' ?>><?= $e($v->getName()) ?> (Cap <?= $v->getCapacity() ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <p class="muted">Dates and times use Malaysia time.</p>
                <div class="grid-2">
                    <div class="form-row"><label for="event-start-time">Start Date &amp; Time</label><input id="event-start-time" class="input" type="datetime-local" name="start_time" value="<?= $e($eventStartValue) ?>" required></div>
                    <div class="form-row"><label for="event-end-time">End Date &amp; Time</label><input id="event-end-time" class="input" type="datetime-local" name="end_time" value="<?= $e($eventEndValue) ?>" required></div>
                </div>
                <div class="grid-3">
                    <div class="form-row"><label for="event-capacity">Capacity</label><input id="event-capacity" class="input mono" type="number" name="capacity" value="<?= $e($editingEvent?->getCapacity() ?? 100) ?>" min="1" required></div>
                    <div class="form-row"><label for="event-ticket-price">Ticket Price (RM)</label><input id="event-ticket-price" class="input mono" type="number" step="0.01" name="ticket_price" value="<?= $e($editingEvent?->getTicketPrice() ?? '0.00') ?>" min="0"></div>
                    <div class="form-row"><label for="event-budget-ceiling">Budget Ceiling (RM)</label><input id="event-budget-ceiling" class="input mono" type="number" step="0.01" name="requested_budget" value="<?= $e($editingEvent?->getRequestedBudget() ?? '500.00') ?>" min="0"></div>
                </div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-p-close>Cancel</button>
                <button type="submit" name="submit_mode" value="draft" class="btn btn-outline btn-sm"><?= $editingEvent !== null ? 'Save Changes' : 'Save Draft' ?></button>
                <button type="submit" name="submit_mode" value="publish" class="btn btn-primary btn-sm"><?= $editingEvent !== null ? 'Save &amp; Publish' : 'Validate &amp; Publish' ?></button>
            </div>
        </form>
    </div>
</div>
