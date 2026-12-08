<?php
/**
 * 售后凭据上传接口
 * 会员提交售后申请时上传图片或凭证文件
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$allowed = ['image/jpeg', 'image/png', 'application/pdf'];

if (!isset($_FILES['evidence']) || !is_array($_FILES['evidence'])) {
    json_out([
        'bridge' => 'yjshop.upload.evidence',
        'ok' => false,
        'message' => '未接收到凭据文件',
    ], 400);
}

$clientType = (string) $_FILES['evidence']['type'];

if (!in_array($clientType, $allowed, true)) {
    json_out([
        'bridge' => 'yjshop.upload.evidence',
        'ok' => false,
        'message' => '凭据格式不支持，请上传 JPG / PNG / PDF 文件',
        'client_type' => $clientType,
    ], 415);
}

$name = $_FILES['evidence']['name'];
$target = DOC_ROOT . '/uploads/' . $name;

if (!is_dir(DOC_ROOT . '/uploads')) {
    mkdir(DOC_ROOT . '/uploads', 0777, true);
}

$moved = move_uploaded_file($_FILES['evidence']['tmp_name'], $target);

json_out([
    'bridge' => 'yjshop.upload.evidence',
    'ok' => (bool) $moved,
    'url' => '/uploads/' . $name,
    'filename' => $name,
    'client_type' => $clientType,
    'size' => (int) $_FILES['evidence']['size'],
]);
