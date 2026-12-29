<?php
require 'data.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$ten_dn = '';
$loi_user = '';
$loi_pass = '';
$loi_chung = '';

if (isset($_GET['het'])) {
    $loi_chung = 'Phiên làm việc đã hết hạn';
} elseif (isset($_GET['need'])) {
    $loi_chung = 'Vui lòng đăng nhập để tiếp tục.';
}

$ok_msg = isset($_GET['doi']) ? 'Đã đổi mật khẩu, hãy đăng nhập.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten_dn = trim($_POST['ten_dang_nhap'] ?? '');
    $mk = $_POST['mat_khau'] ?? '';

    if ($ten_dn === '') {
        $loi_user = 'Vui lòng nhập tên đăng nhập.';
    } elseif (!preg_match('/^\S{4,50}$/', $ten_dn)) {
        $loi_user = 'Tên đăng nhập gồm 4 đến 50 ký tự, không có khoảng trắng.';
    }

    if ($mk === '') {
        $loi_pass = 'Vui lòng nhập mật khẩu.';
    } elseif (mb_strlen($mk) < 6 || mb_strlen($mk) > 32) {
        $loi_pass = 'Mật khẩu gồm 6 đến 32 ký tự.';
    }

    if (!$loi_user && !$loi_pass) {
        $r = q('SELECT * FROM taikhoan WHERE ten_dang_nhap = ?', [$ten_dn]);
        if ($r && password_verify($mk, $r[0]['mat_khau'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $r[0]['ten_dang_nhap'];
            $_SESSION['ten'] = $r[0]['ho_ten'];
            $_SESSION['role'] = $r[0]['vai_tro'];
            $_SESSION['hoat_dong'] = time();
            header('Location: dashboard.php');
            exit;
        }
        $loi_chung = 'Tên đăng nhập hoặc mật khẩu không đúng';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập hệ thống - GymFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
<form method="post" class="auth-card" novalidate>
    <?= csrf() ?>
    <img class="auth-logo" src="logo.png" alt="GymFlow Logo">
    <h1>ĐĂNG NHẬP HỆ THỐNG</h1>
    <p class="auth-sub">Hệ thống quản lý phòng gym GymFlow</p>

    <?php if ($ok_msg): ?>
        <div class="msg"><?= e($ok_msg) ?></div>
    <?php endif ?>

    <?php if ($loi_chung): ?>
        <div class="msg err" id="msgChung"><?= e($loi_chung) ?></div>
    <?php endif ?>

    <label>Tên đăng nhập
        <input name="ten_dang_nhap"
               value="<?= e($ten_dn) ?>"
               maxlength="50"
               autocomplete="username"
               oninput="anLoi('errUser')">
        <?php if ($loi_user): ?>
            <small class="ferr" id="errUser"><?= e($loi_user) ?></small>
        <?php endif ?>
    </label>

    <label>Mật khẩu
        <div class="pw-wrap">
            <input type="password"
                   name="mat_khau"
                   id="mk"
                   maxlength="32"
                   autocomplete="current-password"
                   oninput="anLoi('errPass')">
            <button type="button" class="pw-eye" onclick="doiMat()" aria-label="Hiện/ẩn mật khẩu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        </div>
        <?php if ($loi_pass): ?>
            <small class="ferr" id="errPass"><?= e($loi_pass) ?></small>
        <?php endif ?>
    </label>

    <button class="btn">Đăng nhập</button>

    <div class="auth-links">
        <a href="quenmatkhau.php">Quên mật khẩu?</a> |
        <a href="index.php">Trang chủ</a>
    </div>
</form>

<script>
function doiMat() {
    var x = document.getElementById('mk');
    x.type = (x.type === 'password') ? 'text' : 'password';
}

function anLoi(id) {
    var el = document.getElementById(id);
    if (el) {
        el.hidden = true;
    }
    var chung = document.getElementById('msgChung');
    if (chung) {
        chung.hidden = true;
    }
}
</script>
</body>
</html>
