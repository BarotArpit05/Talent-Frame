<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('agency');

$user = current_user();
ensure_agency_profile((int) $user['id']);
$profile = get_agency_profile((int) $user['id']);
$pageTitle = 'Agency Dashboard';

$activeModels = db_fetch_one("SELECT COUNT(*) AS total FROM users WHERE role = 'model' AND is_active = 1");
$availableModels = db_fetch_one(
    "SELECT COUNT(*) AS total
     FROM users u
     INNER JOIN model_profiles mp ON mp.user_id = u.id
     WHERE u.role = 'model' AND u.is_active = 1 AND mp.availability_status = 'Available'"
);
$conversationCount = get_conversation_count_for_user((int) $user['id'], 'agency');
$recentModels = db_fetch_all(
    "SELECT
        u.id,
        u.name,
        mp.stage_name,
        mp.display_name,
        mp.city,
        mp.categories,
        mp.availability_status,
        mp.profile_image
    FROM users u
    LEFT JOIN model_profiles mp ON mp.user_id = u.id
    WHERE u.role = 'model' AND u.is_active = 1
    ORDER BY mp.updated_at DESC, u.created_at DESC
    LIMIT 4"
);

$recentConversations = get_conversations_for_user('agency', (int) $user['id']);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="dashboard-hero mb-4">
            <div>
                <span class="section-chip">Agency Dashboard</span>
                <h1 class="dashboard-title"><?= e(get_agency_display_name($user, $profile)) ?></h1>
                <p class="dashboard-copy">Discover premium talent, filter by casting needs, and manage direct end-to-end encrypted conversations with models.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('agency/models.php')) ?>" class="btn btn-gold">Browse Models</a>
                <a href="<?= e(url('agency/chat.php')) ?>" class="btn btn-outline-light">Open Chat</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($activeModels['total'] ?? 0)) ?></span>
                    <span class="stat-label">Active Models</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) ($availableModels['total'] ?? 0)) ?></span>
                    <span class="stat-label">Available Now</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) $conversationCount) ?></span>
                    <span class="stat-label">Model Conversations</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) get_unread_message_count((int) $user['id'])) ?></span>
                    <span class="stat-label">Unread Messages</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Directory Snapshot</span>
                            <h2 class="section-title small">Recently updated model profiles</h2>
                        </div>
                        <a href="<?= e(url('agency/models.php')) ?>" class="btn btn-outline-light btn-sm">Explore All</a>
                    </div>

                    <div class="row g-3">
                        <?php foreach ($recentModels as $model): ?>
                            <div class="col-md-6">
                                <div class="talent-card compact h-100">
                                    <div class="talent-image-wrap compact">
                                        <?php if (!empty($model['profile_image'])): ?>
                                            <img src="<?= e(upload_url($model['profile_image'])) ?>" alt="<?= e($model['stage_name'] ?: $model['name']) ?>" class="talent-image">
                                        <?php else: ?>
                                            <div class="talent-placeholder"><i class="bi bi-image"></i></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="talent-body">
                                        <h3><?= e($model['stage_name'] ?: $model['display_name'] ?: $model['name']) ?></h3>
                                        <p class="text-muted-light small mb-2"><?= e($model['city'] ?: 'City pending') ?></p>
                                        <p class="talent-category"><?= e($model['categories'] ?: 'Model categories pending') ?></p>
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <span class="badge badge-soft"><?= e($model['availability_status'] ?: 'Availability pending') ?></span>
                                            <a href="<?= e(url('agency/model_view.php?id=' . $model['id'])) ?>" class="btn btn-outline-light btn-sm">View Profile</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Recent Chats</span>
                            <h2 class="section-title small">Model outreach</h2>
                        </div>
                        <a href="<?= e(url('agency/chat.php')) ?>" class="btn btn-outline-light btn-sm">Open Inbox</a>
                    </div>
                    <?php if ($recentConversations): ?>
                        <div class="conversation-mini-list">
                            <?php foreach (array_slice($recentConversations, 0, 5) as $conversation): ?>
                                <a class="conversation-mini-item" href="<?= e(url('agency/chat.php?model=' . $conversation['peer_id'])) ?>">
                                    <div>
                                        <strong><?= e($conversation['stage_name'] ?: $conversation['display_name'] ?: $conversation['peer_name']) ?></strong>
                                        <p class="mb-0 text-muted-light small"><?= e($conversation['categories'] ?: 'Model') ?></p>
                                    </div>
                                    <?php if ((int) $conversation['unread_count'] > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning"><?= e((string) $conversation['unread_count']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card">
                            <i class="bi bi-chat-left-text"></i>
                            <p class="mb-0">No conversations yet. Start one from a model profile when you find a strong fit.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
