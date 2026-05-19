<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Manage Agencies';
$errors = [];

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $action = normalize_text($_POST['action'] ?? '');
        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($action === 'toggle') {
            $member = db_fetch_one("SELECT id, is_active FROM users WHERE id = ? AND role = 'agency' LIMIT 1", 'i', [$userId]);
            if ($member) {
                $newStatus = (int) $member['is_active'] === 1 ? 0 : 1;
                db_execute('UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?', 'ii', [$newStatus, $userId]);
                set_flash('success', 'Agency status updated.');
                redirect('admin/agencies.php');
            }
        }

        if ($action === 'delete') {
            db_execute("DELETE FROM users WHERE id = ? AND role = 'agency'", 'i', [$userId]);
            set_flash('success', 'Agency deleted successfully.');
            redirect('admin/agencies.php');
        }
    }
}

$agencies = db_fetch_all(
    "SELECT
        u.id,
        u.name,
        u.email,
        u.phone,
        u.is_active,
        u.created_at,
        ap.company_name,
        ap.city,
        ap.country,
        ap.website_link
    FROM users u
    LEFT JOIN agency_profiles ap ON ap.user_id = u.id
    WHERE u.role = 'agency'
    ORDER BY u.created_at DESC"
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Admin</span>
            <h1 class="section-title">Manage agencies</h1>
            <p class="section-copy">Moderate agency access and remove outdated or invalid accounts.</p>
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
                            <th>Company</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Location</th>
                            <th>Website</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agencies as $agency): ?>
                            <tr>
                                <td><?= e($agency['company_name'] ?: '-') ?></td>
                                <td><?= e($agency['name']) ?></td>
                                <td><?= e($agency['email']) ?></td>
                                <td><?= e(trim(($agency['city'] ?? '') . ', ' . ($agency['country'] ?? ''), ', ')) ?: '-' ?></td>
                                <td>
                                    <?php if (!empty($agency['website_link'])): ?>
                                        <a href="<?= e($agency['website_link']) ?>" target="_blank" rel="noopener noreferrer" class="link-gold">Visit</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $agency['is_active'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="user_id" value="<?= e((string) $agency['id']) ?>">
                                            <button type="submit" class="btn btn-outline-light btn-sm"><?= (int) $agency['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                        </form>
                                        <form method="post" onsubmit="return confirm('Delete this agency and its chat history?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= e((string) $agency['id']) ?>">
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
