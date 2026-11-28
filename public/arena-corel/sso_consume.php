<?php
/**
 * Consome token SSO emitido pelo LMS (ArenaSsoController) para a Arena CorelDRAW.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('COREL_ARENA_SESS');
    session_start();
}

function corel_sso_app_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
    $key = '';
    if (is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (strpos($line, 'APP_KEY=') === 0) {
                $key = trim(substr($line, 8));
                $key = trim($key, "\"'");
                break;
            }
        }
    }
    return $key;
}

function corel_sso_keys(): array
{
    $raw = corel_sso_app_key();
    $keys = [$raw];
    if (str_starts_with($raw, 'base64:')) {
        $decoded = base64_decode(substr($raw, 7), true);
        if ($decoded !== false && $decoded !== '') {
            $keys[] = $decoded;
        }
    }
    return array_values(array_unique($keys));
}

$token = isset($_GET['token']) ? (string) $_GET['token'] : '';
$parts = explode('.', $token, 2);
if (count($parts) !== 2) {
    http_response_code(400);
    echo 'Token SSO invalido.';
    exit;
}

[$b64, $sig] = $parts;
$ok = false;
foreach (corel_sso_keys() as $appKey) {
    if ($appKey !== '' && hash_equals(hash_hmac('sha256', $b64, $appKey), $sig)) {
        $ok = true;
        break;
    }
}
if (!$ok) {
    http_response_code(403);
    echo 'Assinatura SSO invalida.';
    exit;
}

$pad = strlen($b64) % 4;
if ($pad > 0) {
    $b64 .= str_repeat('=', 4 - $pad);
}
$json = base64_decode(strtr($b64, '-_', '+/'), true);
$payload = $json ? json_decode($json, true) : null;

if (!is_array($payload) || empty($payload['u']) || empty($payload['exp']) || (int) $payload['exp'] < time()) {
    http_response_code(403);
    echo 'Token SSO expirado ou incompleto.';
    exit;
}

$_SESSION['corel_arena_user'] = [
    'username' => (string) $payload['u'],
    'name' => !empty($payload['n']) ? (string) $payload['n'] : (string) $payload['u'],
    'role' => !empty($payload['r']) ? (string) $payload['r'] : 'aluno',
    'uid' => isset($payload['uid']) ? (int) $payload['uid'] : 0,
];

if (empty($_SESSION['corel_arena_csrf'])) {
    $_SESSION['corel_arena_csrf'] = bin2hex(random_bytes(16));
}

$to = isset($payload['to']) ? (string) $payload['to'] : '/arena-corel/index.php';
if (!str_starts_with($to, '/arena-corel/')) {
    $to = '/arena-corel/index.php';
}

header('Location: ' . $to);
exit;
