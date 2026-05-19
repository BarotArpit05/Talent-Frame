<?php
declare(strict_types=1);

function url(string $path = ''): string
{
    $base = BASE_URL;
    $path = ltrim($path, '/');

    if ($base === '') {
        return $path === '' ? '/' : '/' . $path;
    }

    return $path === '' ? $base : $base . '/' . $path;
}

function asset_url(string $path = ''): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(string $path = ''): string
{
    return url(ltrim($path, '/'));
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function normalize_text(?string $value): string
{
    return trim((string) $value);
}

function old(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? normalize_text((string) $_POST[$key]) : $default;
}

function selected(string $value, string $expected): string
{
    return $value === $expected ? 'selected' : '';
}

function checked(string $value, string $expected): string
{
    return $value === $expected ? 'checked' : '';
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function request_is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash_messages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function db_statement(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);

    if ($types !== '' && $params !== []) {
        $bindParams = [$types];
        foreach ($params as $index => $value) {
            $bindParams[] = &$params[$index];
        }

        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    $stmt->execute();

    return $stmt;
}

function db_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_statement($sql, $types, $params);
    $result = $stmt->get_result();

    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function db_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_statement($sql, $types, $params);
    $result = $stmt->get_result();

    if (!$result) {
        return null;
    }

    $row = $result->fetch_assoc();

    return $row ?: null;
}

function db_execute(string $sql, string $types = '', array $params = []): bool
{
    db_statement($sql, $types, $params);

    return true;
}

function db_last_insert_id(): int
{
    return (int) db()->insert_id;
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '';
    }

    return date('d M Y, h:i A', strtotime($value));
}

function format_chat_time(?string $value): string
{
    if (!$value) {
        return '';
    }

    return date('d M, h:i A', strtotime($value));
}

function get_site_setting(string $key, string $default = ''): string
{
    $row = db_fetch_one('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1', 's', [$key]);

    return $row['setting_value'] ?? $default;
}

function save_site_setting(string $key, string $value): void
{
    db_execute(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        'ss',
        [$key, $value]
    );
}

function get_user_by_id(int $userId): ?array
{
    return db_fetch_one('SELECT * FROM users WHERE id = ? LIMIT 1', 'i', [$userId]);
}

function get_user_by_email_and_role(string $email, string $role): ?array
{
    return db_fetch_one(
        'SELECT * FROM users WHERE email = ? AND role = ? LIMIT 1',
        'ss',
        [$email, $role]
    );
}

function get_model_profile(int $userId): ?array
{
    return db_fetch_one('SELECT * FROM model_profiles WHERE user_id = ? LIMIT 1', 'i', [$userId]);
}

function get_agency_profile(int $userId): ?array
{
    return db_fetch_one('SELECT * FROM agency_profiles WHERE user_id = ? LIMIT 1', 'i', [$userId]);
}

function ensure_model_profile(int $userId): void
{
    db_execute(
        'INSERT INTO model_profiles (user_id, display_name, city, country)
         VALUES (?, "", "", "")
         ON DUPLICATE KEY UPDATE user_id = user_id',
        'i',
        [$userId]
    );
}

function ensure_agency_profile(int $userId): void
{
    db_execute(
        'INSERT INTO agency_profiles (user_id, company_name, city, country)
         VALUES (?, "", "", "")
         ON DUPLICATE KEY UPDATE user_id = user_id',
        'i',
        [$userId]
    );
}

function get_model_display_name(array $user, ?array $profile = null): string
{
    $profile ??= get_model_profile((int) $user['id']);

    return ($profile['stage_name'] ?? '')
        ?: ($profile['display_name'] ?? '')
        ?: $user['name'];
}

function get_agency_display_name(array $user, ?array $profile = null): string
{
    $profile ??= get_agency_profile((int) $user['id']);

    return ($profile['company_name'] ?? '') ?: $user['name'];
}

function get_profile_completion_score(?array $profile): int
{
    if (!$profile) {
        return 0;
    }

    $fields = [
        'display_name',
        'stage_name',
        'gender',
        'age',
        'height_cm',
        'city',
        'country',
        'categories',
        'bio',
        'availability_status',
        'instagram_link',
        'website_link',
        'profile_image',
    ];

    $completed = 0;

    foreach ($fields as $field) {
        if (!empty($profile[$field])) {
            $completed++;
        }
    }

    return (int) round(($completed / count($fields)) * 100);
}

function get_portfolio_count(int $userId): int
{
    $row = db_fetch_one('SELECT COUNT(*) AS total FROM portfolio_images WHERE user_id = ?', 'i', [$userId]);

    return (int) ($row['total'] ?? 0);
}

function get_previous_work_count(int $userId): int
{
    $row = db_fetch_one('SELECT COUNT(*) AS total FROM previous_works WHERE user_id = ?', 'i', [$userId]);

    return (int) ($row['total'] ?? 0);
}

function get_conversation_count_for_user(int $userId, string $role): int
{
    if ($role === 'model') {
        $row = db_fetch_one('SELECT COUNT(*) AS total FROM conversations WHERE model_id = ?', 'i', [$userId]);
    } else {
        $row = db_fetch_one('SELECT COUNT(*) AS total FROM conversations WHERE agency_id = ?', 'i', [$userId]);
    }

    return (int) ($row['total'] ?? 0);
}

function get_unread_message_count(int $userId): int
{
    $row = db_fetch_one('SELECT COUNT(*) AS total FROM messages WHERE receiver_id = ? AND is_read = 0', 'i', [$userId]);

    return (int) ($row['total'] ?? 0);
}

function get_conversation_for_pair(int $modelId, int $agencyId): ?array
{
    return db_fetch_one(
        'SELECT * FROM conversations WHERE model_id = ? AND agency_id = ? LIMIT 1',
        'ii',
        [$modelId, $agencyId]
    );
}

function find_or_create_conversation(int $modelId, int $agencyId): int
{
    $conversation = get_conversation_for_pair($modelId, $agencyId);

    if ($conversation) {
        return (int) $conversation['id'];
    }

    db_execute(
        'INSERT INTO conversations (model_id, agency_id, created_at, updated_at)
         VALUES (?, ?, NOW(), NOW())',
        'ii',
        [$modelId, $agencyId]
    );

    return db_last_insert_id();
}

function get_conversations_for_user(string $role, int $userId): array
{
    if ($role === 'agency') {
        return db_fetch_all(
            'SELECT
                c.id,
                u.id AS peer_id,
                u.name AS peer_name,
                mp.stage_name,
                mp.display_name,
                mp.profile_image,
                mp.city,
                mp.categories,
                (
                    SELECT COUNT(*)
                    FROM messages msg
                    WHERE msg.conversation_id = c.id
                    AND msg.receiver_id = ?
                    AND msg.is_read = 0
                ) AS unread_count,
                (
                    SELECT msg.created_at
                    FROM messages msg
                    WHERE msg.conversation_id = c.id
                    ORDER BY msg.id DESC
                    LIMIT 1
                ) AS last_message_at
            FROM conversations c
            INNER JOIN users u ON u.id = c.model_id
            LEFT JOIN model_profiles mp ON mp.user_id = u.id
            WHERE c.agency_id = ?
            ORDER BY COALESCE(last_message_at, c.updated_at) DESC',
            'ii',
            [$userId, $userId]
        );
    }

    return db_fetch_all(
        'SELECT
            c.id,
            u.id AS peer_id,
            u.name AS peer_name,
            ap.company_name,
            ap.city,
            ap.country,
            (
                SELECT COUNT(*)
                FROM messages msg
                WHERE msg.conversation_id = c.id
                AND msg.receiver_id = ?
                AND msg.is_read = 0
            ) AS unread_count,
            (
                SELECT msg.created_at
                FROM messages msg
                WHERE msg.conversation_id = c.id
                ORDER BY msg.id DESC
                LIMIT 1
            ) AS last_message_at
        FROM conversations c
        INNER JOIN users u ON u.id = c.agency_id
        LEFT JOIN agency_profiles ap ON ap.user_id = u.id
        WHERE c.model_id = ?
        ORDER BY COALESCE(last_message_at, c.updated_at) DESC',
        'ii',
        [$userId, $userId]
    );
}

function get_messages_for_conversation(int $conversationId): array
{
    return db_fetch_all(
        'SELECT * FROM messages WHERE conversation_id = ? ORDER BY id ASC',
        'i',
        [$conversationId]
    );
}

function get_user_chat_key_record(int $userId): ?array
{
    return db_fetch_one('SELECT * FROM user_keys WHERE user_id = ? LIMIT 1', 'i', [$userId]);
}

function upload_image_file(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Please choose a valid image file.'];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'error' => 'Image size must be under 5 MB.'];
    }

    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        return ['success' => false, 'error' => 'Invalid upload source detected.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['success' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    $targetDir = BASE_PATH . '/uploads/' . trim($folder, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        return ['success' => false, 'error' => 'Upload directory could not be created.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $relativePath = 'uploads/' . trim($folder, '/') . '/' . $filename;
    $absolutePath = BASE_PATH . '/' . $relativePath;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        return ['success' => false, 'error' => 'Failed to move the uploaded file.'];
    }

    return ['success' => true, 'path' => str_replace('\\', '/', $relativePath)];
}

function delete_uploaded_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }

    $uploadsRoot = realpath(BASE_PATH . '/uploads');
    $absolutePath = realpath(BASE_PATH . '/' . ltrim($relativePath, '/'));

    if ($uploadsRoot && $absolutePath && str_starts_with($absolutePath, $uploadsRoot) && is_file($absolutePath)) {
        unlink($absolutePath);
    }
}

function admin_count(string $table): int
{
    $allowed = ['users', 'portfolio_images', 'previous_works', 'messages', 'conversations'];

    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $row = db_fetch_one("SELECT COUNT(*) AS total FROM {$table}");

    return (int) ($row['total'] ?? 0);
}
