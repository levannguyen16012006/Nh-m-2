<?php
require 'data.php';

$h = [
    'ho_ten'        => '',
    'cccd'          => '',
    'so_dien_thoai' => '',
    'ngay_sinh'     => '',
    'gioi_tinh'     => '',
    'dia_chi'       => '',
];
$loi = [];
$mo = false;
$ma = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $ma = $_POST['ma'] ?? '';

    if ($act === 'xoa') {
        if (q('SELECT 1 FROM hoivien WHERE ma_hv = ?', [$ma])) {
            if (q('SELECT 1 FROM dangky WHERE ma_hv = ? LIMIT 1', [$ma])) {
                q('UPDATE hoivien SET trang_thai = ? WHERE ma_hv = ?', ['Ngừng hoạt động', $ma]);
                header('Location: hoivien.php?ok=ngung');
                exit;
            }
            q('DELETE FROM hoivien WHERE ma_hv = ?', [$ma]);
            header('Location: hoivien.php?ok=xoa');
            exit;
        }
        header('Location: hoivien.php');
        exit;
    }

    foreach ($h as $k => $v) {
        $h[$k] = trim($_POST[$k] ?? '');
    }

    if ($ma !== '' && !q('SELECT 1 FROM hoivien WHERE ma_hv = ?', [$ma])) {
        header('Location: hoivien.php');
        exit;
    }

    if ($h['ho_ten'] === '') {
        $loi['ho_ten'] = 'Vui lòng nhập họ và tên.';
    } elseif (mb_strlen($h['ho_ten']) > 50) {
        $loi['ho_ten'] = 'Họ và tên tối đa 50 ký tự.';
    }

    if (!preg_match('/^(\d{9}|\d{12})$/', $h['cccd'])) {
        $loi['cccd'] = 'Số CCCD gồm 9 hoặc 12 chữ số.';
    } elseif (q('SELECT 1 FROM hoivien WHERE cccd = ? AND ma_hv <> ?', [$h['cccd'], $ma])) {
        $loi['cccd'] = 'Số CCCD đã tồn tại trong hệ thống.';
    }

    if (!preg_match('/^\d{10,11}$/', $h['so_dien_thoai'])) {
        $loi['so_dien_thoai'] = 'Số điện thoại gồm 10 đến 11 chữ số.';
    } elseif (q('SELECT 1 FROM hoivien WHERE so_dien_thoai = ? AND ma_hv <> ?', [$h['so_dien_thoai'], $ma])) {
        $loi['so_dien_thoai'] = 'Số điện thoại đã được dùng.';
    }

    if ($h['ngay_sinh'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $h['ngay_sinh']);
        if (!$d || $d->format('Y-m-d') !== $h['ngay_sinh'] || $h['ngay_sinh'] > date('Y-m-d')) {
            $loi['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
        }
    }

    if ($h['gioi_tinh'] !== '' && !in_array($h['gioi_tinh'], ['Nam', 'Nữ', 'Khác'], true)) {
        $loi['gioi_tinh'] = 'Giới tính không hợp lệ.';
    }

    if (mb_strlen($h['dia_chi']) > 200) {
        $loi['dia_chi'] = 'Địa chỉ tối đa 200 ký tự.';
    }

    if (!$loi) {
        $params = [
            $h['ho_ten'],
            $h['cccd'],
            $h['so_dien_thoai'],
            $h['ngay_sinh'] ?: null,
            $h['gioi_tinh'] ?: null,
            $h['dia_chi'] ?: null,
        ];

        if ($ma === '') {
            $so = q('SELECT COALESCE(MAX(CAST(SUBSTRING(ma_hv, 3) AS UNSIGNED)), 0) + 1 n FROM hoivien')[0]['n'];
            $ma_moi = sprintf('HV%04d', $so);
            q(
                'INSERT INTO hoivien (ho_ten, cccd, so_dien_thoai, ngay_sinh, gioi_tinh, dia_chi, ma_hv, ngay_tao)
                 VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())',
                [...$params, $ma_moi]
            );
            header('Location: chitiet.php?ma=' . urlencode($ma_moi) . '&moi=1#giahan');
            exit;
        }

        q(
            'UPDATE hoivien
             SET ho_ten = ?, cccd = ?, so_dien_thoai = ?, ngay_sinh = ?, gioi_tinh = ?, dia_chi = ?
             WHERE ma_hv = ?',
            [...$params, $ma]
        );

        $redirect = (($_POST['ve'] ?? '') === 'chitiet')
            ? 'chitiet.php?ma=' . urlencode($ma) . '&ok=1'
            : 'hoivien.php?ok=luu';
        header('Location: ' . $redirect);
        exit;
    }

    $mo = true;
} elseif (isset($_GET['sua'])) {
    $r = q('SELECT * FROM hoivien WHERE ma_hv = ?', [$_GET['sua']]);
    if (!$r) {
        header('Location: hoivien.php');
        exit;
    }
    $ma = $r[0]['ma_hv'];
    foreach ($h as $k => $v) {
        $h[$k] = (string)$r[0][$k];
    }
    $mo = true;
} elseif (isset($_GET['them'])) {
    $mo = true;
}

$s = mb_substr(trim($_GET['s'] ?? ''), 0, 50);
$like = "%$s%";
$loc = [
    'hd'  => 'Đang hoạt động',
    'sap' => 'Sắp hết hạn',
    'het' => 'Đã hết hạn',
];
$tt = isset($loc[$_GET['tt'] ?? '']) ? $_GET['tt'] : '';

$ds = q(
    'SELECT h.*, g.ten_goi, d.ngay_ket_thuc,
            (SELECT COALESCE(SUM(tong_thanh_toan), 0) FROM dangky WHERE ma_hv = h.ma_hv) tong
     FROM hoivien h
     LEFT JOIN dangky d ON d.id = (
         SELECT id FROM dangky WHERE ma_hv = h.ma_hv ORDER BY ngay_ket_thuc DESC, id DESC LIMIT 1
     )
     LEFT JOIN goitap g ON g.ma_goi = d.ma_goi
     WHERE h.ma_hv LIKE ? OR h.ho_ten LIKE ? OR h.so_dien_thoai LIKE ?
     ORDER BY h.ma_hv',
    [$like, $like, $like]
);

foreach ($ds as &$r) {
    $r['tt'] = ($r['trang_thai'] === 'Ngừng hoạt động')
        ? 'Ngừng hoạt động'
        : trang_thai($r['ngay_ket_thuc']);
}
unset($r);

if ($tt) {
    $ds = array_filter($ds, fn($r) => $r['tt'] === $loc[$tt]);
}

$thong_bao = [
    'luu'   => 'Đã lưu hồ sơ hội viên.',
    'xoa'   => 'Đã xóa hội viên.',
    'ngung' => 'Hội viên đã có lịch sử gói tập nên được chuyển sang Ngừng hoạt động.',
];
$ok = $thong_bao[$_GET['ok'] ?? ''] ?? '';

$ve = $_GET['ve'] ?? $_POST['ve'] ?? '';
$huy_url = ($ve === 'chitiet' && $ma) ? 'chitiet.php?ma=' . urlencode($ma) : 'hoivien.php';

$title = 'Quản lý hội viên';
$back = ['dashboard.php', '← Quay lại trang trước'];
require 'header.php';

$field = function ($k, $label, $extra = '') use ($h, $loi) {
    $err = isset($loi[$k]) ? '<small class="ferr">' . e($loi[$k]) . '</small>' : '';
    return '<label>' . $label . '<input name="' . $k . '" value="' . e($h[$k]) . '" ' . $extra . '>' . $err . '</label>';
};
?>

<?php if ($ok): ?>
    <div class="msg"><?= e($ok) ?></div>
<?php endif ?>

<div class="msg err" id="tb" hidden></div>

<form class="bar">
    <input name="s" value="<?= e($s) ?>" maxlength="50" placeholder="Mã, tên hoặc số điện thoại">
    <select name="tt">
        <option value="">Tất cả</option>
        <?php foreach ($loc as $k => $v): ?>
            <option value="<?= $k ?>"<?= $tt === $k ? ' selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
    </select>
    <button class="btn">Tìm kiếm</button>
    <a class="btn line" href="hoivien.php">Làm mới</a>
    <a class="btn" href="hoivien.php?them=1">+ Thêm mới</a>
</form>

<div class="bar">
    <button type="button" class="btn line" onclick="lam('sua', 'Vui lòng chọn hội viên cần cập nhật')">Cập nhật thông tin</button>
    <button type="button" class="btn line" onclick="lam('gh', 'Vui lòng chọn hội viên cần đăng ký / gia hạn')">Đăng ký / Gia hạn gói</button>
    <button type="button" class="btn line" onclick="lam('ct', 'Vui lòng chọn hội viên cần xem')">Xem chi tiết hồ sơ</button>
    <button type="button" class="btn line" onclick="lam('xoa', 'Vui lòng chọn hội viên cần xóa')">Xóa hội viên</button>
</div>

<div class="scroll">
    <table>
        <tr>
            <th>Mã HV</th>
            <th>Họ và tên</th>
            <th>Số CCCD</th>
            <th>Số ĐT</th>
            <th>Gói tập</th>
            <th>Ngày hết hạn</th>
            <th>Tổng thanh toán</th>
            <th>Trạng thái</th>
        </tr>
        <?php foreach ($ds as $r): ?>
            <tr class="pick" data-ma="<?= e($r['ma_hv']) ?>" onclick="chon(this)">
                <td><?= e($r['ma_hv']) ?></td>
                <td><?= e($r['ho_ten']) ?></td>
                <td><?= e($r['cccd']) ?></td>
                <td><?= e($r['so_dien_thoai']) ?></td>
                <td><?= e($r['ten_goi'] ?? '-') ?></td>
                <td><?= ngay($r['ngay_ket_thuc']) ?></td>
                <td><?= tien($r['tong']) ?></td>
                <td><?= tag($r['tt']) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$ds): ?>
            <tr><td colspan="8">Không tìm thấy hội viên.</td></tr>
        <?php endif ?>
    </table>
</div>

<form method="post" id="fxoa">
    <?= csrf() ?>
    <input type="hidden" name="act" value="xoa">
    <input type="hidden" name="ma">
</form>

<?php if ($mo): ?>
    <div class="modal">
        <form method="post" class="box">
            <?= csrf() ?>
            <h2>THÊM MỚI / CẬP NHẬT HỘI VIÊN<?= $ma ? ' - ' . e($ma) : '' ?></h2>
            <input type="hidden" name="act" value="luu">
            <input type="hidden" name="ma" value="<?= e($ma) ?>">
            <input type="hidden" name="ve" value="<?= e($ve) ?>">

            <?= $field('ho_ten', 'Họ và tên', 'maxlength="50"') ?>
            <?= $field('cccd', 'Số CCCD', 'maxlength="12" inputmode="numeric"') ?>
            <?= $field('so_dien_thoai', 'Số điện thoại', 'maxlength="11" inputmode="numeric"') ?>
            <?= $field('ngay_sinh', 'Ngày sinh', 'type="date"') ?>

            <label>Giới tính
                <select name="gioi_tinh">
                    <option value="">-- Chọn giới tính --</option>
                    <?php foreach (['Nam', 'Nữ', 'Khác'] as $g): ?>
                        <option<?= $h['gioi_tinh'] === $g ? ' selected' : '' ?>><?= $g ?></option>
                    <?php endforeach ?>
                </select>
                <?php if (isset($loi['gioi_tinh'])): ?>
                    <small class="ferr"><?= e($loi['gioi_tinh']) ?></small>
                <?php endif ?>
            </label>

            <?= $field('dia_chi', 'Địa chỉ liên hệ', 'maxlength="200"') ?>

            <div class="acts">
                <button class="btn">Lưu hồ sơ</button>
                <a class="btn line" href="<?= e($huy_url) ?>">Hủy</a>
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

function lam(action, msg) {
    if (!ma) {
        var t = document.getElementById('tb');
        t.textContent = msg;
        t.hidden = false;
        return;
    }
    if (action === 'sua') {
        location = 'hoivien.php?sua=' + ma;
    }
    if (action === 'gh') {
        location = 'chitiet.php?ma=' + ma + '#giahan';
    }
    if (action === 'ct') {
        location = 'chitiet.php?ma=' + ma;
    }
    if (action === 'xoa' && confirm('Xóa hội viên ' + ma + '? Nếu đã có lịch sử gói tập, hồ sơ sẽ chuyển sang Ngừng hoạt động.')) {
        var f = document.getElementById('fxoa');
        f.ma.value = ma;
        f.submit();
    }
}
</script>

<?php require 'footer.php';
