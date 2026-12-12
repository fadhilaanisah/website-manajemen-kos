<?php

require_once '../config/koneksi.php';
require_once '../config/session.php';
requirePenghuni();

$uid     = $_SESSION['user_id'];
$penghuni = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT p.*, k.nomor_kamar, k.tipe, k.harga_per_bulan, k.fasilitas
   FROM penghuni p JOIN kamar k ON p.kamar_id=k.id
   WHERE p.user_id=$uid AND p.status='aktif' LIMIT 1"));

$bulan_ini = date('Y-m');
$tagihan   = $penghuni ? mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT * FROM tagihan WHERE penghuni_id={$penghuni['id']} AND bulan_tagihan='$bulan_ini' LIMIT 1")) : null;

$riwayat  = $penghuni ? mysqli_query($conn,
  "SELECT * FROM tagihan WHERE penghuni_id={$penghuni['id']} ORDER BY bulan_tagihan DESC LIMIT 6") : null;

$komplain = $penghuni ? mysqli_query($conn,
  "SELECT * FROM komplain WHERE penghuni_id={$penghuni['id']} ORDER BY created_at DESC LIMIT 5") : null;

$total_tagihan = $penghuni ? mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) n FROM tagihan WHERE penghuni_id={$penghuni['id']}"))['n'] : 0;
$total_lunas   = $penghuni ? mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) n FROM tagihan WHERE penghuni_id={$penghuni['id']} AND status='lunas'"))['n'] : 0;
$pct_tepat = $total_tagihan > 0 ? round(($total_lunas / $total_tagihan) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — Comfy Kos</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h1>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!</h1>
    <p>Berikut informasi kamar dan tagihan kamu bulan ini.</p>
  </div>

  <?php if ($penghuni): ?>
  <div class="two-col mb-24">
    <!-- Info kamar -->
    <div class="card card-body">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
        <div style="width:40px;height:40px;background:var(--purple-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--purple)">
          <i class="fa-solid fa-door-open"></i>
        </div>
        <div>
          <div style="font-size:14px;font-weight:600">Kamar <?= htmlspecialchars($penghuni['nomor_kamar']) ?></div>
          <div class="text-sm text-muted">Aktif sejak <?= date('d M Y', strtotime($penghuni['tgl_masuk'])) ?></div>
        </div>
      </div>
      <div class="info-row"><span class="info-key">Tipe</span><span class="info-val"><?= ucfirst($penghuni['tipe']) ?></span></div>
      <div class="info-row"><span class="info-key">Harga/bulan</span><span class="info-val">Rp <?= number_format($penghuni['harga_per_bulan'],0,',','.') ?></span></div>
      <div class="info-row"><span class="info-key">Fasilitas</span><span class="info-val" style="text-align:right;font-size:12px"><?= htmlspecialchars($penghuni['fasilitas']) ?></span></div>
      <div class="info-row"><span class="info-key">Status</span><span class="badge badge-success">Aktif</span></div>
    </div>

    <!-- Tagihan bulan ini -->
    <div class="card card-body">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
        <div style="width:40px;height:40px;background:var(--teal-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--teal)">
          <i class="fa-solid fa-receipt"></i>
        </div>
        <div>
          <div style="font-size:14px;font-weight:600">Tagihan <?= date('F Y') ?></div>
          <?php if ($tagihan): ?>
          <div class="text-sm text-muted">Jatuh tempo <?= date('d M Y', strtotime($tagihan['jatuh_tempo'])) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($tagihan): ?>
        <div class="info-row"><span class="info-key">Total</span><span class="info-val">Rp <?= number_format($tagihan['total'],0,',','.') ?></span></div>
        <div class="info-row"><span class="info-key">Status</span>
          <?php
            $bs = ['belum_bayar'=>'badge-danger','menunggu_konfirmasi'=>'badge-warning','lunas'=>'badge-success'];
            $bl = ['belum_bayar'=>'Belum bayar','menunggu_konfirmasi'=>'Menunggu konfirmasi','lunas'=>'Lunas'];
          ?>
          <span class="badge <?= $bs[$tagihan['status']] ?>"><?= $bl[$tagihan['status']] ?></span>
        </div>
        <?php if ($tagihan['status'] === 'belum_bayar'): ?>
        <a href="upload_bukti.php?tagihan_id=<?= $tagihan['id'] ?>" class="btn btn-primary w-100" style="justify-content:center;margin-top:14px">
          <i class="fa-solid fa-upload"></i> Bayar sekarang
        </a>
        <?php elseif ($tagihan['status'] === 'menunggu_konfirmasi'): ?>
        <div class="alert alert-warning mb-0" style="margin-top:14px">
          <i class="fa-solid fa-clock"></i> Bukti dikirim, menunggu konfirmasi admin
        </div>
        <?php else: ?>
        <div class="alert alert-success mb-0" style="margin-top:14px">
          <i class="fa-solid fa-circle-check"></i> Pembayaran bulan ini sudah dikonfirmasi
        </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty-state" style="padding:20px 0">
          <i class="fa-regular fa-file" style="font-size:24px"></i>
          <p>Tagihan bulan ini belum dibuat</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Riwayat tagihan -->
  <div class="section-header">
    <h2>Riwayat tagihan</h2>
    <a href="tagihan/index.php" class="btn btn-sm">Lihat semua</a>
  </div>
  <div class="card mb-24">
    <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Bulan</th><th>Total</th><th>Status</th><th>Jatuh tempo</th></tr></thead>
      <tbody>
      <?php while ($row = mysqli_fetch_assoc($riwayat)):
        $bs = ['belum_bayar'=>'badge-danger','menunggu_konfirmasi'=>'badge-warning','lunas'=>'badge-success'];
        $bl = ['belum_bayar'=>'Belum bayar','menunggu_konfirmasi'=>'Menunggu','lunas'=>'Lunas'];
      ?>
        <tr>
          <td><?= $row['bulan_tagihan'] ?></td>
          <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
          <td><span class="badge <?= $bs[$row['status']] ?>"><?= $bl[$row['status']] ?></span></td>
          <td><?= date('d M Y', strtotime($row['jatuh_tempo'])) ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fa-regular fa-folder-open"></i><p>Belum ada riwayat tagihan</p></div>
    <?php endif; ?>
  </div>

  <!-- Komplain -->
  <div class="section-header">
    <h2>Komplain saya</h2>
    <a href="komplain/buat.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Buat komplain</a>
  </div>
  <div class="card mb-24">
    <?php if ($komplain && mysqli_num_rows($komplain) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Judul</th><th>Status</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php while ($row = mysqli_fetch_assoc($komplain)):
        $bs = ['pending'=>'badge-secondary','diproses'=>'badge-info','selesai'=>'badge-success'];
      ?>
        <tr>
          <td><?= htmlspecialchars($row['judul']) ?></td>
          <td><span class="badge <?= $bs[$row['status']] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fa-regular fa-face-smile"></i><p>Belum ada komplain yang diajukan</p></div>
    <?php endif; ?>
  </div>

  <!-- Progress pembayaran -->
  <div class="card card-body">
    <div class="flex-between mb-8">
      <span style="font-size:13px;font-weight:500">Ketepatan bayar</span>
      <span style="font-size:14px;font-weight:600;color:<?= $pct_tepat >= 80 ? 'var(--success)' : ($pct_tepat >= 50 ? 'var(--warning)' : 'var(--danger)') ?>"><?= $pct_tepat ?>%</span>
    </div>
    <div class="progress">
      <div class="progress-bar <?= $pct_tepat >= 80 ? 'green' : ($pct_tepat >= 50 ? 'amber' : 'red') ?>" style="width:<?= $pct_tepat ?>%"></div>
    </div>
    <p class="text-sm text-muted mt-16"><?= $total_lunas ?> dari <?= $total_tagihan ?> tagihan dibayar tepat waktu</p>
  </div>

  <?php else: ?>
  <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i> Akun kamu belum terhubung ke kamar. Hubungi admin.</div>
  <?php endif; ?>

</div>
</div>
</body>
</html>
