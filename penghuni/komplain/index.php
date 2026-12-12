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
  "SELECT k.*, u2.nama ditangani_nama FROM komplain k
   LEFT JOIN users u2 ON k.ditangani_oleh=u2.id
   WHERE k.penghuni_id=$pid $where ORDER BY k.created_at DESC");

$cnt_pending  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE penghuni_id=$pid AND status='pending'"))['n'];
$cnt_proses   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE penghuni_id=$pid AND status='diproses'"))['n'];
$cnt_selesai  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE penghuni_id=$pid AND status='selesai'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Komplain Saya — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header flex-between">
    <div><h1>Komplain Saya</h1><p>Riwayat laporan keluhan kamu.</p></div>
    <a href="buat.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Buat komplain</a>
  </div>

  <div class="stats-grid mb-24" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card red"><div class="stat-icon"><i class="fa-solid fa-clock"></i></div><div class="stat-label">Pending</div><div class="stat-value"><?= $cnt_pending ?></div></div>
    <div class="stat-card amber"><div class="stat-icon"><i class="fa-solid fa-wrench"></i></div><div class="stat-label">Diproses</div><div class="stat-value"><?= $cnt_proses ?></div></div>
    <div class="stat-card green"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat-label">Selesai</div><div class="stat-value"><?= $cnt_selesai ?></div></div>
  </div>

  <!-- Filter -->
  <div style="display:flex;gap:8px;margin-bottom:16px">
    <a href="index.php"          class="btn btn-sm <?= !$filter?'btn-primary':'' ?>">Semua</a>
    <a href="?status=pending"    class="btn btn-sm <?= $filter==='pending'?'btn-primary':'' ?>">Pending</a>
    <a href="?status=diproses"   class="btn btn-sm <?= $filter==='diproses'?'btn-primary':'' ?>">Diproses</a>
    <a href="?status=selesai"    class="btn btn-sm <?= $filter==='selesai'?'btn-primary':'' ?>">Selesai</a>
  </div>

  <div class="card">
    <?php if(mysqli_num_rows($list)>0): ?>
    <table class="table-wrap">
      <thead><tr><th>Judul</th><th>Deskripsi</th><th>Status</th><th>Ditangani oleh</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php
      $bs=['pending'=>'badge-secondary','diproses'=>'badge-info','selesai'=>'badge-success'];
      while($k=mysqli_fetch_assoc($list)): ?>
      <tr>
        <td style="font-weight:500"><?= htmlspecialchars($k['judul']) ?></td>
        <td class="text-sm text-muted" style="max-width:220px"><?= htmlspecialchars(substr($k['deskripsi'],0,80)) ?>...</td>
        <td>
          <span class="badge <?= $bs[$k['status']] ?>"><?= ucfirst($k['status']) ?></span>
        </td>
        <td class="text-sm">
          <?php if($k['ditangani_nama']): ?>
            <i class="fa-solid fa-user-shield" style="color:var(--text-muted)"></i> <?= htmlspecialchars($k['ditangani_nama']) ?>
          <?php else: ?>
            <span class="text-muted">Belum ditangani</span>
          <?php endif; ?>
        </td>
        <td class="text-sm text-muted"><?= date('d M Y',strtotime($k['created_at'])) ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fa-regular fa-face-smile"></i>
      <p>Belum ada komplain yang diajukan</p>
      <a href="buat.php" class="btn btn-primary btn-sm" style="margin-top:12px"><i class="fa-solid fa-plus"></i> Buat komplain baru</a>
    </div>
    <?php endif; ?>
  </div>
</div></div></body></html>
