<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Digital Member Roster — <?= $e($society->getSocietyName()) ?></h3>
        <a href="/TARHub/TARHub/public/module1/dashboard" class="btn btn-outline-secondary btn-sm">Dashboard</a>
    </div>

    <?php if (!empty($flashSuccess)): ?><div class="alert alert-success"><?= $e($flashSuccess) ?></div><?php endif; ?>
    <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= $e($flashError) ?></div><?php endif; ?>

    <form method="GET" class="row g-2 mb-3">
        <input type="hidden" name="society_id" value="<?= (int) $society->getId() ?>">
        <div class="col-md-8"><input type="text" name="q" value="<?= $e($search) ?>" class="form-control" placeholder="Search member by name, student ID, or role..."></div>
        <div class="col-md-4"><button type="submit" class="btn btn-dark w-100">Search Roster</button></div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= $e($m->getUser()?->getStudentStaffId()) ?></td>
                            <td><?= $e($m->getUser()?->getFullName()) ?></td>
                            <td><?= $e($m->getUser()?->getEmail()) ?></td>
                            <td><?= $e($m->getCommitteeRole()) ?></td>
                            <td><span class="badge <?= $m->getStatus() === 'ACTIVE' ? 'bg-success' : ($m->getStatus() === 'PENDING' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= $e($m->getStatus()) ?></span></td>
                            <td class="d-flex gap-2">
                                <a href="/TARHub/TARHub/public/module1/members/profile?member_id=<?= (int) $m->getId() ?>" class="btn btn-sm btn-outline-primary">Engagement</a>
                                <?php if ($m->getStatus() === 'PENDING'): ?>
                                    <form method="POST" action="/TARHub/TARHub/public/module1/members/decide" class="d-flex gap-1">
                                        <?= $csrfField ?>
                                        <input type="hidden" name="society_id" value="<?= (int) $society->getId() ?>">
                                        <input type="hidden" name="member_id" value="<?= (int) $m->getId() ?>">
                                        <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success">Approve</button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>