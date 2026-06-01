<?php
require_once __DIR__ . '/db.php';

function session_start_secure(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false, // true em HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function auth_check(): void {
    session_start_secure();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/index.php?erro=sessao');
        exit;
    }
    // Timeout de sessão
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset(); session_destroy();
        header('Location: ' . APP_URL . '/index.php?erro=timeout');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function admin_check(): void {
    auth_check();
    if ($_SESSION['user_perfil'] !== 'admin') {
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    }
}

function login_user(string $email, string $password): array {
    $user = DB::fetchOne('SELECT * FROM utilizadores WHERE email = ? AND ativo = 1', [$email]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'erro' => 'E-mail ou palavra-passe incorretos.'];
    }
    session_start_secure();
    session_regenerate_id(true);
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_nome']   = $user['nome'];
    $_SESSION['user_email']  = $user['email'];
    $_SESSION['user_perfil'] = $user['perfil'];
    $_SESSION['last_activity'] = time();
    DB::query('UPDATE utilizadores SET ultimo_login = NOW() WHERE id = ?', [$user['id']]);
    return ['ok' => true, 'perfil' => $user['perfil']];
}

function logout_user(): void {
    session_start_secure();
    session_unset();
    session_destroy();
}

function current_user(): array {
    return [
        'id'     => $_SESSION['user_id']     ?? 0,
        'nome'   => $_SESSION['user_nome']   ?? '',
        'email'  => $_SESSION['user_email']  ?? '',
        'perfil' => $_SESSION['user_perfil'] ?? '',
    ];
}

function is_admin(): bool {
    return ($_SESSION['user_perfil'] ?? '') === 'admin';
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            die('Pedido inválido (CSRF).');
        }
    }
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function notif_count(int $uid): int {
    $r = DB::fetchOne('SELECT COUNT(*) c FROM notificacoes WHERE utilizador_id = ? AND lida = 0', [$uid]);
    return (int)($r['c'] ?? 0);
}
