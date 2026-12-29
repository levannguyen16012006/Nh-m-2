<?php
require 'data.php';

$loi_tai = false;
$cards = [];
$ten = [
    'Tổng số hội viên',
    'Gói tập đang hoạt động',
    'Sắp hết hạn trong 7 ngày',
    'Đăng ký mới trong tháng',
];

try {
    $n = fn($sql) => q($sql)[0]['c'];
    $cards = [
        [$ten[0], $n("SELECT COUNT(*) c FROM hoivien WHERE trang_thai <> 'Ngừng hoạt động'"), 'hoivien.php'],
        [$ten[1], $n('SELECT COUNT(DISTINCT ma_hv) c FROM dangky WHERE ngay_ket_thuc >= CURDATE()'), 'hoivien.php?tt=hd'],
        [$ten[2], $n('SELECT COUNT(*) c FROM (SELECT ma_hv, MAX(ngay_ket_thuc) k FROM dangky GROUP BY ma_hv) t WHERE k BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY'), 'hoivien.php?tt=sap'],
        [$ten[3], $n("SELECT COUNT(*) c FROM hoivien WHERE ngay_tao >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"), 'hoivien.php'],
    ];
} catch (Throwable $ex) {
    $loi_tai = true;
    foreach ($ten as $t) {
        $cards[] = [$t, '--', 'hoivien.php'];
    }
}

$title = 'Bảng điều khiển';
$back = ['login.php?logout=1', 'Đăng xuất'];
require 'header.php';
?>

<?php if (isset($_GET['cam'])): ?>
    <div class="msg err">Bạn không có quyền truy cập chức năng này.</div>
<?php endif ?>

<?php if ($loi_tai): ?>
    <div class="msg err">Không thể tải dữ liệu. Vui lòng thử lại sau</div>
<?php endif ?>

<div class="msg err" id="tb" hidden>Vui lòng nhập từ khóa tìm kiếm</div>

<form class="row" action="hoivien.php"
      onsubmit="if(!this.s.value.trim()){document.getElementById('tb').hidden=false;return false}"
      oninput="document.getElementById('tb').hidden=true">
    <input name="s" maxlength="50" placeholder="Tìm theo mã, tên hoặc số điện thoại">
    <button class="btn">Tìm kiếm</button>
</form>

<div class="grid">
    <?php foreach ($cards as [$t, $v, $l]): ?>
        <a class="card" href="<?= $l ?>"><?= $t ?><strong><?= $v ?></strong></a>
    <?php endforeach ?>
</div>

<div class="grid">
    <a class="card" href="hoivien.php">Quản lý hội viên<br><em>Mở module →</em></a>
    <a class="card" href="hoivien.php?them=1">Đăng ký hội viên mới<br><em>Mở module →</em></a>
    <a class="card" href="hoivien.php">Đăng ký / Gia hạn gói tập<br><em>Chọn hội viên để gia hạn →</em></a>
</div>

<?php require 'footer.php';
