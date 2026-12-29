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

    if ($xuat === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            exit('PHP chưa bật extension zip (bật extension=zip trong php.ini).');
        }

        $xml_rows = '';
        foreach ($dong as $i => $row) {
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
