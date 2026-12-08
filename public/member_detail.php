<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$uid = get_str('uid');

$stmt = $pdo->prepare('SELECT * FROM members WHERE member_id = :u LIMIT 1');
$stmt->execute([':u' => $uid]);
$member = $stmt->fetch();

layout_header('会员详情', 'members');
?>
<div class="page-head">
    <div>
        <h1>会员详情</h1>
        <div class="desc">会员画像与消费明细。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/members.php">返回会员列表</a></div>
</div>

<?php if (!$member): ?>
<div class="card"><div class="empty">未找到该会员，请确认会员 ID。</div></div>
<?php else: ?>
<div class="split">
    <div class="card">
        <div class="card-head"><h2>会员档案</h2><span class="tag st-warn"><?= e($member['level']) ?></span></div>
        <div class="card-body">
            <dl class="dl">
                <dt>会员 ID</dt><dd class="mono"><?= e($member['member_id']) ?></dd>
                <dt>昵称</dt><dd><?= e($member['nickname']) ?></dd>
                <dt>手机号</dt><dd class="mono"><?= e($member['phone']) ?></dd>
                <dt>会员等级</dt><dd><?= e($member['level']) ?></dd>
                <dt>所在城市</dt><dd><?= e($member['city']) ?></dd>
                <dt>注册时间</dt><dd class="mono"><?= e($member['registered_at']) ?></dd>
                <dt>累计消费</dt><dd><strong>¥<?= e(money($member['total_spent'])) ?></strong></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>消费概况</h2></div>
        <div class="card-body">
            <?php
            $stmt = $pdo->prepare('SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS amt FROM orders WHERE member_id = :m');
            $stmt->execute([':m' => $member['member_id']]);
            $agg = $stmt->fetch();
            $avg = (int) $agg['c'] > 0 ? (float) $agg['amt'] / (int) $agg['c'] : 0;

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM aftersales WHERE member_name = :n');
            $stmt->execute([':n' => $member['nickname']]);
            $ticketCount = (int) $stmt->fetchColumn();
            ?>
            <dl class="dl">
                <dt>累计订单数</dt><dd><?= e((int) $agg['c']) ?> 单</dd>
                <dt>订单金额合计</dt><dd>¥<?= e(money($agg['amt'])) ?></dd>
                <dt>客单价</dt><dd>¥<?= e(money($avg)) ?></dd>
                <dt>售后工单</dt><dd><?= e($ticketCount) ?> 张</dd>
                <dt>等级权益</dt>
                <dd>
                    <?php if ($member['level'] === '黑金会员'): ?>
                    专属客服、优先发货、每月 2 张免邮券
                    <?php elseif ($member['level'] === '金卡会员'): ?>
                    优先发货、每月 1 张免邮券
                    <?php elseif ($member['level'] === '银卡会员'): ?>
                    会员日活动额外 95 折
                    <?php else: ?>
                    标准会员权益
                    <?php endif; ?>
                </dd>
            </dl>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>最近订单</h2><a class="hint" href="/orders.php?kw=<?= e(urlencode($member['member_id'])) ?>">查看全部 ›</a></div>
    <div class="card-body tight">
        <?php
        $stmt = $pdo->prepare('SELECT order_no, total_amount, pay_method, status, channel, created_at FROM orders WHERE member_id = :m ORDER BY created_at DESC LIMIT 8');
        $stmt->execute([':m' => $member['member_id']]);
        $orders = $stmt->fetchAll();
        ?>
        <?php if (!$orders): ?>
        <div class="empty">该会员暂无订单记录。</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>订单号</th><th class="num">金额</th><th>支付方式</th><th>状态</th><th>渠道</th><th>下单时间</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td class="mono"><a href="/order_detail.php?no=<?= e(urlencode($o['order_no'])) ?>"><?= e($o['order_no']) ?></a></td>
                <td class="num">¥<?= e(money($o['total_amount'])) ?></td>
                <td><?= e($o['pay_method']) ?></td>
                <td><span class="tag <?= e(status_class($o['status'])) ?>"><?= e($o['status']) ?></span></td>
                <td><?= e($o['channel']) ?></td>
                <td class="mono"><?= e($o['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php layout_footer();
