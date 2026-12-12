<?php
/* admin/laporan/keuangan.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$tahun = intval($_GET['tahun'] ?? date('Y'));

// Pemasukan per bulan (12 bulan dalam tahun dipilih)
$bulan_data = [];
for ($i = 1; $i <= 12; $i++) {
    $bln = sprintf('%04d-%02d', $tahun, $i);
    $row = mysqli_fetch_assoc(mysqli_query($conn,
      "SELECT COALESCE(SUM(total),0) total, COUNT(*) jml FROM tagihan WHERE bulan_tagihan='$bln' AND status='lunas'"));
    $bulan_data[$i] = ['total'=>(int)$row['total'], 'jml'=>(int)$row['jml'], 'label'=>date('M', mktime(0,0,0,$i,1))];
}

$total_tahun  = array_sum(array_column($bulan_data,'total'));
$total_lunas  = array_sum(array_column($bulan_data,'jml'));
$max_val      = max(array_column($bulan_data,'total')) ?: 1;

// Rangkuman per bulan
$rekap = mysqli_query($conn,
  "SELECT t.bulan_tagihan,
    COUNT(*) total_tagihan,
    SUM(t.status='lunas') lunas,
    SUM(t.status='belum_bayar') belum,
    SUM(t.status='menunggu_konfirmasi') menunggu,
    COALESCE(SUM(CASE WHEN t.status='lunas' THEN t.total ELSE 0 END),0) pemasukan
   FROM tagihan t
   WHERE t.bulan_tagihan LIKE '$tahun-%'
   GROUP BY t.bulan_tagihan ORDER BY t.bulan_tagihan DESC");

$tahun_list = [];
$yr_res = mysqli_query($conn,"SELECT DISTINCT LEFT(bulan_tagihan,4) yr FROM tagihan ORDER BY yr DESC");
while($r=mysqli_fetch_assoc($yr_res)) $tahun_list[]=$r['yr'];
if(!in_array($tahun,$tahun_list)) $tahun_list[]=$tahun;
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Keuangan — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header flex-between">
    <div><h1>Laporan Keuangan</h1><p>Rekap pemasukan sewa per bulan.</p></div>
    <form method="GET" style="display:flex;gap:8px;align-items:center">
      <select class="form-control" name="tahun" style="width:auto">
        <?php foreach($tahun_list as $y): ?>
        <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
    </form>
  </div>

  <!-- Ringkasan tahun -->
  <div class="stats-grid mb-24" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card green">
      <div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div>
      <div class="stat-label">Total pemasukan <?= $tahun ?></div>
      <div class="stat-value" style="font-size:17px">Rp <?= number_format($total_tahun,0,',','.') ?></div>
    </div>
    <div class="stat-card teal">
      <div class="stat-icon"><i class="fa-solid fa-receipt"></i></div>
      <div class="stat-label">Tagihan lunas</div>
      <div class="stat-value"><?= $total_lunas ?></div>
    </div>
    <div class="stat-card purple">
      <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
      <div class="stat-label">Rata-rata per bulan</div>
      <div class="stat-value" style="font-size:17px">Rp <?= number_format($total_tahun/12,0,',','.') ?></div>
    </div>
  </div>

  <!-- Bar chart PHP murni -->
  <div class="card mb-24">
    <div class="card-header"><h3>Grafik pemasukan bulanan <?= $tahun ?></h3></div>
    <div class="card-body">
      <div style="display:flex;align-items:flex-end;gap:6px;height:180px;padding:0 8px">
        <?php foreach($bulan_data as $i=>$d):
          $h = $max_val > 0 ? round(($d['total']/$max_val)*150) : 0;
          $is_cur = date('Y')==$tahun && date('n')==$i;
        ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px">
          <?php if($d['total']>0): ?>
          <div class="text-sm" style="font-size:10px;color:var(--text-muted);white-space:nowrap">
            <?= number_format($d['total']/1000000,1) ?>jt
          </div>
          <?php else: ?><div style="height:14px"></div><?php endif; ?>
          <div style="width:100%;height:<?= $h ?>px;background:<?= $is_cur?'var(--purple)':($d['total']>0?'#A7C7B5':'var(--bg2)') ?>;border-radius:4px 4px 0 0;min-height:4px;transition:height .3s"></div>
          <div class="text-sm" style="font-size:10px;color:var(--text-muted)"><?= $d['label'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:16px;margin-top:12px;font-size:11px;color:var(--text-muted)">
        <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;background:var(--purple);border-radius:2px;display:inline-block"></span>Bulan ini</span>
        <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;background:#A7C7B5;border-radius:2px;display:inline-block"></span>Ada pemasukan</span>
        <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;background:var(--bg2);border-radius:2px;display:inline-block"></span>Kosong</span>
      </div>
    </div>
  </div>

  <!-- Tabel rekap per bulan -->
  <div class="section-header"><h2>Rekap per bulan</h2>
    <button onclick="window.print()" class="btn btn-sm"><i class="fa-solid fa-print"></i> Cetak</button>
  </div>
  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Bulan</th><th>Total tagihan</th><th>Lunas</th><th>Menunggu</th><th>Belum bayar</th><th>Pemasukan</th></tr></thead>
      <tbody>
      <?php while($r=mysqli_fetch_assoc($rekap)): ?>
      <tr>
        <td style="font-weight:500"><?= date('F Y',strtotime($r['bulan_tagihan'].'-01')) ?></td>
        <td><?= $r['total_tagihan'] ?></td>
        <td><span class="badge badge-success"><?= $r['lunas'] ?></span></td>
        <td><span class="badge badge-warning"><?= $r['menunggu'] ?></span></td>
        <td><span class="badge badge-danger"><?= $r['belum'] ?></span></td>
        <td style="font-weight:500;color:var(--success)">Rp <?= number_format($r['pemasukan'],0,',','.') ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
      <tfoot>
        <tr style="background:var(--bg2)">
          <td colspan="5" style="font-weight:600;padding:10px 16px">Total <?= $tahun ?></td>
          <td style="font-weight:700;color:var(--success);padding:10px 16px">Rp <?= number_format($total_tahun,0,',','.') ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div></div></body></html>
