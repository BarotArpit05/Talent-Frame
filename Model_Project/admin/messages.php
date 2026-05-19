<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_admin();

$pageTitle = 'Manage Chats';
$errors = [];

if (request_is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session security check failed. Please refresh and try again.';
    } else {
        $conversationId = (int) ($_POST['conversation_id'] ?? 0);
        db_execute('DELETE FROM conversations WHERE id = ?', 'i', [$conversationId]);
        set_flash('success', 'Conversation deleted successfully.');
        redirect('admin/messages.php');
    }
}

$conversations = db_fetch_all(
    "SELECT
        c.id,
        c.updated_at,
        mu.name AS model_name,
        mp.stage_name,
        au.name AS agency_contact,
        ap.company_name,
        (
            SELECT COUNT(*)
            FROM messages msg
            WHERE msg.conversation_id = c.id
        ) AS message_total
    FROM conversations c
    INNER JOIN users mu ON mu.id = c.model_id
    INNER JOIN users au ON au.id = c.agency_id
    LEFT JOIN model_profiles mp ON mp.user_id = mu.id
    LEFT JOIN agency_profiles ap ON ap.user_id = au.id
    ORDER BY c.updated_at DESC"
);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Admin</span>
            <h1 class="section-title">Manage private chats</h1>
            <p class="section-copy">Review conversation metadata and remove threads when platform moderation requires it. Message bodies are end-to-end encrypted and cannot be viewed by admin.</p>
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
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Model</th>
                            <th>Agency</th>
                            <th>Messages</th>
                            <th>Privacy</th>
                            <th>Updated</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conversations as $conversation): ?>
                            <tr>
                                <td><?= e($conversation['stage_name'] ?: $conversation['model_name']) ?></td>
                                <td><?= e($conversation['company_name'] ?: $conversation['agency_contact']) ?></td>
                                <td><?= e((string) $conversation['message_total']) ?></td>
                                <td><span class="badge badge-verified">Admin cannot view content</span></td>
                                <td><?= e(format_datetime($conversation['updated_at'])) ?></td>
                                <td>
                                    <form method="post" onsubmit="return confirm('Delete this conversation and all encrypted messages?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="conversation_id" value="<?= e((string) $conversation['id']) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
