<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!is_user_logged_in()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized request.']);
    exit;
}

$user = current_user();
$peerId = (int) ($_GET['peer_id'] ?? 0);

if ($peerId <= 0) {
    echo json_encode(['success' => true, 'messages' => []]);
    exit;
}

if ($user['role'] === 'agency') {
    $peer = db_fetch_one("SELECT id FROM users WHERE id = ? AND role = 'model' LIMIT 1", 'i', [$peerId]);
    $conversation = get_conversation_for_pair($peerId, (int) $user['id']);
} else {
    $peer = db_fetch_one("SELECT id FROM users WHERE id = ? AND role = 'agency' LIMIT 1", 'i', [$peerId]);
    $conversation = get_conversation_for_pair((int) $user['id'], $peerId);
}

if (!$peer || !$conversation) {
    echo json_encode(['success' => true, 'messages' => []]);
    exit;
}

$messages = get_messages_for_conversation((int) $conversation['id']);

db_execute(
    'UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND receiver_id = ?',
    'ii',
    [(int) $conversation['id'], (int) $user['id']]
);

$payload = [];
foreach ($messages as $message) {
    $isOutgoing = (int) $message['sender_id'] === (int) $user['id'];
    $payload[] = [
        'direction' => $isOutgoing ? 'outgoing' : 'incoming',
        'encrypted_message' => $message['encrypted_message'],
        'iv' => $message['iv'],
        'encrypted_key' => $isOutgoing ? ($message['sender_encrypted_key'] ?? '') : ($message['receiver_encrypted_key'] ?? ''),
        'sent_at' => format_chat_time($message['created_at']),
    ];
}

echo json_encode(['success' => true, 'messages' => $payload]);
