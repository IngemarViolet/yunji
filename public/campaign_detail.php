<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$no = get_str('no');

$stmt = $pdo->prepare('SELECT * FROM campaigns WHERE campaign_no = :n LIMIT 1');
$stmt->execute([':n' => $no]);
$campaign = $stmt->fetch();

layout_header('活动详情', 'campaigns');
?>
<div class="page-head">
    <div>
        <h1>活动详情</h1>
        <div class="desc">活动规则、商品范围与效果概览。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/campaigns.php">返回活动列表</a></div>
</div>

<?php if (!$campaign): ?>
<div class="card"><div class="empty">未找到该活动，请确认活动编号。</div></div>
<?php else: ?>
<div class="split">
    <div class="card">
        <div class="card-head"><h2>活动信息</h2><span class="tag <?= e(status_class($campaign['status'])) ?>"><?= e($campaign['status']) ?></span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>活动编号</dt><dd class="mono"><?= e($campaign['campaign_no']) ?></dd>
                <dt>活动名称</dt><dd><?= e($campaign['name']) ?></dd>
                <dt>活动类型</dt><dd><?= e($campaign['type']) ?></dd>
                <dt>起止时间</dt><dd class="mono"><?= e($campaign['start_date']) ?> ~ <?= e($campaign['end_date']) ?></dd>
                <dt>折扣 / 权益</dt><dd><?= e($campaign['discount']) ?></dd>
                <dt>参与商品数</dt><dd><?= e((int) $campaign['sku_count']) ?> 个 SKU</dd>
                <dt>负责人</dt><dd><?= e($campaign['owner']) ?></dd>
                <dt>创建时间</dt><dd class="mono"><?= e($campaign['created_at']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>活动概览</h2></div>
        <div class="card-body">
            <?php
            $days = (strtotime($campaign['end_date']) - strtotime($campaign['start_date'])) / 86400;
            $days = max(1, (int) round($days) + 1);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM skus WHERE status = :s');
            $stmt->execute([':s' => '上架']);
            $onSale = (int) $stmt->fetchColumn();
            $ratio = $onSale > 0 ? min(100, (int) round((int) $campaign['sku_count'] / $onSale * 100)) : 0;
            ?>
            <dl class="dl">
                <dt>活动周期</dt><dd><?= e($days) ?> 天</dd>
                <dt>商品覆盖度</dt>
                <dd>
                    <div class="bar" style="max-width:220px"><span style="width:<?= $ratio ?>%"></span></div>
                    <span class="hint"><?= e((int) $campaign['sku_count']) ?> / <?= e($onSale) ?> 个在售 SKU（<?= $ratio ?>%）</span>
                </dd>
                <dt>投放渠道</dt><dd>微信小程序、App、H5 商城</dd>
                <dt>预算归属</dt><dd>市场部 · 2026 年第三季度</dd>
                <dt>结算方式</dt><dd>活动结束后 3 个工作日内统一结算</dd>
                <dt>效果参考</dt><dd>同类活动转化率区间 3.2% ~ 5.8%</dd>
            </dl>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>规则说明</h2></div>
    <div class="card-body">
        <dl class="dl">
            <dt>参与门槛</dt><dd>活动期间下单并支付成功的有效订单，退款订单不计入</dd>
            <dt>叠加规则</dt><dd>与会员等级折扣不叠加，以优惠力度较大者为准</dd>
            <dt>库存约束</dt><dd>活动商品需保证库存不低于 200 件，低于水位时自动暂停活动位</dd>
            <dt>违规处理</dt><dd>发现刷单、恶意套利行为时取消订单并冻结会员权益</dd>
        </dl>
    </div>
</div>
<?php endif; ?>
<?php layout_footer();
