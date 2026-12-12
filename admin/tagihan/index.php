<?php
/* admin/tagihan/index.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$filter_status = $_GET['status'] ?? '';
$filter_bulan  = $_GET['bulan']  ?? date('Y-m');
$where = "WHERE t.bulan_tagihan='".mysqli_real_escape_string($conn,$filter_bulan)."'";
if ($filter_status) $where .= " AND t.status='".mysqli_real_escape_string($conn,$filter_status)."'";

$list = mysqli_query($conn,
  "SELECT t.*, u.nama, k.nomor_kamar FROM tagihan t
   JOIN penghuni p ON t.penghuni_id=p.id
   JOIN users u ON p.user_id=u.id
   JOIN kamar k ON p.kamar_id=k.id
   $where ORDER BY k.nomor_kamar ASC");

$bln  = mysqli_real_escape_string($conn, $filter_bulan);
$stat = ['belum_bayar'=>0,'menunggu_konfirmasi'=>0,'lunas'=>0];
$res  = mysqli_query($conn,"SELECT status,COUNT(*) n FROM tagihan WHERE bulan_tagihan='$bln' GROUP BY status");
while($r=mysqli_fetch_assoc($res)) $stat[$r['status']]=$r['n'];
$total_pemasukan = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE bulan_tagihan='$bln' AND status='lunas'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tagihan — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header flex-between">
    <div><h1>Manajemen Tagihan</h1><p>Kelola tagihan sewa per bulan.</p></div>
    <a href="buat.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Buat tagihan</a>
  </div>

  <!-- Filter bulan -->
  <form method="GET" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end">
    <div class="form-group mb-0">
      <label class="form-label">Bulan</label>
      <input class="form-control" type="month" name="bulan" value="<?= htmlspecialchars($filter_bulan) ?>">
    </div>
    <div class="form-group mb-0">
      <label class="form-label">Status</label>
      <select class="form-control" name="status">
        <option value="">Semua status</option>
        <option value="belum_bayar" <?= $filter_status==='belum_bayar'?'selected':'' ?>>Belum bayar</option>
        <option value="menunggu_konfirmasi" <?= $filter_status==='menunggu_konfirmasi'?'selected':'' ?>>Menunggu konfirmasi</option>
        <option value="lunas" <?= $filter_status==='lunas'?'selected':'' ?>>Lunas</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm" style="margin-bottom:1px"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
    <a href="index.php" class="btn btn-sm" style="margin-bottom:1px">Reset</a>
  </form>

  <!-- Stat mini -->
  <div class="stats-grid mb-24" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card red"><div class="stat-icon"><i class="fa-solid fa-clock"></i></div><div class="stat-label">Belum bayar</div><div class="stat-value"><?= $stat['belum_bayar'] ?></div></div>
    <div class="stat-card amber"><div class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></div><div class="stat-label">Menunggu konfirmasi</div><div class="stat-value"><?= $stat['menunggu_konfirmasi'] ?></div></div>
    <div class="stat-card green"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat-label">Lunas</div><div class="stat-value"><?= $stat['lunas'] ?></div></div>
    <div class="stat-card teal"><div class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></div><div class="stat-label">Total pemasukan</div><div class="stat-value" style="font-size:16px">Rp <?= number_format($total_pemasukan,0,',','.') ?></div></div>
  </div>

  <div class="card">
    <table class="table-wrap">
      <thead><tr><th>Penghuni</th><th>Kamar</th><th>Bulan</th><th>Total</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php
      $bs=['belum_bayar'=>'badge-danger','menunggu_konfirmasi'=>'badge-warning','lunas'=>'badge-success'];
      $bl=['belum_bayar'=>'Belum bayar','menunggu_konfirmasi'=>'Menunggu','lunas'=>'Lunas'];
      while($row=mysqli_fetch_assoc($list)): ?>
      <tr>
        <td><?= htmlspecialchars($row['nama']) ?></td>
        <td><span class="badge badge-info"><?= $row['nomor_kamar'] ?></span></td>
        <td><?= $row['bulan_tagihan'] ?></td>
        <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
        <td class="text-sm"><?= date('d M Y',strtotime($row['jatuh_tempo'])) ?></td>
        <td><span class="badge <?= $bs[$row['status']] ?>"><?= $bl[$row['status']] ?></span></td>
        <td>
          <?php if($row['status']==='menunggu_konfirmasi'): ?>
          <div style="display:flex;gap:6px">
            <a href="konfirmasi.php?id=<?= $row['id'] ?>&aksi=konfirmasi" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Konfirmasi</a>
            <a href="konfirmasi.php?id=<?= $row['id'] ?>&aksi=tolak" class="btn btn-sm btn-danger"><i class="fa-solid fa-xmark"></i></a>
          </div>
          <?php elseif($row['status']==='lunas'): ?>
          <span class="text-sm text-muted">—</span>
          <?php else: ?>
          <span class="badge badge-secondary text-sm">Belum ada bukti</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if(mysqli_num_rows($list)===0): ?>
      <tr><td colspan="7"><div class="empty-state"><i class="fa-regular fa-folder-open"></i><p>Tidak ada tagihan untuk bulan ini</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div></div></body></html>
