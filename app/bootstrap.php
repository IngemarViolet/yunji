<?php
/**
 * 云集商城运营中台 - 应用启动文件
 * 统一负责会话、常量、数据库、鉴权与公共函数加载
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

define('APP_ROOT', dirname(__DIR__));
define('DOC_ROOT', APP_ROOT . '/public');
define('DB_PATH', APP_ROOT . '/data/yjshop.db');
define('APP_NAME', '云集商城运营中台');

require_once APP_ROOT . '/app/db.php';
require_once APP_ROOT . '/app/auth.php';

/**
 * 输出 JSON 并结束请求
 */
function json_out(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    echo json_encode($payload, $flags);
    exit;
}

/**
 * HTML 转义
 *
 * @param mixed $s
 */
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * 金额格式化（千分位，两位小数）
 *
 * @param mixed $v
 */
function money($v): string
{
    return number_format((float) $v, 2, '.', ',');
}

/**
 * 取 GET 参数并转为字符串
 */
function get_str(string $key, string $default = ''): string
{
    $val = $_GET[$key] ?? $default;
    if (is_array($val)) {
        return $default;
    }
    return trim((string) $val);
}

/**
 * 取 POST 参数并转为字符串
 */
function post_str(string $key, string $default = ''): string
{
    $val = $_POST[$key] ?? $default;
    if (is_array($val)) {
        return $default;
    }
    return trim((string) $val);
}

/**
 * 取整型参数
 */
function int_param(string $key, int $default = 0): int
{
    $val = $_GET[$key] ?? $_POST[$key] ?? null;
    if ($val === null || is_array($val)) {
        return $default;
    }
    return (int) $val;
}

/**
 * 业务日期：取订单表中最新业务日期，保证统计口径稳定
 */
function business_date(PDO $pdo): string
{
    $row = $pdo->query("SELECT MAX(substr(created_at, 1, 10)) AS d FROM orders")->fetch();
    $d = $row['d'] ?? '';
    return $d !== '' && $d !== null ? $d : date('Y-m-d');
}
