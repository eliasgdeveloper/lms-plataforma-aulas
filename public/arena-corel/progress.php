<?php
/**
 * Persistência de progresso da Arena CorelDRAW por usuário (JSON).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('COREL_ARENA_SESS');
    session_start();
}

function corel_progress_dir(): string
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function corel_progress_file(string $username): string
{
    $safe = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', trim($username)));
    if ($safe === '') {
        $safe = 'convidado';
    }
    return corel_progress_dir() . '/progress_' . $safe . '.json';
}

function corel_progress_defaults(): array
{
    return [
        'xp' => 0,
        'completed_steps' => [],
        'completed_modules' => [],
        'stars' => [],
        'avatar' => '🐣',
        'badges' => [],
        'updated_at' => null,
    ];
}

function corel_progress_load(string $username): array
{
    $file = corel_progress_file($username);
    if (!is_file($file)) {
        return corel_progress_defaults();
    }
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return corel_progress_defaults();
    }
    return array_merge(corel_progress_defaults(), $data);
}

function corel_progress_save(string $username, array $data): array
{
    $data['updated_at'] = gmdate('c');
    @file_put_contents(corel_progress_file($username), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    return $data;
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'progress.php') {
    header('Content-Type: application/json; charset=utf-8');
    $user = $_SESSION['corel_arena_user'] ?? ['username' => 'convidado'];
    $username = (string) ($user['username'] ?? 'convidado');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(['ok' => true, 'progress' => corel_progress_load($username)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'JSON inválido']);
            exit;
        }
        $csrf = (string) ($input['csrf'] ?? '');
        $sessionCsrf = (string) ($_SESSION['corel_arena_csrf'] ?? '');
        if ($sessionCsrf !== '' && !hash_equals($sessionCsrf, $csrf)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'CSRF inválido']);
            exit;
        }

        if (!empty($input['reset'])) {
            $fresh = corel_progress_save($username, corel_progress_defaults());
            echo json_encode(['ok' => true, 'progress' => $fresh], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $current = corel_progress_load($username);
        if (isset($input['completed_steps']) && is_array($input['completed_steps'])) {
            $current['completed_steps'] = array_values(array_unique(array_map('strval', $input['completed_steps'])));
        }
        if (isset($input['completed_modules']) && is_array($input['completed_modules'])) {
            $current['completed_modules'] = array_values(array_unique(array_map('intval', $input['completed_modules'])));
        }
        if (isset($input['stars']) && is_array($input['stars'])) {
            $current['stars'] = array_values(array_unique(array_map('intval', $input['stars'])));
        }
        if (isset($input['badges']) && is_array($input['badges'])) {
            $current['badges'] = array_values(array_unique(array_map('strval', $input['badges'])));
        }
        if (!empty($input['avatar'])) {
            $current['avatar'] = (string) $input['avatar'];
        }
        $current['xp'] = count($current['completed_steps']) * 25 + count($current['stars']) * 50;

        $saved = corel_progress_save($username, $current);
        echo json_encode(['ok' => true, 'progress' => $saved], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false]);
}
