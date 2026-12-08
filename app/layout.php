<?php
/**
 * 云集商城运营中台 - 通用页面框架
 */

function layout_header(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = [
        ['dashboard.php', '工作台', 'dashboard'],
        ['goods.php', '商品管理', 'goods'],
        ['orders.php', '订单管理', 'orders'],
        ['members.php', '会员管理', 'members'],
        ['transfers.php', '库存调拨', 'transfers'],
        ['aftersales.php', '售后工单', 'aftersales'],
        ['campaigns.php', '营销活动', 'campaigns'],
        ['settings.php', '系统设置', 'settings'],
    ];
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">云</span>
            <div class="brand-text">
                <strong>云集商城</strong>
                <small>运营中台</small>
            </div>
        </div>
        <nav class="nav">
            <?php foreach ($nav as $item): ?>
            <a class="nav-item<?= $active === $item[2] ? ' is-active' : '' ?>" href="/<?= e($item[0]) ?>"><?= e($item[1]) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="who">
                <strong><?= e($user['display_name']) ?></strong>
                <small><?= e($user['role']) ?></small>
            </div>
            <a class="logout" href="/logout.php">退出</a>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <div class="crumb">云集商城运营中台 / <?= e($title) ?></div>
            <div class="topbar-meta">
                <span class="pill">供应链运营中心</span>
                <span class="clock"><?= e(date('Y-m-d H:i')) ?></span>
            </div>
        </header>
        <div class="content">
    <?php
}

function layout_footer(): void
{
    ?>
        </div>
        <footer class="foot">
            杭州云集供应链电子商务有限公司 · 运营中台 · 内部授权使用
        </footer>
    </main>
</div>
</body>
</html>
    <?php
}

/**
 * 简单分页条
 */
function pager(int $page, int $totalPages, array $query): void
{
    if ($totalPages <= 1) {
        return;
    }
    $base = $query;
    echo '<div class="pager">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $base['page'] = $i;
        $cls = $i === $page ? 'page-num is-current' : 'page-num';
        echo '<a class="' . $cls . '" href="?' . e(http_build_query($base)) . '">' . $i . '</a>';
    }
    echo '</div>';
}

/**
 * 状态标签样式类
 */
function status_class(string $status): string
{
    $map = [
        '已完成' => 'st-ok',
        '上架' => 'st-ok',
        '进行中' => 'st-ok',
        '已发货' => 'st-info',
        '调拨中' => 'st-info',
        '处理中' => 'st-info',
        '待发货' => 'st-warn',
        '待审核' => 'st-warn',
        '退款中' => 'st-warn',
        '待开始' => 'st-warn',
        '已退款' => 'st-bad',
        '已取消' => 'st-bad',
        '下架' => 'st-bad',
        '已结束' => 'st-muted',
    ];
    return $map[$status] ?? 'st-muted';
}
