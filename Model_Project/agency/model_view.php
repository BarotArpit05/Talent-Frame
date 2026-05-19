<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('agency');

$modelId = (int) ($_GET['id'] ?? 0);
$modelUser = db_fetch_one(
    "SELECT * FROM users WHERE id = ? AND role = 'model' AND is_active = 1 LIMIT 1",
    'i',
    [$modelId]
);

if (!$modelUser) {
    set_flash('danger', 'Model profile not found.');
    redirect('agency/models.php');
}

$profile = get_model_profile($modelId);
$portfolio = db_fetch_all(
    'SELECT * FROM portfolio_images WHERE user_id = ? ORDER BY sort_order ASC, id DESC',
    'i',
    [$modelId]
);
$works = db_fetch_all(
    'SELECT * FROM previous_works WHERE user_id = ? ORDER BY project_year DESC, id DESC',
    'i',
    [$modelId]
);

$pageTitle = 'Model Profile';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="glass-panel profile-detail-card mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-4">
                    <div class="profile-detail-image">
                        <?php if (!empty($profile['profile_image'])): ?>
                            <img src="<?= e(upload_url($profile['profile_image'])) ?>" alt="<?= e(get_model_display_name($modelUser, $profile)) ?>">
                        <?php else: ?>
                            <div class="talent-placeholder large"><i class="bi bi-person-square"></i></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-8">
                    <span class="section-chip">Model Profile</span>
                    <h1 class="section-title mb-2"><?= e(get_model_display_name($modelUser, $profile)) ?></h1>
                    <p class="text-muted-light mb-3"><?= e(trim(($profile['city'] ?? '') . ', ' . ($profile['country'] ?? ''), ', ')) ?></p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php if (!empty($profile['categories'])): ?><span class="badge badge-gold"><?= e($profile['categories']) ?></span><?php endif; ?>
                        <?php if (!empty($profile['availability_status'])): ?><span class="badge badge-soft"><?= e($profile['availability_status']) ?></span><?php endif; ?>
                        <?php if (!empty($profile['height_cm'])): ?><span class="badge badge-soft"><?= e((string) $profile['height_cm']) ?> cm</span><?php endif; ?>
                        <?php if (!empty($profile['age'])): ?><span class="badge badge-soft"><?= e((string) $profile['age']) ?> yrs</span><?php endif; ?>
                    </div>
                    <p class="mb-4"><?= e($profile['bio'] ?: 'This model has not added a bio yet.') ?></p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="<?= e(url('agency/chat.php?model=' . $modelUser['id'])) ?>" class="btn btn-gold">Start Encrypted Chat</a>
                        <?php if (!empty($profile['instagram_link'])): ?>
                            <a href="<?= e($profile['instagram_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light">Instagram</a>
                        <?php endif; ?>
                        <?php if (!empty($profile['website_link'])): ?>
                            <a href="<?= e($profile['website_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light">Website</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-panel mb-4">
                    <span class="section-chip subtle">Portfolio</span>
                    <h2 class="section-title small">Visual highlights</h2>
                    <div class="row g-3 mt-1">
                        <?php if ($portfolio): ?>
                            <?php foreach ($portfolio as $image): ?>
                                <div class="col-md-6">
                                    <div class="portfolio-card">
                                        <img src="<?= e(upload_url($image['image_path'])) ?>" alt="<?= e($image['caption'] ?: 'Portfolio image') ?>" class="portfolio-thumb">
                                        <div class="portfolio-card-body">
                                            <p class="mb-0"><?= e($image['caption'] ?: 'Portfolio image') ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="empty-card">
                                    <i class="bi bi-images"></i>
                                    <p class="mb-0">No portfolio images uploaded yet.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="glass-panel">
                    <span class="section-chip subtle">Previous Work</span>
                    <h2 class="section-title small">Project history</h2>
                    <?php if ($works): ?>
                        <div class="mini-list mt-3">
                            <?php foreach ($works as $work): ?>
                                <div class="mini-list-item">
                                    <strong><?= e($work['title']) ?></strong>
                                    <p class="mb-1 text-muted-light small"><?= e($work['client_name']) ?><?= !empty($work['project_year']) ? ' • ' . e((string) $work['project_year']) : '' ?></p>
                                    <p class="mb-0"><?= e($work['description']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card mt-3">
                            <i class="bi bi-briefcase"></i>
                            <p class="mb-0">No previous work entries added yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
