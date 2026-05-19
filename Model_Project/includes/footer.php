<?php
declare(strict_types=1);
?>
        <footer class="site-footer mt-5">
            <div class="container py-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                <div class="footer-brand-wrap">
                    <img src="<?= e(asset_url('img/talentframe-logo.svg')) ?>" alt="<?= e(APP_NAME) ?> logo" class="footer-logo-image">
                    <div>
                        <div class="footer-brand"><?= e(APP_NAME) ?></div>
                    </div>
                </div>
                <div class="footer-copy-wrap">
                    <p class="footer-copy mb-0">Premium model discovery, end-to-end encrypted chat, and agency collaboration built for modern talent growth.</p>
                </div>
                <div class="footer-meta text-lg-end">
                    <div><?= e(get_site_setting('contact_email', 'hello@talentframe.test')) ?></div>
                    <div>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></div>
                </div>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= e(asset_url('js/app.js')) ?>"></script>
    <script src="<?= e(asset_url('js/chat.js')) ?>"></script>
</body>
</html>
