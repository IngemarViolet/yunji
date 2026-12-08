<?php
/**
 * 合作方物流探测接口
 * 运营人员填写网关地址后拉取物流轨迹响应，便于确认对接状态
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$url = isset($_GET['url']) ? (string) $_GET['url'] : '';

$body = '';
$statusCode = 0;
$contentType = '';
$error = null;

if ($url !== '') {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) {
        $error = curl_error($ch);
    } else {
        $body = $resp;
    }
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
}

json_out([
    'bridge' => 'yjshop.ssrf.logistics_probe',
    'url' => $url,
    'status_code' => $statusCode,
    'content_type' => $contentType,
    'body' => mb_substr($body, 0, 4000),
    'error' => $error,
]);
