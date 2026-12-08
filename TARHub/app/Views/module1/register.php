<div class="container py-5" style="max-width: 520px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-1">Student Account Registration</h4>
            <p class="text-muted small mb-4">Register to join societies and participate in campus events</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= $e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/TARHub/TARHub/public/register">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label">Student ID</label>
                    <input type="text" name="student_staff_id" class="form-control" placeholder="e.g. 25WMR09850" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">TAR UMT Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password (min 8 characters)</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Register</button>
            </form>
            <div class="mt-3 text-center small">
                Already registered? <a href="/TARHub/TARHub/public/login">Sign in</a>
            </div>
        </div>
    </div>
</div>