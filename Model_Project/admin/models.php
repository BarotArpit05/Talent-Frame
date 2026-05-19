<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Manage Models';
$errors = [];

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $action = normalize_text($_POST['action'] ?? '');
        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($action === 'toggle') {
            $member = db_fetch_one("SELECT id, is_active FROM users WHERE id = ? AND role = 'model' LIMIT 1", 'i', [$userId]);
            if ($member) {
                $newStatus = (int) $member['is_active'] === 1 ? 0 : 1;
                db_execute('UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?', 'ii', [$newStatus, $userId]);
                set_flash('success', 'Model status updated.');
                redirect('admin/models.php');
            }
        }

        if ($action === 'delete') {
            db_execute("DELETE FROM users WHERE id = ? AND role = 'model'", 'i', [$userId]);
            set_flash('success', 'Model deleted successfully.');
            redirect('admin/models.php');
        }
    }
}

$models = db_fetch_all(
    "SELECT
        u.id,
        u.name,
        u.email,
        u.phone,
        u.is_active,
        u.created_at,
        mp.stage_name,
        mp.city,
        mp.categories,
        mp.availability_status
    FROM users u
    LEFT JOIN model_profiles mp ON mp.user_id = u.id
    WHERE u.role = 'model'
    ORDER BY u.created_at DESC"
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Admin</span>
            <h1 class="section-title">Manage model accounts</h1>
            <p class="section-copy">Activate, deactivate, or remove model accounts from the platform.</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="glass-panel">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Stage Name</th>
                            <th>Email</th>
                            <th>City</th>
                            <th>Categories</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($models as $model): ?>
                            <tr>
                                <td><?= e($model['name']) ?></td>
                                <td><?= e($model['stage_name'] ?: '-') ?></td>
                                <td><?= e($model['email']) ?></td>
                                <td><?= e($model['city'] ?: '-') ?></td>
                                <td><?= e($model['categories'] ?: '-') ?></td>
                                <td><?= (int) $model['is_active'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="user_id" value="<?= e((string) $model['id']) ?>">
                                            <button type="submit" class="btn btn-outline-light btn-sm"><?= (int) $model['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this model account and related data?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= e((string) $model['id']) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
