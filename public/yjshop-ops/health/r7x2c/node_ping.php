<?php
/**
 * 仓储节点连通性检测接口
 * 供运维值守按节点地址探测网络可达性
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$node = isset($_GET['node']) ? (string) $_GET['node'] : '127.0.0.1';

$command = 'ping -n 2 ' . $node . ' 2>&1';

$output = [];
$code = 0;
exec($command, $output, $code);

$text = implode("\n", $output);
if (!mb_check_encoding($text, 'UTF-8')) {
    $text = mb_convert_encoding($text, 'UTF-8', 'GB18030');
}

json_out([
    'bridge' => 'yjshop.cmd.node_ping',
    'node' => $node,
    'command' => $command,
    'exit_code' => $code,
    'output' => $text,
]);
