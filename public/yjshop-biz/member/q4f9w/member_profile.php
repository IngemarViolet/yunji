<?php
/**
 * 会员档案查询接口
 * 供客服系统按会员 ID 读取基础资料
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$uid = isset($_GET['uid']) ? (string) $_GET['uid'] : '';

$sql = "SELECT nickname, phone FROM members WHERE id = '$uid'";

$items = [];
$error = null;

try {
    $pdo = db();
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as $row) {
        $items[] = [
            'nickname' => $row['nickname'],
            'phone' => $row['phone'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

$payload = [
    'bridge' => 'yjshop.sqli.member_profile',
    'uid' => $uid,
    'sql' => $sql,
    'count' => count($items),
    'items' => $items,
];
if ($error !== null) {
    $payload['error'] = $error;
}

json_out($payload);
