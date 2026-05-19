<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$pageTitle = 'Admin Login';
$errors = [];

if (request_is_post()) {
    $email = strtolower(normalize_text($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if ($errors === []) {
        $admin = db_fetch_one('SELECT * FROM admins WHERE email = ? LIMIT 1', 's', [$email]);

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $errors[] = 'Invalid admin credentials.';
        } else {
            login_admin($admin);
            set_flash('success', 'Admin login successful.');
            redirect('admin/dashboard.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-5">
                <div class="auth-card">
                    <div class="text-center mb-4">
                        <span class="section-chip">Admin Access</span>
                        <h1 class="auth-title">Secure admin login</h1>
                        <p class="auth-copy">Use the seeded TalentFrame admin account after importing the SQL file, then change the credentials in MySQL for production use.</p>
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

                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="col-12">
                            <label for="email" class="form-label">Admin Email</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= e(old('email', 'admin@talentframe.test')) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-gold btn-lg">Login as Admin</button>
                        </div>
                    </form>

                    <div class="mt-4 text-center small text-muted-light">
                        Default seeded login: <strong>admin@talentframe.test</strong> / <strong>Admin@123</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
