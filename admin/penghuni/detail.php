<?php
/* admin/penghuni/detail.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
$p  = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT p.*, u.nama, u.email, k.nomor_kamar, k.tipe, k.harga_per_bulan, k.fasilitas
   FROM penghuni p JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   WHERE p.id=$id LIMIT 1"));
if (!$p) { header("Location: index.php"); exit; }

$tagihan  = mysqli_query($conn, "SELECT * FROM tagihan WHERE penghuni_id=$id ORDER BY bulan_tagihan DESC LIMIT 12");
$komplain = mysqli_query($conn, "SELECT * FROM komplain WHERE penghuni_id=$id ORDER BY created_at DESC LIMIT 10");
$total_t  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id=$id"))['n'];
$lunas_t  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id=$id AND status='lunas'"))['n'];
$total_bayar = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE penghuni_id=$id AND status='lunas'"))['n'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Penghuni — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header flex-between">
    <div>
      <h1>Detail Penghuni</h1>
      <p><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali</a></p>
    </div>
    <div style="display:flex;gap:8px">
      <a href="edit.php?id=<?= $id ?>" class="btn btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
      <?php if ($p['status']==='aktif'): ?>
      <a href="index.php?hapus=<?= $id ?>" class="btn btn-sm btn-danger"
         onclick="return confirm('Tandai penghuni ini sudah keluar?')">
         <i class="fa-solid fa-right-from-bracket"></i> Keluarkan</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Profile card -->
  <div class="two-col mb-24">
    <div class="card card-body">
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px">
        <div class="avatar" style="width:52px;height:52px;font-size:18px"><?= strtoupper(substr($p['nama'],0,1)) ?></div>
        <div>
          <div style="font-size:16px;font-weight:600"><?= htmlspecialchars($p['nama']) ?></div>
          <div class="text-sm text-muted"><?= htmlspecialchars($p['email']) ?></div>
          <span class="badge <?= $p['status']==='aktif'?'badge-success':'badge-secondary' ?>" style="margin-top:4px"><?= ucfirst($p['status']) ?></span>
        </div>
      </div>
      <div class="info-row"><span class="info-key">No. KTP</span><span class="info-val"><?= htmlspecialchars($p['no_ktp'] ?? 'Belum dicatat') ?></span></div>
      <div class="info-row"><span class="info-key">No. HP</span><span class="info-val"><?= htmlspecialchars($p['no_hp']) ?></span></div>
      <div class="info-row"><span class="info-key">Tanggal masuk</span><span class="info-val"><?= date('d M Y', strtotime($p['tgl_masuk'])) ?></span></div>
      <?php if ($p['tgl_keluar']): ?>
      <div class="info-row"><span class="info-key">Tanggal keluar</span><span class="info-val"><?= date('d M Y', strtotime($p['tgl_keluar'])) ?></span></div>
      <?php endif; ?>
    </div>

    <div class="card card-body">
      <div style="font-size:13px;font-weight:600;margin-bottom:12px">Info kamar & statistik</div>
      <div class="info-row"><span class="info-key">Kamar</span><span class="badge badge-info"><?= $p['nomor_kamar'] ?></span></div>
      <div class="info-row"><span class="info-key">Tipe</span><span class="info-val"><?= ucfirst($p['tipe']) ?></span></div>
      <div class="info-row"><span class="info-key">Harga/bulan</span><span class="info-val">Rp <?= number_format($p['harga_per_bulan'],0,',','.') ?></span></div>
      <div class="info-row"><span class="info-key">Fasilitas</span><span class="info-val text-sm"><?= htmlspecialchars($p['fasilitas']) ?></span></div>
      <hr style="border:0;border-top:0.5px solid var(--border);margin:12px 0">
      <div class="info-row"><span class="info-key">Total tagihan</span><span class="info-val"><?= $total_t ?> bulan</span></div>
      <div class="info-row"><span class="info-key">Sudah lunas</span><span class="info-val"><?= $lunas_t ?> bulan</span></div>
      <div class="info-row"><span class="info-key">Total terbayar</span><span class="info-val" style="color:var(--success)">Rp <?= number_format($total_bayar,0,',','.') ?></span></div>
      <?php $pct = $total_t > 0 ? round(($lunas_t/$total_t)*100) : 0; ?>
      <div style="margin-top:10px">
        <div class="flex-between mb-8"><span class="text-sm text-muted">Ketepatan bayar</span><span style="font-size:13px;font-weight:600"><?= $pct ?>%</span></div>
        <div class="progress"><div class="progress-bar <?= $pct>=80?'green':($pct>=50?'amber':'red') ?>" style="width:<?= $pct ?>%"></div></div>
      </div>
    </div>
  </div>

  <!-- Riwayat tagihan -->
  <div class="section-header"><h2>Riwayat tagihan</h2>
    <a href="../tagihan/buat.php?penghuni_id=<?= $id ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Buat tagihan</a>
  </div>
  <div class="card mb-24">
    <?php if (mysqli_num_rows($tagihan) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Bulan</th><th>Total</th><th>Status</th><th>Jatuh tempo</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($t = mysqli_fetch_assoc($tagihan)):
        $bs=['belum_bayar'=>'badge-danger','menunggu_konfirmasi'=>'badge-warning','lunas'=>'badge-success'];
        $bl=['belum_bayar'=>'Belum bayar','menunggu_konfirmasi'=>'Menunggu','lunas'=>'Lunas'];
      ?>
      <tr>
        <td><?= $t['bulan_tagihan'] ?></td>
        <td>Rp <?= number_format($t['total'],0,',','.') ?></td>
        <td><span class="badge <?= $bs[$t['status']] ?>"><?= $bl[$t['status']] ?></span></td>
        <td><?= date('d M Y', strtotime($t['jatuh_tempo'])) ?></td>
        <td><?php if ($t['status']==='menunggu_konfirmasi'): ?>
          <a href="../tagihan/konfirmasi.php?id=<?= $t['id'] ?>&aksi=konfirmasi" class="btn btn-sm btn-success btn-sm"><i class="fa-solid fa-check"></i> Konfirmasi</a>
        <?php endif; ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fa-regular fa-folder-open"></i><p>Belum ada tagihan</p></div>
    <?php endif; ?>
  </div>

  <!-- Komplain -->
  <div class="section-header"><h2>Riwayat komplain</h2></div>
  <div class="card">
    <?php if (mysqli_num_rows($komplain) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Judul</th><th>Deskripsi</th><th>Status</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php while ($k = mysqli_fetch_assoc($komplain)):
        $bs=['pending'=>'badge-secondary','diproses'=>'badge-info','selesai'=>'badge-success'];
      ?>
      <tr>
        <td><?= htmlspecialchars($k['judul']) ?></td>
        <td class="text-sm text-muted" style="max-width:200px"><?= htmlspecialchars(substr($k['deskripsi'],0,80)) ?>...</td>
        <td><span class="badge <?= $bs[$k['status']] ?>"><?= ucfirst($k['status']) ?></span></td>
        <td class="text-sm"><?= date('d M Y', strtotime($k['created_at'])) ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fa-regular fa-face-smile"></i><p>Tidak ada komplain</p></div>
    <?php endif; ?>
  </div>
</div></div></body></html>
