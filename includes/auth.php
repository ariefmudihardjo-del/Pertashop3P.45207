<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function liter($n): string { return number_format((float)$n, 2, ',', '.') . ' L'; }

function redirect(string $url): void { header('Location: ' . $url); exit; }

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
            http_response_code(419);
            die('Sesi tidak valid. Muat ulang halaman.');
        }
    }
}

function user(): ?array { return $_SESSION['user'] ?? null; }
function is_direktur(): bool { return (user()['role'] ?? '') === 'direktur'; }

function require_login(): void {
    if (!user()) redirect('login.php');
    csrf_check();
}
function require_direktur(): void {
    require_login();
    if (!is_direktur()) {
        http_response_code(403);
        flash('Akses ditolak. Halaman ini hanya untuk Direktur.', 'err');
        redirect('index.php');
    }
}

function attempt_login(string $username, string $password): bool {
    $st = db()->prepare('SELECT * FROM users WHERE username = ? AND aktif = 1');
    $st->execute([$username]);
    $u = $st->fetch();
    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
        return true;
    }
    return false;
}
