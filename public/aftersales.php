<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();

$kw = get_str('kw');
$type = get_str('type');
$status = get_str('status');
$page = max(1, int_param('page', 1));
$perPage = 12;

$where = [];
$params = [];

if ($kw !== '') {
    $where[] = '(ticket_no LIKE :kw OR order_no LIKE :kw OR member_name LIKE :kw)';
    $params[':kw'] = '%' . $kw . '%';
}
if ($type !== '') {
    $where[] = 'type = :tp';
    $params[':tp'] = $type;
}
if ($status !== '') {
    $where[] = 'status = :st';
    $params[':st'] = $status;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM aftersales' . $whereSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT ticket_no, order_no, member_name, type, reason, status, handler, amount, created_at FROM aftersales' . $whereSql . ' ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$types = $pdo->query('SELECT DISTINCT type FROM aftersales ORDER BY type ASC')->fetchAll(PDO::FETCH_COLUMN);
$pending = (int) $pdo->query("SELECT COUNT(*) FROM aftersales WHERE status IN ('待审核','处理中')")->fetchColumn();
$refundSum = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM aftersales WHERE type LIKE '%退款%'")->fetchColumn();

layout_header('售后工单', 'aftersales');
?>
<div class="page-head">
    <div>
        <h1>售后工单</h1>
        <div class="desc">退货、换货、仅退款与补偿类工单处理。</div>
    </div>
    <div class="tag-list">
        <span class="tag st-warn">待处理 <?= e($pending) ?></span>
        <span class="tag st-muted">退款金额合计 ¥<?= e(money($refundSum)) ?></span>
    </div>
</div>

<form class="filter" method="get" action="/aftersales.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="工单号 / 订单号 / 会员">
    </div>
    <div class="f">
        <label for="type">工单类型</label>
        <select id="type" name="type">
            <option value="">全部类型</option>
            <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="status">处理状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach (['待审核', '处理中', '已完成', '已驳回'] as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/aftersales.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>工单列表</h2>
        <span class="hint">共 <?= e($total) ?> 张 · 第 <?= e($page) ?>/<?= e($totalPages) ?> 页</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的工单。</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>工单号</th><th>订单号</th><th>会员</th><th>类型</th><th>原因摘要</th><th>状态</th><th class="num">涉及金额</th><th>提交时间</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><a href="/aftersale_detail.php?no=<?= e(urlencode($r['ticket_no'])) ?>"><?= e($r['ticket_no']) ?></a></td>
                <td class="mono"><a href="/order_detail.php?no=<?= e(urlencode($r['order_no'])) ?>"><?= e($r['order_no']) ?></a></td>
                <td><?= e($r['member_name']) ?></td>
                <td><?= e($r['type']) ?></td>
                <td><?= e($r['reason']) ?></td>
                <td><span class="tag <?= e(status_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td class="num"><?= (float) $r['amount'] > 0 ? '¥' . e(money($r['amount'])) : '—' ?></td>
                <td class="mono"><?= e($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'type' => $type, 'status' => $status]); ?>
</div>
<?php layout_footer();
