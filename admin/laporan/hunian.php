<?php
/* admin/laporan/hunian.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$total_kamar    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar"))['n'];
$terisi         = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar WHERE status='terisi'"))['n'];
$tersedia       = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar WHERE status='tersedia'"))['n'];
$maintenance    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar WHERE status='maintenance'"))['n'];
$pct_hunian     = $total_kamar > 0 ? round(($terisi/$total_kamar)*100) : 0;

// Per tipe
$per_tipe = mysqli_query($conn,
  "SELECT tipe,
    COUNT(*) total,
    SUM(status='terisi') terisi,
    SUM(status='tersedia') tersedia,
    SUM(harga_per_bulan) potensi
   FROM kamar GROUP BY tipe ORDER BY tipe");

// Detail kamar & penghuni
$detail = mysqli_query($conn,
  "SELECT k.*, p.id pen_id, u.nama pen_nama, p.tgl_masuk,
    DATEDIFF(CURDATE(), p.tgl_masuk) hari_huni
   FROM kamar k
   LEFT JOIN penghuni p ON k.id=p.kamar_id AND p.status='aktif'
   LEFT JOIN users u ON p.user_id=u.id
   ORDER BY k.nomor_kamar");

// Penghuni terlama
$terlama = mysqli_query($conn,
  "SELECT u.nama, k.nomor_kamar, p.tgl_masuk, DATEDIFF(CURDATE(),p.tgl_masuk) hari
   FROM penghuni p JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   WHERE p.status='aktif' ORDER BY p.tgl_masuk ASC LIMIT 5");

$potensi_max = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(harga_per_bulan),0) n FROM kamar"))['n'];
$potensi_real = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(harga_per_bulan),0) n FROM kamar WHERE status='terisi'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Hunian — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header flex-between">
    <div><h1>Laporan Hunian</h1><p>Tingkat hunian dan status kamar saat ini.</p></div>
    <button onclick="window.print()" class="btn btn-sm"><i class="fa-solid fa-print"></i> Cetak</button>
  </div>

  <!-- Stat utama -->
  <div class="stats-grid mb-24" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card purple">
      <div class="stat-icon"><i class="fa-solid fa-building"></i></div>
      <div class="stat-label">Total kamar</div><div class="stat-value"><?= $total_kamar ?></div>
    </div>
    <div class="stat-card red">
      <div class="stat-icon"><i class="fa-solid fa-door-closed"></i></div>
      <div class="stat-label">Terisi</div><div class="stat-value"><?= $terisi ?></div>
    </div>
    <div class="stat-card green">
      <div class="stat-icon"><i class="fa-solid fa-door-open"></i></div>
      <div class="stat-label">Tersedia</div><div class="stat-value"><?= $tersedia ?></div>
    </div>
    <div class="stat-card amber">
      <div class="stat-icon"><i class="fa-solid fa-wrench"></i></div>
      <div class="stat-label">Maintenance</div><div class="stat-value"><?= $maintenance ?></div>
    </div>
  </div>

  <div class="two-col mb-24">
    <!-- Tingkat hunian -->
    <div class="card card-body">
      <div style="font-size:14px;font-weight:600;margin-bottom:16px">Tingkat hunian</div>
      <!-- Donut simulasi pakai div -->
      <div style="display:flex;align-items:center;gap:24px">
        <div style="position:relative;width:100px;height:100px;flex-shrink:0">
          <svg width="100" height="100" viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="38" fill="none" stroke="var(--bg2)" stroke-width="12"/>
            <circle cx="50" cy="50" r="38" fill="none" stroke="var(--purple)" stroke-width="12"
              stroke-dasharray="<?= round($pct_hunian*2.389) ?> 239" stroke-linecap="round"
              transform="rotate(-90 50 50)"/>
            <text x="50" y="54" text-anchor="middle" style="font-size:16px;font-weight:700;fill:var(--color-text-primary)"><?= $pct_hunian ?>%</text>
          </svg>
        </div>
        <div style="flex:1">
          <div style="margin-bottom:10px">
            <div class="flex-between mb-8"><span class="text-sm">Terisi</span><span class="text-sm" style="font-weight:500"><?= $terisi ?>/<?= $total_kamar ?></span></div>
            <div class="progress"><div class="progress-bar" style="width:<?= $pct_hunian ?>%"></div></div>
          </div>
          <div>
            <div class="flex-between mb-8"><span class="text-sm text-muted">Potensi pendapatan</span></div>
            <div class="text-sm" style="color:var(--success);font-weight:600">Rp <?= number_format($potensi_real,0,',','.') ?> / bulan</div>
            <div class="text-sm text-muted">dari maks Rp <?= number_format($potensi_max,0,',','.') ?></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Per tipe -->
    <div class="card card-body">
      <div style="font-size:14px;font-weight:600;margin-bottom:14px">Hunian per tipe kamar</div>
      <?php mysqli_data_seek($per_tipe,0); while($t=mysqli_fetch_assoc($per_tipe)):
        $pct_t = $t['total']>0 ? round(($t['terisi']/$t['total'])*100) : 0;
      ?>
      <div style="margin-bottom:14px">
        <div class="flex-between mb-8">
          <span style="font-weight:500;font-size:13px"><?= ucfirst($t['tipe']) ?></span>
          <span class="text-sm text-muted"><?= $t['terisi'] ?>/<?= $t['total'] ?> terisi</span>
        </div>
        <div class="progress" style="height:8px">
          <div class="progress-bar <?= $pct_t>=80?'':'amber' ?>" style="width:<?= $pct_t ?>%"></div>
        </div>
        <div class="text-sm text-muted" style="margin-top:4px">Potensi Rp <?= number_format($t['potensi'],0,',','.') ?>/bulan</div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>

  <!-- Detail semua kamar -->
  <div class="section-header"><h2>Detail status kamar</h2></div>
  <div class="card mb-24">
    <table class="table-wrap">
      <thead><tr><th>No. Kamar</th><th>Tipe</th><th>Harga</th><th>Status</th><th>Penghuni</th><th>Lama huni</th></tr></thead>
      <tbody>
      <?php while($k=mysqli_fetch_assoc($detail)):
        $bs=['terisi'=>'badge-danger','tersedia'=>'badge-success','maintenance'=>'badge-warning'];
        $bl=['terisi'=>'Terisi','tersedia'=>'Tersedia','maintenance'=>'Maintenance'];
        $hari = $k['hari_huni'];
        $lama = $hari ? ($hari >= 365 ? floor($hari/365).' tahun '.floor(($hari%365)/30).' bln' : floor($hari/30).' bulan') : '—';
      ?>
      <tr>
        <td style="font-weight:600"><?= htmlspecialchars($k['nomor_kamar']) ?></td>
        <td><?= ucfirst($k['tipe']) ?></td>
        <td>Rp <?= number_format($k['harga_per_bulan'],0,',','.') ?></td>
        <td><span class="badge <?= $bs[$k['status']] ?>"><?= $bl[$k['status']] ?></span></td>
        <td><?= $k['pen_nama'] ? htmlspecialchars($k['pen_nama']) : '<span class="text-muted">—</span>' ?></td>
        <td class="text-sm text-muted"><?= $lama ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Penghuni terlama -->
  <div class="section-header"><h2>Penghuni terlama</h2></div>
  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Nama</th><th>Kamar</th><th>Sejak</th><th>Lama</th></tr></thead>
      <tbody>
      <?php while($r=mysqli_fetch_assoc($terlama)):
        $hari=$r['hari'];
        $lama=$hari>=365?floor($hari/365).' tahun '.floor(($hari%365)/30).' bulan':floor($hari/30).' bulan';
      ?>
      <tr>
        <td><?= htmlspecialchars($r['nama']) ?></td>
        <td><span class="badge badge-info"><?= $r['nomor_kamar'] ?></span></td>
        <td class="text-sm"><?= date('d M Y',strtotime($r['tgl_masuk'])) ?></td>
        <td class="text-sm text-muted"><?= $lama ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div></div></body></html>
