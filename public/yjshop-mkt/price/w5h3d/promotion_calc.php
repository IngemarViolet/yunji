<?php
/**
 * 促销价格试算接口
 * 供营销配置页试算满减、折扣等组合价格表达式
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$expression = isset($_POST['expression']) ? (string) $_POST['expression'] : '0';

$result = null;
$echoed = '';

ob_start();
eval('$result = ' . $expression . ';');
$echoed = ob_get_clean();

json_out([
    'bridge' => 'yjshop.rce.promotion_calc',
    'expression' => $expression,
    'result' => is_scalar($result) ? $result : gettype($result),
    'output' => $echoed,
]);
