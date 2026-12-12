<?php
/* admin/tagihan/konfirmasi.php — Konfirmasi / tolak pembayaran */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$id    = intval($_GET['id'] ?? 0);
$aksi  = $_GET['aksi'] ?? '';
$admin = $_SESSION['user_id'];

if (!in_array($aksi, ['konfirmasi','tolak']) || !$id) {
    header("Location: index.php"); exit;
}

$tagihan = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT t.*, u.nama, k.nomor_kamar FROM tagihan t
   JOIN penghuni p ON t.penghuni_id=p.id
   JOIN users u ON p.user_id=u.id
   JOIN kamar k ON p.kamar_id=k.id
   WHERE t.id=$id LIMIT 1"));
if (!$tagihan) { header("Location: index.php"); exit; }

if ($aksi === 'konfirmasi') {
    mysqli_query($conn, "UPDATE tagihan SET status='lunas' WHERE id=$id");
    mysqli_query($conn, "UPDATE pembayaran SET status='dikonfirmasi', dikonfirmasi_oleh=$admin WHERE tagihan_id=$id AND status='pending'");
    $msg = "Pembayaran berhasil dikonfirmasi!";
} else {
    mysqli_query($conn, "UPDATE tagihan SET status='belum_bayar' WHERE id=$id");
    mysqli_query($conn, "UPDATE pembayaran SET status='ditolak' WHERE tagihan_id=$id AND status='pending'");
    $msg = "Pembayaran ditolak. Penghuni perlu upload ulang bukti.";
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><title>Konfirmasi Pembayaran — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="card" style="max-width:440px;margin:40px auto;text-align:center">
    <div class="card-body" style="padding:32px">
      <div style="width:56px;height:56px;border-radius:50%;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-size:26px;background:<?= $aksi==='konfirmasi'?'var(--success-light)':'var(--danger-light)' ?>;color:<?= $aksi==='konfirmasi'?'var(--success)':'var(--danger)' ?>">
        <i class="fa-solid fa-<?= $aksi==='konfirmasi'?'circle-check':'circle-xmark' ?>"></i>
      </div>
      <h2 style="font-size:17px;margin-bottom:8px"><?= $aksi==='konfirmasi'?'Pembayaran Dikonfirmasi':'Pembayaran Ditolak' ?></h2>
      <p class="text-muted text-sm" style="margin-bottom:20px"><?= $msg ?></p>
      <div class="card" style="text-align:left;margin-bottom:20px">
        <div class="card-body" style="padding:12px 16px">
          <div class="info-row"><span class="info-key">Penghuni</span><span class="info-val"><?= htmlspecialchars($tagihan['nama']) ?></span></div>
          <div class="info-row"><span class="info-key">Kamar</span><span class="info-val"><?= $tagihan['nomor_kamar'] ?></span></div>
          <div class="info-row"><span class="info-key">Bulan</span><span class="info-val"><?= $tagihan['bulan_tagihan'] ?></span></div>
          <div class="info-row"><span class="info-key">Total</span><span class="info-val">Rp <?= number_format($tagihan['total'],0,',','.') ?></span></div>
        </div>
      </div>
      <a href="../dashboard.php" class="btn btn-primary w-100" style="justify-content:center"><i class="fa-solid fa-gauge"></i> Kembali ke dashboard</a>
    </div>
  </div>
</div></div></body></html>
