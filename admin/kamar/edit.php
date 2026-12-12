<?php
/* admin/kamar/tambah.php & edit.php — digabung dalam satu file
   Untuk edit: akses via edit.php?id=X (salin file ini jadi edit.php, ubah $mode) */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$mode = basename(__FILE__, '.php'); // 'tambah' atau 'edit'
$id   = intval($_GET['id'] ?? 0);
$data = ['nomor_kamar'=>'','tipe'=>'standar','harga_per_bulan'=>'','status'=>'tersedia','fasilitas'=>''];
$errors = [];

if ($mode === 'edit') {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kamar WHERE id=$id LIMIT 1"));
    if (!$row) { header("Location: index.php"); exit; }
    $data = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nomor_kamar']      = trim($_POST['nomor_kamar'] ?? '');
    $data['tipe']             = $_POST['tipe'] ?? 'standar';
    $data['harga_per_bulan']  = intval($_POST['harga_per_bulan'] ?? 0);
    $data['status']           = $_POST['status'] ?? 'tersedia';
    $data['fasilitas']        = trim($_POST['fasilitas'] ?? '');

    if (!$data['nomor_kamar'])     $errors[] = "Nomor kamar wajib diisi.";
    if ($data['harga_per_bulan'] <= 0) $errors[] = "Harga harus lebih dari 0.";

    // Cek duplikat nomor kamar
    if (!$errors) {
        $no = mysqli_real_escape_string($conn, $data['nomor_kamar']);
        $exclude = $mode === 'edit' ? "AND id != $id" : '';
        $dup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM kamar WHERE nomor_kamar='$no' $exclude LIMIT 1"));
        if ($dup) $errors[] = "Nomor kamar sudah dipakai.";
    }

    if (!$errors) {
        $no   = mysqli_real_escape_string($conn, $data['nomor_kamar']);
        $tipe = mysqli_real_escape_string($conn, $data['tipe']);
        $st   = mysqli_real_escape_string($conn, $data['status']);
        $fas  = mysqli_real_escape_string($conn, $data['fasilitas']);
        $hrg  = intval($data['harga_per_bulan']);

        if ($mode === 'tambah') {
            mysqli_query($conn, "INSERT INTO kamar (nomor_kamar,tipe,harga_per_bulan,status,fasilitas) VALUES ('$no','$tipe',$hrg,'$st','$fas')");
            header("Location: index.php?success=tambah"); exit;
        } else {
            mysqli_query($conn, "UPDATE kamar SET nomor_kamar='$no',tipe='tipe',harga_per_bulan=$hrg,status='$st',fasilitas='$fas' WHERE id=$id");
            header("Location: index.php?success=edit"); exit;
        }
    }
}
$title = $mode === 'tambah' ? 'Tambah Kamar' : 'Edit Kamar';
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header">
    <h1><?= $title ?></h1>
    <p><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar kamar</a></p>
  </div>

  <?php if ($errors): ?>
  <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i>
    <?php foreach($errors as $e): ?><?= $e ?><br><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="card" style="max-width:580px">
    <div class="card-header"><h3><?= $title ?></h3></div>
    <div class="card-body">
      <form method="POST">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">No. Kamar <span class="req">*</span></label>
            <input class="form-control" type="text" name="nomor_kamar"
                   value="<?= htmlspecialchars($data['nomor_kamar']) ?>"
                   placeholder="Contoh: A01" required>
            <div class="form-hint">Gunakan kode unik, misal A01, B02</div>
          </div>
          <div class="form-group">
            <label class="form-label">Tipe Kamar <span class="req">*</span></label>
            <select class="form-control" name="tipe">
              <?php foreach(['standar','deluxe','vip'] as $t): ?>
              <option value="<?= $t ?>" <?= $data['tipe']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Harga per Bulan (Rp) <span class="req">*</span></label>
            <input class="form-control" type="number" name="harga_per_bulan"
                   value="<?= htmlspecialchars($data['harga_per_bulan']) ?>"
                   placeholder="800000" min="1" required>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select class="form-control" name="status">
              <?php foreach(['tersedia','terisi','maintenance'] as $s): ?>
              <option value="<?= $s ?>" <?= $data['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Fasilitas</label>
          <textarea class="form-control" name="fasilitas" rows="3"
                    placeholder="Kasur, lemari, kipas angin, kamar mandi dalam..."><?= htmlspecialchars($data['fasilitas']) ?></textarea>
          <div class="form-hint">Pisahkan dengan koma</div>
        </div>

        <div style="display:flex;gap:10px;margin-top:8px">
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-<?= $mode==='tambah'?'plus':'floppy-disk' ?>"></i>
            <?= $mode==='tambah'?'Simpan kamar':'Perbarui kamar' ?>
          </button>
          <a href="index.php" class="btn">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div></body></html>
