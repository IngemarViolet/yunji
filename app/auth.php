<?php
/**
 * 云集商城运营中台 - 登录、会话与 CSRF
 */

function is_logged_in(): bool
{
    return isset($_SESSION['uid']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /index.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>请求已失效</title>';
        echo '<link rel="stylesheet" href="/assets/style.css"></head><body class="auth-body">';
        echo '<div class="auth-box"><h1>请求校验失败</h1><p>页面已过期或请求来源异常，请返回重新提交。</p>';
        echo '<p><a class="btn" href="/index.php">返回登录</a></p></div></body></html>';
        exit;
    }
}

/**
 * 校验账号密码，成功时写入会话
 */
function attempt_login(string $username, string $password): bool
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, username, password, display_name, role FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['display_name'] = $user['display_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * 当前登录用户信息
 */
function current_user(): array
{
    return [
        'display_name' => $_SESSION['display_name'] ?? '访客',
        'username' => $_SESSION['username'] ?? '',
        'role' => $_SESSION['role'] ?? '',
    ];
}
