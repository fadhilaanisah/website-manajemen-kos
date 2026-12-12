<?php
/* admin/laporan/index.php — Halaman utama laporan */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

// Data ringkas untuk preview card
$bulan_ini   = date('Y-m');
$tahun_ini   = date('Y');

$pemasukan_bulan = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE bulan_tagihan='$bulan_ini' AND status='lunas'"))['n'];
$pemasukan_tahun = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE bulan_tagihan LIKE '$tahun_ini-%' AND status='lunas'"))['n'];

$total_kamar = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar"))['n'];
$terisi      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM kamar WHERE status='terisi'"))['n'];
$pct_hunian  = $total_kamar > 0 ? round(($terisi/$total_kamar)*100) : 0;

$belum_bayar = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) n FROM tagihan WHERE bulan_tagihan='$bulan_ini' AND status='belum_bayar'"))['n'];
$total_komplain = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE status!='selesai'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h1>Laporan</h1>
    <p>Pilih jenis laporan yang ingin kamu lihat.</p>
  </div>

  <!-- 2 kartu laporan utama -->
  <div class="two-col mb-24">

    <!-- Laporan Keuangan -->
    <a href="keuangan.php" style="text-decoration:none">
      <div class="card card-body" style="cursor:pointer;transition:all .15s;border:0.5px solid var(--border)" 
           onmouseover="this.style.borderColor='var(--teal)';this.style.boxShadow='0 0 0 3px var(--teal-light)'"
           onmouseout="this.style.borderColor='';this.style.boxShadow=''">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
          <div style="width:48px;height:48px;background:var(--success-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--success);flex-shrink:0">
            <i class="fa-solid fa-chart-line"></i>
          </div>
          <div>
            <div style="font-size:15px;font-weight:600;color:var(--text)">Laporan Keuangan</div>
            <div class="text-sm text-muted">Pemasukan sewa per bulan & per tahun</div>
          </div>
          <i class="fa-solid fa-arrow-right" style="margin-left:auto;color:var(--text-muted)"></i>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div style="background:var(--bg);border-radius:var(--radius-md);padding:12px">
            <div class="text-sm text-muted">Bulan ini</div>
            <div style="font-size:15px;font-weight:600;color:var(--success);margin-top:2px">
              Rp <?= number_format($pemasukan_bulan,0,',','.') ?>
            </div>
          </div>
          <div style="background:var(--bg);border-radius:var(--radius-md);padding:12px">
            <div class="text-sm text-muted">Tahun <?= $tahun_ini ?></div>
            <div style="font-size:15px;font-weight:600;color:var(--success);margin-top:2px">
              Rp <?= number_format($pemasukan_tahun,0,',','.') ?>
            </div>
          </div>
        </div>
        <?php if($belum_bayar > 0): ?>
        <div class="alert alert-warning mb-0" style="margin-top:12px;padding:8px 12px;font-size:12px">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <?= $belum_bayar ?> tagihan bulan ini belum dibayar
        </div>
        <?php endif; ?>
      </div>
    </a>

    <!-- Laporan Hunian -->
    <a href="hunian.php" style="text-decoration:none">
      <div class="card card-body" style="cursor:pointer;transition:all .15s;border:0.5px solid var(--border)"
           onmouseover="this.style.borderColor='var(--teal)';this.style.boxShadow='0 0 0 3px var(--teal-light)'"
           onmouseout="this.style.borderColor='';this.style.boxShadow=''">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
          <div style="width:48px;height:48px;background:var(--purple-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--purple);flex-shrink:0">
            <i class="fa-solid fa-building"></i>
          </div>
          <div>
            <div style="font-size:15px;font-weight:600;color:var(--text)">Laporan Hunian</div>
            <div class="text-sm text-muted">Tingkat hunian & status kamar saat ini</div>
          </div>
          <i class="fa-solid fa-arrow-right" style="margin-left:auto;color:var(--text-muted)"></i>
        </div>
        <!-- Mini progress hunian -->
        <div style="margin-bottom:12px">
          <div class="flex-between mb-8">
            <span class="text-sm text-muted">Tingkat hunian</span>
            <span style="font-size:13px;font-weight:600"><?= $pct_hunian ?>%</span>
          </div>
          <div class="progress" style="height:8px">
            <div class="progress-bar <?= $pct_hunian>=80?'green':($pct_hunian>=50?'':'amber') ?>" style="width:<?= $pct_hunian ?>%"></div>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div style="background:var(--bg);border-radius:var(--radius-md);padding:12px">
            <div class="text-sm text-muted">Terisi</div>
            <div style="font-size:15px;font-weight:600;color:var(--danger);margin-top:2px"><?= $terisi ?> kamar</div>
          </div>
          <div style="background:var(--bg);border-radius:var(--radius-md);padding:12px">
            <div class="text-sm text-muted">Tersedia</div>
            <div style="font-size:15px;font-weight:600;color:var(--success);margin-top:2px"><?= $total_kamar-$terisi ?> kamar</div>
          </div>
        </div>
        <?php if($total_komplain > 0): ?>
        <div class="alert alert-danger mb-0" style="margin-top:12px;padding:8px 12px;font-size:12px">
          <i class="fa-solid fa-comment-dots"></i>
          <?= $total_komplain ?> komplain belum selesai
        </div>
        <?php endif; ?>
      </div>
    </a>

  </div>

  <!-- Info tambahan -->
  <div class="card card-body" style="background:var(--bg)">
    <div style="display:flex;align-items:center;gap:10px;color:var(--text-muted)">
      <i class="fa-solid fa-circle-info" style="font-size:16px;flex-shrink:0"></i>
      <span class="text-sm">
        Kedua laporan bisa dicetak langsung dari browser dengan tombol <strong>Cetak</strong> di masing-masing halaman.
        Sidebar akan otomatis disembunyikan saat mencetak.
      </span>
    </div>
  </div>

</div></div></body></html>
