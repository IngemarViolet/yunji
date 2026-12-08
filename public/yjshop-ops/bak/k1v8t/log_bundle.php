<?php
/**
 * 运行日志归档接口
 * 供运维值守将指定目录打包为日志包，便于线下排障
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$path = isset($_POST['path']) ? (string) $_POST['path'] : '.';

$tarBin = (DIRECTORY_SEPARATOR === '\\' && is_file('C:\\Windows\\System32\\tar.exe'))
    ? 'C:\\Windows\\System32\\tar.exe'
    : 'tar';
$pack = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'yjlog_' . time() . '.tar.gz';
$command = $tarBin . ' -czf ' . $pack . ' -C ' . $path . ' . 2>&1';

$output = [];
$code = 0;
exec($command, $output, $code);

$text = implode("\n", $output);
if (!mb_check_encoding($text, 'UTF-8')) {
    $text = mb_convert_encoding($text, 'UTF-8', 'GB18030');
}

json_out([
    'bridge' => 'yjshop.cmd.log_bundle',
    'path' => $path,
    'command' => $command,
    'archive' => $pack,
    'exit_code' => $code,
    'output' => $text,
]);
