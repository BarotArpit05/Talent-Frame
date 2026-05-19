<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('agency');

$pageTitle = 'Explore Models';
$search = normalize_text($_GET['search'] ?? '');
$city = normalize_text($_GET['city'] ?? '');
$category = normalize_text($_GET['category'] ?? '');
$availability = normalize_text($_GET['availability'] ?? '');
$ageMin = (int) ($_GET['age_min'] ?? 0);
$ageMax = (int) ($_GET['age_max'] ?? 0);

$sql = "SELECT
            u.id,
            u.name,
            mp.display_name,
            mp.stage_name,
            mp.city,
            mp.country,
            mp.categories,
            mp.availability_status,
            mp.age,
            mp.height_cm,
            mp.bio,
            mp.profile_image
        FROM users u
        LEFT JOIN model_profiles mp ON mp.user_id = u.id
        WHERE u.role = 'model' AND u.is_active = 1";

$types = '';
$params = [];

if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR mp.display_name LIKE ? OR mp.stage_name LIKE ? OR mp.categories LIKE ?)";
    $like = '%' . $search . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

if ($city !== '') {
    $sql .= ' AND mp.city LIKE ?';
    $types .= 's';
    $params[] = '%' . $city . '%';
}

if ($category !== '') {
    $sql .= ' AND mp.categories LIKE ?';
    $types .= 's';
    $params[] = '%' . $category . '%';
}

if ($availability !== '') {
    $sql .= ' AND mp.availability_status = ?';
    $types .= 's';
    $params[] = $availability;
}

if ($ageMin > 0) {
    $sql .= ' AND mp.age >= ?';
    $types .= 'i';
    $params[] = $ageMin;
}

if ($ageMax > 0) {
    $sql .= ' AND mp.age <= ?';
    $types .= 'i';
    $params[] = $ageMax;
}

$sql .= ' ORDER BY mp.updated_at DESC, u.created_at DESC';
$models = db_fetch_all($sql, $types, $params);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Model Discovery</span>
            <h1 class="section-title">Search and filter talent</h1>
            <p class="section-copy">Refine the directory by category, location, availability, and age to find the right match faster.</p>
        </div>

        <div class="glass-panel mb-4">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Keyword</label>
                    <input type="text" class="form-control" id="search" name="search" value="<?= e($search) ?>" placeholder="Name, stage name, category">
                </div>
                <div class="col-md-2">
                    <label for="city" class="form-label">City</label>
                    <input type="text" class="form-control" id="city" name="city" value="<?= e($city) ?>">
                </div>
                <div class="col-md-2">
                    <label for="category" class="form-label">Category</label>
                    <input type="text" class="form-control" id="category" name="category" value="<?= e($category) ?>">
                </div>
                <div class="col-md-2">
                    <label for="availability" class="form-label">Availability</label>
                    <select class="form-select" id="availability" name="availability">
                        <option value="">Any</option>
                        <option value="Available" <?= selected($availability, 'Available') ?>>Available</option>
                        <option value="Limited Availability" <?= selected($availability, 'Limited Availability') ?>>Limited Availability</option>
                        <option value="Booked" <?= selected($availability, 'Booked') ?>>Booked</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label for="age_min" class="form-label">Min Age</label>
                    <input type="number" class="form-control" id="age_min" name="age_min" value="<?= $ageMin > 0 ? e((string) $ageMin) : '' ?>">
                </div>
                <div class="col-md-1">
                    <label for="age_max" class="form-label">Max Age</label>
                    <input type="number" class="form-control" id="age_max" name="age_max" value="<?= $ageMax > 0 ? e((string) $ageMax) : '' ?>">
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-gold">Apply Filters</button>
                    <a href="<?= e(url('agency/models.php')) ?>" class="btn btn-outline-light">Reset</a>
                </div>
            </form>
        </div>

        <div class="row g-4">
            <?php if ($models): ?>
                <?php foreach ($models as $model): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="talent-card h-100">
                            <div class="talent-image-wrap">
                                <?php if (!empty($model['profile_image'])): ?>
                                    <img src="<?= e(upload_url($model['profile_image'])) ?>" alt="<?= e($model['stage_name'] ?: $model['name']) ?>" class="talent-image">
                                <?php else: ?>
                                    <div class="talent-placeholder"><i class="bi bi-person-badge"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="talent-body">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <h3><?= e($model['stage_name'] ?: $model['display_name'] ?: $model['name']) ?></h3>
                                        <p class="text-muted-light mb-2"><?= e(trim(($model['city'] ?? '') . ', ' . ($model['country'] ?? ''), ', ')) ?></p>
                                    </div>
                                    <?php if (!empty($model['availability_status'])): ?>
                                        <span class="badge badge-gold"><?= e($model['availability_status']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <?php if (!empty($model['categories'])): ?>
                                        <span class="badge badge-soft"><?= e($model['categories']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($model['age'])): ?>
                                        <span class="badge badge-soft"><?= e((string) $model['age']) ?> yrs</span>
                                    <?php endif; ?>
                                    <?php if (!empty($model['height_cm'])): ?>
                                        <span class="badge badge-soft"><?= e((string) $model['height_cm']) ?> cm</span>
                                    <?php endif; ?>
                                </div>
                                <p class="talent-copy"><?= e(mb_strimwidth($model['bio'] ?: 'This model profile is ready for agency review.', 0, 150, '...')) ?></p>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="<?= e(url('agency/model_view.php?id=' . $model['id'])) ?>" class="btn btn-outline-light btn-sm">Open Profile</a>
                                    <a href="<?= e(url('agency/chat.php?model=' . $model['id'])) ?>" class="btn btn-gold btn-sm">Message</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-card">
                        <i class="bi bi-search"></i>
                        <p class="mb-0">No models matched your current filters. Try broadening your search.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
