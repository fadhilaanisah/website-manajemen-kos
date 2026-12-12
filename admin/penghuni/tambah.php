<?php
/* admin/penghuni/tambah.php — Tambah penghuni baru + buat akun user */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$errors = [];
$data   = ['nama'=>'','email'=>'','no_ktp'=>'','no_hp'=>'','kamar_id'=>'','tgl_masuk'=>date('Y-m-d')];

// Kamar tersedia
$kamar_list = mysqli_query($conn, "SELECT * FROM kamar WHERE status='tersedia' ORDER BY nomor_kamar");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama'      => trim($_POST['nama'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'password'  => $_POST['password'] ?? '',
        'no_ktp'    => trim($_POST['no_ktp'] ?? ''),
        'no_hp'     => trim($_POST['no_hp'] ?? ''),
        'kamar_id'  => intval($_POST['kamar_id'] ?? 0),
        'tgl_masuk' => $_POST['tgl_masuk'] ?? date('Y-m-d'),
    ];

    if (!$data['nama'])     $errors[] = "Nama wajib diisi.";
    if (!$data['email'])    $errors[] = "Email wajib diisi.";
    if (strlen($data['password']) < 6) $errors[] = "Password minimal 6 karakter.";
    if (!$data['no_ktp'])   $errors[] = "No. KTP wajib diisi.";
    if (!$data['no_hp'])    $errors[] = "No. HP wajib diisi.";
    if (!$data['kamar_id']) $errors[] = "Pilih kamar terlebih dahulu.";

    if (!$errors) {
        $email_safe = mysqli_real_escape_string($conn, $data['email']);
        if (mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM users WHERE email='$email_safe' LIMIT 1")))
            $errors[] = "Email sudah terdaftar.";
        $ktp_safe = mysqli_real_escape_string($conn, $data['no_ktp']);
        if (mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM penghuni WHERE no_ktp='$ktp_safe' LIMIT 1")))
            $errors[] = "No. KTP sudah terdaftar.";
    }

    if (!$errors) {
        mysqli_begin_transaction($conn);
        try {
            // Buat akun user
            $nama_s  = mysqli_real_escape_string($conn, $data['nama']);
            $email_s = mysqli_real_escape_string($conn, $data['email']);
            $pass_h  = password_hash($data['password'], PASSWORD_BCRYPT);
            mysqli_query($conn, "INSERT INTO users (nama,email,password,role) VALUES ('$nama_s','$email_s','$pass_h','penghuni')");
            $user_id = mysqli_insert_id($conn);

            // Buat data penghuni
            $ktp_s  = mysqli_real_escape_string($conn, $data['no_ktp']);
            $hp_s   = mysqli_real_escape_string($conn, $data['no_hp']);
            $kid    = $data['kamar_id'];
            $tgl_s  = mysqli_real_escape_string($conn, $data['tgl_masuk']);
            mysqli_query($conn, "INSERT INTO penghuni (user_id,kamar_id,no_ktp,no_hp,tgl_masuk,status)
                                 VALUES ($user_id,$kid,'$ktp_s','$hp_s','$tgl_s','aktif')");

            // Update status kamar
            mysqli_query($conn, "UPDATE kamar SET status='terisi' WHERE id=$kid");

            // Buat tagihan bulan pertama
            $bulan = date('Y-m', strtotime($data['tgl_masuk']));
            $harga = mysqli_fetch_assoc(mysqli_query($conn,"SELECT harga_per_bulan FROM kamar WHERE id=$kid"))['harga_per_bulan'];
            $pen_id = mysqli_insert_id($conn);
            // (penghuni_id dari insert terakhir — ambil dari tabel)
            $pen_row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM penghuni WHERE user_id=$user_id LIMIT 1"));
            $pen_id  = $pen_row['id'];
            $jatuh   = date('Y-m-10', strtotime($data['tgl_masuk']));
            mysqli_query($conn, "INSERT INTO tagihan (penghuni_id,bulan_tagihan,total,status,jatuh_tempo)
                                 VALUES ($pen_id,'$bulan',$harga,'belum_bayar','$jatuh')");

            mysqli_commit($conn);
            header("Location: index.php?success=tambah"); exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Terjadi kesalahan sistem. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tambah Penghuni — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header">
    <h1>Tambah Penghuni</h1>
    <p><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar penghuni</a></p>
  </div>

  <?php if ($errors): ?>
  <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i>
    <div><?php foreach($errors as $e): ?><?= htmlspecialchars($e) ?><br><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <div class="card" style="max-width:620px">
    <div class="card-header"><h3>Data penghuni baru</h3></div>
    <div class="card-body">
      <form method="POST">

        <div class="alert alert-info mb-16"><i class="fa-solid fa-circle-info"></i>
          Sistem akan otomatis membuat akun login dan tagihan bulan pertama untuk penghuni ini.
        </div>

        <div style="font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:.5px">
          Akun login penghuni
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nama lengkap <span class="req">*</span></label>
            <input class="form-control" type="text" name="nama"
                   value="<?= htmlspecialchars($data['nama']) ?>" placeholder="Rina Wulandari" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input class="form-control" type="email" name="email"
                   value="<?= htmlspecialchars($data['email']) ?>" placeholder="rina@gmail.com" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password <span class="req">*</span></label>
          <input class="form-control" type="text" name="password" placeholder="Minimal 6 karakter">
          <div class="form-hint">Password ini akan dipakai penghuni untuk login ke portal mereka</div>
        </div>

        <hr style="border:0;border-top:0.5px solid var(--border);margin:18px 0">
        <div style="font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:.5px">
          Data pribadi
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">No. KTP <span class="req">*</span></label>
            <input class="form-control" type="text" name="no_ktp"
                   value="<?= htmlspecialchars($data['no_ktp']) ?>" placeholder="16 digit" maxlength="16">
          </div>
          <div class="form-group">
            <label class="form-label">No. HP <span class="req">*</span></label>
            <input class="form-control" type="text" name="no_hp"
                   value="<?= htmlspecialchars($data['no_hp']) ?>" placeholder="08xxxxxxxxxx">
          </div>
        </div>

        <hr style="border:0;border-top:0.5px solid var(--border);margin:18px 0">
        <div style="font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:.5px">
          Info kamar
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Pilih kamar <span class="req">*</span></label>
            <select class="form-control" name="kamar_id" required>
              <option value="">-- Pilih kamar tersedia --</option>
              <?php while ($k = mysqli_fetch_assoc($kamar_list)): ?>
              <option value="<?= $k['id'] ?>" <?= $data['kamar_id']==$k['id']?'selected':'' ?>>
                <?= $k['nomor_kamar'] ?> — <?= ucfirst($k['tipe']) ?> (Rp <?= number_format($k['harga_per_bulan'],0,',','.') ?>)
              </option>
              <?php endwhile; ?>
            </select>
            <?php if (mysqli_num_rows($kamar_list) === 0): ?>
            <div class="form-error">Tidak ada kamar tersedia. <a href="../kamar/index.php">Kelola kamar</a></div>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label class="form-label">Tanggal masuk <span class="req">*</span></label>
            <input class="form-control" type="date" name="tgl_masuk"
                   value="<?= htmlspecialchars($data['tgl_masuk']) ?>" required>
          </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:8px">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah penghuni</button>
          <a href="index.php" class="btn">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div></body></html>
