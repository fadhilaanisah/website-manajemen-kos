<?php
/* admin/dashboard.php */
require_once '../config/koneksi.php';
require_once '../config/session.php';
requireAdmin();

$total_kamar    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM kamar"))['n'];
$kamar_tersedia = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM kamar WHERE status='tersedia'"))['n'];
$kamar_terisi   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM kamar WHERE status='terisi'"))['n'];
$total_penghuni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM penghuni WHERE status='aktif'"))['n'];
$bulan_ini      = date('Y-m');
$belum_bayar    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM tagihan WHERE bulan_tagihan='$bulan_ini' AND status='belum_bayar'"))['n'];
$pemasukan      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total),0) n FROM tagihan WHERE bulan_tagihan='$bulan_ini' AND status='lunas'"))['n'];
$komplain_open  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n FROM komplain WHERE status='pending'"))['n'];
$pending_applications = mysqli_fetch_assoc(
  mysqli_query($conn, "SELECT COUNT(*) AS n FROM permohonan_kamar WHERE status='pending'")
)['n'];

$pembayaran_pending = mysqli_query($conn,
  "SELECT u.nama, k.nomor_kamar, t.bulan_tagihan, t.total, t.id tid
   FROM tagihan t JOIN penghuni p ON t.penghuni_id=p.id
   JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   WHERE t.status='menunggu_konfirmasi' ORDER BY t.created_at ASC LIMIT 5");

$application_list = mysqli_query($conn,
  "SELECT a.id, a.nama, a.email, a.no_hp, a.tgl_masuk, a.created_at, k.nomor_kamar, k.tipe
   FROM permohonan_kamar a JOIN kamar k ON a.kamar_id=k.id
   WHERE a.status='pending' ORDER BY a.created_at ASC LIMIT 5");

$kamar_list = mysqli_query($conn, "SELECT * FROM kamar ORDER BY nomor_kamar LIMIT 8");
$komplain_list = mysqli_query($conn,
  "SELECT kom.*, u.nama, k.nomor_kamar FROM komplain kom
   JOIN penghuni p ON kom.penghuni_id=p.id
   JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   WHERE kom.status != 'selesai' ORDER BY kom.created_at ASC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin — Comfy Kos</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h1>Dashboard</h1>
    <p>Selamat datang kembali, Admin. Berikut ringkasan hari ini.</p>
  </div>

  <?php if ($pending_applications > 0): ?>
  <a class="dashboard-notice" href="permohonan/index.php">
    <span class="dashboard-notice-icon"><i class="fa-regular fa-bell"></i></span>
    <span><strong><?= (int)$pending_applications ?> pengajuan kamar baru</strong><small>Periksa data pemohon dan berikan keputusan.</small></span>
    <i class="fa-solid fa-arrow-right dashboard-notice-arrow"></i>
  </a>
  <?php endif; ?>

  <!-- Stat cards -->
  <div class="stats-grid">
    <div class="stat-card purple">
      <div class="stat-icon"><i class="fa-solid fa-building"></i></div>
      <div class="stat-label">Total kamar</div>
      <div class="stat-value"><?= $total_kamar ?></div>
      <div class="stat-sub"><?= $kamar_terisi ?> terisi · <?= $kamar_tersedia ?> tersedia</div>
    </div>
    <div class="stat-card teal">
      <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
      <div class="stat-label">Penghuni aktif</div>
      <div class="stat-value"><?= $total_penghuni ?></div>
      <div class="stat-sub">Bulan <?= date('F Y') ?></div>
    </div>
    <div class="stat-card green">
      <div class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
      <div class="stat-label">Pemasukan bulan ini</div>
      <div class="stat-value" style="font-size:16px">Rp <?= number_format($pemasukan,0,',','.') ?></div>
      <div class="stat-sub">Tagihan lunas</div>
    </div>
    <div class="stat-card amber">
      <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
      <div class="stat-label">Menunggu konfirmasi</div>
      <div class="stat-value"><?= mysqli_num_rows($pembayaran_pending) ?></div>
      <div class="stat-sub">Perlu ditindaklanjuti</div>
    </div>
    <div class="stat-card red">
      <div class="stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <div class="stat-label">Belum bayar</div>
      <div class="stat-value"><?= $belum_bayar ?></div>
      <div class="stat-sub">Bulan ini</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:var(--bg2);color:var(--text-muted)"><i class="fa-solid fa-comment-dots"></i></div>
      <div class="stat-label">Komplain pending</div>
      <div class="stat-value"><?= $komplain_open ?></div>
      <div class="stat-sub">Belum ditangani</div>
    </div>
    <a href="permohonan/index.php" class="stat-card application-stat">
      <div class="stat-icon"><i class="fa-solid fa-file-circle-check"></i></div>
      <div class="stat-label">Pengajuan kamar</div>
      <div class="stat-value"><?= (int)$pending_applications ?></div>
      <div class="stat-sub">Menunggu persetujuan</div>
    </a>
  </div>

  <!-- Status kamar -->
  <div class="section-header mb-12">
    <h2>Status kamar</h2>
    <a href="kamar/tambah.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Tambah kamar</a>
  </div>
  <div class="kamar-grid mb-24">
    <?php mysqli_data_seek($kamar_list, 0); while ($k = mysqli_fetch_assoc($kamar_list)):
      $status_badge = ['tersedia'=>'badge-success','terisi'=>'badge-danger','maintenance'=>'badge-warning'];
      $status_label = ['tersedia'=>'Tersedia','terisi'=>'Terisi','maintenance'=>'Maintenance'];
    ?>
    <a href="kamar/detail.php?id=<?= $k['id'] ?>" class="kamar-card <?= $k['status'] ?>">
      <div class="kamar-num"><?= htmlspecialchars($k['nomor_kamar']) ?></div>
      <div class="kamar-tipe"><?= ucfirst($k['tipe']) ?> · Rp <?= number_format($k['harga_per_bulan'],0,',','.') ?></div>
      <span class="badge <?= $status_badge[$k['status']] ?>"><?= $status_label[$k['status']] ?></span>
    </a>
    <?php endwhile; ?>
  </div>

  <div class="section-header">
    <h2>Pengajuan kamar baru</h2>
    <a href="permohonan/index.php" class="btn btn-sm">Lihat semua</a>
  </div>
  <div class="card mb-24 application-table-card">
    <table class="table-wrap">
      <thead><tr><th>Pemohon</th><th>Kamar</th><th>Tanggal masuk</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php if (mysqli_num_rows($application_list) > 0): ?>
        <?php while ($application = mysqli_fetch_assoc($application_list)): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($application['nama']) ?></strong>
            <div class="application-contact"><?= htmlspecialchars($application['email']) ?> · <?= htmlspecialchars($application['no_hp']) ?></div>
          </td>
          <td><?= htmlspecialchars($application['nomor_kamar']) ?> · <?= htmlspecialchars(ucfirst($application['tipe'])) ?></td>
          <td><?= date('d M Y', strtotime($application['tgl_masuk'])) ?></td>
          <td>
            <div class="application-actions">
              <form method="POST" action="permohonan/proses.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-success btn-sm" type="submit" data-confirm="Setujui pengajuan <?= htmlspecialchars($application['nama'], ENT_QUOTES) ?>?">
                  <i class="fa-solid fa-check"></i> Setujui
                </button>
              </form>
              <form method="POST" action="permohonan/proses.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-danger btn-sm" type="submit" data-confirm="Tolak pengajuan ini?">
                  <i class="fa-solid fa-xmark"></i> Tolak
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="4"><div class="empty-state"><i class="fa-regular fa-circle-check"></i><p>Tidak ada pengajuan baru</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pembayaran menunggu konfirmasi -->
  <div class="section-header">
    <h2>Pembayaran menunggu konfirmasi</h2>
    <a href="pembayaran/index.php" class="btn btn-sm">Lihat semua</a>
  </div>
  <div class="card mb-24">
    <?php mysqli_data_seek($pembayaran_pending, 0); if (mysqli_num_rows($pembayaran_pending) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Penghuni</th><th>Kamar</th><th>Bulan</th><th>Jumlah</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($row = mysqli_fetch_assoc($pembayaran_pending)): ?>
        <tr>
          <td><?= htmlspecialchars($row['nama']) ?></td>
          <td><span class="badge badge-secondary"><?= $row['nomor_kamar'] ?></span></td>
          <td><?= $row['bulan_tagihan'] ?></td>
          <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
          <td style="display:flex;gap:6px">
            <a href="tagihan/konfirmasi.php?id=<?= $row['tid'] ?>&aksi=konfirmasi" class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i> Konfirmasi</a>
            <a href="tagihan/konfirmasi.php?id=<?= $row['tid'] ?>&aksi=tolak" class="btn btn-danger btn-sm"><i class="fa-solid fa-xmark"></i> Tolak</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fa-regular fa-circle-check"></i>
      <p>Tidak ada pembayaran yang menunggu konfirmasi</p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Komplain terbaru -->
  <div class="section-header">
    <h2>Komplain terbaru</h2>
    <a href="komplain/index.php" class="btn btn-sm">Lihat semua</a>
  </div>
  <div class="card">
    <?php if (mysqli_num_rows($komplain_list) > 0): ?>
    <table class="table-wrap">
      <thead><tr><th>Penghuni</th><th>Kamar</th><th>Judul</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($row = mysqli_fetch_assoc($komplain_list)):
        $bs = ['pending'=>'badge-secondary','diproses'=>'badge-info','selesai'=>'badge-success'];
      ?>
        <tr>
          <td><?= htmlspecialchars($row['nama']) ?></td>
          <td><span class="badge badge-secondary"><?= $row['nomor_kamar'] ?></span></td>
          <td><?= htmlspecialchars($row['judul']) ?></td>
          <td><span class="badge <?= $bs[$row['status']] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
          <td><a href="komplain/tangani.php?id=<?= $row['id'] ?>" class="btn btn-sm">Tangani</a></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fa-regular fa-face-smile"></i><p>Tidak ada komplain yang masuk</p></div>
    <?php endif; ?>
  </div>

</div>
</div><?php /* tutup .main-content dan .wrapper dari navbar */ ?>
<script src="../assets/js/main.js"></script>
</body>
</html>
