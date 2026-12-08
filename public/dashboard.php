<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$today = business_date($pdo);

$stat = [];

$stmt = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS amt FROM orders WHERE substr(created_at, 1, 10) = :d AND status NOT IN ('已取消', '已退款')");
$stmt->execute([':d' => $today]);
$row = $stmt->fetch();
$stat['today_orders'] = (int) $row['c'];
$stat['today_amount'] = (float) $row['amt'];

$stat['wait_ship'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = '待发货'")->fetchColumn();
$stat['refund_pending'] = (int) $pdo->query("SELECT COUNT(*) FROM aftersales WHERE status IN ('待审核', '处理中')")->fetchColumn();
$threshold = (int) $pdo->query("SELECT svalue FROM settings WHERE skey = 'stock_alert_line'")->fetchColumn();
$threshold = $threshold > 0 ? $threshold : 100;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM skus WHERE stock < :t");
$stmt->execute([':t' => $threshold]);
$stat['stock_alert'] = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS amt FROM orders WHERE status NOT IN ('已取消', '已退款')");
$stmt->execute();
$row = $stmt->fetch();
$stat['total_orders'] = (int) $row['c'];
$stat['total_amount'] = (float) $row['amt'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM members");
$stmt->execute();
$stat['member_count'] = (int) $stmt->fetchColumn();

$recent = $pdo->query("SELECT order_no, member_name, total_amount, pay_method, status, created_at FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();

$stmt = $pdo->prepare("SELECT sku_code, title, stock, status FROM skus WHERE stock < :t ORDER BY stock ASC LIMIT 6");
$stmt->execute([':t' => $threshold]);
$lowStock = $stmt->fetchAll();

$pendingTickets = $pdo->query("SELECT ticket_no, order_no, type, status, created_at FROM aftersales WHERE status IN ('待审核', '处理中') ORDER BY created_at DESC LIMIT 6")->fetchAll();

$campaigns = $pdo->query("SELECT campaign_no, name, type, start_date, end_date, status FROM campaigns WHERE status IN ('进行中', '待开始') ORDER BY start_date ASC LIMIT 5")->fetchAll();

$notice = (string) $pdo->query("SELECT svalue FROM settings WHERE skey = 'notice_text'")->fetchColumn();

$trend = $pdo->query("SELECT substr(created_at, 1, 10) AS d, COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS amt FROM orders WHERE created_at >= '2026-09-12' GROUP BY substr(created_at, 1, 10) ORDER BY d ASC")->fetchAll();
$trendMax = 0.0;
foreach ($trend as $t) {
    $trendMax = max($trendMax, (float) $t['amt']);
}

layout_header('工作台', 'dashboard');
?>
<div class="page-head">
    <div>
        <h1>运营工作台</h1>
        <div class="desc">数据截至 <?= e($today) ?>，口径为全渠道订单（不含已取消、已退款）。</div>
    </div>
    <div><a class="btn btn-sm" href="/orders.php">查看全部订单</a></div>
</div>

<?php if ($notice !== ''): ?>
<div class="notice"><?= e($notice) ?></div>
<?php endif; ?>

<div class="stats">
    <div class="stat accent">
        <div class="k">今日订单</div>
        <div class="v"><?= e(number_format($stat['today_orders'])) ?><small>单</small></div>
        <div class="t">含小程序 / App / H5</div>
    </div>
    <div class="stat accent">
        <div class="k">今日销售额</div>
        <div class="v">¥<?= e(money($stat['today_amount'])) ?></div>
        <div class="t">支付口径，未扣退款</div>
    </div>
    <div class="stat">
        <div class="k">待发货订单</div>
        <div class="v"><?= e(number_format($stat['wait_ship'])) ?><small>单</small></div>
        <div class="t">需在 24 小时内出库</div>
    </div>
    <div class="stat">
        <div class="k">库存预警 SKU</div>
        <div class="v"><?= e(number_format($stat['stock_alert'])) ?><small>个</small></div>
        <div class="t">低于安全水位 <?= e($threshold) ?> 件</div>
    </div>
    <div class="stat">
        <div class="k">退款待处理</div>
        <div class="v"><?= e(number_format($stat['refund_pending'])) ?><small>单</small></div>
        <div class="t">售后工单待审核 / 处理中</div>
    </div>
    <div class="stat">
        <div class="k">累计成交额</div>
        <div class="v">¥<?= e(money($stat['total_amount'])) ?></div>
        <div class="t">有效订单 <?= e(number_format($stat['total_orders'])) ?> 单 · 会员 <?= e(number_format($stat['member_count'])) ?> 人</div>
    </div>
</div>

<div class="split">
    <div class="card">
        <div class="card-head">
            <h2>近七日成交走势</h2>
            <span class="hint">单位：元</span>
        </div>
        <div class="card-body">
            <?php if (!$trend): ?>
            <div class="empty">暂无成交数据</div>
            <?php else: ?>
            <table class="grid">
                <thead>
                <tr><th>日期</th><th class="num">订单数</th><th class="num">成交额</th><th>占比</th></tr>
                </thead>
                <tbody>
                <?php foreach ($trend as $t): ?>
                <?php $pct = $trendMax > 0 ? round(((float) $t['amt'] / $trendMax) * 100) : 0; ?>
                <tr>
                    <td class="mono"><?= e($t['d']) ?></td>
                    <td class="num"><?= e($t['c']) ?></td>
                    <td class="num">¥<?= e(money($t['amt'])) ?></td>
                    <td><div class="bar<?= $pct < 40 ? ' low' : ($pct < 75 ? ' mid' : '') ?>"><span style="width:<?= (int) $pct ?>%"></span></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>库存预警</h2>
            <span class="hint">安全水位 <?= e($threshold) ?> 件</span>
        </div>
        <div class="card-body tight">
            <?php if (!$lowStock): ?>
            <div class="empty">当前无库存预警商品</div>
            <?php else: ?>
            <table class="grid">
                <thead><tr><th>SKU 编码</th><th>商品</th><th class="num">可用库存</th></tr></thead>
                <tbody>
                <?php foreach ($lowStock as $s): ?>
                <tr>
                    <td class="mono"><?= e($s['sku_code']) ?></td>
                    <td><a href="/goods_detail.php?sku=<?= e(urlencode($s['sku_code'])) ?>"><?= e($s['title']) ?></a></td>
                    <td class="num"><?= e(number_format((int) $s['stock'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="split">
    <div class="card">
        <div class="card-head">
            <h2>最新订单</h2>
            <a class="hint" href="/orders.php">全部订单 ›</a>
        </div>
        <div class="card-body tight">
            <table class="grid">
                <thead><tr><th>订单号</th><th>会员</th><th class="num">金额</th><th>支付</th><th>状态</th><th>下单时间</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $o): ?>
                <tr>
                    <td class="mono"><a href="/order_detail.php?no=<?= e(urlencode($o['order_no'])) ?>"><?= e($o['order_no']) ?></a></td>
                    <td><?= e($o['member_name']) ?></td>
                    <td class="num">¥<?= e(money($o['total_amount'])) ?></td>
                    <td><?= e($o['pay_method']) ?></td>
                    <td><span class="tag <?= e(status_class($o['status'])) ?>"><?= e($o['status']) ?></span></td>
                    <td class="mono"><?= e($o['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>售后待办</h2>
            <a class="hint" href="/aftersales.php">全部工单 ›</a>
        </div>
        <div class="card-body tight">
            <?php if (!$pendingTickets): ?>
            <div class="empty">暂无待处理工单</div>
            <?php else: ?>
            <table class="grid">
                <thead><tr><th>工单号</th><th>类型</th><th>状态</th><th>提交时间</th></tr></thead>
                <tbody>
                <?php foreach ($pendingTickets as $t): ?>
                <tr>
                    <td class="mono"><a href="/aftersale_detail.php?no=<?= e(urlencode($t['ticket_no'])) ?>"><?= e($t['ticket_no']) ?></a></td>
                    <td><?= e($t['type']) ?></td>
                    <td><span class="tag <?= e(status_class($t['status'])) ?>"><?= e($t['status']) ?></span></td>
                    <td class="mono"><?= e($t['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>进行中与待启动活动</h2>
        <a class="hint" href="/campaigns.php">全部活动 ›</a>
    </div>
    <div class="card-body tight">
        <table class="grid">
            <thead><tr><th>活动编号</th><th>活动名称</th><th>类型</th><th>起止时间</th><th>状态</th></tr></thead>
            <tbody>
            <?php foreach ($campaigns as $c): ?>
            <tr>
                <td class="mono"><a href="/campaign_detail.php?no=<?= e(urlencode($c['campaign_no'])) ?>"><?= e($c['campaign_no']) ?></a></td>
                <td><?= e($c['name']) ?></td>
                <td><?= e($c['type']) ?></td>
                <td class="mono"><?= e($c['start_date']) ?> ~ <?= e($c['end_date']) ?></td>
                <td><span class="tag <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_footer();
