<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$no = get_str('no');

$stmt = $pdo->prepare('SELECT * FROM aftersales WHERE ticket_no = :n LIMIT 1');
$stmt->execute([':n' => $no]);
$ticket = $stmt->fetch();

layout_header('售后工单详情', 'aftersales');
?>
<div class="page-head">
    <div>
        <h1>售后工单详情</h1>
        <div class="desc">凭据、审核意见与处理进度。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/aftersales.php">返回工单列表</a></div>
</div>

<?php if (!$ticket): ?>
<div class="card"><div class="empty">未找到该工单，请确认工单号。</div></div>
<?php else: ?>
<div class="split">
    <div class="card">
        <div class="card-head"><h2>工单信息</h2><span class="tag <?= e(status_class($ticket['status'])) ?>"><?= e($ticket['status']) ?></span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>工单号</dt><dd class="mono"><?= e($ticket['ticket_no']) ?></dd>
                <dt>关联订单</dt><dd class="mono"><a href="/order_detail.php?no=<?= e(urlencode($ticket['order_no'])) ?>"><?= e($ticket['order_no']) ?></a></dd>
                <dt>会员</dt><dd><?= e($ticket['member_name']) ?></dd>
                <dt>工单类型</dt><dd><?= e($ticket['type']) ?></dd>
                <dt>申请原因</dt><dd><?= e($ticket['reason']) ?></dd>
                <dt>涉及金额</dt><dd><?= (float) $ticket['amount'] > 0 ? '¥' . e(money($ticket['amount'])) : '不涉及退款' ?></dd>
                <dt>处理人</dt><dd><?= e($ticket['handler']) ?></dd>
                <dt>提交时间</dt><dd class="mono"><?= e($ticket['created_at']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>凭据材料</h2><span class="hint">会员上传</span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>凭据说明</dt><dd><?= e($ticket['evidence']) ?></dd>
                <dt>凭据数量</dt><dd>2 份</dd>
                <dt>上传通道</dt><dd>会员端售后申请页</dd>
                <dt>保管期限</dt><dd>自工单关闭起 180 天</dd>
                <dt>审核要点</dt>
                <dd>
                    <?php if ($ticket['type'] === '退货退款' || $ticket['type'] === '仅退款'): ?>
                    核对商品实物与订单信息一致性，确认破损或描述不符事实。
                    <?php elseif ($ticket['type'] === '换货'): ?>
                    核对瑕疵位置，确认同款库存可支持换货。
                    <?php elseif ($ticket['type'] === '补偿'): ?>
                    核对物流面单与包装破损情况，按补偿标准执行。
                    <?php else: ?>
                    按售后规范执行。
                    <?php endif; ?>
                </dd>
            </dl>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>处理记录</h2><span class="hint">客服中心</span></div>
    <div class="card-body tight">
        <table class="grid">
            <thead><tr><th>时间</th><th>处理人</th><th>动作</th><th>说明</th></tr></thead>
            <tbody>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td><?= e($ticket['member_name']) ?></td><td>提交申请</td><td><?= e($ticket['reason']) ?></td></tr>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td>系统</td><td>工单分派</td><td>按类目自动分派至 <?= e($ticket['handler']) ?></td></tr>
            <?php if ($ticket['status'] === '处理中'): ?>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td><?= e($ticket['handler']) ?></td><td>受理中</td><td>已联系会员补充材料，等待仓库确认</td></tr>
            <?php elseif ($ticket['status'] === '已完成'): ?>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td><?= e($ticket['handler']) ?></td><td>审核通过</td><td>按<?= e($ticket['type']) ?>流程处理完成</td></tr>
            <?php elseif ($ticket['status'] === '已驳回'): ?>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td><?= e($ticket['handler']) ?></td><td>审核驳回</td><td>凭据不足以支持<?= e($ticket['type']) ?>申请</td></tr>
            <?php else: ?>
            <tr><td class="mono"><?= e($ticket['created_at']) ?></td><td><?= e($ticket['handler']) ?></td><td>等待审核</td><td>材料已收齐，等待主管复核</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php layout_footer();
