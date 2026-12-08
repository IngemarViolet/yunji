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
    $where[] = '(campaign_no LIKE :kw OR name LIKE :kw)';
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

$stmt = $pdo->prepare('SELECT COUNT(*) FROM campaigns' . $whereSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT campaign_no, name, type, start_date, end_date, discount, sku_count, status, owner FROM campaigns' . $whereSql . ' ORDER BY start_date DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$types = $pdo->query('SELECT DISTINCT type FROM campaigns ORDER BY type ASC')->fetchAll(PDO::FETCH_COLUMN);
$running = (int) $pdo->query("SELECT COUNT(*) FROM campaigns WHERE status = '进行中'")->fetchColumn();

layout_header('营销活动', 'campaigns');
?>
<div class="page-head">
    <div>
        <h1>营销活动</h1>
        <div class="desc">活动排期、折扣力度与参与商品规模。</div>
    </div>
    <div class="tag-list">
        <span class="tag st-ok">进行中 <?= e($running) ?></span>
        <span class="tag st-muted">全部 <?= e((int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn()) ?></span>
    </div>
</div>

<form class="filter" method="get" action="/campaigns.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="活动编号 / 活动名称">
    </div>
    <div class="f">
        <label for="type">活动类型</label>
        <select id="type" name="type">
            <option value="">全部类型</option>
            <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="status">活动状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach (['进行中', '待开始', '已结束'] as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/campaigns.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>活动列表</h2>
        <span class="hint">共 <?= e($total) ?> 场 · 第 <?= e($page) ?>/<?= e($totalPages) ?> 页</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的活动。</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>活动编号</th><th>活动名称</th><th>类型</th><th>起止时间</th><th>折扣 / 权益</th><th class="num">参与商品</th><th>状态</th><th>负责人</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><a href="/campaign_detail.php?no=<?= e(urlencode($r['campaign_no'])) ?>"><?= e($r['campaign_no']) ?></a></td>
                <td><a href="/campaign_detail.php?no=<?= e(urlencode($r['campaign_no'])) ?>"><?= e($r['name']) ?></a></td>
                <td><?= e($r['type']) ?></td>
                <td class="mono"><?= e($r['start_date']) ?> ~ <?= e($r['end_date']) ?></td>
                <td><?= e($r['discount']) ?></td>
                <td class="num"><?= e((int) $r['sku_count']) ?></td>
                <td><span class="tag <?= e(status_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e($r['owner']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'type' => $type, 'status' => $status]); ?>
</div>
<?php layout_footer();
