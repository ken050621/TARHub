<?php
/**
 * Admin Console Section 3: Society Semester Pool Caps & Audit Sign-Off.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<\App\Entity\Treasury\SocietyAccount> $accounts
 */
?>
<section class="card admin-section" id="admin-treasury-pools" data-admin-section="treasury-pools">
    <div class="admin-section-heading">
        <div>
            <h2>Treasury &amp; Semester Pool Caps</h2>
            <p class="muted"><?= count($accounts) ?> active society treasury accounts ready for cap configuration and Stage 2 sign-off</p>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="data-table admin-table">
            <thead><tr><th>Society &amp; Term</th><th>Semester Pool Cap</th><th style="text-align:right;">Reconciliation</th></tr></thead>
            <tbody>
            <?php foreach ($accounts as $acc): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span class="admin-row-avatar"><?= $e(strtoupper(substr($acc->getSociety()->getName(), 0, 1))) ?></span>
                            <div>
                                <strong><?= $e($acc->getSociety()->getName()) ?></strong>
                                <div class="mono muted" style="font-size:0.75rem;"><?= $e($acc->getAcademicTerm()) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <form action="/admin/accounts/<?= (int) $acc->getId() ?>/pool" method="POST" class="admin-pool-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                            <span class="admin-rm-input">
                                <span class="mono muted">RM</span>
                                <input name="semester_pool_cap" type="number" step="0.01" class="mono" value="<?= $e($acc->getSemesterPoolCap()) ?>" aria-label="Pool cap for <?= $e($acc->getSociety()->getName()) ?>">
                            </span>
                            <button class="btn btn-dark btn-sm btn-pill">Update</button>
                        </form>
                    </td>
                    <td style="text-align:right;">
                        <a href="/manage/<?= (int) $acc->getSociety()->getId() ?>/treasury?tab=reconciliation" class="btn btn-outline btn-sm btn-pill">Audit / Sign-Off →</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
