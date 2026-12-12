<?php
/* admin/penghuni/index.php — Daftar semua penghuni */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    // Soft delete: set status = keluar
    mysqli_query($conn, "UPDATE penghuni SET status='keluar', tgl_keluar=CURDATE() WHERE id=$id");
    // Bebaskan kamar
    $p = mysqli_fetch_assoc(mysqli_query($conn,"SELECT kamar_id FROM penghuni WHERE id=$id"));
    if ($p) mysqli_query($conn,"UPDATE kamar SET status='tersedia' WHERE id={$p['kamar_id']}");
    header("Location: index.php?success=hapus"); exit;
}

$filter = $_GET['status'] ?? 'aktif';
$where  = $filter !== 'semua' ? "WHERE p.status='".mysqli_real_escape_string($conn,$filter)."'" : '';

$penghuni = mysqli_query($conn,
  "SELECT p.*, u.nama, u.email, k.nomor_kamar, k.tipe, k.harga_per_bulan
   FROM penghuni p
   JOIN users u ON p.user_id=u.id
   JOIN kamar k ON p.kamar_id=k.id
   $where ORDER BY p.status ASC, u.nama ASC");

$total_aktif  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM penghuni WHERE status='aktif'"))['n'];
$total_keluar = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM penghuni WHERE status='keluar'"))['n'];
$success_msg  = ['hapus'=>'Penghuni berhasil dinonaktifkan.','tambah'=>'Penghuni berhasil ditambah.','edit'=>'Data penghuni berhasil diperbarui.'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Penghuni — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h1>Data Penghuni</h1>
    <p>Kelola data penghuni aktif dan riwayat penghuni.</p>
  </div>

  <?php if (isset($_GET['success']) && isset($success_msg[$_GET['success']])): ?>
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><?= $success_msg[$_GET['success']] ?></div>
  <?php endif; ?>

  <!-- Stats mini -->
  <div class="stats-grid mb-24" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card teal"><div class="stat-icon"><i class="fa-solid fa-users"></i></div><div class="stat-label">Penghuni aktif</div><div class="stat-value"><?= $total_aktif ?></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:var(--bg2);color:var(--text-muted)"><i class="fa-solid fa-user-minus"></i></div><div class="stat-label">Sudah keluar</div><div class="stat-value"><?= $total_keluar ?></div></div>
    <div class="stat-card purple"><div class="stat-icon"><i class="fa-solid fa-users-line"></i></div><div class="stat-label">Total tercatat</div><div class="stat-value"><?= $total_aktif + $total_keluar ?></div></div>
  </div>

  <!-- Filter + tambah -->
  <div class="flex-between mb-12">
    <div style="display:flex;gap:8px">
      <a href="?status=aktif"  class="btn btn-sm <?= $filter==='aktif' ?'btn-primary':'' ?>">Aktif (<?= $total_aktif ?>)</a>
      <a href="?status=keluar" class="btn btn-sm <?= $filter==='keluar'?'btn-primary':'' ?>">Keluar (<?= $total_keluar ?>)</a>
      <a href="?status=semua"  class="btn btn-sm <?= $filter==='semua' ?'btn-primary':'' ?>">Semua</a>
    </div>
    <a href="tambah.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Tambah penghuni</a>
  </div>

  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Nama</th><th>Email</th><th>Kamar</th><th>No. HP</th><th>Tgl Masuk</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($p = mysqli_fetch_assoc($penghuni)): ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar sm"><?= strtoupper(substr($p['nama'],0,1)) ?></div>
            <span><?= htmlspecialchars($p['nama']) ?></span>
          </div>
        </td>
        <td class="text-muted text-sm"><?= htmlspecialchars($p['email']) ?></td>
        <td>
          <span class="badge badge-info"><?= $p['nomor_kamar'] ?></span>
          <div class="text-sm text-muted" style="margin-top:3px"><?= ucfirst($p['tipe']) ?> · Rp <?= number_format($p['harga_per_bulan'],0,',','.') ?></div>
        </td>
        <td class="text-sm"><?= htmlspecialchars($p['no_hp']) ?></td>
        <td class="text-sm"><?= date('d M Y', strtotime($p['tgl_masuk'])) ?></td>
        <td><span class="badge <?= $p['status']==='aktif'?'badge-success':'badge-secondary' ?>"><?= ucfirst($p['status']) ?></span></td>
        <td>
          <div style="display:flex;gap:6px">
            <a href="detail.php?id=<?= $p['id'] ?>" class="btn btn-sm"><i class="fa-solid fa-eye"></i> Detail</a>
            <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-sm"><i class="fa-solid fa-pen"></i></a>
            <?php if ($p['status'] === 'aktif'): ?>
            <a href="?hapus=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Tandai penghuni ini sudah keluar?')">
               <i class="fa-solid fa-right-from-bracket"></i></a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if (mysqli_num_rows($penghuni) === 0): ?>
      <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-users"></i><p>Tidak ada penghuni ditemukan</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div></div></body></html>
