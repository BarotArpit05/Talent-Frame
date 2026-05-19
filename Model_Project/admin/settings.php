<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Platform Settings';
$errors = [];

if (request_is_post()) {
    $siteTagline = normalize_text($_POST['site_tagline'] ?? '');
    $heroTitle = normalize_text($_POST['hero_title'] ?? '');
    $heroSubtitle = normalize_text($_POST['hero_subtitle'] ?? '');
    $contactEmail = strtolower(normalize_text($_POST['contact_email'] ?? ''));

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    }

    if ($siteTagline === '') {
        $errors[] = 'Site tagline is required.';
    }

    if ($heroTitle === '') {
        $errors[] = 'Hero title is required.';
    }

    if ($heroSubtitle === '') {
        $errors[] = 'Hero subtitle is required.';
    }

    if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid contact email is required.';
    }

    if ($errors === []) {
        save_site_setting('site_tagline', $siteTagline);
        save_site_setting('hero_title', $heroTitle);
        save_site_setting('hero_subtitle', $heroSubtitle);
        save_site_setting('contact_email', $contactEmail);
        set_flash('success', 'Platform settings updated successfully.');
        redirect('admin/settings.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Admin</span>
            <h1 class="section-title">Manage platform data</h1>
            <p class="section-copy">Update branded homepage content and contact information displayed across the public site.</p>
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
            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="col-12">
                    <label for="site_tagline" class="form-label">Site Tagline</label>
                    <input type="text" class="form-control" id="site_tagline" name="site_tagline" value="<?= e(get_site_setting('site_tagline', 'Premium freelance model and agency growth platform')) ?>" required>
                </div>
                <div class="col-12">
                    <label for="hero_title" class="form-label">Homepage Hero Title</label>
                    <input type="text" class="form-control" id="hero_title" name="hero_title" value="<?= e(get_site_setting('hero_title', 'Discover premium freelance models and trusted agency talent in one place.')) ?>" required>
                </div>
                <div class="col-12">
                    <label for="hero_subtitle" class="form-label">Homepage Hero Subtitle</label>
                    <textarea class="form-control" id="hero_subtitle" name="hero_subtitle" rows="4" required><?= e(get_site_setting('hero_subtitle', 'Built for modern casting, representation, and direct collaboration with end-to-end encrypted in-platform messaging.')) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="contact_email" class="form-label">Contact Email</label>
                    <input type="email" class="form-control" id="contact_email" name="contact_email" value="<?= e(get_site_setting('contact_email', 'hello@talentframe.test')) ?>" required>
                </div>
                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-gold btn-lg">Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
