<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (is_user_logged_in()) {
    redirect(user_dashboard_path(current_user()['role']));
}

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$pageTitle = 'Register as Agency';
$errors = [];

if (request_is_post()) {
    $contactName = normalize_text($_POST['contact_name'] ?? '');
    $companyName = normalize_text($_POST['company_name'] ?? '');
    $email = strtolower(normalize_text($_POST['email'] ?? ''));
    $phone = normalize_text($_POST['phone'] ?? '');
    $city = normalize_text($_POST['city'] ?? '');
    $country = normalize_text($_POST['country'] ?? '');
    $website = normalize_text($_POST['website'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $chatPublicKey = trim((string) ($_POST['chat_public_key'] ?? ''));
    $encryptedPrivateKey = trim((string) ($_POST['chat_private_key'] ?? ''));
    $chatSalt = trim((string) ($_POST['chat_salt'] ?? ''));
    $chatIv = trim((string) ($_POST['chat_iv'] ?? ''));
    $chatIterations = (int) ($_POST['chat_iterations'] ?? 0);

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    }

    if ($contactName === '') {
        $errors[] = 'Contact name is required.';
    }

    if ($companyName === '') {
        $errors[] = 'Agency / company name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid website URL or leave it blank.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($chatPublicKey === '' || $encryptedPrivateKey === '' || $chatSalt === '' || $chatIv === '' || $chatIterations < 100000) {
        $errors[] = 'Secure chat keys could not be created. Please enable JavaScript and try again.';
    }

    if (db_fetch_one('SELECT id FROM users WHERE email = ? LIMIT 1', 's', [$email])) {
        $errors[] = 'That email address is already registered.';
    }

    if ($errors === []) {
        try {
            db()->begin_transaction();

            db_execute(
                'INSERT INTO users (role, name, email, password_hash, phone, city, country, is_active, created_at, updated_at)
                 VALUES ("agency", ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())',
                'ssssss',
                [$contactName, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $city, $country]
            );

            $userId = db_last_insert_id();

            db_execute(
                'INSERT INTO agency_profiles (user_id, company_name, website_link, city, country, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                'issss',
                [$userId, $companyName, $website, $city, $country]
            );

            db_execute(
                'INSERT INTO user_keys (user_id, public_key, encrypted_private_key, key_salt, key_iv, key_iterations, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())',
                'issssi',
                [$userId, $chatPublicKey, $encryptedPrivateKey, $chatSalt, $chatIv, $chatIterations]
            );

            db()->commit();

            set_flash('success', 'Agency account created successfully. Please login to continue.');
            redirect('login.php?role=agency');
        } catch (Throwable $exception) {
            db()->rollback();
            $errors[] = 'Unable to create your agency account right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-xl-6">
                <div class="auth-card">
                    <div class="mb-4 text-center">
                        <span class="section-chip">Agency Onboarding</span>
                        <h1 class="auth-title">Register your agency</h1>
                        <p class="auth-copy">Search talent, open model profiles, and start private end-to-end conversations with verified model accounts.</p>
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

                    <form method="post" class="row g-3 needs-validation" novalidate id="agencyRegistrationForm" data-chat-registration="true">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="chat_public_key" value="">
                        <input type="hidden" name="chat_private_key" value="">
                        <input type="hidden" name="chat_salt" value="">
                        <input type="hidden" name="chat_iv" value="">
                        <input type="hidden" name="chat_iterations" value="">
                        <div class="col-md-6">
                            <label for="contact_name" class="form-label">Contact Name</label>
                            <input type="text" class="form-control form-control-lg" id="contact_name" name="contact_name" value="<?= e(old('contact_name')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="company_name" class="form-label">Agency / Company Name</label>
                            <input type="text" class="form-control form-control-lg" id="company_name" name="company_name" value="<?= e(old('company_name')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= e(old('email')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control form-control-lg" id="phone" name="phone" value="<?= e(old('phone')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control form-control-lg" id="city" name="city" value="<?= e(old('city')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control form-control-lg" id="country" name="country" value="<?= e(old('country')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="website" class="form-label">Website</label>
                            <input type="url" class="form-control form-control-lg" id="website" name="website" value="<?= e(old('website')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control form-control-lg" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="col-12">
                            <div class="crypto-note" data-crypto-feedback>End-to-end secure chat keys will be created in your browser during registration.</div>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-gold btn-lg">Create Agency Account</button>
                        </div>
                    </form>

                    <p class="text-center mt-4 mb-0">Already have an account? <a href="<?= e(url('login.php?role=agency')) ?>" class="link-gold">Login here</a>.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
