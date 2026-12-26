<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Flash съобщения (оцеляват един редирект) ---
function set_flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function render_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $cls = $f['type'] === 'err' ? 'err' : 'ok';
    echo '<div class="msg ' . $cls . '">' . htmlspecialchars($f['text'], ENT_QUOTES, 'UTF-8') . '</div>';
}

// --- CSRF защита за POST форми ---
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Невалиден CSRF токен.');
    }
}

// Редирект след POST (PRG шаблон)
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
