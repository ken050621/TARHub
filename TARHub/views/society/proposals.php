<?php
/** Author: TARHub Team (Module 1 - My Society Proposals) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<\App\Entity\Auth\Society> $proposals */
/** @var array<int, list<\App\Entity\Auth\SocietyApprovalLog>> $logsBySociety */
/** @var string $statusFilter */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';

$counts = ['all' => count($proposals), 'draft' => 0, 'pending_approval' => 0, 'approved' => 0, 'revision_requested' => 0, 'rejected' => 0];
foreach ($proposals as $p) {
    if (isset($counts[$p->getStatus()])) {
        $counts[$p->getStatus()]++;
    }
}

$tabs = [
    'all'                => 'All',
    'draft'              => 'Drafts',
    'pending_approval'   => 'Under Review',
    'revision_requested' => 'Needs Revision',
    'approved'           => 'Approved',
    'rejected'           => 'Rejected',
];

$filtered = $statusFilter === 'all' ? $proposals : array_values(array_filter(
    $proposals,
    static fn (\App\Entity\Auth\Society $s): bool => $s->getStatus() === $statusFilter
));
?>
<div class="sp-page" data-sp-page>
    <header class="sp-header">
        <div>
            <div class="portal-eyebrow">TAR UMT · SOCIETY STUDIO</div>
            <h1 class="sp-title">My Society Proposals</h1>
            <p class="sp-subtitle">Track drafts, admin review progress, and launch into your approved societies.</p>
        </div>
        <a href="/societies/create" class="btn btn-primary btn-sm sp-create-btn">
            <?= tarhub_icon('plus', 'icon icon-sm') ?>
            <span>Start a Society</span>
        </a>
    </header>

    <div class="sp-toolbar">
        <nav class="sp-tabs" aria-label="Filter proposals by status">
            <?php foreach ($tabs as $key => $label):
                $cnt = $counts[$key] ?? 0;
                if ($key !== 'all' && $key !== $statusFilter && $cnt === 0 && in_array($key, ['revision_requested', 'rejected'], true)) {
                    continue;
                }
            ?>
                <a class="sp-tab <?= $statusFilter === $key ? 'active' : '' ?>" href="/societies/proposals?status=<?= $e($key) ?>">
                    <span><?= $e($label) ?></span>
                    <span class="sp-tab-count"><?= $cnt ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($filtered !== []): ?>
            <label class="sp-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" class="sp-search" placeholder="Search proposals..." data-sp-search aria-label="Search proposals">
            </label>
        <?php endif; ?>
    </div>

    <?php if ($filtered === []): ?>
        <section class="card sp-empty">
            <div class="sp-empty-art"><?= tarhub_empty_illust() ?></div>
            <h2>No proposals here yet</h2>
            <p class="muted">Start a new student society in 5 quick steps and track its approval progress here.</p>
            <a href="/societies/create" class="btn btn-dark btn-sm btn-pill">Start a Society</a>
        </section>
    <?php else: ?>
        <div class="sp-list" data-sp-list>
            <?php foreach ($filtered as $s):
                $st = $s->getStatus();
                $sid = (int) $s->getId();
                $logs = $logsBySociety[$sid] ?? [];
                $latest = $logs[0] ?? null;
                $rawRemarks = trim((string) ($latest?->getRemarks() ?? ''));
                $isGenericApproved = $st === 'approved' && in_array(strtolower($rawRemarks), ['', 'approved', 'approved.'], true);
                $showFeedback = $latest !== null && $rawRemarks !== '' && !$isGenericApproved;

                $meta = match ($st) {
                    'approved'           => ['label' => 'Approved', 'cls' => 'is-approved', 'step' => 3],
                    'pending_approval'   => ['label' => 'Under Review', 'cls' => 'is-review', 'step' => 2],
                    'revision_requested' => ['label' => 'Needs Revision', 'cls' => 'is-review', 'step' => 2],
                    'rejected'           => ['label' => 'Rejected', 'cls' => 'is-rejected', 'step' => 3],
                    'deactivated'        => ['label' => 'Deactivated', 'cls' => 'is-rejected', 'step' => 3],
                    default              => ['label' => 'Draft', 'cls' => 'is-draft', 'step' => 1],
                };
                $inProgress = in_array($st, ['draft', 'pending_approval', 'revision_requested'], true);
                $desc = trim($s->getDescription());
                $searchText = strtolower($s->getName() . ' ' . $s->getCategory() . ' ' . $meta['label']);
            ?>
                <article class="sp-card <?= $e($meta['cls']) ?>" data-sp-card data-search="<?= $e($searchText) ?>">
                    <div class="sp-card-main">
                        <div class="sp-avatar <?= $e($meta['cls']) ?>" aria-hidden="true">
                            <?= $e(strtoupper(substr($s->getName(), 0, 1))) ?>
                        </div>

                        <div class="sp-info">
                            <div class="sp-meta-row">
                                <span class="sp-status <?= $e($meta['cls']) ?>"><?= $e($meta['label']) ?></span>
                                <span class="sp-cat"><?= $e($s->getCategory()) ?></span>
                                <span class="sp-date mono"><?= $e($s->getCreatedAt()->format('d M Y')) ?></span>
                            </div>
                            <h2 class="sp-name"><?= $e($s->getName()) ?></h2>
                            <?php if ($desc !== ''): ?>
                                <p class="sp-desc"><?= $e($desc) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="sp-actions">
                            <?php if ($st === 'approved'): ?>
                                <a href="/community/<?= $sid ?>" class="btn btn-outline btn-sm btn-pill">Community</a>
                                <a href="/manage/<?= $sid ?>" class="btn btn-dark btn-sm btn-pill">Manage Society →</a>
                            <?php elseif ($st === 'draft'): ?>
                                <a href="/societies/<?= $sid ?>/edit" class="btn btn-outline btn-sm btn-pill">Edit Draft</a>
                                <form action="/societies/<?= $sid ?>/submit" method="POST">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button type="submit" class="btn btn-primary btn-sm btn-pill">Submit for Review</button>
                                </form>
                                <form action="/societies/<?= $sid ?>/delete" method="POST" data-no-ajax data-proposal-delete-form data-society-name="<?= $e($s->getName()) ?>">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button type="button" class="sp-del-btn" data-proposal-delete-trigger aria-label="Delete draft">Delete</button>
                                </form>
                            <?php elseif ($st === 'pending_approval'): ?>
                                <form action="/societies/<?= $sid ?>/unsubmit" method="POST">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button type="submit" class="btn btn-outline btn-sm btn-pill">Withdraw to Draft</button>
                                </form>
                            <?php elseif ($s->canEditProposal()): ?>
                                <a href="/societies/<?= $sid ?>/edit" class="btn btn-primary btn-sm btn-pill">Edit &amp; Resubmit</a>
                                <form action="/societies/<?= $sid ?>/delete" method="POST" data-no-ajax data-proposal-delete-form data-society-name="<?= $e($s->getName()) ?>">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button type="button" class="sp-del-btn" data-proposal-delete-trigger aria-label="Delete proposal">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($inProgress): ?>
                        <div class="sp-stepper" aria-label="Review progress">
                            <span class="sp-step <?= $meta['step'] >= 1 ? 'is-done' : '' ?>"><i></i>Draft</span>
                            <span class="sp-step-line <?= $meta['step'] >= 2 ? 'is-done' : '' ?>"></span>
                            <span class="sp-step <?= $meta['step'] >= 2 ? 'is-done' : '' ?>"><i></i><?= $st === 'revision_requested' ? 'Needs Revision' : 'Admin Review' ?></span>
                            <span class="sp-step-line"></span>
                            <span class="sp-step"><i></i>Live on TARHub</span>
                        </div>
                    <?php endif; ?>

                    <?php if ($showFeedback): ?>
                        <div class="sp-feedback <?= $e($meta['cls']) ?>">
                            <strong><?= $st === 'pending_approval' ? 'Previous admin feedback' : 'Admin feedback' ?></strong>
                            <span><?= $e($rawRemarks) ?></span>
                            <time class="mono"><?= $e($latest->getCreatedAt()->format('d M Y')) ?></time>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <section class="card sp-empty" data-sp-empty hidden>
            <p class="muted">No proposals match your search.</p>
            <button type="button" class="btn btn-outline btn-sm btn-pill" data-sp-reset>Clear search</button>
        </section>
    <?php endif; ?>
</div>

<div class="sp-modal-backdrop" data-proposal-delete-modal hidden aria-hidden="true">
    <section class="sp-modal" role="dialog" aria-modal="true" aria-labelledby="proposal-delete-title" aria-describedby="proposal-delete-description" tabindex="-1">
        <h2 id="proposal-delete-title">Delete proposal?</h2>
        <p id="proposal-delete-description">Delete <strong data-proposal-delete-name></strong>? This action cannot be undone.</p>
        <div class="sp-modal-actions">
            <button type="button" class="btn btn-outline btn-sm btn-pill" data-proposal-delete-cancel>Cancel</button>
            <button type="button" class="btn btn-sm btn-pill sp-modal-danger" data-proposal-delete-confirm>Delete Proposal</button>
        </div>
    </section>
</div>

<script nonce="<?= $e(\App\Security\CspHeaders::nonce()) ?>">
(() => {
    const search = document.querySelector('[data-sp-search]');
    const cards = Array.from(document.querySelectorAll('[data-sp-card]'));
    const emptyEl = document.querySelector('[data-sp-empty]');
    const filterCards = () => {
        const term = (search?.value || '').trim().toLowerCase();
        let shown = 0;
        cards.forEach((c) => {
            const match = term === '' || (c.dataset.search || '').includes(term);
            c.hidden = !match;
            if (match) shown += 1;
        });
        if (emptyEl) emptyEl.hidden = shown > 0 || cards.length === 0;
    };
    search?.addEventListener('input', filterCards);
    document.querySelector('[data-sp-reset]')?.addEventListener('click', () => {
        if (search) search.value = '';
        filterCards();
    });

    const modal = document.querySelector('[data-proposal-delete-modal]');
    const dialog = modal?.querySelector('[role="dialog"]');
    const societyName = modal?.querySelector('[data-proposal-delete-name]');
    const cancel = modal?.querySelector('[data-proposal-delete-cancel]');
    const confirm = modal?.querySelector('[data-proposal-delete-confirm]');
    if (!modal || !dialog || !societyName || !cancel || !confirm) return;

    let targetForm = null;
    let previousFocus = null;
    const closeModal = () => {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        targetForm = null;
        previousFocus?.focus();
    };
    document.querySelectorAll('[data-proposal-delete-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            targetForm = btn.closest('[data-proposal-delete-form]');
            if (!targetForm) return;
            previousFocus = btn;
            societyName.textContent = targetForm.dataset.societyName || 'this society';
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            dialog.focus();
        });
    });
    cancel.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (!modal.hidden && e.key === 'Escape') closeModal(); });
    confirm.addEventListener('click', () => { if (targetForm) targetForm.requestSubmit(); });
})();
</script>
