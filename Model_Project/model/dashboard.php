<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('model');

$user = current_user();
ensure_model_profile((int) $user['id']);
$profile = get_model_profile((int) $user['id']);
$pageTitle = 'Model Dashboard';

$portfolioCount = get_portfolio_count((int) $user['id']);
$workCount = get_previous_work_count((int) $user['id']);
$conversationCount = get_conversation_count_for_user((int) $user['id'], 'model');
$profileCompletion = get_profile_completion_score($profile);

$recentWorks = db_fetch_all(
    'SELECT * FROM previous_works WHERE user_id = ? ORDER BY created_at DESC LIMIT 3',
    'i',
    [(int) $user['id']]
);

$recentConversations = get_conversations_for_user('model', (int) $user['id']);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="dashboard-hero mb-4">
            <div>
                <span class="section-chip">Model Dashboard</span>
                <h1 class="dashboard-title"><?= e(get_model_display_name($user, $profile)) ?></h1>
                <p class="dashboard-copy">Manage your premium profile, update your portfolio, and respond to agency outreach from one polished workspace.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('model/profile.php')) ?>" class="btn btn-gold">Edit Profile</a>
                <a href="<?= e(url('model/portfolio.php')) ?>" class="btn btn-outline-light">Manage Portfolio</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) $profileCompletion) ?>%</span>
                    <span class="stat-label">Profile Completion</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) $portfolioCount) ?></span>
                    <span class="stat-label">Portfolio Images</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) $workCount) ?></span>
                    <span class="stat-label">Previous Work Entries</span>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card dark h-100">
                    <span class="stat-value"><?= e((string) $conversationCount) ?></span>
                    <span class="stat-label">Agency Conversations</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Profile Snapshot</span>
                            <h2 class="section-title small">How agencies see you</h2>
                        </div>
                        <a href="<?= e(url('model/profile.php')) ?>" class="btn btn-outline-light btn-sm">Update</a>
                    </div>

                    <div class="profile-preview">
                        <div class="profile-preview-avatar">
                            <?php if (!empty($profile['profile_image'])): ?>
                                <img src="<?= e(upload_url($profile['profile_image'])) ?>" alt="<?= e(get_model_display_name($user, $profile)) ?>">
                            <?php else: ?>
                                <div class="avatar-fallback"><i class="bi bi-camera2"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="profile-preview-meta">
                            <h3><?= e(get_model_display_name($user, $profile)) ?></h3>
                            <p class="text-muted-light mb-2"><?= e($profile['categories'] ?: 'Add your main modeling categories') ?></p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge badge-soft"><?= e($profile['city'] ?: 'City pending') ?></span>
                                <span class="badge badge-soft"><?= e($profile['availability_status'] ?: 'Availability pending') ?></span>
                                <span class="badge badge-soft"><?= e($profile['height_cm'] ? $profile['height_cm'] . ' cm' : 'Height pending') ?></span>
                            </div>
                            <p class="mb-0"><?= e($profile['bio'] ?: 'Complete your bio to introduce your style, specialties, and recent work highlights.') ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Recent Conversations</span>
                            <h2 class="section-title small">Agency activity</h2>
                        </div>
                        <a href="<?= e(url('model/chat.php')) ?>" class="btn btn-outline-light btn-sm">Open Chat</a>
                    </div>

                    <?php if ($recentConversations): ?>
                        <div class="conversation-mini-list">
                            <?php foreach (array_slice($recentConversations, 0, 4) as $conversation): ?>
                                <a class="conversation-mini-item" href="<?= e(url('model/chat.php?agency=' . $conversation['peer_id'])) ?>">
                                    <div>
                                        <strong><?= e($conversation['company_name'] ?: $conversation['peer_name']) ?></strong>
                                        <p class="mb-0 text-muted-light small"><?= e(($conversation['city'] ?: 'Agency') . (($conversation['country'] ?? '') ? ', ' . $conversation['country'] : '')) ?></p>
                                    </div>
                                    <?php if ((int) $conversation['unread_count'] > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning"><?= e((string) $conversation['unread_count']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card">
                            <i class="bi bi-chat-square-heart"></i>
                            <p class="mb-0">No agency conversations yet. Once an agency reaches out, you can reply from your private end-to-end chat inbox.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-6">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Portfolio</span>
                            <h2 class="section-title small">Visual assets</h2>
                        </div>
                        <a href="<?= e(url('model/portfolio.php')) ?>" class="btn btn-outline-light btn-sm">Manage</a>
                    </div>
                    <p class="mb-0">You currently have <strong><?= e((string) $portfolioCount) ?></strong> image<?= $portfolioCount === 1 ? '' : 's' ?> in your portfolio gallery.</p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="glass-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="section-chip subtle">Previous Work</span>
                            <h2 class="section-title small">Recent credits</h2>
                        </div>
                        <a href="<?= e(url('model/previous_work.php')) ?>" class="btn btn-outline-light btn-sm">Manage</a>
                    </div>
                    <?php if ($recentWorks): ?>
                        <div class="mini-list">
                            <?php foreach ($recentWorks as $work): ?>
                                <div class="mini-list-item">
                                    <strong><?= e($work['title']) ?></strong>
                                    <p class="mb-0 text-muted-light small"><?= e($work['client_name']) ?><?= !empty($work['project_year']) ? ' • ' . e((string) $work['project_year']) : '' ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="mb-0">Add past projects, editorials, campaigns, and brand work to strengthen your profile.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
