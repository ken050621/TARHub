<?php
/**
 * Profile Tab 3: Verified Event Participation History (Module 4 API).
 * @var callable(mixed): string $e
 * @var list<array<string, mixed>> $history
 */
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Module 4 Attendance Ledger · QR-Verified</div>
        <h1>Verified Event Participation</h1>
        <p>Every event where your HMAC-SHA256 QR pass was scanned at the door is permanently recorded here.</p>
    </div>
    <div class="portal-actions">
        <a href="/tickets" class="btn btn-outline btn-sm btn-pill">View Active QR Passes</a>
    </div>
</div>

<?php if ($history === []): ?>
    <div class="card" style="text-align:center;padding:48px 24px;">
        <h3 style="margin:0 0 6px;">No verified check-ins yet</h3>
        <p class="muted" style="margin:0 auto 16px;max-width:420px;font-size:0.88rem;">RSVP to a campus event and have your QR ticket scanned at the entrance to build your verified participation record.</p>
        <a href="/events" class="btn btn-primary btn-sm btn-pill">Discover Campus Events →</a>
    </div>
<?php else: ?>
    <div class="profile-timeline">
        <?php foreach ($history as $h): ?>
            <div class="card profile-timeline-item">
                <div class="profile-timeline-dot" aria-hidden="true">✓</div>
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                        <strong style="font-size:0.96rem;"><?= $e($h['eventTitle'] ?? 'Campus Event') ?></strong>
                        <span class="kpi-pill green">QR Verified</span>
                    </div>
                    <div class="mono muted" style="font-size:0.78rem;margin-top:4px;">Checked in: <?= $e($h['checkedInAt'] ?? '—') ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
