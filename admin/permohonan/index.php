<?php

require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$applications = mysqli_query(
    $conn,
    "SELECT a.*, k.nomor_kamar, k.tipe, k.harga_per_bulan
     FROM permohonan_kamar a
     JOIN kamar k ON k.id = a.kamar_id
     ORDER BY FIELD(a.status, 'pending', 'disetujui', 'ditolak'), a.created_at DESC"
);
$pending_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM permohonan_kamar WHERE status = 'pending'")
)['total'];

$success_messages = [
    'approved' => 'Pengajuan disetujui. Akun penghuni dan tagihan awal sudah dibuat.',
    'rejected' => 'Pengajuan ditolak.',
];
$success = $success_messages[$_GET['success'] ?? ''] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Permohonan Kamar — Comfy Kos</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-header">
    <h1>Permohonan kamar</h1>
    <p>Tinjau calon penghuni dan kelola pengajuan kamar.</p>
  </div>

  <?php if ($success): ?>
  <div class="alert alert-success" role="status"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-danger" role="alert"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="application-summary mb-24">
    <span class="application-summary-icon"><i class="fa-regular fa-bell"></i></span>
    <div>
      <strong><?= (int)$pending_count ?> pengajuan menunggu</strong>
      <p>Penghuni baru akan dibuat setelah pengajuan disetujui.</p>
    </div>
  </div>

  <div class="card application-table-card">
    <table class="table-wrap">
      <thead>
        <tr>
          <th>Pemohon</th>
          <th>Kamar</th>
          <th>Tanggal masuk</th>
          <th>Diajukan</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (mysqli_num_rows($applications) > 0): ?>
        <?php while ($application = mysqli_fetch_assoc($applications)): ?>
        <?php
          $status_badges = ['pending' => 'badge-warning', 'disetujui' => 'badge-success', 'ditolak' => 'badge-secondary'];
          $status_labels = ['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
        ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($application['nama']) ?></strong>
            <div class="application-contact"><?= htmlspecialchars($application['email']) ?> · <?= htmlspecialchars($application['no_hp']) ?></div>
          </td>
          <td>
            <strong><?= htmlspecialchars($application['nomor_kamar']) ?></strong>
            <div class="application-contact"><?= htmlspecialchars(ucfirst($application['tipe'])) ?> · Rp <?= number_format($application['harga_per_bulan'], 0, ',', '.') ?>/bln</div>
          </td>
          <td><?= date('d M Y', strtotime($application['tgl_masuk'])) ?></td>
          <td><?= date('d M Y', strtotime($application['created_at'])) ?></td>
          <td><span class="badge <?= $status_badges[$application['status']] ?>"><?= $status_labels[$application['status']] ?></span></td>
          <td>
            <?php if ($application['status'] === 'pending'): ?>
            <div class="application-actions">
              <form method="POST" action="proses.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-success btn-sm" type="submit" data-confirm="Setujui pengajuan <?= htmlspecialchars($application['nama'], ENT_QUOTES) ?>?">
                  <i class="fa-solid fa-check"></i> Setujui
                </button>
              </form>
              <form method="POST" action="proses.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-danger btn-sm" type="submit" data-confirm="Tolak pengajuan ini?">
                  <i class="fa-solid fa-xmark"></i> Tolak
                </button>
              </form>
            </div>
            <?php else: ?>
            <span class="text-sm text-muted"><?= $application['processed_at'] ? date('d M Y', strtotime($application['processed_at'])) : '—' ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-folder-open"></i><p>Belum ada pengajuan kamar.</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</div>
<script src="../../assets/js/main.js"></script>
</body>
</html>
