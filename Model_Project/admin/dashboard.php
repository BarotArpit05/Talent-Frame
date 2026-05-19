<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Admin Dashboard';

$modelCount = db_fetch_one("SELECT COUNT(*) AS total FROM users WHERE role = 'model'");
$agencyCount = db_fetch_one("SELECT COUNT(*) AS total FROM users WHERE role = 'agency'");
$portfolioCount = db_fetch_one('SELECT COUNT(*) AS total FROM portfolio_images');
$messageCount = db_fetch_one('SELECT COUNT(*) AS total FROM messages');
$conversationCount = db_fetch_one('SELECT COUNT(*) AS total FROM conversations');

$recentUsers = db_fetch_all(
    'SELECT
        u.id,
        u.role,
        u.name,
        u.email,
        u.is_active,
        u.created_at
     FROM users u
     ORDER BY u.created_at DESC
     LIMIT 8'
);

$recentConversations = db_fetch_all(
    "SELECT
        c.id,
        mu.name AS model_name,
        au.name AS agency_contact,
        ap.company_name,
        c.updated_at
     FROM conversations c
     INNER JOIN users mu ON mu.id = c.model_id
     INNER JOIN users au ON au.id = c.agency_id
     LEFT JOIN agency_profiles ap ON ap.user_id = au.id
     ORDER BY c.updated_at DESC
     LIMIT 6"
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="dashboard-hero mb-4">
            <div>
                <span class="section-chip">Admin Control Room</span>
                <h1 class="dashboard-title">Platform operations dashboard</h1>
                <p class="dashboard-copy">Monitor talent, agencies, galleries, and private messaging activity across the entire platform.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('admin/models.php')) ?>" class="btn btn-gold">Manage Models</a>
                <a href="<?= e(url('admin/settings.php')) ?>" class="btn btn-outline-light">Platform Settings</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-2">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($modelCount['total'] ?? 0)) ?></span>
                    <span class="stat-label">Models</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($agencyCount['total'] ?? 0)) ?></span>
                    <span class="stat-label">Agencies</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($portfolioCount['total'] ?? 0)) ?></span>
                    <span class="stat-label">Portfolio Images</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($messageCount['total'] ?? 0)) ?></span>
                    <span class="stat-label">Private Messages</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($conversationCount['total'] ?? 0)) ?></span>
                    <span class="stat-label">Conversations</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">New Accounts</span>
                            <h2 class="section-title small">Recent platform signups</h2>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $member): ?>
                                    <tr>
                                        <td><?= e($member['name']) ?></td>
                                        <td><span class="badge badge-soft"><?= e(ucfirst($member['role'])) ?></span></td>
                                        <td><?= e($member['email']) ?></td>
                                        <td><?= (int) $member['is_active'] === 1 ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                                        <td><?= e(format_datetime($member['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Recent Chats</span>
                            <h2 class="section-title small">Private conversation activity</h2>
                        </div>
                        <a href="<?= e(url('admin/messages.php')) ?>" class="btn btn-outline-light btn-sm">Manage</a>
                    </div>
                    <?php if ($recentConversations): ?>
                        <div class="mini-list">
                            <?php foreach ($recentConversations as $conversation): ?>
                                <div class="mini-list-item">
                                    <strong><?= e($conversation['company_name'] ?: $conversation['agency_contact']) ?></strong>
                                    <p class="mb-1 text-muted-light small">with <?= e($conversation['model_name']) ?></p>
                                    <p class="mb-0 text-muted-light small">Updated <?= e(format_chat_time($conversation['updated_at'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card">
                            <i class="bi bi-shield-lock"></i>
                            <p class="mb-0">No conversation activity yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
