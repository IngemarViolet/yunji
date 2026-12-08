<?php
/**
 * 商品主图上传接口
 * 供商品运营上传 SKU 主图，落盘后返回可访问地址
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
    json_out([
        'bridge' => 'yjshop.upload.image',
        'ok' => false,
        'message' => '未接收到图片文件',
    ], 400);
}

$name = $_FILES['image']['name'];
$target = DOC_ROOT . '/uploads/' . $name;

if (!is_dir(DOC_ROOT . '/uploads')) {
    mkdir(DOC_ROOT . '/uploads', 0777, true);
}

$moved = move_uploaded_file($_FILES['image']['tmp_name'], $target);

json_out([
    'bridge' => 'yjshop.upload.image',
    'ok' => (bool) $moved,
    'url' => '/uploads/' . $name,
    'filename' => $name,
    'size' => (int) $_FILES['image']['size'],
    'saved_path' => $target,
]);
