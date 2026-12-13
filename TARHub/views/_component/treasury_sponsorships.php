<?php
/**
 * Treasury Tab 3: Sponsorship Management (Image 3).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var list<\App\Entity\Treasury\Sponsorship> $sponsorships
 */
$sid = (int) $society->getId();
$isOwner = (bool) ($portalCtx['isOwner'] ?? false);
$totalPledged = 0.0;
$totalReceived = 0.0;
$inKindCount = 0;
foreach ($sponsorships as $sp) {
    $totalPledged += (float) $sp->getPledgedAmount();
    $totalReceived += (float) $sp->getReceivedAmount();
    if ($sp->getSponsorshipType() === 'in_kind') {
        $inKindCount++;
    }
}
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Corporate &amp; Alumni Partnerships · AES-256-GCM + AAD Vault</div>
        <h1>Sponsorship Management</h1>
        <p>Track cash and in-kind sponsorships, record verified cash tranches, and decrypt liaison banking details in memory (Owner only).</p>
    </div>
    <div class="portal-actions">
        <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-new-sponsorship">+ Add Sponsorship</button>
    </div>
</div>

<div class="grid-3" style="margin-bottom:20px;">
    <div class="kpi-card">
        <div class="kpi-label">Total Pledged Sponsorships</div>
        <div class="kpi-value">RM <?= $e(number_format($totalPledged, 2)) ?></div>
        <div class="kpi-sub"><span><?= count($sponsorships) ?> active partnerships</span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Verified Cash Received</div>
        <div class="kpi-value" style="color:var(--sem-success);">RM <?= $e(number_format($totalReceived, 2)) ?></div>
        <div class="kpi-sub"><span>Posted to treasury ledger</span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Outstanding / In-Kind</div>
        <div class="kpi-value" style="color:var(--brand-accent);">RM <?= $e(number_format(max(0.0, $totalPledged - $totalReceived), 2)) ?></div>
        <div class="kpi-sub"><span><?= $inKindCount ?> in-kind partner<?= $inKindCount === 1 ? '' : 's' ?></span></div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;">
        <strong style="font-size:0.92rem;">Sponsor Directory</strong>
        <span class="muted" style="font-size:0.78rem;">Bank / Liaison Vault · Masked Display by Default</span>
    </div>
    <div style="overflow-x:auto;">
        <table class="data-table" style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
                <tr style="background:var(--bg-subtle);text-align:left;font-size:0.74rem;text-transform:uppercase;color:var(--ink-muted);">
                    <th style="padding:10px 16px;">Partner</th>
                    <th style="padding:10px 12px;">Type</th>
                    <th style="padding:10px 12px;">Status</th>
                    <th style="padding:10px 12px;">Pledged / Received</th>
                    <th style="padding:10px 12px;">Masked Liaison / Bank</th>
                    <th style="padding:10px 16px;text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sponsorships as $sp):
                    $spId = (int) $sp->getId();
                ?>
                    <tr style="border-top:1px solid var(--border-subtle);">
                        <td style="padding:12px 16px;">
                            <strong><?= $e($sp->getSponsorName()) ?></strong>
                            <div class="mono muted" style="font-size:0.72rem;"><?= $e($sp->getSponsorCode()) ?></div>
                        </td>
                        <td style="padding:12px;"><span class="badge"><?= $e(strtoupper($sp->getSponsorshipType())) ?></span></td>
                        <td style="padding:12px;">
                            <span class="kpi-pill <?= in_array($sp->getStatus(), ['paid', 'fulfilled'], true) ? 'green' : 'amber' ?>"><?= $e(ucfirst($sp->getStatus())) ?></span>
                        </td>
                        <td style="padding:12px;" class="mono">
                            <strong>RM <?= $e(number_format((float) $sp->getPledgedAmount(), 2)) ?></strong>
                            <div style="font-size:0.75rem;color:var(--sem-success);">RM <?= $e(number_format((float) $sp->getReceivedAmount(), 2)) ?> received</div>
                        </td>
                        <td style="padding:12px;" class="mono muted" style="font-size:0.78rem;">
                            <div><?= $e($sp->getLiaisonEmailMasked()) ?></div>
                            <div><?= $e($sp->getBankAccountMasked()) ?></div>
                        </td>
                        <td style="padding:12px 16px;text-align:right;">
                            <button type="button" class="btn btn-outline btn-sm" data-p-open="modal-sponsor-<?= $spId ?>">Details</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($sponsorships === []): ?>
                    <tr><td colspan="6" style="padding:28px;text-align:center;color:var(--ink-muted);">No sponsorships recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Partnership & Banking Details Modals (Image 3) -->
<?php foreach ($sponsorships as $sp):
    $spId = (int) $sp->getId();
?>
<div class="p-modal-backdrop" id="modal-sponsor-<?= $spId ?>" hidden aria-hidden="true">
    <div class="p-modal" role="dialog" aria-modal="true">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow"><?= $e(strtoupper($sp->getSponsorshipType())) ?> SPONSORSHIP · SPN-<?= $spId ?></div>
                <h3 style="margin:2px 0 0;font-size:1.15rem;"><?= $e($sp->getSponsorName()) ?></h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <div class="p-modal-body">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <span class="mono muted" style="font-size:0.8rem;">Reference: <?= $e($sp->getSponsorCode()) ?></span>
                <span class="kpi-pill <?= in_array($sp->getStatus(), ['paid', 'fulfilled'], true) ? 'green' : 'amber' ?>"><?= $e(ucfirst($sp->getStatus())) ?></span>
            </div>

            <div class="grid-2" style="gap:10px;margin-bottom:14px;">
                <div style="background:var(--bg-subtle);padding:12px 14px;border-radius:12px;">
                    <div class="muted" style="font-size:0.75rem;">Pledged</div>
                    <div class="mono" style="font-size:1.1rem;font-weight:800;">RM <?= $e(number_format((float) $sp->getPledgedAmount(), 2)) ?></div>
                </div>
                <div style="background:#ECFDF5;padding:12px 14px;border-radius:12px;">
                    <div style="font-size:0.75rem;color:#047857;">Received / Fulfilled</div>
                    <div class="mono" style="font-size:1.1rem;font-weight:800;color:#047857;">RM <?= $e(number_format((float) $sp->getReceivedAmount(), 2)) ?></div>
                </div>
            </div>

            <div style="font-size:0.83rem;line-height:1.65;margin-bottom:14px;">
                <div><strong>Masked Liaison Email:</strong> <span class="mono"><?= $e($sp->getLiaisonEmailMasked()) ?></span></div>
                <div><strong>Masked Banking Reference:</strong> <span class="mono"><?= $e($sp->getBankAccountMasked()) ?></span></div>
            </div>

            <div class="vault-box" style="margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:0.82rem;color:var(--brand-accent);">AES-256-GCM Encrypted Banking &amp; Contact Payload</strong>
                    <?php if (!$isOwner): ?><span class="owner-lock">🔒 Owner Only</span><?php endif; ?>
                </div>
                <div class="muted" style="font-size:0.75rem;margin:3px 0 8px;">Decrypted in memory on Society Owner POST request only. Automatically cleared when modal closes.</div>
                <?php if ($isOwner): ?>
                    <button type="button" class="btn btn-dark btn-sm"
                            data-vault-decrypt="/manage/<?= $sid ?>/treasury/sponsorships/<?= $spId ?>/decrypt"
                            data-vault-csrf="<?= $e($csrf()) ?>"
                            data-vault-target="vault-sp-<?= $spId ?>">Decrypt Banking Details</button>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm" disabled title="Only the Society Owner can decrypt banking credentials">Decrypt Banking Details (Locked)</button>
                <?php endif; ?>
                <div class="vault-output" id="vault-sp-<?= $spId ?>" data-vault-output></div>
            </div>

            <?php if ($sp->getSponsorshipType() === 'cash'): ?>
            <div style="border:1px solid var(--border-subtle);border-radius:12px;padding:12px 14px;">
                <div style="font-size:0.82rem;font-weight:700;margin-bottom:8px;">Record Verified Cash Tranche Inflow</div>
                <form action="/manage/<?= $sid ?>/treasury/sponsorships/<?= $spId ?>/tranche" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <input class="input mono" name="amount" type="number" step="0.01" min="0.01" placeholder="Amount (RM)" required style="width:140px;">
                    <button type="submit" class="btn btn-primary btn-sm">Post Cash Inflow</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <div class="p-modal-foot">
            <button type="button" class="btn btn-outline btn-sm" data-p-close>Close</button>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Add New Sponsorship Modal -->
<div class="p-modal-backdrop" id="modal-new-sponsorship" hidden aria-hidden="true">
    <div class="p-modal" style="max-width:520px;" role="dialog" aria-modal="true">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow">AES-256-GCM + AAD Encryption</div>
                <h3 style="margin:2px 0 0;font-size:1.12rem;">Record New Sponsorship</h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form action="/manage/<?= $sid ?>/treasury/sponsorships" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="p-modal-body">
                <div class="form-row"><label>Sponsor Organization Name</label><input class="input" name="sponsor_name" required placeholder="e.g. Apex Cloud Partners Sdn Bhd"></div>
                <div class="grid-2">
                    <div class="form-row">
                        <label>Sponsorship Type</label>
                        <select name="sponsorship_type" class="select">
                            <option value="cash">Cash Sponsorship</option>
                            <option value="in_kind">In-Kind Sponsorship</option>
                        </select>
                    </div>
                    <div class="form-row"><label>Pledged Amount (RM)</label><input class="input mono" name="pledged_amount" type="number" step="0.01" min="0.01" required placeholder="5000.00"></div>
                </div>
                <div class="form-row"><label>Liaison Email (Encrypted at rest)</label><input class="input" name="liaison_email" type="email" required placeholder="finance@partner.com.my"></div>
                <div class="form-row"><label>Bank Account Number (Encrypted at rest)</label><input class="input mono" name="bank_account" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="60" data-digits-only="Bank account number" required placeholder="880011223344 (digits only)"></div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-p-close>Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Encrypt &amp; Save Sponsorship</button>
            </div>
        </form>
    </div>
</div>
