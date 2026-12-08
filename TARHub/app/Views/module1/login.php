<div class="container py-5" style="max-width: 480px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-1">TARHub Sign In</h4>
            <p class="text-muted small mb-4">Module 1 — Society &amp; Committee Authentication</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= $e($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= $e($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="/TARHub/TARHub/public/login">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label">TAR UMT Email</label>
                    <input type="email" name="email" class="form-control" placeholder="sinyung@student.tarc.edu.my" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>

            <div class="mt-3 text-center small">
                New student? <a href="/TARHub/TARHub/public/register">Create an account</a>
            </div>
        </div>
    </div>
</div>