<?php
require 'data.php';
$da_dn = isset($_SESSION['user']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang chủ - GymFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
<div class="auth-card home-card">
    <img class="auth-logo" src="logo.png" alt="GymFlow Logo">
    <h1>GYMFLOW - GYM MANAGEMENT SYSTEM</h1>
    <p class="auth-sub">Hệ thống quản lý phòng gym, hồ sơ hội viên, gói tập và thống kê doanh thu tập trung</p>

    <div class="home-features">
        <div class="home-item">
            <b>Quản lý hội viên</b>
            <span>Lưu trữ hồ sơ định danh, tra cứu nhanh theo mã, họ tên hoặc số điện thoại.</span>
        </div>
        <div class="home-item">
            <b>Đăng ký & Gia hạn nối tiếp</b>
            <span>Tự động cộng nối tiếp thời hạn gói tập và bảo toàn toàn bộ lịch sử giao dịch.</span>
        </div>
        <div class="home-item">
            <b>Báo cáo & Phân quyền</b>
            <span>Thống kê doanh thu theo chu kỳ, xuất Excel/PDF và phân quyền Admin / Staff chặt chẽ.</span>
        </div>
    </div>

    <div style="max-width: 260px; margin: 0 auto;">
        <?php if ($da_dn): ?>
            <a class="btn" href="dashboard.php">Vào Bảng điều khiển</a>
        <?php else: ?>
            <a class="btn" href="login.php">Đăng nhập hệ thống</a>
        <?php endif ?>
    </div>
</div>
</body>
</html>
