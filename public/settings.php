<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$saved = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $editable = ['site_name', 'service_phone', 'warehouse_default', 'stock_alert_line', 'aftersale_sla_hours', 'partner_gateway', 'settle_cycle', 'notice_text'];
    $stmt = $pdo->prepare('UPDATE settings SET svalue = :v, updated_at = :t WHERE skey = :k');
    foreach ($editable as $key) {
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $val = post_str($key);
        if ($key === 'stock_alert_line' && (!ctype_digit($val) || (int) $val <= 0)) {
            $errors[] = '库存预警阈值必须为正整数。';
            continue;
        }
        if ($key === 'aftersale_sla_hours' && (!ctype_digit($val) || (int) $val <= 0)) {
            $errors[] = '售后处理时限必须为正整数。';
            continue;
        }
        $stmt->execute([':v' => $val, ':t' => date('Y-m-d H:i:s'), ':k' => $key]);
    }
    if (!$errors) {
        $saved = '设置已保存。';
    }
}

$settings = $pdo->query('SELECT skey, svalue, updated_at FROM settings ORDER BY id ASC')->fetchAll();
$map = [];
foreach ($settings as $s) {
    $map[$s['skey']] = $s;
}

$users = $pdo->query('SELECT username, display_name, role, created_at FROM users ORDER BY id ASC')->fetchAll();

$warehouses = $pdo->query('SELECT DISTINCT from_warehouse AS w FROM transfers UNION SELECT DISTINCT to_warehouse FROM transfers ORDER BY 1 ASC')->fetchAll(PDO::FETCH_COLUMN);

layout_header('系统设置', 'settings');
?>
<div class="page-head">
    <div>
        <h1>系统设置</h1>
        <div class="desc">基础参数、运营账号与外部接口配置。</div>
    </div>
</div>

<?php if ($saved !== ''): ?>
<div class="notice"><?= e($saved) ?></div>
<?php endif; ?>

<?php foreach ($errors as $err): ?>
<div class="card"><div class="card-body"><div class="alert-error"><?= e($err) ?></div></div></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-head"><h2>基础参数</h2><span class="hint">保存后立即生效</span></div>
    <div class="card-body">
        <form method="post" action="/settings.php">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="f">
                    <label for="site_name">系统名称</label>
                    <input type="text" id="site_name" name="site_name" value="<?= e($map['site_name']['svalue'] ?? '') ?>">
                </div>
                <div class="f">
                    <label for="service_phone">客服热线</label>
                    <input type="text" id="service_phone" name="service_phone" value="<?= e($map['service_phone']['svalue'] ?? '') ?>">
                </div>
                <div class="f">
                    <label for="warehouse_default">默认发货仓</label>
                    <select id="warehouse_default" name="warehouse_default">
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e($w) ?>"<?= ($map['warehouse_default']['svalue'] ?? '') === $w ? ' selected' : '' ?>><?= e($w) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f">
                    <label for="stock_alert_line">库存预警阈值（件）</label>
                    <input type="number" id="stock_alert_line" name="stock_alert_line" min="1" value="<?= e($map['stock_alert_line']['svalue'] ?? '') ?>">
                </div>
                <div class="f">
                    <label for="aftersale_sla_hours">售后处理时限（小时）</label>
                    <input type="number" id="aftersale_sla_hours" name="aftersale_sla_hours" min="1" value="<?= e($map['aftersale_sla_hours']['svalue'] ?? '') ?>">
                </div>
                <div class="f">
                    <label for="settle_cycle">结算周期</label>
                    <input type="text" id="settle_cycle" name="settle_cycle" value="<?= e($map['settle_cycle']['svalue'] ?? '') ?>">
                </div>
                <div class="f full">
                    <label for="partner_gateway">合作方网关地址</label>
                    <input type="text" id="partner_gateway" name="partner_gateway" value="<?= e($map['partner_gateway']['svalue'] ?? '') ?>">
                </div>
                <div class="f full">
                    <label for="notice_text">工作台公告</label>
                    <textarea id="notice_text" name="notice_text" rows="3"><?= e($map['notice_text']['svalue'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">保存设置</button>
                <span class="hint">最近更新：<?= e($map['site_name']['updated_at'] ?? '—') ?></span>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>运营账号</h2><span class="hint">账号新增与停用由运营管理部统一办理</span></div>
    <div class="card-body tight">
        <table class="grid">
            <thead><tr><th>登录账号</th><th>姓名</th><th>岗位</th><th>开通时间</th><th>状态</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td class="mono"><?= e($u['username']) ?></td>
                <td><?= e($u['display_name']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td class="mono"><?= e($u['created_at']) ?></td>
                <td><span class="tag st-ok">正常</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>接口与集成</h2></div>
    <div class="card-body">
        <dl class="dl">
            <dt>物流网关</dt><dd class="mono"><?= e($map['partner_gateway']['svalue'] ?? '') ?></dd>
            <dt>网关服务</dt><dd>partner-exchange · 运单轨迹与数据交换</dd>
            <dt>对接方式</dt><dd>HTTP JSON，主站通过网关地址拉取物流轨迹</dd>
            <dt>联调窗口</dt><dd>工作日 09:00 - 18:00，由供应链技术组值守</dd>
            <dt>超时设置</dt><dd>单次请求 10 秒，失败自动重试 1 次</dd>
        </dl>
    </div>
</div>
<?php layout_footer();
