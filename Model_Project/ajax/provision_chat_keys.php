<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!request_is_post() || !is_user_logged_in()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized request.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Security token mismatch.']);
    exit;
}

$user = current_user();
$chatPublicKey = trim((string) ($_POST['chat_public_key'] ?? ''));
$encryptedPrivateKey = trim((string) ($_POST['chat_private_key'] ?? ''));
$chatSalt = trim((string) ($_POST['chat_salt'] ?? ''));
$chatIv = trim((string) ($_POST['chat_iv'] ?? ''));
$chatIterations = (int) ($_POST['chat_iterations'] ?? 0);

if ($chatPublicKey === '' || $encryptedPrivateKey === '' || $chatSalt === '' || $chatIv === '' || $chatIterations < 100000) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Secure key payload is incomplete.']);
    exit;
}

db_execute(
    'INSERT INTO user_keys (user_id, public_key, encrypted_private_key, key_salt, key_iv, key_iterations, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
     ON DUPLICATE KEY UPDATE
        public_key = VALUES(public_key),
        encrypted_private_key = VALUES(encrypted_private_key),
        key_salt = VALUES(key_salt),
        key_iv = VALUES(key_iv),
        key_iterations = VALUES(key_iterations),
        updated_at = NOW()',
    'issssi',
    [(int) $user['id'], $chatPublicKey, $encryptedPrivateKey, $chatSalt, $chatIv, $chatIterations]
);

echo json_encode(['success' => true, 'message' => 'Secure chat keys are ready.']);
