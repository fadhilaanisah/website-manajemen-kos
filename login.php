<?php

require_once 'config/koneksi.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? 'admin/dashboard.php' : 'penghuni/dashboard.php'));
    exit;
}
$error = '';
$role = $_POST['role'] ?? 'penghuni';
if (!in_array($role, ['admin', 'penghuni'], true)) {
    $role = 'penghuni';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($row && password_verify($password, $row['password']) && $row['role'] === $role) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['nama']    = $row['nama'];
            $_SESSION['email']   = $row['email'];
            $_SESSION['role']    = $row['role'];
            header("Location: " . ($row['role'] === 'admin' ? 'admin/dashboard.php' : 'penghuni/dashboard.php'));
            exit;
        }
        $error = "Email, password, atau jenis akun tidak sesuai.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — Comfy Kos</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-shell">
    <section class="login-welcome" aria-label="Selamat datang di Comfy Kos">
      <div class="welcome-brand">
        <span class="welcome-brand-icon"><i class="fa-solid fa-house"></i></span>
        <span>comfy<span>kos</span></span>
      </div>

      <div class="welcome-copy">
        <span class="welcome-eyebrow"><i class="fa-solid fa-sparkles"></i> NYAMAN, AMAN, DAN PRAKTIS</span>
        <h1>Tempat pulang<br>yang terasa <em>rumah.</em></h1>
        <p>Urus kebutuhan kos jadi lebih mudah. Semua informasi kamar, tagihan, dan layanan ada dalam satu tempat.</p>
      </div>

      <div class="welcome-illustration" aria-hidden="true">
        <div class="illustration-sun"></div>
        <div class="illustration-window"><span></span><span></span><span></span><span></span></div>
        <div class="illustration-plant"><i class="fa-solid fa-leaf"></i><i class="fa-solid fa-leaf"></i><i class="fa-solid fa-leaf"></i></div>
        <div class="illustration-lamp"><span></span><i class="fa-solid fa-lightbulb"></i></div>
        <div class="illustration-sofa"><span></span><span></span><i class="fa-solid fa-couch"></i></div>
        <div class="illustration-rug"></div>
      </div>
      <p class="welcome-footer"><i class="fa-solid fa-heart"></i> Hunian nyaman, pengelolaan tenang</p>
    </section>

    <section class="login-panel">
      <div class="login-heading">
        <span class="login-heading-icon"><i class="fa-solid fa-door-open"></i></span>
        <p class="login-kicker">SELAMAT DATANG</p>
        <h2>Masuk ke akunmu</h2>
        <p class="login-description">Pilih jenis akun untuk melanjutkan.</p>
      </div>

      <div class="login-role-switch" role="group" aria-label="Pilih jenis akun">
        <button type="button" class="role-option<?= $role === 'penghuni' ? ' active' : '' ?>" data-role="penghuni" aria-pressed="<?= $role === 'penghuni' ? 'true' : 'false' ?>">
          <i class="fa-solid fa-user"></i> Penghuni
        </button>
        <button type="button" class="role-option<?= $role === 'admin' ? ' active' : '' ?>" data-role="admin" aria-pressed="<?= $role === 'admin' ? 'true' : 'false' ?>">
          <i class="fa-solid fa-shield-halved"></i> Admin
        </button>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger login-alert" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" class="login-form">
        <input type="hidden" name="role" id="login-role" value="<?= htmlspecialchars($role) ?>">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <div class="login-input-wrap">
            <i class="fa-regular fa-envelope"></i>
            <input class="form-control" type="email" id="email" name="email"
                   placeholder="<?= $role === 'admin' ? 'admin@kos.com' : 'rina@gmail.com' ?>"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   autocomplete="username" required>
          </div>
        </div>

        <div class="form-group mb-8">
          <label class="form-label" for="password">Password</label>
          <div class="login-input-wrap login-password-wrap">
            <i class="fa-solid fa-lock"></i>
            <input class="form-control" type="password" id="password" name="password"
                   placeholder="Masukkan password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-toggle-pw="#password" aria-label="Tampilkan password">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="login-submit">
          Masuk sekarang <i class="fa-solid fa-arrow-right"></i>
        </button>
      </form>

      <p class="signup-cta"<?= $role === 'admin' ? ' hidden' : '' ?>>Belum punya akun? <a href="daftar.php"><i class="fa-solid fa-house-circle-check"></i> Buat akun &amp; ajukan kamar</a></p>

      <div class="demo-accounts">
        <div class="demo-heading"><i class="fa-solid fa-circle-info"></i><span>Akun demo untuk mencoba</span></div>
        <div class="demo-account">
          <span class="demo-role"><i class="fa-solid fa-shield-halved"></i> Admin</span>
          <span><b>Akun</b> admin@kos.com</span>
          <span><b>Password</b> admin123</span>
        </div>
        <div class="demo-account">
          <span class="demo-role"><i class="fa-solid fa-user"></i> Penghuni</span>
          <span><b>Akun</b> rina@gmail.com</span>
          <span><b>Password</b> 123456</span>
        </div>
      </div>

      <p class="login-hint">Butuh bantuan? Hubungi pemilik kos.</p>
    </section>
  </div>
</div>
<div class="intro-screen" aria-hidden="true">
  <div class="intro-content">
    <span class="intro-icon"><i class="fa-solid fa-house"></i></span>
    <p class="intro-name">comfy<span>kos</span></p>
    <p class="intro-tagline">Nyaman dimulai dari sini</p>
    <span class="intro-loader"></span>
  </div>
</div>
<script>
document.querySelectorAll('.role-option').forEach(function(button) {
  button.addEventListener('click', function() {
    var role = button.getAttribute('data-role');
    document.getElementById('login-role').value = role;
    document.querySelectorAll('.role-option').forEach(function(option) {
      var isActive = option === button;
      option.classList.toggle('active', isActive);
      option.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
    document.getElementById('email').placeholder = role === 'admin' ? 'admin@kos.com' : 'rina@gmail.com';
    document.querySelector('.signup-cta').hidden = role === 'admin';
  });
});

var intro = document.querySelector('.intro-screen');
var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
window.setTimeout(function() {
  intro.classList.add('intro-finished');
}, reducedMotion ? 0 : 1600);
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
