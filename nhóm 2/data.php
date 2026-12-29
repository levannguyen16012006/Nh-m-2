<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli('localhost', 'root', '', 'gymflow');
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    exit('Không kết nối được CSDL. Hãy Start MySQL và import gymflow.sql.');
}

$trang = basename($_SERVER['PHP_SELF']);

if (isset($_SESSION['user']) && time() - ($_SESSION['hoat_dong'] ?? time()) > 1800) {
    session_unset();
    session_destroy();
    header('Location: login.php?het=1');
    exit;
}

if (isset($_SESSION['user'])) {
    $_SESSION['hoat_dong'] = time();
}

$trang_cong_khai = ['index.php', 'login.php', 'quenmatkhau.php'];
if (!isset($_SESSION['user']) && !in_array($trang, $trang_cong_khai, true)) {
    header('Location: login.php?need=1');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    exit('Phiên hết hạn, hãy tải lại trang.');
}

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function csrf()
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function q($sql, $p = [])
{
    global $db;
    $st = $db->prepare($sql);
    if ($p) {
        $st->bind_param(str_repeat('s', count($p)), ...$p);
    }
    $st->execute();
    $r = $st->get_result();
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

function ngay($d)
{
    return $d ? date('d/m/Y', strtotime($d)) : '-';
}

function tien($v)
{
    return number_format((float)$v, 0, ',', '.') . ' VNĐ';
}

function la_admin()
{
    return ($_SESSION['role'] ?? '') === 'Admin';
}

function yeu_cau_admin()
{
    if (!la_admin()) {
        header('Location: dashboard.php?cam=1');
        exit;
    }
}

function trang_thai($end)
{
    if (!$end) {
        return 'Chưa đăng ký';
    }
    $n = (strtotime($end) - strtotime(date('Y-m-d'))) / 86400;
    if ($n < 0) {
        return 'Đã hết hạn';
    }
    return $n <= 7 ? 'Sắp hết hạn' : 'Đang hoạt động';
}

function tag($tt)
{
    $map = [
        'Đang hoạt động' => 'ok',
        'Sắp hết hạn'    => 'warn',
        'Đã hết hạn'     => 'bad',
    ];
    $c = $map[$tt] ?? 'off';
    return '<span class="tag ' . $c . '">' . e($tt) . '</span>';
}

function noi_tiep($cu, $so_ngay)
{
    $bd = new DateTime('today');
    if ($cu && $cu >= date('Y-m-d')) {
        $bd = (new DateTime($cu))->modify('+1 day');
    }
    $kt = (clone $bd)->modify('+' . (int)$so_ngay . ' days');
    return [$bd, $kt];
}
