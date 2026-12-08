<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();

$kw = get_str('kw');
$status = get_str('status');
$fromWh = get_str('from_wh');
$toWh = get_str('to_wh');
$page = max(1, int_param('page', 1));
$perPage = 12;

$where = [];
$params = [];

if ($kw !== '') {
    $where[] = '(transfer_no LIKE :kw OR sku_code LIKE :kw OR sku_title LIKE :kw)';
    $params[':kw'] = '%' . $kw . '%';
}
if ($status !== '') {
    $where[] = 'status = :st';
    $params[':st'] = $status;
}
if ($fromWh !== '') {
    $where[] = 'from_warehouse = :fw';
    $params[':fw'] = $fromWh;
}
if ($toWh !== '') {
    $where[] = 'to_warehouse = :tw';
    $params[':tw'] = $toWh;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM transfers' . $whereSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT transfer_no, sku_code, sku_title, from_warehouse, to_warehouse, quantity, operator, status, created_at FROM transfers' . $whereSql . ' ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$warehouses = $pdo->query('SELECT DISTINCT from_warehouse FROM transfers UNION SELECT DISTINCT to_warehouse FROM transfers ORDER BY 1 ASC')->fetchAll(PDO::FETCH_COLUMN);

layout_header('库存调拨', 'transfers');
?>
<div class="page-head">
    <div>
        <h1>库存调拨</h1>
        <div class="desc">跨仓库存调拨申请、审核与在途跟踪。</div>
    </div>
    <div><a class="btn btn-sm" href="/transfers_new.php">新建调拨单</a></div>
</div>

<form class="filter" method="get" action="/transfers.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="调拨单号 / SKU / 商品">
    </div>
    <div class="f">
        <label for="status">调拨状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach (['待审核', '调拨中', '已完成', '已取消'] as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="from_wh">调出仓</label>
        <select id="from_wh" name="from_wh">
            <option value="">全部</option>
            <?php foreach ($warehouses as $w): ?>
            <option value="<?= e($w) ?>"<?= $fromWh === $w ? ' selected' : '' ?>><?= e($w) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="to_wh">调入仓</label>
        <select id="to_wh" name="to_wh">
            <option value="">全部</option>
            <?php foreach ($warehouses as $w): ?>
            <option value="<?= e($w) ?>"<?= $toWh === $w ? ' selected' : '' ?>><?= e($w) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/transfers.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>调拨单列表</h2>
        <span class="hint">共 <?= e($total) ?> 条 · 第 <?= e($page) ?>/<?= e($totalPages) ?> 页</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的调拨单。</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>调拨单号</th><th>商品</th><th>调出仓</th><th>调入仓</th><th class="num">数量</th><th>操作人</th><th>状态</th><th>创建时间</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><?= e($r['transfer_no']) ?></td>
                <td><?= e($r['sku_title']) ?><br><span class="mono hint"><?= e($r['sku_code']) ?></span></td>
                <td><?= e($r['from_warehouse']) ?></td>
                <td><?= e($r['to_warehouse']) ?></td>
                <td class="num"><?= e(number_format((int) $r['quantity'])) ?></td>
                <td><?= e($r['operator']) ?></td>
                <td><span class="tag <?= e(status_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td class="mono"><?= e($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'status' => $status, 'from_wh' => $fromWh, 'to_wh' => $toWh]); ?>
</div>
<?php layout_footer();
