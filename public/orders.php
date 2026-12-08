<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();

$kw = get_str('kw');
$status = get_str('status');
$pay = get_str('pay');
$channel = get_str('channel');
$dateFrom = get_str('from');
$dateTo = get_str('to');
$page = max(1, int_param('page', 1));
$perPage = 12;

$where = [];
$params = [];

if ($kw !== '') {
    $where[] = '(order_no LIKE :kw OR member_name LIKE :kw OR member_id LIKE :kw)';
    $params[':kw'] = '%' . $kw . '%';
}
if ($status !== '') {
    $where[] = 'status = :st';
    $params[':st'] = $status;
}
if ($pay !== '') {
    $where[] = 'pay_method = :pay';
    $params[':pay'] = $pay;
}
if ($channel !== '') {
    $where[] = 'channel = :ch';
    $params[':ch'] = $channel;
}
if ($dateFrom !== '') {
    $where[] = 'substr(created_at, 1, 10) >= :d1';
    $params[':d1'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'substr(created_at, 1, 10) <= :d2';
    $params[':d2'] = $dateTo;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS amt FROM orders' . $whereSql);
$stmt->execute($params);
$agg = $stmt->fetch();
$total = (int) $agg['c'];
$sumAmount = (float) $agg['amt'];
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT order_no, member_id, member_name, item_count, total_amount, pay_method, status, channel, created_at FROM orders' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$payMethods = $pdo->query('SELECT DISTINCT pay_method FROM orders ORDER BY pay_method ASC')->fetchAll(PDO::FETCH_COLUMN);
$channels = $pdo->query('SELECT DISTINCT channel FROM orders ORDER BY channel ASC')->fetchAll(PDO::FETCH_COLUMN);
$statuses = ['待发货', '已发货', '已完成', '退款中', '已退款', '已取消'];

layout_header('订单管理', 'orders');
?>
<div class="page-head">
    <div>
        <h1>订单管理</h1>
        <div class="desc">全渠道订单检索、发货跟踪与售后关联。</div>
    </div>
    <div class="tag-list">
        <span class="tag st-muted">筛选结果 <?= e(number_format($total)) ?> 单</span>
        <span class="tag st-ok">金额合计 ¥<?= e(money($sumAmount)) ?></span>
    </div>
</div>

<form class="filter" method="get" action="/orders.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="订单号 / 会员编号 / 昵称">
    </div>
    <div class="f">
        <label for="status">订单状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="pay">支付方式</label>
        <select id="pay" name="pay">
            <option value="">全部方式</option>
            <?php foreach ($payMethods as $p): ?>
            <option value="<?= e($p) ?>"<?= $pay === $p ? ' selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="channel">下单渠道</label>
        <select id="channel" name="channel">
            <option value="">全部渠道</option>
            <?php foreach ($channels as $c): ?>
            <option value="<?= e($c) ?>"<?= $channel === $c ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="from">下单起</label>
        <input type="date" id="from" name="from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="f">
        <label for="to">下单止</label>
        <input type="date" id="to" name="to" value="<?= e($dateTo) ?>">
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/orders.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>订单列表</h2>
        <span class="hint">按创建时间倒序 · 第 <?= e($page) ?>/<?= e($totalPages) ?> 页</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的订单。</div>
        <?php else: ?>
        <table class="grid">
            <thead>
            <tr>
                <th>订单号</th><th>会员</th><th class="num">件数</th><th class="num">金额</th>
                <th>支付方式</th><th>订单状态</th><th>渠道</th><th>下单时间</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><a href="/order_detail.php?no=<?= e(urlencode($r['order_no'])) ?>"><?= e($r['order_no']) ?></a></td>
                <td><a href="/member_detail.php?uid=<?= e(urlencode($r['member_id'])) ?>"><?= e($r['member_name']) ?></a><br><span class="mono hint"><?= e($r['member_id']) ?></span></td>
                <td class="num"><?= e($r['item_count']) ?></td>
                <td class="num">¥<?= e(money($r['total_amount'])) ?></td>
                <td><?= e($r['pay_method']) ?></td>
                <td><span class="tag <?= e(status_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e($r['channel']) ?></td>
                <td class="mono"><?= e($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'status' => $status, 'pay' => $pay, 'channel' => $channel, 'from' => $dateFrom, 'to' => $dateTo]); ?>
</div>
<?php layout_footer();
