<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_ROOT . '/app/layout.php';

require_login();

$pdo = db();

$kw = get_str('kw');
$level = get_str('level');
$city = get_str('city');
$minSpent = get_str('min');
$page = max(1, int_param('page', 1));
$perPage = 12;

$where = [];
$params = [];

if ($kw !== '') {
    $where[] = '(member_id LIKE :kw OR nickname LIKE :kw OR phone LIKE :kw)';
    $params[':kw'] = '%' . $kw . '%';
}
if ($level !== '') {
    $where[] = 'level = :lv';
    $params[':lv'] = $level;
}
if ($city !== '') {
    $where[] = 'city = :city';
    $params[':city'] = $city;
}
if ($minSpent !== '' && is_numeric($minSpent)) {
    $where[] = 'total_spent >= :min';
    $params[':min'] = (float) $minSpent;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM members' . $whereSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT member_id, nickname, phone, level, city, registered_at, total_spent FROM members' . $whereSql . ' ORDER BY total_spent DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$levels = $pdo->query('SELECT DISTINCT level FROM members ORDER BY level ASC')->fetchAll(PDO::FETCH_COLUMN);
$cities = $pdo->query('SELECT DISTINCT city FROM members ORDER BY city ASC')->fetchAll(PDO::FETCH_COLUMN);

$statCount = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
$statSpent = (float) $pdo->query('SELECT COALESCE(SUM(total_spent), 0) FROM members')->fetchColumn();
$statBlack = (int) $pdo->query("SELECT COUNT(*) FROM members WHERE level = '黑金会员'")->fetchColumn();

layout_header('会员管理', 'members');
?>
<div class="page-head">
    <div>
        <h1>会员管理</h1>
        <div class="desc">会员档案、等级分布与消费贡献。</div>
    </div>
    <div class="tag-list">
        <span class="tag st-muted">会员总数 <?= e($statCount) ?></span>
        <span class="tag st-warn">黑金会员 <?= e($statBlack) ?></span>
        <span class="tag st-ok">累计消费 ¥<?= e(money($statSpent)) ?></span>
    </div>
</div>

<form class="filter" method="get" action="/members.php">
    <div class="f">
        <label for="kw">关键词</label>
        <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="会员 ID / 昵称 / 手机号">
    </div>
    <div class="f">
        <label for="level">会员等级</label>
        <select id="level" name="level">
            <option value="">全部等级</option>
            <?php foreach ($levels as $l): ?>
            <option value="<?= e($l) ?>"<?= $level === $l ? ' selected' : '' ?>><?= e($l) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="city">所在城市</label>
        <select id="city" name="city">
            <option value="">全部城市</option>
            <?php foreach ($cities as $c): ?>
            <option value="<?= e($c) ?>"<?= $city === $c ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="min">累计消费不低于</label>
        <input type="number" id="min" name="min" value="<?= e($minSpent) ?>" placeholder="如 1000" min="0" step="100">
    </div>
    <div class="actions">
        <button type="submit" class="btn btn-sm">筛选</button>
        <a class="btn btn-sm btn-ghost" href="/members.php">重置</a>
    </div>
</form>

<div class="card">
    <div class="card-head">
        <h2>会员列表</h2>
        <span class="hint">共 <?= e($total) ?> 位 · 按累计消费倒序</span>
    </div>
    <div class="card-body tight">
        <?php if (!$rows): ?>
        <div class="empty">没有符合条件的会员。</div>
        <?php else: ?>
        <table class="grid">
            <thead>
            <tr><th>会员 ID</th><th>昵称</th><th>手机号</th><th>等级</th><th>城市</th><th>注册时间</th><th class="num">累计消费</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="mono"><a href="/member_detail.php?uid=<?= e(urlencode($r['member_id'])) ?>"><?= e($r['member_id']) ?></a></td>
                <td><a href="/member_detail.php?uid=<?= e(urlencode($r['member_id'])) ?>"><?= e($r['nickname']) ?></a></td>
                <td class="mono"><?= e($r['phone']) ?></td>
                <td><span class="tag <?= $r['level'] === '黑金会员' ? 'st-bad' : ($r['level'] === '金卡会员' ? 'st-warn' : ($r['level'] === '银卡会员' ? 'st-info' : 'st-muted')) ?>"><?= e($r['level']) ?></span></td>
                <td><?= e($r['city']) ?></td>
                <td class="mono"><?= e($r['registered_at']) ?></td>
                <td class="num">¥<?= e(money($r['total_spent'] ?? 0)) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php pager($page, $totalPages, ['kw' => $kw, 'level' => $level, 'city' => $city, 'min' => $minSpent]); ?>
</div>
<?php layout_footer();
