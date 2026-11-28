<?php
require_once __DIR__ . '/progress.php';

$user = $_SESSION['corel_arena_user'] ?? [
    'username' => 'convidado',
    'name' => 'Designer em Missão',
    'role' => 'aluno',
];
if (empty($_SESSION['corel_arena_csrf'])) {
    $_SESSION['corel_arena_csrf'] = bin2hex(random_bytes(16));
}

$modules = require __DIR__ . '/modules_data.php';
$moduloId = isset($_GET['modulo']) ? (int) $_GET['modulo'] : 1;
if (!isset($modules[$moduloId])) {
    $moduloId = 1;
}

$isEmbed = isset($_GET['embed']) && (string) $_GET['embed'] === '1';
$backToCourse = isset($_GET['back']) ? (string) $_GET['back'] : '/aluno/cursos';
if ($backToCourse === '' || $backToCourse[0] !== '/' || str_starts_with($backToCourse, '//') || str_contains($backToCourse, '://')) {
    $backToCourse = '/aluno/cursos';
}

$progress = corel_progress_load((string) ($user['username'] ?? 'convidado'));
$firstName = explode(' ', trim((string) ($user['name'] ?? 'Aluno')))[0] ?: 'Aluno';

$payload = [
    'csrf' => $_SESSION['corel_arena_csrf'],
    'progressUrl' => '/arena-corel/progress.php',
    'aluno' => (string) ($user['name'] ?? 'Aluno'),
    'firstName' => $firstName,
    'moduloId' => $moduloId,
    'modules' => $modules,
    'progress' => $progress,
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Arena CorelDRAW · <?php echo htmlspecialchars($modules[$moduloId]['titulo'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/arena-corel/arena-corel.css?v=20261128b">
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <div class="avatar" id="avatar-el"><?php echo htmlspecialchars($progress['avatar'] ?? '🐣', ENT_QUOTES, 'UTF-8'); ?></div>
            <div>
                <h1 id="arena-header-title"><?php echo htmlspecialchars($modules[$moduloId]['titulo'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p>Estúdio Interativo · Olá, <?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?>! Desbloqueie XP, carinhas e estrelas ⭐</p>
            </div>
        </div>
        <div class="stats">
            <span class="pill xp" id="xp-pill">0 XP</span>
            <span class="pill stars" id="stars-pill">0/32 ⭐</span>
            <span class="pill saved" id="save-pill">salvo</span>
            <?php if (!$isEmbed): ?>
            <span class="pill"><a href="<?php echo htmlspecialchars($backToCourse, ENT_QUOTES, 'UTF-8'); ?>">Voltar ao curso</a></span>
            <?php endif; ?>
        </div>
    </header>

    <div class="layout">
        <aside class="side">
            <h2>Módulo da Arena</h2>
            <select class="mod-select" id="module-select">
                <?php foreach ($modules as $id => $m): ?>
                    <option value="<?php echo (int) $id; ?>" <?php echo $id === $moduloId ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <h2>Missões do Módulo</h2>
            <ul class="step-list" id="step-list"></ul>

            <div class="badge-shelf">
                <h2>Carinhas & Estrelas</h2>
                <div class="badge-grid" id="badge-grid"></div>
            </div>

            <div style="margin-top:14px">
                <button class="ghost" id="btn-reset" type="button" style="width:100%">Zerar progresso Arena</button>
            </div>
        </aside>

        <main class="main">
            <p class="eyebrow" id="step-eyebrow">Desafio Prático</p>
            <h2 id="step-title">Carregando...</h2>
            <p class="coach" id="step-coach"></p>

            <div class="lab-stage" id="lab-stage"></div>

            <div class="prompt-box" id="step-prompt"></div>

            <div id="interaction-area"></div>

            <div class="actions">
                <button class="primary" id="btn-check" type="button">Validar Missão</button>
                <button class="ghost" id="btn-hint" type="button">Ver Dica</button>
                <button class="ghost" id="btn-next" type="button" style="display:none">Próxima Missão →</button>
            </div>

            <div class="feedback" id="feedback"></div>
        </main>
    </div>

    <div class="overlay" id="overlay">
        <div class="modal">
            <div class="big" id="modal-icon">⭐</div>
            <h3 id="modal-title">Módulo Concluído!</h3>
            <p id="modal-text"></p>
            <button class="primary" id="btn-close-modal" type="button">Continuar Criando!</button>
        </div>
    </div>
    <canvas id="confetti"></canvas>

    <script>
        window.COREL_ARENA_DATA = <?php echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="/arena-corel/arena-corel.js?v=20261128c"></script>
</body>
</html>
