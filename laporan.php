<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$mode   = $_GET['mode']   ?? 'harian'; // harian | bulanan | detail
if (!in_array($mode, ['harian', 'bulanan', 'detail'], true)) $mode = 'harian';

if ($mode === 'detail') {
    $sql = 'SELECT s.tanggal, s.shift, b.nama AS bbm, s.petugas, s.meteran_awal, s.meteran_akhir, s.tera_liter,
                   s.liter_terjual, s.total_seharusnya, s.uang_masuk, s.selisih
            FROM shift_log s JOIN bbm b ON b.id=s.bbm_id WHERE s.tanggal BETWEEN ? AND ? ORDER BY s.tanggal, s.id';
    $head = ['Tanggal', 'Shift', 'BBM', 'Petugas', 'Meteran Awal', 'Meteran Akhir', 'Tera (L)', 'Terjual (L)', 'Seharusnya', 'Uang Masuk', 'Selisih'];
} else {
    $grp = $mode === 'bulanan' ? "DATE_FORMAT(tanggal, '%Y-%m')" : 'tanggal';
    $sql = "SELECT $grp AS periode, COUNT(*) AS shift, SUM(tera_liter) AS tera, SUM(liter_terjual) AS liter,
                   SUM(total_seharusnya) AS seharusnya, SUM(uang_masuk) AS uang, SUM(selisih) AS selisih
            FROM shift_log WHERE tanggal BETWEEN ? AND ? GROUP BY periode ORDER BY periode";
    $head = [$mode === 'bulanan' ? 'Bulan' : 'Tanggal', 'Jml Shift', 'Tera (L)', 'Terjual (L)', 'Seharusnya', 'Uang Masuk', 'Selisih'];
}
$st = $pdo->prepare($sql);
$st->execute([$dari, $sampai]);
$rows = $st->fetchAll();

$tot = ['liter' => 0, 'tera' => 0, 'seharusnya' => 0, 'uang' => 0, 'selisih' => 0];
foreach ($rows as $r) {
    $tot['liter']      += $r['liter_terjual'] ?? $r['liter'];
    $tot['tera']       += $r['tera_liter']    ?? $r['tera'];
    $tot['seharusnya'] += $r['total_seharusnya'] ?? $r['seharusnya'];
    $tot['uang']       += $r['uang_masuk']    ?? $r['uang'];
    $tot['selisih']    += $r['selisih'];
}

// Ekspor CSV (pemisah titik koma agar rapi di Excel Indonesia, UTF-8 BOM)
if (isset($_GET['csv'])) {
    $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $safe = function ($v) { // cegah formula injection di Excel
        $v = (string)$v;
        return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
    };
    $dec = fn($n) => number_format((float)$n, 2, ',', '');      // 12,50
    $int = fn($n) => number_format((float)$n, 0, '', '');       // 125000
    $tgl = fn($d) => date('d/m/Y', strtotime($d));

    $jenis = ['detail' => 'Detail per Shift', 'bulanan' => 'Rekap Bulanan', 'harian' => 'Rekap Harian'][$mode];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_' . $mode . '_' . $dari . '_sd_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $w = function (array $row) use ($out) { fputcsv($out, $row, ';', '"', '\\', "\r\n"); };

    $w(['PERTASHOP 3P.45207']);
    $w(['Laporan ' . $jenis]);
    $w(['Periode', $tgl($dari) . ' s/d ' . $tgl($sampai)]);
    $w(['Dicetak', date('d/m/Y H:i')]);
    $w([]);
    $w($head);

    foreach ($rows as $r) {
        if ($mode === 'detail') {
            $w([$tgl($r['tanggal']), $r['shift'], $safe($r['bbm']), $safe($r['petugas']),
                $dec($r['meteran_awal']), $dec($r['meteran_akhir']), $dec($r['tera_liter']), $dec($r['liter_terjual']),
                $int($r['total_seharusnya']), $int($r['uang_masuk']), $int($r['selisih'])]);
        } else {
            $periode = $mode === 'bulanan'
                ? $bln[(int)substr($r['periode'], 5, 2)] . ' ' . substr($r['periode'], 0, 4)
                : $tgl($r['periode']);
            $w([$periode, $r['shift'], $dec($r['tera']), $dec($r['liter']),
                $int($r['seharusnya']), $int($r['uang']), $int($r['selisih'])]);
        }
    }

    if ($rows) {
        $w([]);
        if ($mode === 'detail') {
            $w(['TOTAL', '', '', '', '', '', $dec($tot['tera']), $dec($tot['liter']),
                $int($tot['seharusnya']), $int($tot['uang']), $int($tot['selisih'])]);
        } else {
            $w(['TOTAL', array_sum(array_column($rows, 'shift')), $dec($tot['tera']), $dec($tot['liter']),
                $int($tot['seharusnya']), $int($tot['uang']), $int($tot['selisih'])]);
        }
    }

    // Riwayat transaksi (untuk rekap harian/bulanan; mode detail sudah berisi riwayat)
    if ($mode !== 'detail') {
        $hs = db()->prepare('SELECT s.tanggal, s.shift, b.nama AS bbm, s.petugas, s.meteran_awal, s.meteran_akhir, s.tera_liter,
                                    s.liter_terjual, s.total_seharusnya, s.uang_masuk, s.selisih, s.catatan
                             FROM shift_log s JOIN bbm b ON b.id=s.bbm_id WHERE s.tanggal BETWEEN ? AND ? ORDER BY s.tanggal, s.id');
        $hs->execute([$dari, $sampai]);
        $hist = $hs->fetchAll();
        $w([]);
        $w(['RIWAYAT TRANSAKSI']);
        $w(['Tanggal', 'Shift', 'BBM', 'Petugas', 'Meteran Awal', 'Meteran Akhir', 'Tera (L)', 'Terjual (L)', 'Seharusnya', 'Uang Masuk', 'Selisih', 'Catatan']);
        foreach ($hist as $h) {
            $w([$tgl($h['tanggal']), $h['shift'], $safe($h['bbm']), $safe($h['petugas']),
                $dec($h['meteran_awal']), $dec($h['meteran_akhir']), $dec($h['tera_liter']), $dec($h['liter_terjual']),
                $int($h['total_seharusnya']), $int($h['uang_masuk']), $int($h['selisih']), $safe($h['catatan'] ?? '')]);
        }
        if (!$hist) $w(['Tidak ada transaksi pada periode ini.']);
    }
    fclose($out);
    exit;
}


// Ekspor Excel (SpreadsheetML .xls): lebar kolom otomatis, angka asli, header berwarna
if (isset($_GET['xls'])) {
    $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tgl = fn($d) => date('d/m/Y', strtotime($d));
    $jenis = ['detail' => 'Detail per Shift', 'bulanan' => 'Rekap Bulanan', 'harian' => 'Rekap Harian'][$mode];
    $T = fn($v) => ['s', (string)$v];
    $I = fn($v) => ['i', (float)$v];
    $D = fn($v) => ['d', (float)$v];
    $X = [];  // baris: [jenis, [sel...]]
    $X[] = ['title', [$T('PERTASHOP 3P.45207')]];
    $X[] = ['bold',  [$T('Laporan ' . $jenis)]];
    $X[] = ['plain', [$T('Periode: ' . $tgl($dari) . ' s/d ' . $tgl($sampai))]];
    $X[] = ['plain', [$T('Dicetak: ' . date('d/m/Y H:i'))]];
    $X[] = ['blank', []];
    $X[] = ['head', array_map($T, $head)];
    foreach ($rows as $r) {
        if ($mode === 'detail') {
            $X[] = ['data', [$T($tgl($r['tanggal'])), $T($r['shift']), $T($r['bbm']), $T($r['petugas']),
                $D($r['meteran_awal']), $D($r['meteran_akhir']), $D($r['tera_liter']), $D($r['liter_terjual']),
                $I($r['total_seharusnya']), $I($r['uang_masuk']), $I($r['selisih'])]];
        } else {
            $periode = $mode === 'bulanan'
                ? $bln[(int)substr($r['periode'], 5, 2)] . ' ' . substr($r['periode'], 0, 4)
                : $tgl($r['periode']);
            $X[] = ['data', [$T($periode), $I($r['shift']), $D($r['tera']), $D($r['liter']),
                $I($r['seharusnya']), $I($r['uang']), $I($r['selisih'])]];
        }
    }
    if ($rows) {
        if ($mode === 'detail') {
            $X[] = ['total', [$T('TOTAL'), $T(''), $T(''), $T(''), $T(''), $T(''), $D($tot['tera']), $D($tot['liter']),
                $I($tot['seharusnya']), $I($tot['uang']), $I($tot['selisih'])]];
        } else {
            $X[] = ['total', [$T('TOTAL'), $I(array_sum(array_column($rows, 'shift'))), $D($tot['tera']), $D($tot['liter']),
                $I($tot['seharusnya']), $I($tot['uang']), $I($tot['selisih'])]];
        }
    }
    if ($mode !== 'detail') {
        $hs = db()->prepare('SELECT s.tanggal, s.shift, b.nama AS bbm, s.petugas, s.meteran_awal, s.meteran_akhir, s.tera_liter,
                                    s.liter_terjual, s.total_seharusnya, s.uang_masuk, s.selisih, s.catatan
                             FROM shift_log s JOIN bbm b ON b.id=s.bbm_id WHERE s.tanggal BETWEEN ? AND ? ORDER BY s.tanggal, s.id');
        $hs->execute([$dari, $sampai]);
        $X[] = ['blank', []];
        $X[] = ['bold', [$T('RIWAYAT TRANSAKSI')]];
        $X[] = ['head', array_map($T, ['Tanggal', 'Shift', 'BBM', 'Petugas', 'Meteran Awal', 'Meteran Akhir', 'Tera (L)', 'Terjual (L)', 'Seharusnya', 'Uang Masuk', 'Selisih', 'Catatan'])];
        foreach ($hs->fetchAll() as $h) {
            $X[] = ['data', [$T($tgl($h['tanggal'])), $T($h['shift']), $T($h['bbm']), $T($h['petugas']),
                $D($h['meteran_awal']), $D($h['meteran_akhir']), $D($h['tera_liter']), $D($h['liter_terjual']),
                $I($h['total_seharusnya']), $I($h['uang_masuk']), $I($h['selisih']), $T($h['catatan'] ?? '')]];
        }
    }

    // Lebar kolom otomatis dari isi terpanjang (baris judul/meta tidak dihitung)
    $widths = [];
    foreach ($X as [$kind, $cells]) {
        if (!in_array($kind, ['head', 'data', 'total'], true)) continue;
        foreach ($cells as $i => [$t, $v]) {
            $txt = $t === 's' ? $v : number_format($v, $t === 'd' ? 2 : 0, ',', '.');
            $len = mb_strlen($txt) + ($kind === 'head' ? 2 : 0);
            $widths[$i] = max($widths[$i] ?? 8, $len);
        }
    }
    $x = fn($v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_' . $mode . '_' . $dari . '_sd_' . $sampai . '.xls"');
    echo '<?xml version="1.0" encoding="UTF-8"?><?mso-application progid="Excel.Sheet"?>' . "\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
    echo '<Styles>
<Style ss:ID="Default"><Font ss:FontName="Calibri" ss:Size="11"/></Style>
<Style ss:ID="title"><Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1"/></Style>
<Style ss:ID="bold"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/></Style>
<Style ss:ID="head"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#D6212A" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>
<Style ss:ID="s"><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E1E6EC"/></Borders></Style>
<Style ss:ID="i"><NumberFormat ss:Format="#,##0"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E1E6EC"/></Borders></Style>
<Style ss:ID="d"><NumberFormat ss:Format="#,##0.00"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E1E6EC"/></Borders></Style>
<Style ss:ID="ts"><Font ss:Bold="1"/><Interior ss:Color="#F1F3F6" ss:Pattern="Solid"/></Style>
<Style ss:ID="ti"><Font ss:Bold="1"/><Interior ss:Color="#F1F3F6" ss:Pattern="Solid"/><NumberFormat ss:Format="#,##0"/></Style>
<Style ss:ID="td"><Font ss:Bold="1"/><Interior ss:Color="#F1F3F6" ss:Pattern="Solid"/><NumberFormat ss:Format="#,##0.00"/></Style>
</Styles>';
    echo '<Worksheet ss:Name="Laporan"><Table>';
    foreach ($widths as $w) echo '<Column ss:AutoFitWidth="0" ss:Width="' . round($w * 5.6 + 12) . '"/>';
    foreach ($X as [$kind, $cells]) {
        echo '<Row>';
        foreach ($cells as [$t, $v]) {
            if ($kind === 'title' || $kind === 'bold') $st = $kind;
            elseif ($kind === 'head') $st = 'head';
            elseif ($kind === 'total') $st = 't' . $t;
            elseif ($kind === 'data') $st = $t;
            else $st = 'Default';
            if ($t === 's') echo '<Cell ss:StyleID="' . $st . '"><Data ss:Type="String">' . $x($v) . '</Data></Cell>';
            else echo '<Cell ss:StyleID="' . $st . '"><Data ss:Type="Number">' . $v . '</Data></Cell>';
        }
        echo '</Row>';
    }
    echo '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>6</SplitHorizontal><TopRowBottomPane>6</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions>';
    echo '</Worksheet></Workbook>';
    exit;
}

function fmt_cell(string $key, $val): string {
    if ($key === 'tanggal') return e(date('d/m/Y', strtotime($val)));
    if ($key === 'periode') {
        if (strlen($val) === 7) {
            $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return e($bln[(int)substr($val, 5, 2)] . ' ' . substr($val, 0, 4));
        }
        return e(date('d/m/Y', strtotime($val)));
    }
    if (in_array($key, ['seharusnya', 'uang', 'selisih', 'total_seharusnya', 'uang_masuk'], true)) return rupiah($val);
    if (in_array($key, ['meteran_awal', 'meteran_akhir', 'liter_terjual', 'liter', 'tera', 'tera_liter'], true)) return number_format((float)$val, 2, ',', '.');
    return e($val);
}

$title = 'Laporan';
require __DIR__ . '/includes/header.php';
?>
<h1>Laporan Penjualan</h1>

<div class="card no-print">
  <form method="get" class="filter">
    <label>Jenis
      <select name="mode">
        <option value="harian"  <?= $mode === 'harian'  ? 'selected' : '' ?>>Rekap Harian</option>
        <option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Rekap Bulanan</option>
        <option value="detail"  <?= $mode === 'detail'  ? 'selected' : '' ?>>Detail per Shift</option>
      </select>
    </label>
    <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
    <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn" href="?<?= e(http_build_query(['mode' => $mode, 'dari' => $dari, 'sampai' => $sampai, 'csv' => 1])) ?>">Unduh CSV</a>
    <a class="btn" href="?<?= e(http_build_query(['mode' => $mode, 'dari' => $dari, 'sampai' => $sampai, 'xls' => 1])) ?>">Unduh Excel</a>
    <button class="btn" type="button" onclick="window.print()">Cetak</button>
  </form>
</div>

<div class="card">
  <div class="print-title">
    <h2>Pertashop 3P.45207 &ndash; Laporan <?= $mode === 'detail' ? 'Detail per Shift' : ($mode === 'bulanan' ? 'Bulanan' : 'Harian') ?></h2>
    <p class="muted">Periode <?= e(date('d/m/Y', strtotime($dari))) ?> s/d <?= e(date('d/m/Y', strtotime($sampai))) ?></p>
  </div>
  <div class="table-wrap">
  <table>
    <thead><tr>
      <?php foreach ($head as $i => $h): ?><th class="<?= $i === 0 || ($mode === 'detail' && $i < 4) ? '' : 'num' ?>"><?= e($h) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <?php $i = 0; foreach ($r as $k => $v): ?>
          <td class="<?= ($i === 0 || ($mode === 'detail' && $i < 4)) ? '' : 'num' ?> <?= $k === 'selisih' && abs($v) > 0.5 ? 'neg' : '' ?>"><?= fmt_cell($k, $v) ?></td>
        <?php $i++; endforeach; ?>
      </tr>
    <?php endforeach; if (!$rows): ?>
      <tr><td colspan="<?= count($head) ?>" class="muted">Tidak ada data pada periode ini.</td></tr>
    <?php endif; ?>
    </tbody>
    <?php if ($rows): ?>
    <tfoot><tr>
      <th colspan="<?= $mode === 'detail' ? 6 : 2 ?>">Total</th>
      <th class="num"><?= number_format($tot['tera'], 2, ',', '.') ?></th>
      <th class="num"><?= number_format($tot['liter'], 2, ',', '.') ?></th>
      <th class="num"><?= rupiah($tot['seharusnya']) ?></th>
      <th class="num"><?= rupiah($tot['uang']) ?></th>
      <th class="num"><?= rupiah($tot['selisih']) ?></th>
    </tr></tfoot>
    <?php endif; ?>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>