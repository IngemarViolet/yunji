<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();

$kw = get_str('kw');
$category = get_str('category');
$status = get_str('status');
$stockFilter = get_str('stock');
$page = max(1, int_param('page', 1));
$perPage = 12;

$where = [];
$params = [];

if ($kw !== '') {
    $where[] = '(sku_code LIKE :kw OR title LIKE :kw)';
    $params[':kw'] = '%' . $kw . '%';
}
if ($category !== '') {
    $where[] = 'category = :cat';
    $params[':cat'] = $category;
}
if ($status !== '') {
    $where[] = 'status = :st';
    $params[':st'] = $status;
}
if ($stockFilter === 'low') {
    $where[] = 'stock < 100';
} elseif ($stockFilter === 'zero') {
    $where[] = 'stock = 0';
} elseif ($stockFilter === 'enough') {
    $where[] = 'stock >= 100';
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM skus' . $whereSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT sku_code, title, category, price, stock, status, supplier, created_at FROM skus' . $whereSql . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM skus ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$statTotal = (int) $pdo->query('SELECT COUNT(*) FROM skus')->fetchColumn();
$statOn = (int) $pdo->query("SELECT COUNT(*) FROM skus WHERE status = '上架'")->fetchColumn();
$statLow = (int) $pdo->query('SELECT COUNT(*) FROM skus WHERE stock < 100')->fetchColumn();
$statZero = (int) $pdo->query('SELECT COUNT(*) FROM skus WHERE stock = 0')->fetchColumn();

layout_header('商品管理', 'goods');
?>
<div class="page-head">
    <div>
        <h1>商品管理</h1>
        <div class="desc">管理在售 SKU 的编码、类目、售价与可用库存。</div>
    </div>
    <div class="tag-list">
        <span class="tag st-muted">全部 <?= e($statTotal) ?></span>
        <span class="tag st-ok">上架 <?= e($statOn) ?></span>
        <span class="tag st-warn">低库存 <?= e($statLow) ?></span>
        <span class="tag st-bad">零库存 <?= e($statZero) ?></span>
    </div>
</div>

<form class="filter" method="get" action="/goods.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="SKU 编码或商品标题">
    </div>
    <div class="f">
        <label for="category">类目</label>
        <select id="category" name="category">
            <option value="">全部类目</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= e($c) ?>"<?= $category === $c ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="status">上架状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <option value="上架"<?= $status === '上架' ? ' selected' : '' ?>>上架</option>
            <option value="下架"<?= $status === '下架' ? ' selected' : '' ?>>下架</option>
        </select>
    </div>
    <div class="f">
        <label for="stock">库存区间</label>
        <select id="stock" name="stock">
            <option value="">不限</option>
            <option value="low"<?= $stockFilter === 'low' ? ' selected' : '' ?>>低于 100 件</option>
            <option value="zero"<?= $stockFilter === 'zero' ? ' selected' : '' ?>>零库存</option>
            <option value="enough"<?= $stockFilter === 'enough' ? ' selected' : '' ?>>100 件以上</option>
        </select>
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/goods.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>商品列表</h2>
        <span class="hint">共 <?= e($total) ?> 条 · 第 <?= e($page) ?>/<?= e($totalPages) ?> 页</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的商品，请调整筛选条件。</div>
        <?php else: ?>
        <table class="grid">
            <thead>
            <tr>
                <th>SKU 编码</th>
                <th>商品标题</th>
                <th>类目</th>
                <th class="num">售价</th>
                <th class="num">可用库存</th>
                <th>上架状态</th>
                <th>供应商</th>
                <th>创建时间</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><a href="/goods_detail.php?sku=<?= e(urlencode($r['sku_code'])) ?>"><?= e($r['sku_code']) ?></a></td>
                <td><a href="/goods_detail.php?sku=<?= e(urlencode($r['sku_code'])) ?>"><?= e($r['title']) ?></a></td>
                <td><?= e($r['category']) ?></td>
                <td class="num">¥<?= e(money($r['price'])) ?></td>
                <td class="num"><?= e(number_format((int) $r['stock'])) ?></td>
                <td><span class="tag <?= e(status_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e($r['supplier']) ?></td>
                <td class="mono"><?= e($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'category' => $category, 'status' => $status, 'stock' => $stockFilter]); ?>
</div>
<?php layout_footer();
