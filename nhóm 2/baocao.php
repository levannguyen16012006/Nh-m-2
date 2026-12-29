<?php
require 'data.php';
yeu_cau_admin();

$ky = $_GET['ky'] ?? 'thang';
if (!in_array($ky, ['ngay', 'tuan', 'thang', 'nam', 'tuychon'], true)) {
    $ky = 'thang';
}

$t = new DateTime('today');
$mac = [
    'ngay'  => [$t->format('Y-m-d'), $t->format('Y-m-d')],
    'tuan'  => [(clone $t)->modify('monday this week')->format('Y-m-d'), (clone $t)->modify('sunday this week')->format('Y-m-d')],
    'thang' => [$t->format('Y-m-01'), $t->format('Y-m-t')],
    'nam'   => [$t->format('Y-01-01'), $t->format('Y-12-31')],
];
$mac['tuychon'] = $mac['thang'];

$hop_le = fn($d) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d ?? '', $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
$tu = $hop_le($_GET['tu'] ?? '') ? $_GET['tu'] : $mac[$ky][0];
$den = $hop_le($_GET['den'] ?? '') ? $_GET['den'] : $mac[$ky][1];
$canh = ($tu > $den) ? 'Từ ngày không được lớn hơn Đến ngày.' : '';

$ds = $canh ? [] : q(
    'SELECT d.ngay_giao_dich, h.ma_hv, h.ho_ten, g.ten_goi, d.loai, d.phi_dich_vu, d.tong_thanh_toan
     FROM dangky d
     JOIN hoivien h ON h.ma_hv = d.ma_hv
     JOIN goitap g ON g.ma_goi = d.ma_goi
     WHERE d.ngay_giao_dich BETWEEN ? AND ?
     ORDER BY d.ngay_giao_dich, d.id',
    [$tu, $den]
);

$tong = array_sum(array_column($ds, 'tong_thanh_toan'));
$phi = array_sum(array_column($ds, 'phi_dich_vu'));
$xuat = $_GET['xuat'] ?? '';

// Thống kê trong kỳ
$so_gd = count($ds);
$dk_moi = count(array_filter($ds, fn($r) => $r['loai'] === 'Đăng ký mới'));
$gia_han = $so_gd - $dk_moi;
$so_hv = count(array_unique(array_column($ds, 'ma_hv')));

// Kỳ dài hơn 62 ngày thì gộp theo tháng, ngược lại theo ngày
$theo_thang = !$canh && (strtotime($den) - strtotime($tu)) / 86400 > 62;
$theo_tg = [];
$theo_goi = [];
foreach ($ds as $r) {
    $k = date($theo_thang ? 'm/Y' : 'd/m', strtotime($r['ngay_giao_dich']));
    $theo_tg[$k] = ($theo_tg[$k] ?? 0) + $r['tong_thanh_toan'];

    $g = $r['ten_goi'];
    $theo_goi[$g] ??= ['luot' => 0, 'phi' => 0, 'tong' => 0];
    $theo_goi[$g]['luot']++;
    $theo_goi[$g]['phi'] += $r['phi_dich_vu'];
    $theo_goi[$g]['tong'] += $r['tong_thanh_toan'];
}

// Trạng thái hội viên tại thời điểm hiện tại (không phụ thuộc kỳ)
$tt_hv = array_fill_keys(['Đang hoạt động', 'Sắp hết hạn', 'Đã hết hạn', 'Chưa đăng ký', 'Ngừng hoạt động'], 0);
$hvs = q('SELECT h.trang_thai, MAX(d.ngay_ket_thuc) k FROM hoivien h LEFT JOIN dangky d ON d.ma_hv = h.ma_hv GROUP BY h.ma_hv, h.trang_thai');
foreach ($hvs as $r) {
    $tt_hv[$r['trang_thai'] === 'Ngừng hoạt động' ? 'Ngừng hoạt động' : trang_thai($r['k'])]++;
}

// Các dòng thống kê dùng chung cho Excel và PDF
$tk = [
    ['THỐNG KÊ TỔNG HỢP'],
    ['Số giao dịch', (float)$so_gd],
    ['Đăng ký mới', (float)$dk_moi],
    ['Gia hạn', (float)$gia_han],
    ['Hội viên có giao dịch', (float)$so_hv],
    [],
    ['THỐNG KÊ THEO GÓI TẬP'],
    ['Gói tập', 'Số lượt', 'Phí DV', 'Doanh thu'],
];
foreach ($theo_goi as $ten => $x) {
    $tk[] = [$ten, (float)$x['luot'], (float)$x['phi'], (float)$x['tong']];
}
$tk[] = [];
$tk[] = ['TRẠNG THÁI HỘI VIÊN (hiện tại)'];
foreach ($tt_hv as $ten => $n) {
    $tk[] = [$ten, (float)$n];
}

// Vẽ biểu đồ cột bằng HTML/CSS, không cần thư viện
function bieu_do($data, $fmt)
{
    $max = max([1, ...array_values($data)]);
    $html = '<div class="chart">';
    foreach ($data as $nhan => $v) {
        $html .= '<div class="col"><span>' . e($fmt($v)) . '</span>'
            . '<i style="height:' . round($v / $max * 160) . 'px"></i>'
            . '<small>' . e($nhan) . '</small></div>';
    }
    return $html . ($data ? '' : 'Không có dữ liệu.') . '</div>';
}

if ($xuat && !$canh) {
    $dong = [
        ['GYMFLOW - BÁO CÁO DOANH THU'],
        ['Từ ngày ' . ngay($tu) . ' đến ngày ' . ngay($den)],
        [],
        ['Ngày GD', 'Mã HV', 'Họ tên', 'Gói tập', 'Loại giao dịch', 'Phí DV', 'Tổng thanh toán'],
    ];

    foreach ($ds as $r) {
        $dong[] = [
            ngay($r['ngay_giao_dich']),
            $r['ma_hv'],
            $r['ho_ten'],
            $r['ten_goi'],
            $r['loai'],
            (float)$r['phi_dich_vu'],
            (float)$r['tong_thanh_toan'],
        ];
    }
    $dong[] = ['', '', '', '', 'Tổng cộng', (float)$phi, (float)$tong];
    $dong_xlsx = [...$dong, [], ...$tk];

    if ($xuat === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            exit('PHP chưa bật extension zip (bật extension=zip trong php.ini).');
        }

        $xml_rows = '';
        foreach ($dong_xlsx as $i => $row) {
            $row_num = $i + 1;
            $xml_rows .= '<row r="' . $row_num . '">';
            foreach (array_values($row) as $j => $val) {
                $cell_ref = chr(65 + $j) . $row_num;
                if (is_float($val)) {
                    $xml_rows .= '<c r="' . $cell_ref . '"><v>' . $val . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string)$val, ENT_XML1, 'UTF-8');
                    $xml_rows .= '<c r="' . $cell_ref . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xml_rows .= '</row>';
        }

        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $tmp = tempnam(sys_get_temp_dir(), 'gf');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $head . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Doanh thu" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $head . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $xml_rows . '</sheetData></worksheet>');
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="bao-cao-doanh-thu.xlsx"');
        readfile($tmp);
        unlink($tmp);
        exit;
    }

    if ($xuat === 'pdf') {
        ?>
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="utf-8">
            <title>Báo cáo doanh thu</title>
            <style>
                body { font: 14px Arial; margin: 24px; }
                table { border-collapse: collapse; width: 100%; }
                th, td { border: 1px solid #999; padding: 6px; text-align: left; }
                .r { text-align: right; }
            </style>
        </head>
        <body>
            <h2><?= e($dong[0][0]) ?></h2>
            <p><?= e($dong[1][0]) ?></p>
            <table>
                <tr>
                    <?php foreach ($dong[3] as $col): ?>
                        <th><?= e($col) ?></th>
                    <?php endforeach ?>
                </tr>
                <?php foreach ($ds as $r): ?>
                    <tr>
                        <td><?= ngay($r['ngay_giao_dich']) ?></td>
                        <td><?= e($r['ma_hv']) ?></td>
                        <td><?= e($r['ho_ten']) ?></td>
                        <td><?= e($r['ten_goi']) ?></td>
                        <td><?= e($r['loai']) ?></td>
                        <td class="r"><?= tien($r['phi_dich_vu']) ?></td>
                        <td class="r"><?= tien($r['tong_thanh_toan']) ?></td>
                    </tr>
                <?php endforeach ?>
                <tr>
                    <th colspan="5" class="r">Tổng cộng</th>
                    <th class="r"><?= tien($phi) ?></th>
                    <th class="r"><?= tien($tong) ?></th>
                </tr>
            </table>
            <br>
            <table>
                <?php foreach ($tk as $row): ?>
                    <tr>
                        <?php if (!$row): ?><td colspan="4">&nbsp;</td><?php endif ?>
                        <?php foreach ($row as $j => $v): ?>
                            <td<?= count($row) === 1 ? ' colspan="4"' : '' ?>><?= count($row) === 1 ? '<b>' . e($v) . '</b>' : e(is_float($v) ? number_format($v, 0, ',', '.') : $v) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </table>
            <script>window.print()</script>
        </body>
        </html>
        <?php
        exit;
    }
}

$title = 'Báo cáo & Thống kê doanh thu';
$back = ['dashboard.php', '← Quay lại Bảng điều khiển'];
require 'header.php';

$qs = fn($x) => '?' . http_build_query(['ky' => $ky, 'tu' => $tu, 'den' => $den, 'xuat' => $x]);
$ds_ky = [
    'ngay'    => 'Ngày',
    'tuan'    => 'Tuần',
    'thang'   => 'Tháng',
    'nam'     => 'Năm',
    'tuychon' => 'Tùy chọn',
];
?>

<style>
/* Biểu đồ cột (GMS-006) */
.chart {
    display: flex;
    align-items: flex-end;
    gap: 14px;
    overflow-x: auto;
    background: #17243d;
    border: 1px solid #263554;
    border-radius: 10px;
    padding: 18px;
    margin-bottom: 16px;
}

.chart .col {
    flex: 1;
    min-width: 72px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 6px;
}

.chart i {
    width: 100%;
    max-width: 46px;
    background: #f97316;
    border-radius: 6px 6px 0 0;
}

.chart small {
    color: #94a3b8;
}
</style>

<?php if ($canh): ?>
    <div class="msg err"><?= e($canh) ?></div>
<?php endif ?>

<form class="bar">
    <select name="ky" id="ky">
        <?php foreach ($ds_ky as $k => $v): ?>
            <option value="<?= $k ?>"<?= $ky === $k ? ' selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
    </select>
    <input type="date" name="tu" id="tu" value="<?= e($tu) ?>" required>
    <input type="date" name="den" id="den" value="<?= e($den) ?>" required>
    <button class="btn">Thống kê</button>
    <?php if (!$canh): ?>
        <a class="btn line" href="<?= e($qs('xlsx')) ?>">Xuất Excel</a>
        <a class="btn line" target="_blank" href="<?= e($qs('pdf')) ?>">Xuất PDF</a>
    <?php endif ?>
</form>

<div class="grid">
    <div class="card">Tổng doanh thu kỳ<strong><?= tien($tong) ?></strong></div>
    <div class="card">Doanh thu gói tập<strong><?= tien($tong - $phi) ?></strong></div>
    <div class="card">Phí dịch vụ thu được<strong><?= tien($phi) ?></strong></div>
</div>

<div class="grid">
    <div class="card">Số giao dịch<strong><?= $so_gd ?></strong></div>
    <div class="card">Đăng ký mới<strong><?= $dk_moi ?></strong></div>
    <div class="card">Gia hạn<strong><?= $gia_han ?></strong></div>
    <div class="card">Hội viên có giao dịch<strong><?= $so_hv ?></strong></div>
</div>

<h2>Doanh thu theo <?= $theo_thang ? 'tháng' : 'ngày' ?> (VNĐ)</h2>
<?= bieu_do($theo_tg, fn($v) => number_format($v, 0, ',', '.')) ?>

<h2>Doanh thu theo gói tập (VNĐ)</h2>
<?= bieu_do(array_map(fn($x) => $x['tong'], $theo_goi), fn($v) => number_format($v, 0, ',', '.')) ?>

<h2>Trạng thái hội viên</h2>
<?= bieu_do($tt_hv, fn($v) => $v) ?>

<h2>Thống kê theo gói tập</h2>
<div class="scroll">
    <table>
        <tr><th>Gói tập</th><th>Số lượt</th><th>Phí dịch vụ</th><th>Doanh thu</th><th>Tỷ trọng</th></tr>
        <?php foreach ($theo_goi as $ten => $x): ?>
            <tr>
                <td><?= e($ten) ?></td>
                <td><?= $x['luot'] ?></td>
                <td><?= tien($x['phi']) ?></td>
                <td><?= tien($x['tong']) ?></td>
                <td><?= $tong > 0 ? round($x['tong'] / $tong * 100, 1) : 0 ?>%</td>
            </tr>
        <?php endforeach ?>
        <?php if (!$theo_goi): ?>
            <tr><td colspan="5">Không có giao dịch trong kỳ.</td></tr>
        <?php endif ?>
    </table>
</div>

<h2>Chi tiết giao dịch</h2>
<div class="scroll">
    <table>
        <tr>
            <th>Ngày GD</th>
            <th>Mã HV</th>
            <th>Họ tên</th>
            <th>Gói tập</th>
            <th>Loại giao dịch</th>
            <th>Phí DV</th>
            <th>Tổng thanh toán</th>
        </tr>
        <?php foreach ($ds as $r): ?>
            <tr>
                <td><?= ngay($r['ngay_giao_dich']) ?></td>
                <td><?= e($r['ma_hv']) ?></td>
                <td><?= e($r['ho_ten']) ?></td>
                <td><?= e($r['ten_goi']) ?></td>
                <td><?= e($r['loai']) ?></td>
                <td><?= tien($r['phi_dich_vu']) ?></td>
                <td><?= tien($r['tong_thanh_toan']) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$ds): ?>
            <tr><td colspan="7">Không có giao dịch trong kỳ.</td></tr>
        <?php endif ?>
    </table>
</div>

<script>
function iso(d) {
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
}

document.getElementById('ky').onchange = function () {
    var t = new Date();
    var a = t;
    var b = t;
    var k = this.value;

    if (k === 'tuan') {
        var w = (t.getDay() + 6) % 7;
        a = new Date(t.getFullYear(), t.getMonth(), t.getDate() - w);
        b = new Date(a.getFullYear(), a.getMonth(), a.getDate() + 6);
    } else if (k === 'thang' || k === 'tuychon') {
        a = new Date(t.getFullYear(), t.getMonth(), 1);
        b = new Date(t.getFullYear(), t.getMonth() + 1, 0);
    } else if (k === 'nam') {
        a = new Date(t.getFullYear(), 0, 1);
        b = new Date(t.getFullYear(), 11, 31);
    }

    document.getElementById('tu').value = iso(a);
    document.getElementById('den').value = iso(b);
};
</script>

<?php require 'footer.php';
