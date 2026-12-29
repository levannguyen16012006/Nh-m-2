<?php
require 'data.php';

$ma = $_GET['ma'] ?? $_POST['ma'] ?? '';
$r = q('SELECT * FROM hoivien WHERE ma_hv = ?', [$ma]);
if (!$r) {
    header('Location: hoivien.php');
    exit;
}

$hv = $r[0];
$_SESSION['hv_cuoi'] = $ma;
$ngung = ($hv['trang_thai'] === 'Ngừng hoạt động');

$ls = q(
    'SELECT d.*, g.ten_goi, g.so_ngay
     FROM dangky d
     JOIN goitap g ON g.ma_goi = d.ma_goi
     WHERE d.ma_hv = ?
     ORDER BY d.ngay_ket_thuc DESC, d.id DESC',
    [$ma]
);

$cu = null;
$hien = null;
foreach ($ls as $x) {
    if ($cu === null || $x['ngay_ket_thuc'] > $cu) {
        $cu = $x['ngay_ket_thuc'];
        $hien = $x;
    }
}

$loi = '';
$pv = null;
$goi_ds = q('SELECT * FROM goitap WHERE trang_thai = ? ORDER BY so_ngay', ['Đang kinh doanh']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') !== '') {
    $g = q('SELECT * FROM goitap WHERE ma_goi = ? AND trang_thai = ?', [$_POST['goi'] ?? '', 'Đang kinh doanh']);
    $phi = $_POST['phi'] ?? '0';
    if ($phi === '') {
        $phi = '0';
    }

    if ($ngung) {
        $loi = 'Hội viên đã ngừng hoạt động, không thể đăng ký gói.';
    } elseif (!$g) {
        $loi = 'Hãy chọn gói tập đang mở bán.';
    } elseif (!is_numeric($phi) || $phi < 0) {
        $loi = 'Phí dịch vụ phải là số lớn hơn hoặc bằng 0.';
    } else {
        [$bd, $kt] = noi_tiep($cu, $g[0]['so_ngay']);
        $pv = [
            'g'    => $g[0],
            'phi'  => (float)$phi,
            'bd'   => $bd,
            'kt'   => $kt,
            'tong' => $g[0]['gia'] + (float)$phi,
        ];

        if ($_POST['act'] === 'xacnhan') {
            q(
                'INSERT INTO dangky (ma_hv, ma_goi, ngay_bat_dau, ngay_ket_thuc, phi_dich_vu, tong_thanh_toan, loai, ngay_giao_dich)
                 VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())',
                [
                    $ma,
                    $g[0]['ma_goi'],
                    $bd->format('Y-m-d'),
                    $kt->format('Y-m-d'),
                    $pv['phi'],
                    $pv['tong'],
                    $ls ? 'Gia hạn' : 'Đăng ký mới',
                ]
            );
            header('Location: chitiet.php?ma=' . urlencode($ma) . '&ok=1');
            exit;
        }
    }
}

$bd0 = noi_tiep($cu, 0)[0]->format('Y-m-d');
$nhan_gd = $ls ? 'Xem trước / Xác nhận Gia hạn' : 'Xem trước / Xác nhận Đăng ký';
$title = 'Chi tiết hồ sơ & Gia hạn gói tập';
$back = ['hoivien.php', '← Quay lại trang trước'];
require 'header.php';
?>

<?php if (isset($_GET['moi'])): ?>
    <div class="msg">Đã tạo hồ sơ hội viên <?= e($ma) ?>. Vui lòng chọn gói tập bên dưới để đăng ký.</div>
<?php elseif (isset($_GET['ok'])): ?>
    <div class="msg">Đã lưu thành công.</div>
<?php endif ?>

<h2>Thông tin cá nhân</h2>
<div class="box" style="max-width:none">
    <dl>
        <dt>Mã hội viên</dt>
        <dd><?= e($hv['ma_hv']) ?><?= $ngung ? ' ' . tag('Ngừng hoạt động') : '' ?></dd>
        <dt>Họ tên / Số CCCD</dt>
        <dd><?= e($hv['ho_ten']) ?> / <?= e($hv['cccd']) ?></dd>
        <dt>Số điện thoại</dt>
        <dd><?= e($hv['so_dien_thoai']) ?></dd>
        <dt>Ngày sinh</dt>
        <dd><?= ngay($hv['ngay_sinh']) ?></dd>
        <dt>Giới tính</dt>
        <dd><?= e($hv['gioi_tinh'] ?: '-') ?></dd>
        <dt>Địa chỉ</dt>
        <dd><?= e($hv['dia_chi'] ?: '-') ?></dd>
    </dl>
    <a class="btn line" href="hoivien.php?sua=<?= e($ma) ?>&ve=chitiet">Chỉnh sửa hồ sơ</a>
</div>

<h2>Gói tập hiện tại</h2>
<?php if ($hien): ?>
    <?php $con = max(0, (int)((strtotime($hien['ngay_ket_thuc']) - strtotime(date('Y-m-d'))) / 86400)); ?>
    <div class="grid">
        <div class="card">Tên gói<strong style="font-size:20px"><?= e($hien['ten_goi']) ?></strong>Thời lượng: <?= (int)$hien['so_ngay'] ?> ngày</div>
        <div class="card">Bắt đầu / Kết thúc<strong style="font-size:20px"><?= ngay($hien['ngay_bat_dau']) ?> - <?= ngay($hien['ngay_ket_thuc']) ?></strong>Còn lại: <?= $con ?> ngày</div>
        <div class="card">Trạng thái<br><?= tag(trang_thai($hien['ngay_ket_thuc'])) ?></div>
    </div>
<?php else: ?>
    <p>Hội viên chưa đăng ký gói tập nào.</p>
<?php endif ?>

<h2>Lịch sử đăng ký / gia hạn</h2>
<div class="scroll">
    <table>
        <tr>
            <th>STT</th>
            <th>Tên gói tập</th>
            <th>Ngày bắt đầu</th>
            <th>Ngày kết thúc</th>
            <th>Phí dịch vụ</th>
            <th>Tổng thanh toán</th>
            <th>Trạng thái</th>
        </tr>
        <?php foreach ($ls as $i => $x): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($x['ten_goi']) ?></td>
                <td><?= ngay($x['ngay_bat_dau']) ?></td>
                <td><?= ngay($x['ngay_ket_thuc']) ?></td>
                <td><?= tien($x['phi_dich_vu']) ?></td>
                <td><?= tien($x['tong_thanh_toan']) ?></td>
                <td><?= tag(trang_thai($x['ngay_ket_thuc'])) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$ls): ?>
            <tr><td colspan="7">Chưa có giao dịch.</td></tr>
        <?php endif ?>
    </table>
</div>

<h2 id="giahan">Đăng ký / Gia hạn gói tập</h2>
<form method="post" class="box" style="max-width:520px">
    <?= csrf() ?>
    <input type="hidden" name="ma" value="<?= e($ma) ?>">
    <input type="hidden" name="act" value="xemtruoc">

    <?php if ($loi): ?>
        <div class="msg err"><?= e($loi) ?></div>
    <?php endif ?>

    <label>Chọn gói tập
        <select name="goi" id="goi" required>
            <option value="">-- Chọn gói --</option>
            <?php foreach ($goi_ds as $g): ?>
                <option value="<?= $g['ma_goi'] ?>"
                        data-ngay="<?= $g['so_ngay'] ?>"
                        data-gia="<?= $g['gia'] ?>"<?= ($_POST['goi'] ?? '') == $g['ma_goi'] ? ' selected' : '' ?>><?= e($g['ten_goi']) ?> - <?= tien($g['gia']) ?> (<?= $g['so_ngay'] ?> ngày)</option>
            <?php endforeach ?>
        </select>
    </label>

    <label>Phí dịch vụ (VNĐ)
        <input type="number" name="phi" id="phi" min="0" step="1000" value="<?= e($_POST['phi'] ?? '0') ?>">
    </label>

    <p>
        Ngày bắt đầu / kết thúc dự kiến: <b id="dk">-</b><br>
        Tổng thanh toán dự kiến: <b id="tong">0 VNĐ</b>
    </p>

    <button class="btn"<?= $ngung ? ' disabled' : '' ?>><?= $nhan_gd ?></button>
</form>

<?php if ($pv): ?>
    <div class="modal">
        <form method="post" class="box">
            <?= csrf() ?>
            <h2>Xác nhận giao dịch</h2>
            <input type="hidden" name="ma" value="<?= e($ma) ?>">
            <input type="hidden" name="act" value="xacnhan">
            <input type="hidden" name="goi" value="<?= $pv['g']['ma_goi'] ?>">
            <input type="hidden" name="phi" value="<?= $pv['phi'] ?>">

            <dl>
                <dt>Hội viên</dt>
                <dd><?= e($hv['ma_hv'] . ' - ' . $hv['ho_ten']) ?></dd>
                <dt>Gói tập</dt>
                <dd><?= e($pv['g']['ten_goi']) ?></dd>
                <dt>Thời gian</dt>
                <dd><?= $pv['bd']->format('d/m/Y') ?> - <?= $pv['kt']->format('d/m/Y') ?></dd>
                <dt>Giá gói</dt>
                <dd><?= tien($pv['g']['gia']) ?></dd>
                <dt>Phí dịch vụ</dt>
                <dd><?= tien($pv['phi']) ?></dd>
                <dt>Tổng thanh toán</dt>
                <dd><b><?= tien($pv['tong']) ?></b></dd>
            </dl>

            <div class="acts">
                <button class="btn">Xác nhận</button>
                <a class="btn line" href="chitiet.php?ma=<?= e($ma) ?>">Hủy</a>
            </div>
        </form>
    </div>
<?php endif ?>

<script>
var BD = '<?= $bd0 ?>';
var g = document.getElementById('goi');
var p = document.getElementById('phi');

function f(d) {
    return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear();
}

function tinh() {
    var o = g.options[g.selectedIndex];
    if (!o || !o.dataset.ngay) {
        return;
    }
    var a = BD.split('-');
    var b = new Date(a[0], a[1] - 1, a[2]);
    var k = new Date(a[0], a[1] - 1, +a[2] + +o.dataset.ngay);
    document.getElementById('dk').textContent = f(b) + ' - ' + f(k);
    document.getElementById('tong').textContent = (+o.dataset.gia + +(p.value || 0)).toLocaleString('vi-VN') + ' VNĐ';
}

g.onchange = p.oninput = tinh;
tinh();
</script>

<?php require 'footer.php';
