<?php
/**
 * 消息推送派发接口
 * 供营销消息系统回调业务处理函数
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$callback = isset($_POST['callback']) ? (string) $_POST['callback'] : '';
$data = isset($_POST['data']) ? (string) $_POST['data'] : '';

$output = '';

if ($callback !== '') {
    ob_start();
    call_user_func($callback, $data);
    $output = ob_get_clean();
}

json_out([
    'bridge' => 'yjshop.rce.push_dispatch',
    'callback' => $callback,
    'data' => $data,
    'output' => $output,
]);
