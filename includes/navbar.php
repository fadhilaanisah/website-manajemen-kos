<?php

$role         = $_SESSION['role'] ?? 'penghuni';
$nama         = $_SESSION['nama'] ?? 'User';
$display_name = $role === 'admin' ? 'Admin' : $nama;
$initials     = $role === 'admin'
    ? 'A'
    : strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $nama), 0, 2))));
$app_base     = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
$current_page = basename($_SERVER['PHP_SELF']);
$permohonan_pending = 0;
if ($role === 'admin') {
    $permohonan_pending = (int)mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) AS total FROM permohonan_kamar WHERE status = 'pending'")
    )['total'];
}
?>

<div class="wrapper">
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="logo">
      <div class="logo-icon">
        <i class="fa-solid fa-building"></i>
      </div>
      Comfy Kos
    </div>
    <div class="sub">
      <?= $role === 'admin' ? 'Panel admin' : 'Portal penghuni' ?>
    </div>
  </div>

  <nav class="sidebar-menu">


<?php if ($role === 'admin'): ?>

  <span class="menu-label">Utama</span>

  <a href="<?= $app_base ?>/admin/dashboard.php"
     class="menu-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-gauge"></i>
    Dashboard
  </a>

  <a href="<?= $app_base ?>/admin/permohonan/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/permohonan') ? 'active' : '' ?>">
    <i class="fa-solid fa-file-circle-check"></i>
    Permohonan kamar
    <?php if ($permohonan_pending > 0): ?>
      <span class="notif"><?= $permohonan_pending ?></span>
    <?php endif; ?>
  </a>

  <a href="<?= $app_base ?>/admin/kamar/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/kamar') ? 'active' : '' ?>">
    <i class="fa-solid fa-door-open"></i>
    Kamar
  </a>

  <a href="<?= $app_base ?>/admin/penghuni/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/penghuni') ? 'active' : '' ?>">
    <i class="fa-solid fa-users"></i>
    Penghuni
  </a>

  <span class="menu-label">Keuangan</span>

  <a href="<?= $app_base ?>/admin/tagihan/buat.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/tagihan') ? 'active' : '' ?>">
    <i class="fa-solid fa-file-invoice"></i>
    Tagihan
  </a>

  <a href="<?= $app_base ?>/admin/laporan/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/laporan') ? 'active' : '' ?>">
    <i class="fa-solid fa-chart-bar"></i>
    Laporan
  </a>

  <span class="menu-label">Lainnya</span>

  <a href="<?= $app_base ?>/admin/komplain/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/komplain') ? 'active' : '' ?>">
    <i class="fa-solid fa-comment-dots"></i>
    Komplain
  </a>

<?php else: ?>

  <span class="menu-label">Menu</span>

  <a href="<?= $app_base ?>/penghuni/dashboard.php"
     class="menu-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-house"></i>
    Dashboard
  </a>

  <a href="<?= $app_base ?>/penghuni/tagihan/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/tagihan') ? 'active' : '' ?>">
    <i class="fa-solid fa-receipt"></i>
    Tagihan Saya
  </a>

  <a href="<?= $app_base ?>/penghuni/upload_bukti.php"
     class="menu-item <?= $current_page === 'upload_bukti.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-upload"></i>
    Bayar Sewa
  </a>

  <a href="<?= $app_base ?>/penghuni/komplain/index.php"
     class="menu-item <?= str_contains($_SERVER['REQUEST_URI'], '/komplain') ? 'active' : '' ?>">
    <i class="fa-solid fa-comment-dots"></i>
    Komplain
  </a>

  <a href="<?= $app_base ?>/penghuni/info_kamar.php"
     class="menu-item <?= $current_page === 'info_kamar.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-circle-info"></i>
    Info Kamar
  </a>

<?php endif; ?>
```

  </nav>

  <div class="sidebar-footer">
    <a href="<?= $app_base ?>/logout.php"
       class="menu-item logout">
      <i class="fa-solid fa-right-from-bracket"></i>
      Keluar
    </a>
  </div>
</aside>

<div class="main-content">
  <header class="topbar" style="display:flex; justify-content:flex-end; align-items:center;">
    
<div class="topbar-right">
  <?php if ($role === 'admin'): ?>
  <a class="topbar-notifications" href="<?= $app_base ?>/admin/permohonan/index.php" aria-label="<?= $permohonan_pending ?> permohonan kamar menunggu">
    <i class="fa-regular fa-bell"></i>
    <?php if ($permohonan_pending > 0): ?><span><?= $permohonan_pending ?></span><?php endif; ?>
  </a>
  <?php else: ?>
  <i class="fa-regular fa-bell topbar-icon" title="Notifikasi"></i>
  <?php endif; ?>

  <div class="topbar-avatar">
    <?= $initials ?>
  </div>

  <span class="topbar-name">
    <?= htmlspecialchars($display_name) ?>
  </span>
</div>


  </header>

  <!-- CONTENT STARTS HERE -->
