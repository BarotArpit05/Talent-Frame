<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$pageTitle = 'Premium Model Management Platform';

$modelCount = db_fetch_one("SELECT COUNT(*) AS total FROM users WHERE role = 'model' AND is_active = 1");
$agencyCount = db_fetch_one("SELECT COUNT(*) AS total FROM users WHERE role = 'agency' AND is_active = 1");
$portfolioCount = db_fetch_one('SELECT COUNT(*) AS total FROM portfolio_images');
$messageCount = db_fetch_one('SELECT COUNT(*) AS total FROM messages');

$featuredModels = db_fetch_all(
    "SELECT
        u.id,
        u.name,
        mp.stage_name,
        mp.display_name,
        mp.city,
        mp.country,
        mp.categories,
        mp.availability_status,
        mp.bio,
        mp.profile_image
    FROM users u
    LEFT JOIN model_profiles mp ON mp.user_id = u.id
    WHERE u.role = 'model' AND u.is_active = 1
    ORDER BY mp.updated_at DESC, u.created_at DESC
    LIMIT 3"
);

$heroTitle = get_site_setting('hero_title', 'Discover premium freelance models and trusted agency talent in one place.');
$heroSubtitle = get_site_setting('hero_subtitle', 'Built for modern casting, representation, and direct collaboration with end-to-end encrypted in-platform messaging.');

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="section-chip">Elite Talent Platform</span>
                <h1 class="hero-title"><?= e($heroTitle) ?></h1>
                <p class="hero-copy"><?= e($heroSubtitle) ?></p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="<?= e(url('register_model.php')) ?>" class="btn btn-gold btn-lg">Join as Model</a>
                    <a href="<?= e(url('register_agency.php')) ?>" class="btn btn-outline-light btn-lg">Join as Agency</a>
                </div>
                <div class="hero-stats row g-3 mt-4">
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card">
                            <span class="stat-value"><?= e((string) ($modelCount['total'] ?? 0)) ?></span>
                            <span class="stat-label">Active Models</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card">
                            <span class="stat-value"><?= e((string) ($agencyCount['total'] ?? 0)) ?></span>
                            <span class="stat-label">Agencies</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card">
                            <span class="stat-value"><?= e((string) ($portfolioCount['total'] ?? 0)) ?></span>
                            <span class="stat-label">Portfolio Assets</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="stat-card">
                            <span class="stat-value"><?= e((string) ($messageCount['total'] ?? 0)) ?></span>
                            <span class="stat-label">Encrypted Chats</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-panel">
                    <div class="hero-panel-header">
                        <span class="section-chip subtle">What You Get</span>
                        <h2>Premium operations for modern talent management</h2>
                    </div>
                    <div class="feature-stack">
                        <div class="feature-card">
                            <i class="bi bi-person-bounding-box"></i>
                            <div>
                                <h3>Model Profiles</h3>
                                <p>Showcase experience, dimensions, categories, city, availability, and curated portfolios.</p>
                            </div>
                        </div>
                        <div class="feature-card">
                            <i class="bi bi-search-heart"></i>
                            <div>
                                <h3>Agency Discovery</h3>
                                <p>Browse talent by city, category, availability, and keyword search with polished profile pages.</p>
                            </div>
                        </div>
                        <div class="feature-card">
                            <i class="bi bi-shield-lock"></i>
                            <div>
                                <h3>Private Messaging</h3>
                                <p>End-to-end encrypted conversations that only the participating model and agency can unlock.</p>
                            </div>
                        </div>
                        <div class="feature-card">
                            <i class="bi bi-speedometer2"></i>
                            <div>
                                <h3>Admin Oversight</h3>
                                <p>Control users, galleries, chat activity, and platform settings from one secure panel.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="content-section">
    <div class="container py-5">
        <div class="section-heading d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <span class="section-chip">Featured Talent</span>
                <h2 class="section-title">Fresh model profiles ready for casting</h2>
            </div>
            <a href="<?= e(url('agency/models.php')) ?>" class="btn btn-outline-light">Explore Directory</a>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredModels as $model): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="talent-card h-100">
                        <div class="talent-image-wrap">
                            <?php if (!empty($model['profile_image'])): ?>
                                <img src="<?= e(upload_url($model['profile_image'])) ?>" alt="<?= e($model['stage_name'] ?: $model['name']) ?>" class="talent-image">
                            <?php else: ?>
                                <div class="talent-placeholder">
                                    <i class="bi bi-camera2"></i>
                                </div>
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
                            <p class="talent-category"><?= e($model['categories'] ?: 'Editorial / Commercial') ?></p>
                            <p class="talent-copy"><?= e(mb_strimwidth($model['bio'] ?: 'Polished model profile ready to be viewed by leading agencies.', 0, 140, '...')) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="content-section border-top border-secondary-subtle">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="glass-panel h-100">
                    <span class="section-chip subtle">For Models</span>
                    <h3>Own your presentation</h3>
                    <p>Create a standout profile, upload portfolio images, document previous work, and respond to agency opportunities quickly.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="glass-panel h-100">
                    <span class="section-chip subtle">For Agencies</span>
                    <h3>Search smarter</h3>
                    <p>Filter talent by fit, open full profiles, and start direct conversations without leaving the platform.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="glass-panel h-100">
                    <span class="section-chip subtle">For Admins</span>
                    <h3>Run the platform cleanly</h3>
                    <p>Manage members, portfolios, chats, and branded content through a secure admin layer designed for daily operations.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
