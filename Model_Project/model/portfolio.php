<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('model');

$user = current_user();
$pageTitle = 'Manage Portfolio';
$errors = [];

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $action = normalize_text($_POST['action'] ?? '');

        if ($action === 'upload') {
            $caption = normalize_text($_POST['caption'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $upload = upload_image_file($_FILES['portfolio_image'] ?? [], 'portfolio');

            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                db_execute(
                    'INSERT INTO portfolio_images (user_id, image_path, caption, sort_order, created_at)
                     VALUES (?, ?, ?, ?, NOW())',
                    'issi',
                    [(int) $user['id'], $upload['path'], $caption, $sortOrder]
                );

                set_flash('success', 'Portfolio image uploaded successfully.');
                redirect('model/portfolio.php');
            }
        }

        if ($action === 'delete') {
            $imageId = (int) ($_POST['image_id'] ?? 0);
            $image = db_fetch_one(
                'SELECT * FROM portfolio_images WHERE id = ? AND user_id = ? LIMIT 1',
                'ii',
                [$imageId, (int) $user['id']]
            );

            if (!$image) {
                $errors[] = 'Portfolio image not found.';
            } else {
                db_execute('DELETE FROM portfolio_images WHERE id = ? AND user_id = ?', 'ii', [$imageId, (int) $user['id']]);
                delete_uploaded_file($image['image_path']);
                set_flash('success', 'Portfolio image removed.');
                redirect('model/portfolio.php');
            }
        }
    }
}

$portfolioImages = db_fetch_all(
    'SELECT * FROM portfolio_images WHERE user_id = ? ORDER BY sort_order ASC, id DESC',
    'i',
    [(int) $user['id']]
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
            <div>
                <span class="section-chip">Portfolio Studio</span>
                <h1 class="section-title">Manage your portfolio images</h1>
                <p class="section-copy">Upload polished visuals that match the kind of work you want agencies to book you for.</p>
            </div>
            <span class="badge badge-gold fs-6"><?= e((string) count($portfolioImages)) ?> images</span>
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
            <div class="col-lg-4">
                <div class="glass-panel sticky-panel">
                    <span class="section-chip subtle">Upload New</span>
                    <h2 class="section-title small">Add portfolio image</h2>
                    <form method="post" enctype="multipart/form-data" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="upload">
                        <div class="col-12">
                            <label for="portfolio_image" class="form-label">Image File</label>
                            <input type="file" class="form-control" id="portfolio_image" name="portfolio_image" accept=".jpg,.jpeg,.png,.webp" required>
                        </div>
                        <div class="col-12">
                            <label for="caption" class="form-label">Caption</label>
                            <input type="text" class="form-control" id="caption" name="caption" placeholder="Campaign, beauty test, editorial...">
                        </div>
                        <div class="col-12">
                            <label for="sort_order" class="form-label">Sort Order</label>
                            <input type="number" class="form-control" id="sort_order" name="sort_order" value="0" min="0">
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-gold">Upload Image</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row g-4">
                    <?php if ($portfolioImages): ?>
                        <?php foreach ($portfolioImages as $image): ?>
                            <div class="col-md-6">
                                <div class="portfolio-card h-100">
                                    <img src="<?= e(upload_url($image['image_path'])) ?>" alt="<?= e($image['caption'] ?: 'Portfolio image') ?>" class="portfolio-thumb">
                                    <div class="portfolio-card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <h3 class="mb-1"><?= e($image['caption'] ?: 'Portfolio Image') ?></h3>
                                                <p class="mb-0 text-muted-light small">Sort order: <?= e((string) $image['sort_order']) ?></p>
                                            </div>
                                            <form method="post" onsubmit="return confirm('Delete this portfolio image?');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="image_id" value="<?= e((string) $image['id']) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                        <p class="mb-0 text-muted-light small">Uploaded <?= e(format_datetime($image['created_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-card">
                                <i class="bi bi-images"></i>
                                <p class="mb-0">Your portfolio is empty right now. Upload your first professional image to get started.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
