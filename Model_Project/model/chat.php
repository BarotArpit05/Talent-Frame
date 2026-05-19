<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

require_login('model');

$user = current_user();
$pageTitle = 'Agency Chat';
$conversations = get_conversations_for_user('model', (int) $user['id']);
$selectedAgencyId = isset($_GET['agency']) ? (int) $_GET['agency'] : 0;

if ($selectedAgencyId === 0 && $conversations) {
    $selectedAgencyId = (int) $conversations[0]['peer_id'];
}

$selectedAgencyUser = null;
$selectedAgencyProfile = null;
$selectedConversation = null;

if ($selectedAgencyId > 0) {
    $selectedAgencyUser = db_fetch_one(
        "SELECT * FROM users WHERE id = ? AND role = 'agency' AND is_active = 1 LIMIT 1",
        'i',
        [$selectedAgencyId]
    );

    if ($selectedAgencyUser) {
        $selectedAgencyProfile = get_agency_profile($selectedAgencyId);
        $selectedConversation = get_conversation_for_pair((int) $user['id'], $selectedAgencyId);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="dashboard-section">
    <div class="container py-5">
        <div class="section-heading mb-4">
            <span class="section-chip">Private Messaging</span>
            <h1 class="section-title">Agency conversations</h1>
            <p class="section-copy">Every conversation is end-to-end encrypted in the browser so only you and the agency participant can unlock it.</p>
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
                                <?php $isActive = $selectedAgencyId === (int) $conversation['peer_id']; ?>
                                <a href="<?= e(url('model/chat.php?agency=' . $conversation['peer_id'])) ?>" class="conversation-item <?= $isActive ? 'active' : '' ?>">
                                    <div class="conversation-avatar">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <div class="conversation-meta">
                                        <h3><?= e($conversation['company_name'] ?: $conversation['peer_name']) ?></h3>
                                        <p><?= e($conversation['city'] ?: 'Agency contact') ?></p>
                                    </div>
                                    <?php if ((int) $conversation['unread_count'] > 0): ?>
                                        <span class="badge rounded-pill text-bg-warning"><?= e((string) $conversation['unread_count']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-card">
                            <i class="bi bi-chat-square-text"></i>
                            <p class="mb-0">No agencies have started a conversation with you yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <?php if ($selectedAgencyUser): ?>
                    <div
                        class="chat-panel"
                        id="chatApp"
                        data-peer-id="<?= e((string) $selectedAgencyId) ?>"
                        data-peer-role="agency"
                        data-fetch-url="<?= e(url('ajax/fetch_messages.php')) ?>"
                        data-send-url="<?= e(url('ajax/send_message.php')) ?>"
                        data-keys-url="<?= e(url('ajax/chat_key_bundle.php')) ?>"
                        data-provision-url="<?= e(url('ajax/provision_chat_keys.php')) ?>"
                        data-csrf-token="<?= e(csrf_token()) ?>"
                    >
                        <div class="chat-header">
                            <div>
                                <span class="section-chip subtle">Selected Agency</span>
                                <h2><?= e($selectedAgencyProfile['company_name'] ?: $selectedAgencyUser['name']) ?></h2>
                                <p class="mb-0 text-muted-light"><?= e(trim(($selectedAgencyProfile['city'] ?? '') . ', ' . ($selectedAgencyProfile['country'] ?? ''), ', ')) ?: 'Direct secure conversation' ?></p>
                            </div>
                        </div>
                        <div class="chat-privacy-note">
                            End-to-end encrypted. TalentFrame admins can manage the thread but cannot read your message contents.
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
                        <i class="bi bi-lock"></i>
                        <p class="mb-0">Choose an agency conversation from the left to start reading and replying.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
