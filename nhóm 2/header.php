<?php
$menu = [
    'dashboard.php' => 'Bảng điều khiển',
    'hoivien.php'   => 'Hội viên',
    'goitap.php'    => 'Gói tập',
];
if (la_admin()) {
    $menu['baocao.php'] = 'Báo cáo';
}
$back = $back ?? ['javascript:history.back()', '← Quay lại trang trước'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - GymFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="app">
<nav>
    <b>GYMFLOW</b>
    <?php foreach ($menu as $f => $t): ?>
        <?php $active = ($f === $trang || ($f === 'hoivien.php' && $trang === 'chitiet.php')); ?>
        <a href="<?= $f ?>"<?= $active ? ' class="on"' : '' ?>><?= $t ?></a>
    <?php endforeach ?>
    <small>
        <?= e($_SESSION['ten'] ?? $_SESSION['user']) ?> (<?= e($_SESSION['role'] ?? '') ?>)<br>
        <a href="login.php?logout=1">Đăng xuất</a>
    </small>
</nav>
<main>
    <header>
        <h1><?= e($title) ?></h1>
        <a class="btn line" href="<?= e($back[0]) ?>"><?= e($back[1]) ?></a>
    </header>
