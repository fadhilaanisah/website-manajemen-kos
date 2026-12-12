<?php
require_once '../config/koneksi.php';
require_once '../config/session.php';
requirePenghuni();

$uid     = $_SESSION['user_id'];
$data    = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT p.*, k.nomor_kamar, k.tipe, k.harga_per_bulan, k.fasilitas, k.status,
          u.nama, u.email, p.tgl_masuk, p.tgl_keluar,
          DATEDIFF(CURDATE(), p.tgl_masuk) hari_huni
   FROM penghuni p
   JOIN users u ON p.user_id=u.id
   JOIN kamar k ON p.kamar_id=k.id
   WHERE p.user_id=$uid AND p.status='aktif'
   LIMIT 1"));

if (!$data) { header("Location: dashboard.php"); exit; }

$bulan_huni = floor($data['hari_huni'] / 30);
$tahun_huni = floor($bulan_huni / 12);
$sisa_bulan = $bulan_huni % 12;
$lama_str   = $tahun_huni > 0
    ? $tahun_huni.' tahun '.($sisa_bulan > 0 ? $sisa_bulan.' bulan' : '')
    : $bulan_huni.' bulan';

// Fasilitas → array
$fasilitas_list = array_map('trim', explode(',', $data['fasilitas']));

// Ikon fasilitas
$ikon_fas = [
    'ac'          => 'fa-wind',
    'tv'          => 'fa-tv',
    'kasur'       => 'fa-bed',
    'lemari'      => 'fa-box',
    'kipas'       => 'fa-fan',
    'wifi'        => 'fa-wifi',
    'kamar mandi' => 'fa-shower',
    'dapur'       => 'fa-kitchen-set',
    'parkir'      => 'fa-square-parking',
    'kulkas'      => 'fa-temperature-low',
    'meja'        => 'fa-table',
    'kursi'       => 'fa-chair',
];
function getFasIcon($fas, $map) {
    $fas_lower = strtolower($fas);
    foreach ($map as $key => $icon) {
        if (str_contains($fas_lower, $key)) return $icon;
    }
    return 'fa-circle-check';
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Info Kamar — Comfy Kos</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php include '../includes/navbar.php'; ?>
<div class="page-content">

  <div class="page-header">
    <h1>Info Kamar Saya</h1>
    <p>Detail kamar dan informasi hunian kamu.</p>
  </div>

  <div class="two-col mb-24">

    <!-- Kartu utama kamar -->
    <div class="card card-body">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px">
        <div style="width:52px;height:52px;background:var(--purple-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:24px;color:var(--purple);flex-shrink:0">
          <i class="fa-solid fa-door-open"></i>
        </div>
        <div>
          <div style="font-size:18px;font-weight:700;color:var(--text)">
            Kamar <?= htmlspecialchars($data['nomor_kamar']) ?>
          </div>
          <div class="text-sm text-muted"><?= ucfirst($data['tipe']) ?> · <span class="badge badge-success" style="font-size:10px">Aktif</span></div>
        </div>
      </div>

      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-tag" style="width:16px"></i> Tipe kamar</span>
        <span class="info-val"><?= ucfirst($data['tipe']) ?></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-money-bill-wave" style="width:16px"></i> Harga sewa</span>
        <span class="info-val" style="color:var(--success);font-size:15px">Rp <?= number_format($data['harga_per_bulan'],0,',','.') ?> <span class="text-muted" style="font-size:12px;font-weight:400">/bulan</span></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-calendar-plus" style="width:16px"></i> Tanggal masuk</span>
        <span class="info-val"><?= date('d F Y', strtotime($data['tgl_masuk'])) ?></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-hourglass-half" style="width:16px"></i> Lama menghuni</span>
        <span class="info-val"><?= $lama_str ?></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-user" style="width:16px"></i> Nama penghuni</span>
        <span class="info-val"><?= htmlspecialchars($data['nama']) ?></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-envelope" style="width:16px"></i> Email akun</span>
        <span class="info-val"><?= htmlspecialchars($data['email']) ?></span>
      </div>
      <div class="info-row">
        <span class="info-key"><i class="fa-solid fa-phone" style="width:16px"></i> No. HP</span>
        <span class="info-val"><?= htmlspecialchars($data['no_hp']) ?></span>
      </div>
    </div>

    <!-- Fasilitas -->
    <div>
      <div class="card card-body mb-16">
        <div style="font-size:14px;font-weight:600;margin-bottom:14px">
          <i class="fa-solid fa-list-check" style="color:var(--purple);margin-right:6px"></i>Fasilitas kamar
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <?php foreach($fasilitas_list as $fas): if(!trim($fas)) continue; ?>
          <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;background:var(--bg);border-radius:var(--radius-sm)">
            <i class="fa-solid <?= getFasIcon($fas, $ikon_fas) ?>" style="color:var(--purple);font-size:14px;width:16px;flex-shrink:0"></i>
            <span class="text-sm"><?= htmlspecialchars(trim($fas)) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Statistik hunian -->
      <div class="card card-body">
        <div style="font-size:14px;font-weight:600;margin-bottom:14px">
          <i class="fa-solid fa-chart-simple" style="color:var(--purple);margin-right:6px"></i>Statistik hunian
        </div>
        <?php
        $total_t = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id={$data['id']}"))['n'];
        $lunas_t = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM tagihan WHERE penghuni_id={$data['id']} AND status='lunas'"))['n'];
        $pct     = $total_t > 0 ? round(($lunas_t/$total_t)*100) : 0;
        $total_komplain = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE penghuni_id={$data['id']}"))['n'];
        $selesai_k      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) n FROM komplain WHERE penghuni_id={$data['id']} AND status='selesai'"))['n'];
        ?>
        <div class="info-row">
          <span class="info-key">Total tagihan</span>
          <span class="info-val"><?= $total_t ?> bulan</span>
        </div>
        <div class="info-row">
          <span class="info-key">Tagihan lunas</span>
          <span class="info-val"><?= $lunas_t ?> bulan</span>
        </div>
        <div class="info-row">
          <span class="info-key">Ketepatan bayar</span>
          <span class="info-val"><?= $pct ?>%</span>
        </div>
        <div class="progress" style="margin:8px 0 14px">
          <div class="progress-bar <?= $pct>=80?'green':($pct>=50?'amber':'red') ?>" style="width:<?= $pct ?>%"></div>
        </div>
        <div class="info-row">
          <span class="info-key">Total komplain</span>
          <span class="info-val"><?= $total_komplain ?></span>
        </div>
        <div class="info-row">
          <span class="info-key">Komplain selesai</span>
          <span class="info-val"><?= $selesai_k ?> / <?= $total_komplain ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Peraturan kos -->
  <div class="card card-body">
    <div style="font-size:14px;font-weight:600;margin-bottom:14px">
      <i class="fa-solid fa-scroll" style="color:var(--purple);margin-right:6px"></i>Peraturan kos
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
      <?php
      $peraturan = [
        ['fa-clock',         'Tamu hanya boleh berkunjung sampai pukul 21.00'],
        ['fa-money-bill',    'Pembayaran sewa paling lambat tanggal 10 setiap bulan'],
        ['fa-volume-xmark',  'Dilarang membuat kebisingan di atas pukul 22.00'],
        ['fa-trash',         'Sampah dibuang di tempat yang sudah disediakan'],
        ['fa-fire-extinguisher', 'Dilarang memasak di dalam kamar'],
        ['fa-paw',           'Dilarang membawa hewan peliharaan'],
      ];
      foreach($peraturan as $p): ?>
      <div style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:var(--bg);border-radius:var(--radius-sm)">
        <i class="fa-solid <?= $p[0] ?>" style="color:var(--text-muted);font-size:14px;width:16px;margin-top:1px;flex-shrink:0"></i>
        <span class="text-sm"><?= $p[1] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="alert alert-info mb-0" style="margin-top:14px">
      <i class="fa-solid fa-circle-info"></i>
      Ada keluhan atau masalah di kamar? Gunakan fitur
      <a href="komplain/buat.php" style="font-weight:600">Buat Komplain</a> agar segera ditangani admin.
    </div>
  </div>

</div></div></body></html>
