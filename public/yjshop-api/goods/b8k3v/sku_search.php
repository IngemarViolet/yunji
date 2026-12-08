<?php
/**
 * 商品 SKU 检索接口
 * 供商品运营与前端选品工具调用
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$q = isset($_GET['q']) ? (string) $_GET['q'] : '';

$sql = "SELECT sku_code, title FROM skus WHERE title LIKE '%$q%' ORDER BY id DESC";

$items = [];
$error = null;

try {
    $pdo = db();
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as $row) {
        $items[] = [
            'sku_code' => $row['sku_code'],
            'title' => $row['title'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

$payload = [
    'bridge' => 'yjshop.sqli.sku_search',
    'keyword' => $q,
    'sql' => $sql,
    'count' => count($items),
    'items' => $items,
];
if ($error !== null) {
    $payload['error'] = $error;
}

json_out($payload);
