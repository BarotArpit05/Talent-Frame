<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('model');

$user = current_user();
ensure_model_profile((int) $user['id']);
$profile = get_model_profile((int) $user['id']);
$pageTitle = 'Manage Profile';
$errors = [];

if (request_is_post()) {
    $name = normalize_text($_POST['name'] ?? '');
    $phone = normalize_text($_POST['phone'] ?? '');
    $displayName = normalize_text($_POST['display_name'] ?? '');
    $stageName = normalize_text($_POST['stage_name'] ?? '');
    $gender = normalize_text($_POST['gender'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $heightCm = (int) ($_POST['height_cm'] ?? 0);
    $bodyType = normalize_text($_POST['body_type'] ?? '');
    $city = normalize_text($_POST['city'] ?? '');
    $country = normalize_text($_POST['country'] ?? '');
    $categories = normalize_text($_POST['categories'] ?? '');
    $bio = normalize_text($_POST['bio'] ?? '');
    $experienceYears = (int) ($_POST['experience_years'] ?? 0);
    $availabilityStatus = normalize_text($_POST['availability_status'] ?? '');
    $rateCard = normalize_text($_POST['rate_card'] ?? '');
    $instagramLink = normalize_text($_POST['instagram_link'] ?? '');
    $websiteLink = normalize_text($_POST['website_link'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    }

    if ($name === '') {
        $errors[] = 'Your name is required.';
    }

    if ($displayName === '') {
        $errors[] = 'Display name is required.';
    }

    if ($instagramLink !== '' && !filter_var($instagramLink, FILTER_VALIDATE_URL)) {
        $errors[] = 'Instagram link must be a valid URL.';
    }

    if ($websiteLink !== '' && !filter_var($websiteLink, FILTER_VALIDATE_URL)) {
        $errors[] = 'Website link must be a valid URL.';
    }

    $uploadedProfileImage = null;
    if (isset($_FILES['profile_image']) && ($_FILES['profile_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadedProfileImage = upload_image_file($_FILES['profile_image'], 'profiles');
        if (!$uploadedProfileImage['success']) {
            $errors[] = $uploadedProfileImage['error'];
        }
    }

    if ($errors === []) {
        try {
            db()->begin_transaction();

            db_execute(
                'UPDATE users SET name = ?, phone = ?, city = ?, country = ?, updated_at = NOW() WHERE id = ?',
                'ssssi',
                [$name, $phone, $city, $country, (int) $user['id']]
            );

            $profileImagePath = $profile['profile_image'] ?? '';
            if ($uploadedProfileImage && $uploadedProfileImage['success']) {
                $profileImagePath = $uploadedProfileImage['path'];
            }

            db_execute(
                'UPDATE model_profiles SET
                    display_name = ?,
                    stage_name = ?,
                    gender = ?,
                    age = ?,
                    height_cm = ?,
                    body_type = ?,
                    city = ?,
                    country = ?,
                    categories = ?,
                    bio = ?,
                    experience_years = ?,
                    availability_status = ?,
                    rate_card = ?,
                    instagram_link = ?,
                    website_link = ?,
                    profile_image = ?,
                    updated_at = NOW()
                 WHERE user_id = ?',
                'sssiisssssisssssi',
                [
                    $displayName,
                    $stageName,
                    $gender,
                    $age,
                    $heightCm,
                    $bodyType,
                    $city,
                    $country,
                    $categories,
                    $bio,
                    $experienceYears,
                    $availabilityStatus,
                    $rateCard,
                    $instagramLink,
                    $websiteLink,
                    $profileImagePath,
                    (int) $user['id'],
                ]
            );

            db()->commit();

            if ($uploadedProfileImage && $uploadedProfileImage['success'] && !empty($profile['profile_image'])) {
                delete_uploaded_file($profile['profile_image']);
            }

            $_SESSION['user']['name'] = $name;
            set_flash('success', 'Your profile has been updated successfully.');
            redirect('model/profile.php');
        } catch (Throwable $exception) {
            db()->rollback();
            if ($uploadedProfileImage && $uploadedProfileImage['success']) {
                delete_uploaded_file($uploadedProfileImage['path']);
            }
            $errors[] = 'Unable to save your profile right now. Please try again.';
        }
    }
}

$profile = get_model_profile((int) $user['id']);
$user = get_user_by_id((int) $user['id']) ?: $user;

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Profile Management</span>
            <h1 class="section-title">Craft a premium first impression</h1>
            <p class="section-copy">Complete as many details as possible so agencies can assess fit quickly and confidently.</p>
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
                    <span class="section-chip subtle">Completion</span>
                    <h2 class="section-title small"><?= e((string) get_profile_completion_score($profile)) ?>% complete</h2>
                    <div class="progress premium-progress my-3" role="progressbar" aria-valuenow="<?= e((string) get_profile_completion_score($profile)) ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: <?= e((string) get_profile_completion_score($profile)) ?>%"></div>
                    </div>
                    <div class="profile-preview-avatar large mb-3">
                        <?php if (!empty($profile['profile_image'])): ?>
                            <img src="<?= e(upload_url($profile['profile_image'])) ?>" alt="<?= e(get_model_display_name($user, $profile)) ?>" id="profilePreviewImage">
                        <?php else: ?>
                            <div class="avatar-fallback" id="profilePreviewImage"><i class="bi bi-image"></i></div>
                        <?php endif; ?>
                    </div>
                    <p class="mb-0">Agencies respond best to complete profiles with a polished headshot, a clear bio, and precise availability information.</p>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="glass-panel">
                    <form method="post" enctype="multipart/form-data" class="row g-3 needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Account Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="display_name" class="form-label">Display Name</label>
                            <input type="text" class="form-control" id="display_name" name="display_name" value="<?= e($profile['display_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="stage_name" class="form-label">Stage Name</label>
                            <input type="text" class="form-control" id="stage_name" name="stage_name" value="<?= e($profile['stage_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="">Select</option>
                                <option value="Female" <?= selected((string) ($profile['gender'] ?? ''), 'Female') ?>>Female</option>
                                <option value="Male" <?= selected((string) ($profile['gender'] ?? ''), 'Male') ?>>Male</option>
                                <option value="Non-binary" <?= selected((string) ($profile['gender'] ?? ''), 'Non-binary') ?>>Non-binary</option>
                                <option value="Prefer not to say" <?= selected((string) ($profile['gender'] ?? ''), 'Prefer not to say') ?>>Prefer not to say</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" class="form-control" id="age" name="age" value="<?= e((string) ($profile['age'] ?? '')) ?>" min="16" max="80">
                        </div>
                        <div class="col-md-4">
                            <label for="height_cm" class="form-label">Height (cm)</label>
                            <input type="number" class="form-control" id="height_cm" name="height_cm" value="<?= e((string) ($profile['height_cm'] ?? '')) ?>" min="100" max="250">
                        </div>
                        <div class="col-md-6">
                            <label for="body_type" class="form-label">Body Type</label>
                            <input type="text" class="form-control" id="body_type" name="body_type" value="<?= e($profile['body_type'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="categories" class="form-label">Categories</label>
                            <input type="text" class="form-control" id="categories" name="categories" value="<?= e($profile['categories'] ?? '') ?>" placeholder="Editorial, Commercial, Runway">
                        </div>
                        <div class="col-md-6">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" value="<?= e($profile['city'] ?? $user['city'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country" value="<?= e($profile['country'] ?? $user['country'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="experience_years" class="form-label">Experience (years)</label>
                            <input type="number" class="form-control" id="experience_years" name="experience_years" value="<?= e((string) ($profile['experience_years'] ?? '')) ?>" min="0" max="60">
                        </div>
                        <div class="col-md-6">
                            <label for="availability_status" class="form-label">Availability</label>
                            <select class="form-select" id="availability_status" name="availability_status">
                                <option value="">Select</option>
                                <option value="Available" <?= selected((string) ($profile['availability_status'] ?? ''), 'Available') ?>>Available</option>
                                <option value="Booked" <?= selected((string) ($profile['availability_status'] ?? ''), 'Booked') ?>>Booked</option>
                                <option value="Limited Availability" <?= selected((string) ($profile['availability_status'] ?? ''), 'Limited Availability') ?>>Limited Availability</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="instagram_link" class="form-label">Instagram URL</label>
                            <input type="url" class="form-control" id="instagram_link" name="instagram_link" value="<?= e($profile['instagram_link'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="website_link" class="form-label">Website URL</label>
                            <input type="url" class="form-control" id="website_link" name="website_link" value="<?= e($profile['website_link'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="rate_card" class="form-label">Rate Card / Budget Guidance</label>
                            <input type="text" class="form-control" id="rate_card" name="rate_card" value="<?= e($profile['rate_card'] ?? '') ?>" placeholder="Starts from $450/day">
                        </div>
                        <div class="col-md-6">
                            <label for="profile_image" class="form-label">Profile Image</label>
                            <input type="file" class="form-control" id="profile_image" name="profile_image" accept=".jpg,.jpeg,.png,.webp" data-image-preview="#profilePreviewImage">
                        </div>
                        <div class="col-12">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="5" placeholder="Share your aesthetic, strengths, markets, and notable work."><?= e($profile['bio'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12 d-grid d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-gold btn-lg">Save Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
