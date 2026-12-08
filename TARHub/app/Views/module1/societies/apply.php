<div class="container py-4" style="max-width: 640px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">New Society Registration Application</h4>
            <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= $e($flashError) ?></div><?php endif; ?>

            <form method="POST" action="/TARHub/TARHub/public/module1/societies/apply">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label">Society Code</label>
                    <input type="text" name="society_code" class="form-control" placeholder="e.g. AI-CLUB" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Society Name</label>
                    <input type="text" name="society_name" class="form-control" placeholder="e.g. TAR UMT Artificial Intelligence Society" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="Academic & Technology">Academic &amp; Technology</option>
                        <option value="Arts & Culture">Arts &amp; Culture</option>
                        <option value="Sports & Recreation">Sports &amp; Recreation</option>
                        <option value="Community Service">Community Service</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year" class="form-control" value="2026/2027" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Constitution &amp; Objectives</label>
                    <textarea name="description" class="form-control" rows="4" required></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Submit to DSA</button>
                    <a href="/TARHub/TARHub/public/module1/societies" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>