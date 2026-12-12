<?php

require_once '../config/koneksi.php';
require_once '../config/session.php';
requirePenghuni();

$tagihan_id = intval($_GET['tagihan_id'] ?? 0);
$user_id    = $_SESSION['user_id'];
$error      = '';
$success    = '';

// Validasi tagihan milik penghuni ini
$tagihan = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT t.* FROM tagihan t
     JOIN penghuni p ON t.penghuni_id = p.id
     WHERE t.id = $tagihan_id AND p.user_id = $user_id AND t.status = 'belum_bayar'
     LIMIT 1"));

if (!$tagihan) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah = intval($_POST['jumlah'] ?? 0);

    if ($jumlah <= 0) {
        $error = "Jumlah pembayaran tidak valid.";
    } elseif (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== 0) {
        $error = "Bukti transfer wajib diupload.";
    } else {
        $file     = $_FILES['bukti'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array($ext, $allowed)) {
            $error = "Format file harus JPG, PNG, atau PDF.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran file maksimal 2MB.";
        } else {
            $filename   = 'bukti_' . $user_id . '_' . time() . '.' . $ext;
            $upload_dir = '../uploads/bukti/';
            $upload_path = $upload_dir . $filename;

            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $jumlah_esc  = mysqli_real_escape_string($conn, $jumlah);
                $file_esc    = mysqli_real_escape_string($conn, 'uploads/bukti/' . $filename);

                mysqli_query($conn,
                    "INSERT INTO pembayaran (tagihan_id, jumlah, bukti_transfer, status)
                     VALUES ($tagihan_id, $jumlah_esc, '$file_esc', 'pending')");

                mysqli_query($conn,
                    "UPDATE tagihan SET status='menunggu_konfirmasi' WHERE id=$tagihan_id");

                $success = "Bukti pembayaran berhasil dikirim! Menunggu konfirmasi admin.";
            } else {
                $error = "Gagal mengupload file. Coba lagi.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Upload Bukti Bayar — Sistem Kos</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>
<div class="container">
    <h1>Upload Bukti Pembayaran</h1>
    <p>Tagihan bulan <strong><?= $tagihan['bulan_tagihan'] ?></strong> —
       Total: <strong>Rp <?= number_format($tagihan['total'], 0, ',', '.') ?></strong></p>

    <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?> <a href="dashboard.php">Kembali</a></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" enctype="multipart/form-data" class="form-card">
        <div class="form-group">
            <label>Jumlah Dibayar (Rp)</label>
            <input type="number" name="jumlah" value="<?= $tagihan['total'] ?>" required min="1">
        </div>
        <div class="form-group">
            <label>Bukti Transfer (JPG/PNG/PDF, maks 2MB)</label>
            <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required>
        </div>
        <button type="submit" class="btn btn-primary">Kirim Bukti</button>
        <a href="dashboard.php" class="btn btn-secondary">Batal</a>
    </form>
    <?php endif; ?>
</div>
</body>
</html>
