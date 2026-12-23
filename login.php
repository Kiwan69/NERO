<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/tema.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $pengguna = $hasil->fetch_assoc();
        $stmt->close();

        if ($pengguna && password_verify($password, $pengguna['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_user' => (int) $pengguna['id_user'],
                'nama_lengkap' => $pengguna['nama_lengkap'],
                'username' => $pengguna['username'],
                'role' => $pengguna['role'],
            ];
            redirect('index.php');
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="light-style" dir="ltr" data-theme="theme-default"<?= tema_atribut_html() ?>>

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Masuk | NERO - Koperasi ULBI</title>
  <script>
    (function () {
      try {
        if (localStorage.getItem('nero-theme') === 'dark') {
          document.documentElement.setAttribute('data-theme-mode', 'dark');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="icon" type="image/svg+xml" href="assets/img/favicon/nero.svg?v=4" />
  <link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon/nero-16.png?v=8" />
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon/nero-32.png?v=8" />
  <link rel="shortcut icon" href="assets/img/favicon/favicon.ico?v=8" />
  <link rel="apple-touch-icon" href="assets/img/favicon/nero-180.png?v=8" />
  <link rel="stylesheet" href="assets/vendor/fonts/nero.css?v=2" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/css/nero.css?v=12" />
  <link rel="stylesheet" href="assets/css/tema-event.css?v=8" />
  <link rel="stylesheet" href="assets/css/ui-modern.css?v=5" />
</head>

<body class="login-body">
  <button type="button" class="login-theme-toggle" data-theme-toggle title="Mode gelap"
    aria-label="Aktifkan mode gelap">
    <i class="bx bx-moon bx-sm"></i>
  </button>

  <div class="login-card">
    <div class="login-hero">
      <div>
        <div class="brandline">
          <img src="assets/img/logo-nero-white.svg?v=3" alt="NERO" class="login-brand-logo" />
        </div>
        <h2>Networked Entry &amp; Recording Organizer</h2>
        <p>Sistem informasi Koperasi Universitas Logistik dan Bisnis Internasional. Kelola inventory, purchasing, dan keuangan dalam satu tempat.</p>
        <div class="login-feature">
          <div><i class="bx bx-check-circle"></i> Inventory: stok, analisis, dan stok opname</div>
          <div><i class="bx bx-check-circle"></i> Purchasing dengan detail item dan supplier</div>
          <div><i class="bx bx-check-circle"></i> Buku keuangan dan laporan per modul</div>
        </div>
      </div>
      <small class="login-hero-foot">Koperasi ULBI &middot; 2026</small>
    </div>

    <div class="login-form">
      <h4 class="fw-bold mb-1">Masuk ke NERO</h4>
      <p class="text-muted mb-4">Gunakan akun koperasi untuk melanjutkan.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2" role="alert"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <div class="mb-3">
          <label for="username" class="form-label">Username</label>
          <input type="text" class="form-control" id="username" name="username" autocomplete="username" autofocus
            value="<?= h($_POST['username'] ?? '') ?>" required />
        </div>
        <div class="mb-4">
          <label for="password" class="form-label">Password</label>
          <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required />
        </div>
        <button type="submit" class="btn btn-primary w-100">Masuk</button>
      </form>

      <p class="text-center text-muted small mt-4 mb-0">NERO &copy; <?= date('Y') ?> &middot; Koperasi ULBI</p>
    </div>
  </div>

  <?php tema_widget(); ?>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/tema-event.js?v=6"></script>
</body>

</html>