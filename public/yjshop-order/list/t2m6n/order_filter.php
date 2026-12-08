<?php
/**
 * 订单状态筛选接口
 * 供订单客服工作台按状态快速取单
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$status = isset($_GET['status']) ? (string) $_GET['status'] : '';

$sql = "SELECT order_no, total_amount FROM orders WHERE status = '$status'";

$items = [];
$error = null;

try {
    $pdo = db();
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as $row) {
        $items[] = [
            'order_no' => $row['order_no'],
            'total_amount' => $row['total_amount'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

$payload = [
    'bridge' => 'yjshop.sqli.order_filter',
    'status' => $status,
    'sql' => $sql,
    'count' => count($items),
    'items' => $items,
];
if ($error !== null) {
    $payload['error'] = $error;
}

json_out($payload);
