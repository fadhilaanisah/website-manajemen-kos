<?php
/* admin/tagihan/buat.php — Buat tagihan bulanan untuk semua / satu penghuni */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$penghuni_list = mysqli_query($conn,
  "SELECT p.id, u.nama, k.nomor_kamar, k.harga_per_bulan FROM penghuni p
   JOIN users u ON p.user_id=u.id JOIN kamar k ON p.kamar_id=k.id
   WHERE p.status='aktif' ORDER BY k.nomor_kamar");

$errors = []; $success = '';
$bulan_default = date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bulan     = $_POST['bulan_tagihan'] ?? $bulan_default;
    $target    = $_POST['target'] ?? 'semua';
    $pen_id_s  = intval($_POST['penghuni_id'] ?? 0);
    $jatuh     = $_POST['jatuh_tempo'] ?? date('Y-m-10');
    $dibuat    = 0; $skip = 0;

    $ids = [];
    if ($target === 'semua') {
        $all = mysqli_query($conn,"SELECT p.id, k.harga_per_bulan FROM penghuni p JOIN kamar k ON p.kamar_id=k.id WHERE p.status='aktif'");
        while ($r = mysqli_fetch_assoc($all)) $ids[] = $r;
    } else {
        $r = mysqli_fetch_assoc(mysqli_query($conn,"SELECT p.id, k.harga_per_bulan FROM penghuni p JOIN kamar k ON p.kamar_id=k.id WHERE p.id=$pen_id_s AND p.status='aktif' LIMIT 1"));
        if ($r) $ids[] = $r;
    }

    $bln_s  = mysqli_real_escape_string($conn, $bulan);
    $jth_s  = mysqli_real_escape_string($conn, $jatuh);
    foreach ($ids as $r) {
        $pid = $r['id']; $hrg = $r['harga_per_bulan'];
        $dup = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM tagihan WHERE penghuni_id=$pid AND bulan_tagihan='$bln_s' LIMIT 1"));
        if ($dup) { $skip++; continue; }
        mysqli_query($conn,"INSERT INTO tagihan (penghuni_id,bulan_tagihan,total,status,jatuh_tempo) VALUES ($pid,'$bln_s',$hrg,'belum_bayar','$jth_s')");
        $dibuat++;
    }
    $success = "Berhasil membuat $dibuat tagihan." . ($skip ? " $skip tagihan dilewati (sudah ada)." : '');
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Buat Tagihan — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
</head><body>
<?php include '../../includes/navbar.php'; ?>
<div class="page-content">
  <div class="page-header"><h1>Buat Tagihan</h1><p><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar tagihan</a></p></div>

  <?php if ($success): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><?= $success ?></div><?php endif; ?>

  <div class="card" style="max-width:520px">
    <div class="card-header"><h3>Buat tagihan bulanan</h3></div>
    <div class="card-body">
      <form method="POST">
        <div class="alert alert-info mb-16"><i class="fa-solid fa-circle-info"></i>
          Harga tagihan otomatis mengikuti harga kamar masing-masing penghuni.
        </div>

        <div class="form-group">
          <label class="form-label">Bulan tagihan <span class="req">*</span></label>
          <input class="form-control" type="month" name="bulan_tagihan"
                 value="<?= htmlspecialchars($_POST['bulan_tagihan'] ?? $bulan_default) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Jatuh tempo <span class="req">*</span></label>
          <input class="form-control" type="date" name="jatuh_tempo"
                 value="<?= htmlspecialchars($_POST['jatuh_tempo'] ?? date('Y-m-10')) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Buat untuk</label>
          <select class="form-control" name="target" id="target_select" onchange="togglePenghuni(this.value)">
            <option value="semua">Semua penghuni aktif</option>
            <option value="satu">Penghuni tertentu saja</option>
          </select>
        </div>
        <div class="form-group" id="penghuni_select" style="display:none">
          <label class="form-label">Pilih penghuni</label>
          <select class="form-control" name="penghuni_id">
            <?php mysqli_data_seek($penghuni_list,0); while ($p = mysqli_fetch_assoc($penghuni_list)): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?> — Kamar <?= $p['nomor_kamar'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-file-invoice"></i> Buat tagihan</button>
          <a href="index.php" class="btn">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div>
<script>
function togglePenghuni(v) {
  document.getElementById('penghuni_select').style.display = v === 'satu' ? 'block' : 'none';
}
</script>
</body></html>
