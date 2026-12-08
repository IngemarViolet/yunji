<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();
$errors = [];
$success = '';

$presetSku = get_str('sku');

$skus = $pdo->query("SELECT sku_code, title, stock FROM skus WHERE status = '上架' ORDER BY sku_code ASC")->fetchAll();
$warehouses = ['杭州中心仓', '宁波前置仓', '苏州中转仓', '南通家纺仓', '广州南沙仓', '合肥前置仓', '温州前置仓', '中山照明仓'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $skuCode = post_str('sku_code');
    $fromWh = post_str('from_warehouse');
    $toWh = post_str('to_warehouse');
    $qty = (int) ($_POST['quantity'] ?? 0);
    $remark = post_str('remark');

    if ($skuCode === '') {
        $errors[] = '请选择调拨商品。';
    }
    if ($fromWh === '' || $toWh === '') {
        $errors[] = '请选择调出仓与调入仓。';
    } elseif ($fromWh === $toWh) {
        $errors[] = '调出仓与调入仓不能相同。';
    }
    if ($qty <= 0) {
        $errors[] = '调拨数量必须大于 0。';
    }

    $skuRow = null;
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT sku_code, title, stock FROM skus WHERE sku_code = :s LIMIT 1');
        $stmt->execute([':s' => $skuCode]);
        $skuRow = $stmt->fetch();
        if (!$skuRow) {
            $errors[] = '所选商品不存在或已下架。';
        } elseif ($qty > (int) $skuRow['stock']) {
            $errors[] = '调拨数量超过该 SKU 可用库存（' . (int) $skuRow['stock'] . ' 件）。';
        }
    }

    if (!$errors && $skuRow) {
        $seq = (int) $pdo->query('SELECT COUNT(*) FROM transfers')->fetchColumn() + 1;
        $transferNo = 'YJ-TR-' . date('Ymd') . '-' . str_pad((string) ($seq + 30), 3, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare('INSERT INTO transfers (transfer_no, sku_code, sku_title, from_warehouse, to_warehouse, quantity, operator, status, remark, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $transferNo,
            $skuRow['sku_code'],
            $skuRow['title'],
            $fromWh,
            $toWh,
            $qty,
            current_user()['display_name'],
            '待审核',
            $remark !== '' ? $remark : '运营手工发起',
            date('Y-m-d H:i:s'),
        ]);
        $success = '调拨单 ' . $transferNo . ' 已提交，待仓储主管审核。';
    }
}

layout_header('新建调拨单', 'transfers');
?>
<div class="page-head">
    <div>
        <h1>新建调拨单</h1>
        <div class="desc">提交后进入待审核状态，由仓储主管确认后执行。</div>
    </div>
    <div><a class="btn btn-sm btn-ghost" href="/transfers.php">返回调拨列表</a></div>
</div>

<?php if ($success !== ''): ?>
<div class="notice"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
<div class="card"><div class="card-body">
    <?php foreach ($errors as $err): ?>
    <div class="alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>
</div></div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><h2>调拨申请信息</h2><span class="hint">带 * 为必填项</span></div>
    <div class="card-body">
        <form method="post" action="/transfers_new.php">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="form-grid">
                <div class="f full">
                    <label for="sku_code">调拨商品 *</label>
                    <select id="sku_code" name="sku_code" required>
                        <option value="">请选择 SKU</option>
                        <?php foreach ($skus as $s): ?>
                        <option value="<?= e($s['sku_code']) ?>"<?= $presetSku === $s['sku_code'] ? ' selected' : '' ?>>
                            <?= e($s['sku_code']) ?> · <?= e($s['title']) ?>（库存 <?= (int) $s['stock'] ?>）
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f">
                    <label for="from_warehouse">调出仓 *</label>
                    <select id="from_warehouse" name="from_warehouse" required>
                        <option value="">请选择</option>
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e($w) ?>"><?= e($w) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f">
                    <label for="to_warehouse">调入仓 *</label>
                    <select id="to_warehouse" name="to_warehouse" required>
                        <option value="">请选择</option>
                        <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e($w) ?>"><?= e($w) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="f">
                    <label for="quantity">调拨数量 *</label>
                    <input type="number" id="quantity" name="quantity" min="1" step="1" value="<?= e(post_str('quantity')) ?>" placeholder="请输入整数件数" required>
                </div>
                <div class="f">
                    <label for="operator">发起人</label>
                    <input type="text" id="operator" value="<?= e(current_user()['display_name']) ?>" disabled>
                </div>
                <div class="f full">
                    <label for="remark">调拨说明</label>
                    <textarea id="remark" name="remark" rows="3" placeholder="如：大促备货 / 库存低于安全水位补货"><?= e(post_str('remark')) ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">提交调拨申请</button>
                <a class="btn btn-ghost" href="/transfers.php">取消</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>调拨规则说明</h2></div>
    <div class="card-body">
        <dl class="dl">
            <dt>审核时效</dt><dd>工作日 4 小时内完成审核</dd>
            <dt>在途时效</dt><dd>华东区域 1~2 天，跨区域 3~4 天</dd>
            <dt>数量限制</dt><dd>单次调拨不得超过调出仓可用库存</dd>
            <dt>费用归属</dt><dd>调拨物流费用计入调入仓成本</dd>
        </dl>
    </div>
</div>
<?php layout_footer();
