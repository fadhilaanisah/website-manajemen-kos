<?php

require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requirePenghuni();

$uid     = $_SESSION['user_id'];
$penghuni = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT p.id FROM penghuni p WHERE p.user_id=$uid AND p.status='aktif' LIMIT 1"));
if (!$penghuni) { header("Location: ../dashboard.php"); exit; }
$pid = $penghuni['id'];

$filter = $_GET['status'] ?? '';
$where  = $filter ? "AND status='".mysqli_real_escape_string($conn,$filter)."'" : '';
$list   = mysqli_query($conn,
  "SELECT * FROM tagihan WHERE penghuni_id=$pid $where ORDER BY bulan_tagihan DESC");

$stat_lunas  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id=$pid AND status='lunas'"))['n'];
$stat_belum  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id=$pid AND status='belum_bayar'"))['n'];
$stat_tunggu = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id=$pid AND status='menunggu_konfirmasi'"))['n'];
$total_bayar = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE penghuni_id=$pid AND status='lunas'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tagihan Saya — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header"><h1>Tagihan Saya</h1><p>Riwayat dan status tagihan sewa kamu.</p></div>

  <div class="stats-grid mb-24" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card green"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat-label">Lunas</div><div class="stat-value"><?= $stat_lunas ?></div></div>
    <div class="stat-card amber"><div class="stat-icon"><i class="fa-solid fa-clock"></i></div><div class="stat-label">Menunggu konfirmasi</div><div class="stat-value"><?= $stat_tunggu ?></div></div>
    <div class="stat-card red"><div class="stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="stat-label">Belum bayar</div><div class="stat-value"><?= $stat_belum ?></div></div>
    <div class="stat-card teal"><div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div><div class="stat-label">Total sudah dibayar</div><div class="stat-value" style="font-size:15px">Rp <?= number_format($total_bayar,0,',','.') ?></div></div>
  </div>

  <!-- Filter -->
  <div style="display:flex;gap:8px;margin-bottom:16px">
    <a href="index.php"                  class="btn btn-sm <?= !$filter?'btn-primary':'' ?>">Semua</a>
    <a href="?status=belum_bayar"        class="btn btn-sm <?= $filter==='belum_bayar'?'btn-primary':'' ?>">Belum bayar</a>
    <a href="?status=menunggu_konfirmasi" class="btn btn-sm <?= $filter==='menunggu_konfirmasi'?'btn-primary':'' ?>">Menunggu</a>
    <a href="?status=lunas"              class="btn btn-sm <?= $filter==='lunas'?'btn-primary':'' ?>">Lunas</a>
  </div>

  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Bulan</th><th>Total</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php
      $bs=['belum_bayar'=>'badge-danger','menunggu_konfirmasi'=>'badge-warning','lunas'=>'badge-success'];
      $bl=['belum_bayar'=>'Belum bayar','menunggu_konfirmasi'=>'Menunggu konfirmasi','lunas'=>'Lunas'];
      while($row=mysqli_fetch_assoc($list)):
        $lewat = strtotime($row['jatuh_tempo']) < time() && $row['status']==='belum_bayar';
      ?>
      <tr>
        <td style="font-weight:500"><?= date('F Y',strtotime($row['bulan_tagihan'].'-01')) ?></td>
        <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
        <td>
          <span class="text-sm <?= $lewat?'':'text-muted' ?>" style="<?= $lewat?'color:var(--danger);font-weight:500':'' ?>">
            <?= date('d M Y',strtotime($row['jatuh_tempo'])) ?>
            <?= $lewat ? ' <span class="badge badge-danger" style="font-size:10px">Terlambat</span>' : '' ?>
          </span>
        </td>
        <td><span class="badge <?= $bs[$row['status']] ?>"><?= $bl[$row['status']] ?></span></td>
        <td>
          <?php if($row['status']==='belum_bayar'): ?>
          <a href="../upload_bukti.php?tagihan_id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-upload"></i> Bayar sekarang
          </a>
          <?php elseif($row['status']==='menunggu_konfirmasi'): ?>
          <span class="text-sm text-muted"><i class="fa-solid fa-hourglass-half"></i> Menunggu admin</span>
          <?php else: ?>
          <span class="text-sm" style="color:var(--success)"><i class="fa-solid fa-circle-check"></i> Lunas</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if(mysqli_num_rows($list)===0): ?>
      <tr><td colspan="5"><div class="empty-state"><i class="fa-regular fa-folder-open"></i><p>Belum ada tagihan</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div></div></body></html>
