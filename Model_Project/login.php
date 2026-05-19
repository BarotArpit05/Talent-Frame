<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

if (is_user_logged_in()) {
    redirect(user_dashboard_path(current_user()['role']));
}

$pageTitle = 'Login';
$role = in_array($_GET['role'] ?? '', ['model', 'agency'], true) ? (string) $_GET['role'] : 'model';
$errors = [];

if (request_is_post()) {
    $role = in_array($_POST['role'] ?? '', ['model', 'agency'], true) ? (string) $_POST['role'] : 'model';
    $email = strtolower(normalize_text($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please try again.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if ($errors === []) {
        $user = get_user_by_email_and_role($email, $role);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid login credentials.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Your account is currently inactive. Please contact admin.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect(user_dashboard_path($user['role']));
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-xl-5">
                <div class="auth-card">
                    <div class="text-center mb-4">
                        <span class="section-chip">Secure Access</span>
                        <h1 class="auth-title">Login to your workspace</h1>
                        <p class="auth-copy">Models and agencies each get their own tailored dashboard, private end-to-end messaging, and secure account controls.</p>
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

                    <form method="post" class="row g-3 needs-validation" novalidate id="loginForm" data-chat-login="true">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="col-12">
                            <label class="form-label">Account Type</label>
                            <div class="role-toggle">
                                <label class="role-option">
                                    <input type="radio" name="role" value="model" <?= checked($role, 'model') ?>>
                                    <span>Model</span>
                                </label>
                                <label class="role-option">
                                    <input type="radio" name="role" value="agency" <?= checked($role, 'agency') ?>>
                                    <span>Agency</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= e(old('email')) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-gold btn-lg">Login Securely</button>
                        </div>
                    </form>

                    <div class="auth-links text-center mt-4">
                        <p class="mb-2">New here?</p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            <a href="<?= e(url('register_model.php')) ?>" class="btn btn-outline-light btn-sm">Register as Model</a>
                            <a href="<?= e(url('register_agency.php')) ?>" class="btn btn-outline-light btn-sm">Register as Agency</a>
                            <a href="<?= e(url('admin/login.php')) ?>" class="btn btn-outline-secondary btn-sm">Admin Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
