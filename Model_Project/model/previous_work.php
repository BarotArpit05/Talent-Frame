<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('model');

$user = current_user();
$pageTitle = 'Previous Work';
$errors = [];
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editWork = null;

if ($editId > 0) {
    $editWork = db_fetch_one(
        'SELECT * FROM previous_works WHERE id = ? AND user_id = ? LIMIT 1',
        'ii',
        [$editId, (int) $user['id']]
    );
}

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $action = normalize_text($_POST['action'] ?? '');

        if (in_array($action, ['create', 'update'], true)) {
            $title = normalize_text($_POST['title'] ?? '');
            $clientName = normalize_text($_POST['client_name'] ?? '');
            $projectYear = (int) ($_POST['project_year'] ?? 0);
            $description = normalize_text($_POST['description'] ?? '');
            $workId = (int) ($_POST['work_id'] ?? 0);

            if ($title === '') {
                $errors[] = 'Project title is required.';
            }

            if ($clientName === '') {
                $errors[] = 'Client / brand is required.';
            }

            if ($description === '') {
                $errors[] = 'Description is required.';
            }

            if ($errors === []) {
                if ($action === 'create') {
                    db_execute(
                        'INSERT INTO previous_works (user_id, title, client_name, project_year, description, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                        'issis',
                        [(int) $user['id'], $title, $clientName, $projectYear, $description]
                    );
                    set_flash('success', 'Previous work entry added.');
                } else {
                    db_execute(
                        'UPDATE previous_works
                         SET title = ?, client_name = ?, project_year = ?, description = ?, updated_at = NOW()
                         WHERE id = ? AND user_id = ?',
                        'ssisii',
                        [$title, $clientName, $projectYear, $description, $workId, (int) $user['id']]
                    );
                    set_flash('success', 'Previous work entry updated.');
                }

                redirect('model/previous_work.php');
            }
        }

        if ($action === 'delete') {
            $workId = (int) ($_POST['work_id'] ?? 0);
            db_execute('DELETE FROM previous_works WHERE id = ? AND user_id = ?', 'ii', [$workId, (int) $user['id']]);
            set_flash('success', 'Previous work entry removed.');
            redirect('model/previous_work.php');
        }
    }
}

$works = db_fetch_all(
    'SELECT * FROM previous_works WHERE user_id = ? ORDER BY project_year DESC, id DESC',
    'i',
    [(int) $user['id']]
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Career Highlights</span>
            <h1 class="section-title">Manage previous work</h1>
            <p class="section-copy">Add campaigns, editorials, runway projects, and brand credits that strengthen your profile story.</p>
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
                    <span class="section-chip subtle"><?= $editWork ? 'Edit Entry' : 'Add Entry' ?></span>
                    <h2 class="section-title small"><?= $editWork ? 'Update previous work' : 'Create a new credit' ?></h2>
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="<?= $editWork ? 'update' : 'create' ?>">
                        <input type="hidden" name="work_id" value="<?= e((string) ($editWork['id'] ?? 0)) ?>">
                        <div class="col-12">
                            <label for="title" class="form-label">Project Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?= e($editWork['title'] ?? old('title')) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="client_name" class="form-label">Client / Brand</label>
                            <input type="text" class="form-control" id="client_name" name="client_name" value="<?= e($editWork['client_name'] ?? old('client_name')) ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="project_year" class="form-label">Year</label>
                            <input type="number" class="form-control" id="project_year" name="project_year" value="<?= e((string) ($editWork['project_year'] ?? old('project_year', (string) date('Y')))) ?>" min="1990" max="<?= e((string) (date('Y') + 1)) ?>">
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?= e($editWork['description'] ?? old('description')) ?></textarea>
                        </div>
                        <div class="col-12 d-grid gap-2">
                            <button type="submit" class="btn btn-gold"><?= $editWork ? 'Update Entry' : 'Add Entry' ?></button>
                            <?php if ($editWork): ?>
                                <a href="<?= e(url('model/previous_work.php')) ?>" class="btn btn-outline-light">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row g-4">
                    <?php if ($works): ?>
                        <?php foreach ($works as $work): ?>
                            <div class="col-12">
                                <div class="glass-panel work-card">
                                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                                        <div>
                                            <span class="badge badge-gold mb-2"><?= e((string) $work['project_year']) ?></span>
                                            <h3 class="mb-1"><?= e($work['title']) ?></h3>
                                            <p class="text-muted-light mb-2"><?= e($work['client_name']) ?></p>
                                            <p class="mb-0"><?= e($work['description']) ?></p>
                                        </div>
                                        <div class="d-flex gap-2 align-self-start">
                                            <a href="<?= e(url('model/previous_work.php?edit=' . $work['id'])) ?>" class="btn btn-outline-light btn-sm">Edit</a>
                                            <form method="post" onsubmit="return confirm('Delete this previous work entry?');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="work_id" value="<?= e((string) $work['id']) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-card">
                                <i class="bi bi-stars"></i>
                                <p class="mb-0">No previous work entries yet. Add your first campaign, shoot, or runway credit.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
