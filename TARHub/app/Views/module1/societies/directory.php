<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold">Official TAR UMT Society Directory</h3>
        <div class="d-flex gap-2">
            <a href="/TARHub/TARHub/public/module1/societies/apply" class="btn btn-primary btn-sm">+ Register New Society</a>
            <a href="/TARHub/TARHub/public/module1/dashboard" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?><div class="alert alert-success"><?= $e($flashSuccess) ?></div><?php endif; ?>
    <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= $e($flashError) ?></div><?php endif; ?>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6"><input type="text" name="q" value="<?= $e($search) ?>" class="form-control" placeholder="Search society name, code, or category..."></div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="ACTIVE" <?= $status === 'ACTIVE' ? 'selected' : '' ?>>ACTIVE</option>
                <option value="PENDING" <?= $status === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                <option value="RENEWAL_PENDING" <?= $status === 'RENEWAL_PENDING' ? 'selected' : '' ?>>RENEWAL_PENDING</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-dark w-100">Filter</button></div>
    </form>

    <div class="row g-3">
        <?php foreach ($societies as $soc): ?>
            <div class="col-md-6">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-secondary"><?= $e($soc->getSocietyCode()) ?></span>
                            <span class="badge <?= $soc->getStatus() === 'ACTIVE' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= $e($soc->getStatus()) ?></span>
                        </div>
                        <h5 class="fw-bold mt-2"><?= $e($soc->getSocietyName()) ?></h5>
                        <p class="text-muted small mb-2"><?= $e($soc->getCategory()) ?> &bull; Term <?= $e($soc->getAcademicYear()) ?></p>
                        <p class="small"><?= $e($soc->getDescription()) ?></p>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <?php if ($soc->getStatus() === 'ACTIVE'): ?>
                                <form method="POST" action="/TARHub/TARHub/public/module1/members/join">
                                    <?= $joinCsrf ?>
                                    <input type="hidden" name="society_id" value="<?= (int) $soc->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">Apply Membership</button>
                                </form>
                                <form method="POST" action="/TARHub/TARHub/public/module1/societies/renew" class="d-flex gap-1">
                                    <?= $dsaCsrf ?>
                                    <input type="hidden" name="society_id" value="<?= (int) $soc->getId() ?>">
                                    <input type="hidden" name="academic_year" value="2027/2028">
                                    <button type="submit" class="btn btn-sm btn-outline-warning">Renew 2027/2028</button>
                                </form>
                            <?php endif; ?>

                            <?php if (($auth['account_type'] ?? '') === 'dsa_officer'): ?>
                                <form method="POST" action="/TARHub/TARHub/public/module1/societies/dsa-review" class="d-flex gap-1">
                                    <?= $dsaCsrf ?>
                                    <input type="hidden" name="society_id" value="<?= (int) $soc->getId() ?>">
                                    <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success">DSA Approve</button>
                                    <button type="submit" name="decision" value="suspend" class="btn btn-sm btn-danger">Suspend</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>