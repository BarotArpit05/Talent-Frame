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
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'A valid chat participant is required.']);
    exit;
}

if ($user['role'] === 'agency') {
    $peer = db_fetch_one("SELECT id FROM users WHERE id = ? AND role = 'model' AND is_active = 1 LIMIT 1", 'i', [$peerId]);
} else {
    $peer = db_fetch_one("SELECT id FROM users WHERE id = ? AND role = 'agency' AND is_active = 1 LIMIT 1", 'i', [$peerId]);
}

if (!$peer) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Chat participant not found.']);
    exit;
}

$currentKeys = get_user_chat_key_record((int) $user['id']);
$peerKeys = get_user_chat_key_record($peerId);

if (!$currentKeys || !$peerKeys) {
    echo json_encode([
        'success' => true,
        'needs_provisioning' => !$currentKeys,
        'peer_ready' => (bool) $peerKeys,
        'message' => !$peerKeys
            ? 'The other participant needs to unlock secure chat once before messaging is available.'
            : 'Secure chat keys need to be prepared for your account.',
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'current_user' => [
        'public_key' => $currentKeys['public_key'],
        'encrypted_private_key' => $currentKeys['encrypted_private_key'],
        'key_salt' => $currentKeys['key_salt'],
        'key_iv' => $currentKeys['key_iv'],
        'key_iterations' => (int) $currentKeys['key_iterations'],
    ],
    'peer' => [
        'public_key' => $peerKeys['public_key'],
    ],
]);
