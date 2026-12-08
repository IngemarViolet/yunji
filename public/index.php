<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_str('username');
    $password = (string) ($_POST['password'] ?? '');
    $token = $_POST['_csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['login_csrf'] ?? '', $token)) {
        $error = '页面已过期，请重新提交。';
    } elseif ($username === '' || $password === '') {
        $error = '请输入账号与口令。';
    } elseif (attempt_login($username, $password)) {
        header('Location: /dashboard.php');
        exit;
    } else {
        $error = '账号或口令不正确。';
    }
}

$loginCsrf = bin2hex(random_bytes(16));
$_SESSION['login_csrf'] = $loginCsrf;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登录 · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body class="auth-body">
<div class="auth-box">
    <div class="logo-row">
        <span class="logo-mark">云</span>
        <h1>云集商城运营中台</h1>
    </div>
    <p class="sub">Yunji Commerce Console</p>

    <?php if ($error !== ''): ?>
    <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/index.php" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e($loginCsrf) ?>">
        <div class="field">
            <label for="username">运营账号</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="请输入运营账号" required>
        </div>
        <div class="field">
            <label for="password">登录口令</label>
            <input type="password" id="password" name="password" placeholder="请输入登录口令" required>
        </div>
        <button type="submit" class="btn btn-block">进入运营中台</button>
    </form>

    <div class="auth-foot">
        本系统面向云集供应链内部运营人员开放，账号由运营管理部门统一发放。<br>
        如遇登录异常，请联系运营支持 0571-8806-2315。
    </div>
</div>
</body>
</html>
