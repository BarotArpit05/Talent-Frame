<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Manage Portfolio Images';
$errors = [];

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $image = db_fetch_one('SELECT * FROM portfolio_images WHERE id = ? LIMIT 1', 'i', [$imageId]);

        if ($image) {
            db_execute('DELETE FROM portfolio_images WHERE id = ?', 'i', [$imageId]);
            delete_uploaded_file($image['image_path']);
            set_flash('success', 'Portfolio image deleted.');
            redirect('admin/portfolios.php');
        }
    }
}

$images = db_fetch_all(
    "SELECT
        pi.*,
        u.name,
        mp.stage_name
    FROM portfolio_images pi
    INNER JOIN users u ON u.id = pi.user_id
    LEFT JOIN model_profiles mp ON mp.user_id = u.id
    ORDER BY pi.created_at DESC"
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Admin</span>
            <h1 class="section-title">Manage portfolio images</h1>
            <p class="section-copy">Review uploaded visuals and remove assets that should not remain on the platform.</p>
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

        <div class="row g-4">
            <?php if ($images): ?>
                <?php foreach ($images as $image): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="portfolio-card h-100">
                            <img src="<?= e(upload_url($image['image_path'])) ?>" alt="<?= e($image['caption'] ?: 'Portfolio image') ?>" class="portfolio-thumb">
                            <div class="portfolio-card-body">
                                <h3><?= e($image['caption'] ?: 'Portfolio Image') ?></h3>
                                <p class="text-muted-light mb-2">Model: <?= e($image['stage_name'] ?: $image['name']) ?></p>
                                <p class="text-muted-light small mb-3">Uploaded <?= e(format_datetime($image['created_at'])) ?></p>
                                <form method="post" onsubmit="return confirm('Delete this portfolio image?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="image_id" value="<?= e((string) $image['id']) ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-card">
                        <i class="bi bi-images"></i>
                        <p class="mb-0">No portfolio images have been uploaded yet.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
