<?php
/** Author: TARHub Team (Module 1) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<\App\Entity\Auth\Society> $proposals */
/** @var array<int, list<\App\Entity\Auth\SocietyApprovalLog>> $logsBySociety */
/** @var string $statusFilter */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';

$counts = ['draft' => 0, 'pending_approval' => 0, 'approved' => 0, 'rejected' => 0, 'revision_requested' => 0];
foreach ($proposals as $p) {
    if (isset($counts[$p->getStatus()])) {
        $counts[$p->getStatus()]++;
    }
}

$filtered = $statusFilter === 'all' ? $proposals : array_values(array_filter(
    $proposals,
    static fn (\App\Entity\Auth\Society $s): bool => $s->getStatus() === $statusFilter
));
?>
<div class="page-header">
    <div>
        <h1>My Society Proposals</h1>
        <p class="muted" style="margin:0;">Manage your drafts, check review status, or open approved societies.</p>
    </div>
    <a href="/societies/create" class="btn btn-primary btn-pill"><?= tarhub_icon('plus', 'icon icon-sm') ?> Start a Society</a>
</div>

<div class="grid-3" style="margin-bottom:22px;">
    <div class="stat-card">
        <div class="stat-label">Drafts</div>
        <div class="stat-value mono"><?= $counts['draft'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Under Review</div>
        <div class="stat-value mono" style="color:var(--sem-warning);"><?= $counts['pending_approval'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Approved Societies</div>
        <div class="stat-value mono" style="color:var(--sem-success);"><?= $counts['approved'] ?></div>
    </div>
</div>

<div class="category-strip" style="margin-bottom:20px;">
    <?php foreach (['all' => 'All', 'draft' => 'Draft', 'pending_approval' => 'Under Review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'revision_requested' => 'Revision Requested'] as $key => $label): ?>
        <a class="pill <?= $statusFilter === $key ? 'active' : '' ?>" href="/societies/proposals?status=<?= $e($key) ?>"><?= $e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($filtered === []): ?>
    <div class="card" style="text-align:center;padding:48px 24px;">
        <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
        <h3>No proposals in this tab</h3>
        <p class="muted" style="margin:0 auto 18px;max-width:44ch;">Start a new student society in 5 quick steps and track its approval here.</p>
        <a href="/societies/create" class="btn btn-dark btn-pill">Start a Society</a>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:14px;">
        <?php foreach ($filtered as $s):
            $st = $s->getStatus();
            $logs = $logsBySociety[(int) $s->getId()] ?? [];
            $meta = match ($st) {
                'approved' => ['label' => 'Approved', 'badge' => 'badge-success', 'pct' => 100, 'bar' => 'is-ok', 'note' => 'Approved by Admin! Your society is live on TARHub.', 'thirdStage' => 'Approved'],
                'pending_approval' => ['label' => 'Under Review', 'badge' => 'badge-warning', 'pct' => 50, 'bar' => 'is-wait', 'note' => 'Submitted to TAR UMT Admin. Waiting for approval.', 'thirdStage' => 'Approved'],
                'revision_requested' => ['label' => 'Revision Requested', 'badge' => 'badge-warning', 'pct' => 50, 'bar' => 'is-wait', 'note' => 'Needs revision. Edit your draft and submit again.', 'thirdStage' => 'Approved'],
                'rejected' => ['label' => 'Rejected', 'badge' => 'badge-danger', 'pct' => 100, 'bar' => 'is-err', 'note' => 'This proposal was rejected. Check the admin note below or edit and resubmit.', 'thirdStage' => 'Rejected'],
                'deactivated' => ['label' => 'Deactivated', 'badge' => 'badge-danger', 'pct' => 100, 'bar' => 'is-err', 'note' => 'TAR UMT Admin deactivated this society.', 'thirdStage' => 'Deactivated'],
                default => ['label' => 'Draft', 'badge' => '', 'pct' => 12, 'bar' => '', 'note' => 'Saved as draft. Edit anytime before submitting to Admin.', 'thirdStage' => 'Approved'],
            };
        ?>
            <article class="proposal-card">
                <div class="proposal-top">
                    <div style="min-width:0;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                            <span class="badge <?= $meta['badge'] ?>"><?= $e($meta['label']) ?></span>
                            <span class="badge badge-teal"><?= $e($s->getCategory()) ?></span>
                            <span class="muted mono" style="font-size:0.75rem;"><?= $e($s->getCreatedAt()->format('d M Y')) ?></span>
                        </div>
                        <h2 style="margin:0 0 4px;font-size:1.18rem;"><?= $e($s->getName()) ?></h2>
                        <p class="muted" style="margin:0;font-size:0.86rem;"><?= $e($meta['note']) ?></p>
                    </div>

                    <div class="proposal-actions">
                        <?php if ($st === 'draft'): ?>
                            <a href="/societies/<?= $e($s->getId()) ?>/edit" class="btn btn-outline btn-sm btn-pill">Edit Draft</a>
                            <form action="/societies/<?= $e($s->getId()) ?>/submit" method="POST">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="submit" class="btn btn-primary btn-sm btn-pill">Submit for Review</button>
                            </form>
                            <form action="/societies/<?= $e($s->getId()) ?>/delete" method="POST" data-no-ajax data-proposal-delete-form data-society-name="<?= $e($s->getName()) ?>">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="button" class="btn btn-outline btn-sm btn-pill" data-proposal-delete-trigger style="color:var(--sem-danger);border-color:oklch(53% 0.20 25 / 0.28);">Delete</button>
                            </form>
                        <?php elseif ($st === 'pending_approval'): ?>
                            <form action="/societies/<?= $e($s->getId()) ?>/unsubmit" method="POST">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="submit" class="btn btn-outline btn-sm btn-pill">Unsubmit</button>
                            </form>
                        <?php elseif ($s->canEditProposal()): ?>
                            <a href="/societies/<?= $e($s->getId()) ?>/edit" class="btn btn-primary btn-sm btn-pill">Edit &amp; Resubmit</a>
                            <form action="/societies/<?= $e($s->getId()) ?>/delete" method="POST" data-no-ajax data-proposal-delete-form data-society-name="<?= $e($s->getName()) ?>">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="button" class="btn btn-outline btn-sm btn-pill" data-proposal-delete-trigger style="color:var(--sem-danger);border-color:oklch(53% 0.20 25 / 0.28);">Delete</button>
                            </form>
                        <?php elseif ($st === 'approved'): ?>
                            <a href="/manage/<?= $e($s->getId()) ?>" class="btn btn-dark btn-sm btn-pill">Manage Society →</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="proposal-bar-wrap">
                    <div class="proposal-bar-track">
                        <div class="proposal-bar-fill <?= $meta['bar'] ?>" style="width:<?= $meta['pct'] ?>%;"></div>
                    </div>
                    <div class="proposal-bar-labels">
                        <span class="<?= $st === 'draft' ? 'is-on' : '' ?>">Draft</span>
                        <span class="<?= in_array($st, ['pending_approval', 'revision_requested'], true) ? 'is-on' : '' ?>"><?= $st === 'revision_requested' ? 'Revision Requested' : 'Under Review' ?></span>
                        <span class="<?= in_array($st, ['approved', 'rejected', 'deactivated'], true) ? 'is-on' : '' ?>"><?= $e($meta['thirdStage']) ?></span>
                    </div>
                </div>

                <?php if ($logs !== []): ?>
                    <div class="proposal-log">
                        <?php $latest = $logs[0]; ?>
                        <strong><?= in_array($st, ['pending', 'pending_approval'], true) && trim((string) $latest->getRemarks()) !== '' ? 'Previous admin feedback:' : 'Admin note (' . $e(ucfirst($latest->getDecision())) . '):' ?></strong>
                        <?= $e($latest->getRemarks()) ?>
                        <span class="muted mono" style="margin-left:6px;font-size:0.75rem;">· <?= $e($latest->getCreatedAt()->format('d M Y')) ?></span>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div data-proposal-delete-modal hidden style="position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:20px;background:oklch(15% 0.02 250 / 0.58);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);" aria-hidden="true">
    <section role="dialog" aria-modal="true" aria-labelledby="proposal-delete-title" aria-describedby="proposal-delete-description" tabindex="-1" style="width:min(100%,460px);padding:28px;border-radius:20px;background:#fff;box-shadow:0 24px 70px oklch(10% 0.02 250 / 0.28);">
        <h2 id="proposal-delete-title" style="margin:0 0 10px;font-size:1.35rem;">Delete proposal?</h2>
        <p id="proposal-delete-description" style="margin:0;color:var(--ink-muted);line-height:1.55;">Delete <strong data-proposal-delete-name></strong>? This action cannot be undone.</p>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:24px;">
            <button type="button" class="btn btn-outline btn-pill" data-proposal-delete-cancel>Cancel</button>
            <button type="button" class="btn btn-pill" data-proposal-delete-confirm style="background:var(--sem-danger);color:#fff;border-color:var(--sem-danger);">Delete Proposal</button>
        </div>
    </section>
</div>
<script>
    (() => {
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
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            targetForm = null;
            previousFocus?.focus();
        };

        document.querySelectorAll('[data-proposal-delete-trigger]').forEach((button) => {
            button.addEventListener('click', () => {
                targetForm = button.closest('[data-proposal-delete-form]');
                if (!targetForm) return;
                previousFocus = button;
                societyName.textContent = targetForm.dataset.societyName || 'this society';
                modal.hidden = false;
                modal.style.display = 'flex';
                modal.setAttribute('aria-hidden', 'false');
                dialog.focus();
            });
        });

        cancel.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', (event) => {
            if (modal.hidden) return;
            if (event.key === 'Escape') {
                closeModal();
                return;
            }
            if (event.key === 'Tab') {
                const active = document.activeElement;
                if (event.shiftKey && (active === cancel || active === dialog)) {
                    event.preventDefault();
                    confirm.focus();
                } else if (!event.shiftKey && (active === confirm || active === dialog)) {
                    event.preventDefault();
                    cancel.focus();
                }
            }
        });
        confirm.addEventListener('click', () => {
            if (targetForm) targetForm.requestSubmit();
        });
    })();
</script>
