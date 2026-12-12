<?php

require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requirePenghuni();

$penghuni = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT id FROM penghuni WHERE user_id={$_SESSION['user_id']} AND status='aktif' LIMIT 1"));
if (!$penghuni) { header("Location: ../dashboard.php"); exit; }

$errors = []; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $desc  = trim($_POST['deskripsi'] ?? '');
    if (!$judul) $errors[] = "Judul wajib diisi.";
    if (!$desc)  $errors[] = "Deskripsi wajib diisi.";
    if (!$errors) {
        $j = mysqli_real_escape_string($conn, $judul);
        $d = mysqli_real_escape_string($conn, $desc);
        $p = $penghuni['id'];
        mysqli_query($conn,"INSERT INTO komplain (penghuni_id,judul,deskripsi,status) VALUES ($p,'$j','$d','pending')");
        $success = "Komplain berhasil dikirim! Admin akan segera menangani.";
    }
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Buat Komplain — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header"><h1>Buat Komplain</h1><p><a href="../dashboard.php"><i class="fa-solid fa-arrow-left"></i> Kembali</a></p></div>

  <?php if ($success): ?>
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><?= $success ?> <a href="../dashboard.php">Kembali ke dashboard</a></div>
  <?php else: ?>

  <?php if ($errors): ?>
  <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i>
    <?php foreach($errors as $e): ?><?= htmlspecialchars($e) ?><br><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="card" style="max-width:540px">
    <div class="card-header"><h3>Laporkan keluhan atau kerusakan</h3></div>
    <div class="card-body">
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Judul komplain <span class="req">*</span></label>
          <input class="form-control" type="text" name="judul"
                 value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>"
                 placeholder="Contoh: AC tidak dingin, kran bocor..." required>
        </div>
        <div class="form-group">
          <label class="form-label">Deskripsi <span class="req">*</span></label>
          <textarea class="form-control" name="deskripsi" rows="5"
                    placeholder="Jelaskan masalahnya secara detail: lokasi, kapan mulai terjadi, seberapa parah..."><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:10px">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Kirim komplain</button>
          <a href="../dashboard.php" class="btn">Batal</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div></div></body></html>
