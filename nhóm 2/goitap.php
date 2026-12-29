<?php
require 'data.php';

$h = [
    'ma_goi'  => '',
    'ten_goi' => '',
    'so_ngay' => '',
    'gia'     => '',
    'mo_ta'   => '',
];
$loi = [];
$mo = false;
$sua = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    yeu_cau_admin();
    $act = $_POST['act'] ?? '';
    $sua = $_POST['sua'] ?? '';

    if ($act === 'ngung') {
        q('UPDATE goitap SET trang_thai = ? WHERE ma_goi = ?', ['Ngừng kinh doanh', $_POST['ma'] ?? '']);
        header('Location: goitap.php?ok=ngung');
        exit;
    }

    foreach ($h as $k => $v) {
        $h[$k] = trim($_POST[$k] ?? '');
    }
    if ($sua !== '') {
        $h['ma_goi'] = $sua;
    }

    if (!ctype_digit($h['ma_goi']) || (int)$h['ma_goi'] < 1) {
        $loi['ma_goi'] = 'Mã gói là số nguyên dương.';
    } elseif ($sua === '' && q('SELECT 1 FROM goitap WHERE ma_goi = ?', [$h['ma_goi']])) {
        $loi['ma_goi'] = 'Mã gói đã tồn tại.';
    }

    if ($h['ten_goi'] === '' || mb_strlen($h['ten_goi']) > 50) {
        $loi['ten_goi'] = 'Nhập tên gói (tối đa 50 ký tự).';
    }

    if (!ctype_digit($h['so_ngay']) || (int)$h['so_ngay'] < 1) {
        $loi['so_ngay'] = 'Thời hạn là số ngày nguyên dương.';
    }

    if (!ctype_digit($h['gia'])) {
        $loi['gia'] = 'Đơn giá là số không âm.';
    }

    if (mb_strlen($h['mo_ta']) > 255) {
        $loi['mo_ta'] = 'Mô tả tối đa 255 ký tự.';
    }

    if (!$loi) {
        if ($sua === '') {
            q(
                'INSERT INTO goitap (ma_goi, ten_goi, so_ngay, gia, mo_ta) VALUES (?, ?, ?, ?, ?)',
                [$h['ma_goi'], $h['ten_goi'], $h['so_ngay'], $h['gia'], $h['mo_ta']]
            );
        } else {
            q(
                'UPDATE goitap SET ten_goi = ?, so_ngay = ?, gia = ?, mo_ta = ? WHERE ma_goi = ?',
                [$h['ten_goi'], $h['so_ngay'], $h['gia'], $h['mo_ta'], $sua]
            );
        }
        header('Location: goitap.php?ok=luu');
        exit;
    }

    $mo = true;
} elseif (la_admin() && isset($_GET['them'])) {
    $mo = true;
} elseif (la_admin() && isset($_GET['sua'])) {
    $r = q('SELECT * FROM goitap WHERE ma_goi = ?', [$_GET['sua']]);
    if ($r) {
        $sua = (string)$r[0]['ma_goi'];
        foreach ($h as $k => $v) {
            $h[$k] = (string)$r[0][$k];
        }
        $mo = true;
    }
}

$s = mb_substr(trim($_GET['s'] ?? ''), 0, 50);
$like = "%$s%";
$tt = $_GET['tt'] ?? 'dang';
$loc = [
    'all'   => 'Tất cả',
    'dang'  => 'Đang kinh doanh',
    'ngung' => 'Ngừng kinh doanh',
];
if (!isset($loc[$tt])) {
    $tt = 'dang';
}

$sql = 'SELECT * FROM goitap WHERE (ma_goi LIKE ? OR ten_goi LIKE ?)';
$params = [$like, $like];
if ($tt !== 'all') {
    $sql .= ' AND trang_thai = ?';
    $params[] = ($tt === 'dang') ? 'Đang kinh doanh' : 'Ngừng kinh doanh';
}
$sql .= ' ORDER BY ma_goi';
$ds = q($sql, $params);

$thong_bao = [
    'luu'   => 'Đã lưu gói tập.',
    'ngung' => 'Đã chuyển gói sang Ngừng kinh doanh.',
];
$ok = $thong_bao[$_GET['ok'] ?? ''] ?? '';

$title = 'Quản lý danh mục gói tập';
$back = [
    isset($_SESSION['hv_cuoi']) ? 'chitiet.php?ma=' . urlencode($_SESSION['hv_cuoi']) : 'hoivien.php',
    '← Quay lại trang trước',
];
require 'header.php';

$field = function ($k, $label, $extra = '') use ($h, $loi) {
    $err = isset($loi[$k]) ? '<small class="ferr">' . e($loi[$k]) . '</small>' : '';
    return '<label>' . $label . '<input name="' . $k . '" value="' . e($h[$k]) . '" ' . $extra . '>' . $err . '</label>';
};
?>

<?php if ($ok): ?>
    <div class="msg"><?= e($ok) ?></div>
<?php endif ?>

<?php if (!la_admin()): ?>
    <div class="msg">Bạn chỉ có quyền xem danh mục gói tập.</div>
<?php endif ?>

<div class="msg err" id="tb" hidden></div>

<form class="bar">
    <input name="s" value="<?= e($s) ?>" maxlength="50" placeholder="Mã gói hoặc tên gói">
    <select name="tt">
        <?php foreach ($loc as $k => $v): ?>
            <option value="<?= $k ?>"<?= $tt === $k ? ' selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
    </select>
    <button class="btn">Tìm kiếm</button>
    <?php if (la_admin()): ?>
        <a class="btn" href="goitap.php?them=1">+ Thêm gói mới</a>
    <?php endif ?>
</form>

<?php if (la_admin()): ?>
    <div class="bar">
        <button type="button" class="btn line" onclick="lam('sua')">Sửa gói tập</button>
        <button type="button" class="btn line" onclick="lam('ngung')">Ngừng kinh doanh</button>
    </div>
<?php endif ?>

<div class="scroll">
    <table>
        <tr>
            <th>Mã gói</th>
            <th>Tên gói tập</th>
            <th>Thời hạn</th>
            <th>Đơn giá (VNĐ)</th>
            <th>Mô tả quyền lợi</th>
            <th>Trạng thái</th>
        </tr>
        <?php foreach ($ds as $g): ?>
            <tr class="pick" data-ma="<?= $g['ma_goi'] ?>" onclick="chon(this)">
                <td><?= $g['ma_goi'] ?></td>
                <td><?= e($g['ten_goi']) ?></td>
                <td><?= $g['so_ngay'] ?> ngày</td>
                <td><?= number_format($g['gia'], 0, ',', '.') ?></td>
                <td><?= e($g['mo_ta']) ?></td>
                <td>
                    <?php if ($g['trang_thai'] === 'Đang kinh doanh'): ?>
                        <span class="tag ok">Đang kinh doanh</span>
                    <?php else: ?>
                        <span class="tag off">Ngừng kinh doanh</span>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$ds): ?>
            <tr><td colspan="6">Không có gói tập.</td></tr>
        <?php endif ?>
    </table>
</div>

<form method="post" id="fngung">
    <?= csrf() ?>
    <input type="hidden" name="act" value="ngung">
    <input type="hidden" name="ma">
</form>

<?php if ($mo): ?>
    <div class="modal">
        <form method="post" class="box">
            <?= csrf() ?>
            <h2><?= $sua !== '' ? 'Sửa gói tập' : 'Thêm gói mới' ?></h2>
            <input type="hidden" name="sua" value="<?= e($sua) ?>">

            <?= $field('ma_goi', 'Mã gói', $sua !== '' ? 'readonly' : 'inputmode="numeric"') ?>
            <?= $field('ten_goi', 'Tên gói', 'maxlength="50"') ?>
            <?= $field('so_ngay', 'Thời hạn (ngày)', 'inputmode="numeric"') ?>
            <?= $field('gia', 'Đơn giá (VNĐ)', 'inputmode="numeric"') ?>
            <?= $field('mo_ta', 'Mô tả quyền lợi', 'maxlength="255"') ?>

            <div class="acts">
                <button class="btn">Lưu gói tập</button>
                <a class="btn line" href="goitap.php">Hủy</a>
            </div>
        </form>
    </div>
<?php endif ?>

<script>
var ma = '';

function chon(tr) {
    document.querySelectorAll('tr.sel').forEach(function (x) {
        x.classList.remove('sel');
    });
    tr.classList.add('sel');
    ma = tr.dataset.ma;
    document.getElementById('tb').hidden = true;
}

function lam(action) {
    if (!ma) {
        var t = document.getElementById('tb');
        t.textContent = 'Vui lòng chọn gói tập trên bảng';
        t.hidden = false;
        return;
    }
    if (action === 'sua') {
        location = 'goitap.php?sua=' + ma;
    }
    if (action === 'ngung' && confirm('Ngừng kinh doanh gói ' + ma + '? Lịch sử hội viên đã đăng ký vẫn được giữ.')) {
        var f = document.getElementById('fngung');
        f.ma.value = ma;
        f.submit();
    }
}
</script>

<?php require 'footer.php';
