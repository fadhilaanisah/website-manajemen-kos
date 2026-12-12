<?php

require_once 'config/koneksi.php';
require_once 'config/session.php';

$errors = [];
$submitted = isset($_GET['terkirim']);
$selected_room_id = (int)($_POST['kamar_id'] ?? $_GET['kamar_id'] ?? 0);
$data = [
    'nama' => trim($_POST['nama'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'no_hp' => trim($_POST['no_hp'] ?? ''),
    'tgl_masuk' => $_POST['tgl_masuk'] ?? date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir sudah tidak berlaku. Muat ulang halaman lalu coba kembali.';
    }
    if ($data['nama'] === '' || strlen($data['nama']) > 100) {
        $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (!preg_match('/^[0-9+()\\-\\s]{8,15}$/', $data['no_hp'])) {
        $errors[] = 'Nomor HP harus berisi 8–15 karakter angka.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }

    $entry_date = DateTime::createFromFormat('!Y-m-d', $data['tgl_masuk']);
    if (!$entry_date || $entry_date->format('Y-m-d') !== $data['tgl_masuk']) {
        $errors[] = 'Tanggal masuk tidak valid.';
    } elseif ($entry_date < new DateTime('today')) {
        $errors[] = 'Tanggal masuk tidak boleh sebelum hari ini.';
    }
    if ($selected_room_id < 1) {
        $errors[] = 'Pilih kamar yang ingin diajukan.';
    }

    if (!$errors) {
        mysqli_begin_transaction($conn);
        try {
            $room_stmt = mysqli_prepare($conn, "SELECT status FROM kamar WHERE id = ? FOR UPDATE");
            mysqli_stmt_bind_param($room_stmt, 'i', $selected_room_id);
            mysqli_stmt_execute($room_stmt);
            $room_result = mysqli_stmt_get_result($room_stmt);
            $room = mysqli_fetch_assoc($room_result);
            mysqli_stmt_close($room_stmt);

            if (!$room || $room['status'] !== 'tersedia') {
                mysqli_rollback($conn);
                $errors[] = 'Kamar tersebut baru saja terisi. Silakan pilih kamar lain.';
            } else {
                $email_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
                mysqli_stmt_bind_param($email_stmt, 's', $data['email']);
                mysqli_stmt_execute($email_stmt);
                $email_exists = mysqli_stmt_get_result($email_stmt);
                $has_account = mysqli_num_rows($email_exists) > 0;
                mysqli_stmt_close($email_stmt);

                $pending_stmt = mysqli_prepare($conn, "SELECT id FROM permohonan_kamar WHERE email = ? AND status = 'pending' LIMIT 1");
                mysqli_stmt_bind_param($pending_stmt, 's', $data['email']);
                mysqli_stmt_execute($pending_stmt);
                $pending_result = mysqli_stmt_get_result($pending_stmt);
                $has_pending_application = mysqli_num_rows($pending_result) > 0;
                mysqli_stmt_close($pending_stmt);

                if ($has_account) {
                    mysqli_rollback($conn);
                    $errors[] = 'Email ini sudah memiliki akun. Silakan masuk atau gunakan email lain.';
                } elseif ($has_pending_application) {
                    mysqli_rollback($conn);
                    $errors[] = 'Pengajuan dengan email ini masih menunggu persetujuan admin.';
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $insert_stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO permohonan_kamar (kamar_id, nama, email, password_hash, no_hp, tgl_masuk)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param(
                        $insert_stmt,
                        'isssss',
                        $selected_room_id,
                        $data['nama'],
                        $data['email'],
                        $password_hash,
                        $data['no_hp'],
                        $data['tgl_masuk']
                    );
                    mysqli_stmt_execute($insert_stmt);
                    mysqli_stmt_close($insert_stmt);
                    mysqli_commit($conn);
                    header('Location: daftar.php?terkirim=1');
                    exit;
                }
            }
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            error_log($e->getMessage());
            $errors[] = 'Pengajuan belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

$rooms_result = mysqli_query(
    $conn,
    "SELECT id, nomor_kamar, tipe, harga_per_bulan, fasilitas
     FROM kamar WHERE status = 'tersedia' ORDER BY harga_per_bulan, nomor_kamar"
);
$rooms = [];
while ($room = mysqli_fetch_assoc($rooms_result)) {
    $rooms[] = $room;
}

$selected_room = null;
foreach ($rooms as $room) {
    if ((int)$room['id'] === $selected_room_id) {
        $selected_room = $room;
        break;
    }
}
if ($selected_room_id > 0 && !$selected_room && !$errors && !$submitted) {
    $errors[] = 'Kamar yang dipilih tidak lagi tersedia. Silakan pilih kamar lain.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ajukan Kamar — Comfy Kos</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="signup-page">
  <a class="signup-back" href="login.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke login</a>

  <div class="signup-shell">
    <header class="signup-header">
      <a class="signup-brand" href="login.php">
        <span class="signup-brand-icon"><i class="fa-solid fa-house"></i></span>
        <span>comfy<span>kos</span></span>
      </a>
      <p class="signup-eyebrow">MULAI CERITA BARU</p>
      <h1>Temukan kamar<br>nyaman untukmu.</h1>
      <p class="signup-intro">Pilih kamar yang tersedia, kirim pengajuan, dan tunggu persetujuan admin.</p>
    </header>

    <div class="signup-content">
      <?php if ($submitted): ?>
      <div class="alert alert-success" role="status">
        <i class="fa-solid fa-circle-check"></i>
        <div>Pengajuan berhasil dikirim. Admin akan meninjau data kamu. Akun dapat digunakan untuk login setelah pengajuan disetujui.</div>
      </div>
      <?php endif; ?>

      <?php if ($errors): ?>
      <div class="alert alert-danger" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?php foreach ($errors as $error): ?><?= htmlspecialchars($error) ?><br><?php endforeach; ?></div>
      </div>
      <?php endif; ?>

      <section class="signup-rooms" aria-labelledby="available-rooms-title">
        <div class="signup-section-heading">
          <div>
            <p class="signup-section-kicker">PILIHAN HUNIAN</p>
            <h2 id="available-rooms-title">Kamar tersedia</h2>
          </div>
          <span class="room-count"><?= count($rooms) ?> kamar</span>
        </div>

        <?php if ($rooms): ?>
        <div class="signup-room-list">
          <?php foreach ($rooms as $room): ?>
          <article class="signup-room-card<?= $selected_room_id === (int)$room['id'] ? ' selected' : '' ?>">
            <div class="signup-room-icon"><i class="fa-solid fa-door-open"></i></div>
            <div class="signup-room-details">
              <div class="signup-room-title">
                <h3>Kamar <?= htmlspecialchars($room['nomor_kamar']) ?></h3>
                <span class="badge badge-success">Tersedia</span>
              </div>
              <p><?= htmlspecialchars(ucfirst($room['tipe'])) ?> · <?= htmlspecialchars($room['fasilitas'] ?? 'Fasilitas nyaman') ?></p>
              <strong>Rp <?= number_format($room['harga_per_bulan'], 0, ',', '.') ?><small> / bulan</small></strong>
            </div>
            <a class="btn <?= $selected_room_id === (int)$room['id'] ? 'btn-primary' : '' ?> btn-sm"
               href="daftar.php?kamar_id=<?= (int)$room['id'] ?>#form-ajukan">
              <?= $selected_room_id === (int)$room['id'] ? 'Dipilih' : 'Ajukan' ?>
            </a>
          </article>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state signup-empty">
          <i class="fa-solid fa-house-circle-xmark"></i>
          <p>Belum ada kamar tersedia saat ini.</p>
          <span>Coba cek kembali nanti atau hubungi admin.</span>
        </div>
        <?php endif; ?>
      </section>

      <section class="signup-form-section" id="form-ajukan" aria-labelledby="application-form-title">
        <div class="signup-section-heading">
          <div>
            <p class="signup-section-kicker">LANGKAH TERAKHIR</p>
            <h2 id="application-form-title">Data pengajuan</h2>
          </div>
        </div>

        <?php if ($selected_room): ?>
        <div class="selected-room-note">
          <i class="fa-solid fa-key"></i>
          <span>Mengajukan <strong>Kamar <?= htmlspecialchars($selected_room['nomor_kamar']) ?></strong> · <?= htmlspecialchars(ucfirst($selected_room['tipe'])) ?></span>
        </div>
        <form method="POST" class="signup-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
          <input type="hidden" name="kamar_id" value="<?= (int)$selected_room['id'] ?>">

          <div class="form-group">
            <label class="form-label" for="nama">Nama lengkap</label>
            <input class="form-control" id="nama" name="nama" type="text" maxlength="100"
                   value="<?= htmlspecialchars($data['nama']) ?>" autocomplete="name" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" id="email" name="email" type="email" maxlength="100"
                     value="<?= htmlspecialchars($data['email']) ?>" autocomplete="email" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="no_hp">No. HP</label>
              <input class="form-control" id="no_hp" name="no_hp" type="tel" maxlength="15"
                     value="<?= htmlspecialchars($data['no_hp']) ?>" autocomplete="tel" placeholder="08xxxxxxxxxx" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="tgl_masuk">Tanggal masuk</label>
              <input class="form-control" id="tgl_masuk" name="tgl_masuk" type="date"
                     min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($data['tgl_masuk']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="password">Buat password</label>
              <input class="form-control" id="password" name="password" type="password" minlength="6"
                     autocomplete="new-password" placeholder="Minimal 6 karakter" required>
            </div>
          </div>
          <p class="form-hint signup-password-hint">Password ini dipakai untuk login setelah pengajuan disetujui.</p>
          <button type="submit" class="login-submit">
            Kirim pengajuan <i class="fa-solid fa-arrow-right"></i>
          </button>
        </form>
        <?php else: ?>
        <div class="signup-form-placeholder">
          <i class="fa-regular fa-hand-pointer"></i>
          <p>Pilih kamar yang tersedia untuk mulai mengisi pengajuan.</p>
        </div>
        <?php endif; ?>
      </section>

      <p class="signup-login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </div>
  </div>
</main>
</body>
</html>
