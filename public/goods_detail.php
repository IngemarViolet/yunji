<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$sku = get_str('sku');

$stmt = $pdo->prepare('SELECT * FROM skus WHERE sku_code = :s LIMIT 1');
$stmt->execute([':s' => $sku]);
$item = $stmt->fetch();

layout_header('商品详情', 'goods');
?>
<div class="page-head">
    <div>
        <h1>商品详情</h1>
        <div class="desc">SKU 基础档案与库存水位。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/goods.php">返回商品列表</a></div>
</div>

<?php if (!$item): ?>
<div class="card"><div class="empty">未找到该 SKU，请确认编码是否正确。</div></div>
<?php else: ?>
<div class="split">
    <div class="card">
        <div class="card-head"><h2>基础档案</h2><span class="tag <?= e(status_class($item['status'])) ?>"><?= e($item['status']) ?></span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>SKU 编码</dt><dd class="mono"><?= e($item['sku_code']) ?></dd>
                <dt>商品标题</dt><dd><?= e($item['title']) ?></dd>
                <dt>所属类目</dt><dd><?= e($item['category']) ?></dd>
                <dt>销售价</dt><dd>¥<?= e(money($item['price'])) ?></dd>
                <dt>可用库存</dt><dd><?= e(number_format((int) $item['stock'])) ?> 件</dd>
                <dt>供应商</dt><dd><?= e($item['supplier']) ?></dd>
                <dt>建档时间</dt><dd class="mono"><?= e($item['created_at']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>库存与运营建议</h2></div>
        <div class="card-body">
            <?php
            $stock = (int) $item['stock'];
            $level = $stock === 0 ? 'low' : ($stock < 100 ? 'mid' : '');
            $pct = min(100, (int) round($stock / 1200 * 100));
            ?>
            <div class="dl">
                <dt>库存水位</dt>
                <dd>
                    <div class="bar <?= e($level) ?>" style="max-width:220px"><span style="width:<?= $pct ?>%"></span></div>
                    <span class="hint"><?= e(number_format($stock)) ?> 件 / 参考上限 1,200 件</span>
                </dd>
                <dt>补货建议</dt>
                <dd>
                    <?php if ($stock === 0): ?>
                    <span class="tag st-bad">已售罄</span> 建议立即发起紧急调拨，并同步下架活动位。
                    <?php elseif ($stock < 100): ?>
                    <span class="tag st-warn">低于安全水位</span> 建议 48 小时内补货至 500 件以上。
                    <?php else: ?>
                    <span class="tag st-ok">库存充足</span> 可正常参与营销活动。
                    <?php endif; ?>
                </dd>
                <dt>关联订单</dt>
                <dd>该商品近期成交活跃，建议关注退款率与差评率。</dd>
                <dt>操作入口</dt>
                <dd><a href="/transfers_new.php?sku=<?= e(urlencode($item['sku_code'])) ?>">发起库存调拨</a></dd>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>关联调拨记录</h2><a class="hint" href="/transfers.php?kw=<?= e(urlencode($item['sku_code'])) ?>">查看全部 ›</a></div>
    <div class="card-body tight">
        <?php
        $stmt = $pdo->prepare('SELECT transfer_no, from_warehouse, to_warehouse, quantity, status, created_at FROM transfers WHERE sku_code = :s ORDER BY created_at DESC LIMIT 6');
        $stmt->execute([':s' => $item['sku_code']]);
        $trs = $stmt->fetchAll();
        ?>
        <?php if (!$trs): ?>
        <div class="empty">该 SKU 暂无调拨记录。</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>调拨单号</th><th>调出仓</th><th>调入仓</th><th class="num">数量</th><th>状态</th><th>创建时间</th></tr></thead>
            <tbody>
            <?php foreach ($trs as $t): ?>
            <tr>
                <td class="mono"><?= e($t['transfer_no']) ?></td>
                <td><?= e($t['from_warehouse']) ?></td>
                <td><?= e($t['to_warehouse']) ?></td>
                <td class="num"><?= e(number_format((int) $t['quantity'])) ?></td>
                <td><span class="tag <?= e(status_class($t['status'])) ?>"><?= e($t['status']) ?></span></td>
                <td class="mono"><?= e($t['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php layout_footer();
