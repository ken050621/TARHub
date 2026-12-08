<div class="container py-4" style="max-width: 780px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Member Engagement &amp; Soft-Skill Profile</h3>
        <a href="/TARHub/TARHub/public/module1/members?society_id=<?= (int) ($member->getSociety()?->getId() ?? 1) ?>" class="btn btn-outline-secondary btn-sm">Back to Roster</a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5 class="fw-bold"><?= $e($member->getUser()?->getFullName()) ?> (<?= $e($member->getUser()?->getStudentStaffId()) ?>)</h5>
            <p class="text-muted mb-2">Society: <?= $e($member->getSociety()?->getSocietyName()) ?> &bull; Role: <strong><?= $e($member->getCommitteeRole()) ?></strong></p>
            <div class="row text-center mt-3">
                <div class="col-4 border-end">
                    <div class="fs-4 fw-bold text-primary"><?= (int) $engagement['totalPoints'] ?></div>
                    <div class="small text-muted">Soft-Skill Points</div>
                </div>
                <div class="col-4 border-end">
                    <div class="fs-4 fw-bold text-success"><?= (int) $engagement['eventsAttended'] ?></div>
                    <div class="small text-muted">Events Checked-In</div>
                </div>
                <div class="col-4">
                    <div class="small fw-semibold text-secondary mt-2"><?= $e($engagement['source']) ?></div>
                    <div class="small text-muted">Web Service Feed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">Participation History (Consumed from Module 4 API)</div>
        <div class="card-body">
            <table class="table mb-0">
                <thead><tr><th>Event Title</th><th>Status</th><th>Points Awarded</th></tr></thead>
                <tbody>
                <?php foreach ($engagement['records'] as $rec): ?>
                    <tr>
                        <td><?= $e($rec['eventTitle'] ?? '') ?></td>
                        <td><span class="badge bg-success"><?= $e($rec['status'] ?? '') ?></span></td>
                        <td>+<?= (int) ($rec['points'] ?? 0) ?> pts</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>