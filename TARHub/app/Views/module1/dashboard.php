<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Welcome, <?= $e($auth['name']) ?></h3>
            <span class="text-muted small">ID: <?= $e($auth['student_id']) ?> &bull; Active Role: <strong><?= $e(strtoupper($auth['role'])) ?></strong></span>
        </div>
        <div class="d-flex gap-2">
            <a href="/TARHub/TARHub/public/module4/points" class="btn btn-outline-primary btn-sm">My Activity Points</a>
            <a href="/TARHub/TARHub/public/module4/tickets" class="btn btn-outline-info btn-sm">My Tickets</a>
            <a href="/TARHub/TARHub/public/module4/notifications" class="btn btn-outline-secondary btn-sm">Notifications</a>
            <a href="/TARHub/TARHub/public/module4/refunds" class="btn btn-outline-warning btn-sm">Refunds</a>
            <a href="/TARHub/TARHub/public/module4/events" class="btn btn-outline-info btn-sm">Browse Events</a>
            <a href="/TARHub/TARHub/public/" class="btn btn-outline-success btn-sm">Open Module 5 Treasury</a>
            <a href="/TARHub/TARHub/public/logout" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?><div class="alert alert-success"><?= $e($flashSuccess) ?></div><?php endif; ?>
    <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= $e($flashError) ?></div><?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module4/points" class="btn btn-success w-100 py-3">My Activity Points</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module4/tickets" class="btn btn-outline-info w-100 py-3">My Tickets</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module4/notifications" class="btn btn-outline-secondary w-100 py-3">Notifications</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module4/refunds" class="btn btn-outline-warning w-100 py-3">Refund Processing</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module4/events" class="btn btn-outline-success w-100 py-3">Module 4 Events</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module1/societies" class="btn btn-primary w-100 py-3">2.1.1 Society Directory</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module1/societies/apply" class="btn btn-outline-primary w-100 py-3">Register New Society</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module1/committee?society_id=<?= (int) ($auth['module1_society_id'] ?: 1) ?>" class="btn btn-outline-primary w-100 py-3">2.1.2 Committee Roles</a></div>
        <div class="col-md-3"><a href="/TARHub/TARHub/public/module1/members?society_id=<?= (int) ($auth['module1_society_id'] ?: 1) ?>" class="btn btn-outline-primary w-100 py-3">2.1.3 Member Roster</a></div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">My Active Society Memberships</div>
        <div class="card-body">
            <?php if (empty($memberships)): ?>
                <p class="text-muted mb-0">You have no active society memberships yet. Browse the <a href="/TARHub/TARHub/public/module1/societies">Society Directory</a> to apply.</p>
            <?php else: ?>
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Society</th><th>Code</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($memberships as $m): ?>
                            <tr>
                                <td><?= $e($m->getSociety()?->getSocietyName()) ?></td>
                                <td><?= $e($m->getSociety()?->getSocietyCode()) ?></td>
                                <td><span class="badge bg-info text-dark"><?= $e($m->getCommitteeRole()) ?></span></td>
                                <td><span class="badge bg-success"><?= $e($m->getStatus()) ?></span></td>
                                <td class="d-flex gap-2">
                                    <a href="/TARHub/TARHub/public/module1/members/profile?member_id=<?= (int) $m->getId() ?>" class="btn btn-sm btn-outline-secondary">Engagement Profile</a>
                                    <form method="POST" action="/TARHub/TARHub/public/module1/switch-society">
                                        <?= $switchCsrf ?>
                                        <input type="hidden" name="society_id" value="<?= (int) $m->getSociety()?->getId() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Set Active Context</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
