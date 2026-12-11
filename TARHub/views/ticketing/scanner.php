<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Proposal\Event $event */
/** @var list<\App\Entity\Ticketing\AttendanceLog> $logs */
?>
<div class="page-header">
    <div>
        <span class="badge badge-teal">Module 4 Door Check-In</span>
        <h1 style="margin-top:6px;">QR Scanner — <?= $e($event->getTitle()) ?></h1>
        <p class="muted">Verifies HMAC-SHA256 signature and atomically locks one-time check-in against replay attacks.</p>
    </div>
    <a href="/events/<?= $e($event->getId()) ?>/attendance/export" class="btn btn-outline">Export Attendance CSV</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Scan / Paste Signed QR Payload</h2>
        <form action="/events/<?= $e($event->getId()) ?>/scan" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="form-group">
                <label for="qr_payload">Signed QR Token</label>
                <textarea id="qr_payload" name="qr_payload" class="form-control mono" rows="3" required placeholder="Paste attendee QR payload..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Verify & Check In Attendee</button>
        </form>
    </div>

    <div class="card">
        <h2>Checked-In Attendance Log (<?= count($logs) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Ticket ID</th><th>Attendee</th><th>Checked In At</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="mono">#<?= $e($l->getTicket()->getId()) ?></td>
                        <td><?= $e($l->getTicket()->getRegistration()->getUser()->getName()) ?></td>
                        <td class="mono"><?= $e($l->getCheckedInAt()->format('Y-m-d H:i:s')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
