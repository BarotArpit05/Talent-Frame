<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentUser = current_user();
$currentAdmin = current_admin();
$flashMessages = get_flash_messages();
$siteTagline = get_site_setting('site_tagline', 'Premium freelance model and agency growth platform');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e($siteTagline) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('img/talentframe-logo.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset_url('img/talentframe-logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
    <div class="site-shell">
        <nav class="navbar navbar-expand-lg navbar-dark premium-navbar sticky-top">
            <div class="container">
                <a class="navbar-brand brand-mark" href="<?= e(url()) ?>">
                    <img src="<?= e(asset_url('img/talentframe-logo.svg')) ?>" alt="<?= e(APP_NAME) ?> logo" class="brand-logo-image">
                    <span class="brand-text-wrap">
                        <span class="brand-kicker">TALENTFRAME</span>
                        <span class="brand-name"><?= e(APP_NAME) ?></span>
                    </span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                        <?php if ($currentAdmin): ?>
                            <li class="nav-item"><a class="nav-link <?= $currentScript === 'dashboard.php' && str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? 'active' : '' ?>" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/models.php')) ?>">Models</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/agencies.php')) ?>">Agencies</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/portfolios.php')) ?>">Portfolios</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/messages.php')) ?>">Chats</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('admin/settings.php')) ?>">Settings</a></li>
                            <li class="nav-item ms-lg-2"><a class="btn btn-gold btn-sm" href="<?= e(url('logout.php')) ?>">Logout</a></li>
                        <?php elseif ($currentUser && $currentUser['role'] === 'model'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('model/dashboard.php')) ?>">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('model/profile.php')) ?>">Profile</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('model/portfolio.php')) ?>">Portfolio</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('model/previous_work.php')) ?>">Previous Work</a></li>
                            <li class="nav-item position-relative">
                                <a class="nav-link" href="<?= e(url('model/chat.php')) ?>">
                                    Chat
                                    <?php $unreadCount = get_unread_message_count((int) $currentUser['id']); ?>
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning ms-1"><?= e((string) $unreadCount) ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li class="nav-item ms-lg-2"><a class="btn btn-gold btn-sm" href="<?= e(url('logout.php')) ?>">Logout</a></li>
                        <?php elseif ($currentUser && $currentUser['role'] === 'agency'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('agency/dashboard.php')) ?>">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('agency/models.php')) ?>">Explore Models</a></li>
                            <li class="nav-item position-relative">
                                <a class="nav-link" href="<?= e(url('agency/chat.php')) ?>">
                                    Chat
                                    <?php $unreadCount = get_unread_message_count((int) $currentUser['id']); ?>
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning ms-1"><?= e((string) $unreadCount) ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li class="nav-item ms-lg-2"><a class="btn btn-gold btn-sm" href="<?= e(url('logout.php')) ?>">Logout</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url()) ?>">Home</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('login.php')) ?>">Login</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('register_model.php')) ?>">Models</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('register_agency.php')) ?>">Agencies</a></li>
                            <li class="nav-item ms-lg-2"><a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/login.php')) ?>">Admin</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>

        <?php if ($flashMessages): ?>
            <div class="container py-3">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
