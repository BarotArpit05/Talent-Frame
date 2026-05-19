<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!request_is_post() || !is_user_logged_in()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized request.']);
    exit;
}

$user = current_user();
$peerId = (int) ($_POST['peer_id'] ?? 0);
$encryptedMessage = trim((string) ($_POST['encrypted_message'] ?? ''));
$iv = trim((string) ($_POST['iv'] ?? ''));
$senderEncryptedKey = trim((string) ($_POST['sender_encrypted_key'] ?? ''));
$receiverEncryptedKey = trim((string) ($_POST['receiver_encrypted_key'] ?? ''));

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Security token mismatch.']);
    exit;
}

if ($peerId <= 0 || $encryptedMessage === '' || $iv === '' || $senderEncryptedKey === '' || $receiverEncryptedKey === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Encrypted message payload is incomplete.']);
    exit;
}

if (strlen($encryptedMessage) > 20000 || strlen($senderEncryptedKey) > 12000 || strlen($receiverEncryptedKey) > 12000) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Encrypted payload is too large.']);
    exit;
}

if ($user['role'] === 'agency') {
    $peer = db_fetch_one("SELECT * FROM users WHERE id = ? AND role = 'model' AND is_active = 1 LIMIT 1", 'i', [$peerId]);
    $modelId = $peerId;
    $agencyId = (int) $user['id'];
} else {
    $peer = db_fetch_one("SELECT * FROM users WHERE id = ? AND role = 'agency' AND is_active = 1 LIMIT 1", 'i', [$peerId]);
    $modelId = (int) $user['id'];
    $agencyId = $peerId;
}

if (!$peer) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Recipient not found or inactive.']);
    exit;
}

try {
    db()->begin_transaction();

    $conversationId = find_or_create_conversation($modelId, $agencyId);

    db_execute(
        'INSERT INTO messages (
            conversation_id,
            sender_id,
            receiver_id,
            encrypted_message,
            iv,
            sender_encrypted_key,
            receiver_encrypted_key,
            is_read,
            created_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())',
        'iiissss',
        [$conversationId, (int) $user['id'], $peerId, $encryptedMessage, $iv, $senderEncryptedKey, $receiverEncryptedKey]
    );

    db_execute('UPDATE conversations SET updated_at = NOW() WHERE id = ?', 'i', [$conversationId]);
    db()->commit();

    echo json_encode(['success' => true, 'message' => 'Message sent successfully.']);
} catch (Throwable $exception) {
    db()->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to send message right now.']);
}
