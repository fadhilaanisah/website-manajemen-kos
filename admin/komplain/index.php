<?php
/* admin/komplain/index.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE kom.status='".mysqli_real_escape_string($conn,$filter)."'" : '';
$list   = mysqli_query($conn,
  "SELECT kom.*, u.nama, k.nomor_kamar FROM komplain kom
   JOIN penghuni p ON kom.penghuni_id=p.id
   JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   $where ORDER BY kom.created_at DESC");

$cnt = ['pending'=>0,'diproses'=>0,'selesai'=>0];
$all = mysqli_query($conn,"SELECT status,COUNT(*) n FROM komplain GROUP BY status");
while ($r = mysqli_fetch_assoc($all)) $cnt[$r['status']] = $r['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Komplain — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header"><h1>Kelola Komplain</h1><p>Pantau dan tangani keluhan dari penghuni.</p></div>

  <?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i>Status komplain berhasil diperbarui.</div>
  <?php endif; ?>

  <div class="stats-grid mb-24" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card red"><div class="stat-icon"><i class="fa-solid fa-clock"></i></div><div class="stat-label">Pending</div><div class="stat-value"><?= $cnt['pending'] ?></div></div>
    <div class="stat-card amber"><div class="stat-icon"><i class="fa-solid fa-wrench"></i></div><div class="stat-label">Diproses</div><div class="stat-value"><?= $cnt['diproses'] ?></div></div>
    <div class="stat-card green"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat-label">Selesai</div><div class="stat-value"><?= $cnt['selesai'] ?></div></div>
  </div>

  <div class="flex-between mb-12">
    <div style="display:flex;gap:8px">
      <a href="index.php" class="btn btn-sm <?= !$filter?'btn-primary':'' ?>">Semua</a>
      <a href="?status=diproses" class="btn btn-sm <?= $filter==='diproses'?'btn-primary':'' ?>">Diproses</a>
      <a href="?status=selesai"  class="btn btn-sm <?= $filter==='selesai'?'btn-primary':'' ?>">Selesai</a>
    </div>
  </div>

  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Penghuni</th><th>Kamar</th><th>Judul</th><th>Deskripsi</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($k = mysqli_fetch_assoc($list)):
        $bs=['pending'=>'badge-secondary','diproses'=>'badge-info','selesai'=>'badge-success'];
      ?>
      <tr>
        <td><?= htmlspecialchars($k['nama']) ?></td>
        <td><span class="badge badge-info"><?= $k['nomor_kamar'] ?></span></td>
        <td style="font-weight:500"><?= htmlspecialchars($k['judul']) ?></td>
        <td class="text-sm text-muted" style="max-width:200px"><?= htmlspecialchars(substr($k['deskripsi'],0,70)) ?>...</td>
        <td><span class="badge <?= $bs[$k['status']] ?>"><?= ucfirst($k['status']) ?></span></td>
        <td class="text-sm"><?= date('d M Y', strtotime($k['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:6px">
            <?php if ($k['status']==='pending'): ?>
            <a href="tangani.php?id=<?= $k['id'] ?>&aksi=proses" class="btn btn-sm"><i class="fa-solid fa-wrench"></i> Proses</a>
            <?php endif; ?>
            <?php if ($k['status']==='diproses'): ?>
            <a href="tangani.php?id=<?= $k['id'] ?>&aksi=selesai" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Selesai</a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if (mysqli_num_rows($list)===0): ?>
      <tr><td colspan="7"><div class="empty-state"><i class="fa-regular fa-face-smile"></i><p>Tidak ada komplain</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div></div></body></html>
