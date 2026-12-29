<?php
require 'data.php';

if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$h = [
    'ten_dang_nhap' => '',
    'email'         => '',
    'so_dien_thoai' => '',
];
$loi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($h as $k => $v) {
        $h[$k] = trim($_POST[$k] ?? '');
    }
    $mk = $_POST['mat_khau'] ?? '';
    $mk2 = $_POST['nhap_lai'] ?? '';

    if ($h['ten_dang_nhap'] === '' || $h['email'] === '' || $h['so_dien_thoai'] === '') {
        $loi = 'Thông tin không khớp tài khoản nào.';
    } elseif (mb_strlen($mk) < 6 || mb_strlen($mk) > 32) {
        $loi = 'Mật khẩu gồm 6 đến 32 ký tự.';
    } elseif ($mk !== $mk2) {
        $loi = 'Mật khẩu nhập lại không khớp.';
    } else {
        $r = q(
            'SELECT id FROM taikhoan WHERE ten_dang_nhap = ? AND email = ? AND so_dien_thoai = ? AND vai_tro = ?',
            [$h['ten_dang_nhap'], $h['email'], $h['so_dien_thoai'], 'Staff']
        );
        if (!$r) {
            $loi = 'Thông tin không khớp tài khoản nào.';
        } else {
            q('UPDATE taikhoan SET mat_khau = ? WHERE id = ?', [password_hash($mk, PASSWORD_DEFAULT), $r[0]['id']]);
            header('Location: login.php?doi=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quên mật khẩu - GymFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
<form method="post" class="auth-card" novalidate>
    <?= csrf() ?>
    <img class="auth-logo" src="logo.png" alt="GymFlow Logo">
    <h1>QUÊN MẬT KHẨU</h1>
    <p class="auth-sub">Khôi phục mật khẩu tài khoản nhân viên (Staff)</p>

    <?php if ($loi): ?>
        <div class="msg err"><?= e($loi) ?></div>
    <?php endif ?>

    <label>Tên đăng nhập
        <input name="ten_dang_nhap" value="<?= e($h['ten_dang_nhap']) ?>" maxlength="50">
    </label>

    <label>Email
        <input type="email" name="email" value="<?= e($h['email']) ?>" maxlength="100">
    </label>

    <label>Số điện thoại
        <input name="so_dien_thoai" value="<?= e($h['so_dien_thoai']) ?>" maxlength="10" inputmode="numeric">
    </label>

    <label>Mật khẩu mới
        <input type="password" name="mat_khau" maxlength="32">
    </label>

    <label>Nhập lại mật khẩu mới
        <input type="password" name="nhap_lai" maxlength="32">
    </label>

    <button class="btn">Đổi mật khẩu</button>

    <div class="auth-links">
        <a href="login.php">← Về đăng nhập</a>
    </div>
</form>
</body>
</html>
