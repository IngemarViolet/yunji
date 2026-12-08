<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$no = get_str('no');

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_no = :n LIMIT 1');
$stmt->execute([':n' => $no]);
$order = $stmt->fetch();

layout_header('订单详情', 'orders');
?>
<div class="page-head">
    <div>
        <h1>订单详情</h1>
        <div class="desc">订单全链路信息与售后关联。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/orders.php">返回订单列表</a></div>
</div>

<?php if (!$order): ?>
<div class="card"><div class="empty">未找到该订单，请确认订单号。</div></div>
<?php else: ?>
<div class="split">
    <div class="card">
        <div class="card-head"><h2>订单信息</h2><span class="tag <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>订单号</dt><dd class="mono"><?= e($order['order_no']) ?></dd>
                <dt>会员</dt><dd><?= e($order['member_name']) ?> <span class="mono hint">(<?= e($order['member_id']) ?>)</span></dd>
                <dt>商品件数</dt><dd><?= e($order['item_count']) ?> 件</dd>
                <dt>订单金额</dt><dd><strong>¥<?= e(money($order['total_amount'])) ?></strong></dd>
                <dt>支付方式</dt><dd><?= e($order['pay_method']) ?></dd>
                <dt>下单渠道</dt><dd><?= e($order['channel']) ?></dd>
                <dt>下单时间</dt><dd class="mono"><?= e($order['created_at']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>履约与售后</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>发货仓</dt><dd>杭州中心仓</dd>
                <dt>承运方式</dt><dd>云集物流 · 标准快递</dd>
                <dt>承诺时效</dt><dd>支付后 48 小时内出库</dd>
                <dt>会员等级</dt>
                <dd>
                    <?php
                    $stmt = $pdo->prepare('SELECT level, city FROM members WHERE member_id = :m LIMIT 1');
                    $stmt->execute([':m' => $order['member_id']]);
                    $m = $stmt->fetch();
                    echo $m ? e($m['level'] . ' · ' . $m['city']) : '—';
                    ?>
                </dd>
                <dt>关联工单</dt>
                <dd>
                    <?php
                    $stmt = $pdo->prepare('SELECT ticket_no, type, status FROM aftersales WHERE order_no = :n ORDER BY id DESC LIMIT 5');
                    $stmt->execute([':n' => $order['order_no']]);
                    $tickets = $stmt->fetchAll();
                    ?>
                    <?php if (!$tickets): ?>
                    无售后工单
                    <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                    <div><a href="/aftersale_detail.php?no=<?= e(urlencode($t['ticket_no'])) ?>"><?= e($t['ticket_no']) ?></a> · <?= e($t['type']) ?> <span class="tag <?= e(status_class($t['status'])) ?>"><?= e($t['status']) ?></span></div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </dd>
                <dt>操作</dt>
                <dd>
                    <a href="/aftersales.php?kw=<?= e(urlencode($order['order_no'])) ?>">查看该订单售后记录</a>
                </dd>
            </dl>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>订单流转记录</h2><span class="hint">系统按状态变更自动记录</span></div>
    <div class="card-body tight">
        <table class="grid">
            <thead><tr><th>节点</th><th>说明</th><th>操作人</th><th>时间</th></tr></thead>
            <tbody>
            <tr><td>订单创建</td><td>会员通过<?= e($order['channel']) ?>提交订单</td><td>系统</td><td class="mono"><?= e($order['created_at']) ?></td></tr>
            <tr><td>支付成功</td><td><?= e($order['pay_method']) ?> 支付 ¥<?= e(money($order['total_amount'])) ?></td><td>系统</td><td class="mono"><?= e($order['created_at']) ?></td></tr>
            <?php if (in_array($order['status'], ['已发货', '已完成', '退款中', '已退款'], true)): ?>
            <tr><td>仓库出库</td><td>杭州中心仓完成拣货打包</td><td>仓储组</td><td class="mono"><?= e($order['created_at']) ?></td></tr>
            <?php endif; ?>
            <?php if (in_array($order['status'], ['已完成', '退款中', '已退款'], true)): ?>
            <tr><td>物流签收</td><td>云集物流反馈已签收</td><td>系统</td><td class="mono"><?= e($order['created_at']) ?></td></tr>
            <?php endif; ?>
            <?php if (in_array($order['status'], ['退款中', '已退款'], true)): ?>
            <tr><td>售后退款</td><td>工单审核通过，进入退款流程</td><td>陈晓雨</td><td class="mono"><?= e($order['created_at']) ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php layout_footer();
