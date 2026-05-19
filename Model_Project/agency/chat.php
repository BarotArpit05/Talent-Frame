<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('agency');

$user = current_user();
$pageTitle = 'Model Chat';
$conversations = get_conversations_for_user('agency', (int) $user['id']);
$selectedModelId = isset($_GET['model']) ? (int) $_GET['model'] : 0;

if ($selectedModelId === 0 && $conversations) {
    $selectedModelId = (int) $conversations[0]['peer_id'];
}

$selectedModelUser = null;
$selectedModelProfile = null;
$selectedConversation = null;

if ($selectedModelId > 0) {
    $selectedModelUser = db_fetch_one(
        "SELECT * FROM users WHERE id = ? AND role = 'model' AND is_active = 1 LIMIT 1",
        'i',
        [$selectedModelId]
    );

    if ($selectedModelUser) {
        $selectedModelProfile = get_model_profile($selectedModelId);
        $selectedConversation = get_conversation_for_pair($selectedModelId, (int) $user['id']);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Private Messaging</span>
            <h1 class="section-title">Model conversations</h1>
            <p class="section-copy">Reach out to talent directly through end-to-end encrypted chat. Only the agency and model participants can unlock message content.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="chat-sidebar">
                    <div class="chat-sidebar-header">
                        <h2>Conversations</h2>
                        <span class="badge badge-gold"><?= e((string) count($conversations)) ?></span>
                    </div>
                    <?php if ($conversations): ?>
                        <div class="conversation-list">
                            <?php foreach ($conversations as $conversation): ?>
                                <?php $isActive = $selectedModelId === (int) $conversation['peer_id']; ?>
                                <a href="<?= e(url('agency/chat.php?model=' . $conversation['peer_id'])) ?>" class="conversation-item <?= $isActive ? 'active' : '' ?>">
                                    <div class="conversation-avatar">
                                        <?php if (!empty($conversation['profile_image'])): ?>
                                            <img src="<?= e(upload_url($conversation['profile_image'])) ?>" alt="<?= e($conversation['stage_name'] ?: $conversation['peer_name']) ?>">
                                        <?php else: ?>
                                            <i class="bi bi-person"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="conversation-meta">
                                        <h3><?= e($conversation['stage_name'] ?: $conversation['display_name'] ?: $conversation['peer_name']) ?></h3>
                                        <p><?= e($conversation['categories'] ?: 'Model conversation') ?></p>
                                    </div>
                                    <?php if ((int) $conversation['unread_count'] > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning"><?= e((string) $conversation['unread_count']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card">
                            <i class="bi bi-envelope-lock"></i>
                            <p class="mb-0">No model conversations yet. Start with the directory and message talent directly.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <?php if ($selectedModelUser): ?>
                    <div
                        class="chat-panel"
                        id="chatApp"
                        data-peer-id="<?= e((string) $selectedModelId) ?>"
                        data-peer-role="model"
                        data-fetch-url="<?= e(url('ajax/fetch_messages.php')) ?>"
                        data-send-url="<?= e(url('ajax/send_message.php')) ?>"
                        data-keys-url="<?= e(url('ajax/chat_key_bundle.php')) ?>"
                        data-provision-url="<?= e(url('ajax/provision_chat_keys.php')) ?>"
                        data-csrf-token="<?= e(csrf_token()) ?>"
                    >
                        <div class="chat-header">
                            <div>
                                <span class="section-chip subtle">Selected Model</span>
                                <h2><?= e(get_model_display_name($selectedModelUser, $selectedModelProfile)) ?></h2>
                                <p class="mb-0 text-muted-light"><?= e($selectedModelProfile['categories'] ?: 'Direct secure conversation') ?></p>
                            </div>
                            <a href="<?= e(url('agency/model_view.php?id=' . $selectedModelId)) ?>" class="btn btn-outline-light btn-sm">Open Profile</a>
                        </div>
                        <div class="chat-privacy-note">
                            End-to-end encrypted. TalentFrame admins can manage the conversation record but cannot read message contents.
                        </div>
                        <div class="chat-messages" id="chatMessages">
                            <div class="chat-empty-message">Loading encrypted conversation...</div>
                        </div>
                        <form class="chat-form" id="chatForm">
                            <div class="input-group">
                                <textarea class="form-control" id="chatMessage" rows="2" placeholder="Write your message..." required></textarea>
                                <button type="submit" class="btn btn-gold">Send</button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="empty-card tall">
                        <i class="bi bi-search-heart"></i>
                        <p class="mb-0">Open a model profile or pick an existing conversation to begin messaging.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
