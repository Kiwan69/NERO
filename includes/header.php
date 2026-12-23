<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/tema.php';
require_login();

$user = current_user();
$judul = $judul ?? 'Dashboard';
$active = $active ?? '';
$ikon = $ikon ?? 'bx-grid-alt';
$flash = get_flash();

function menu_aktif($kunci, $aktif)
{
    return $kunci === $aktif ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default"<?= tema_atribut_html() ?>
  data-assets-path="assets/" data-template="vertical-menu-template-free">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= h($judul) ?> | NERO - Koperasi ULBI</title>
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
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="assets/css/nero.css?v=12" />
  <link rel="stylesheet" href="assets/css/tema-event.css?v=8" />
  <link rel="stylesheet" href="assets/css/ui-modern.css?v=5" />
  <link rel="stylesheet" href="assets/css/nero-motion.css?v=1" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
</head>

<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">

      <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
        <div class="app-brand demo">
          <a href="index.php" class="app-brand-link">
            <span class="app-brand-logo demo">
              <?php $ukuran = 30; include __DIR__ . '/logo.php'; ?>
            </span>
            <span class="app-brand-text demo menu-text fw-bolder ms-2 nero-brand">NERO</span>
          </a>
          <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
          </a>
        </div>

        <div class="menu-inner-shadow"></div>

        <ul class="menu-inner py-1">
          <li class="menu-item<?= menu_aktif('dashboard', $active) ?>">
            <a href="index.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-home-circle"></i>
              <div>Dashboard</div>
            </a>
          </li>

          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Penjualan</span>
          </li>
          <li class="menu-item<?= menu_aktif('penjualan', $active) ?>">
            <a href="penjualan.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-receipt"></i>
              <div>Kasir &amp; Nota</div>
            </a>
          </li>

          <?php if (is_owner()): ?>
          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Master Data</span>
          </li>
          <li class="menu-item<?= menu_aktif('barang', $active) ?>">
            <a href="barang.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-package"></i>
              <div>Barang</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('kategori', $active) ?>">
            <a href="kategori.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-category"></i>
              <div>Kategori</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('supplier', $active) ?>">
            <a href="supplier.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-store"></i>
              <div>Supplier</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('pengguna', $active) ?>">
            <a href="pengguna.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-user-circle"></i>
              <div>Pengguna</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('qris', $active) ?>">
            <a href="pengaturan-qris.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-qr-scan"></i>
              <div>Pengaturan QRIS</div>
            </a>
          </li>

          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Inventory</span>
          </li>
          <li class="menu-item<?= menu_aktif('inventory', $active) ?>">
            <a href="inventory.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-pie-chart-alt-2"></i>
              <div>Analisis Inventory</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('stok-opname', $active) ?>">
            <a href="stok-opname.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-check-shield"></i>
              <div>Stok Opname</div>
            </a>
          </li>

          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Purchasing</span>
          </li>
          <li class="menu-item<?= menu_aktif('purchasing', $active) ?>">
            <a href="purchasing.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-cart"></i>
              <div>Pembelian</div>
            </a>
          </li>
          <li class="menu-item<?= menu_aktif('konsinyasi', $active) ?>">
            <a href="konsinyasi.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-transfer-alt"></i>
              <div>Konsinyasi</div>
            </a>
          </li>
          <?php endif; ?>

          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Keuangan</span>
          </li>
          <li class="menu-item<?= menu_aktif('keuangan', $active) ?>">
            <a href="buku-keuangan.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-wallet"></i>
              <div>Buku Keuangan</div>
            </a>
          </li>

          <?php if (is_owner()): ?>
          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Laporan</span>
          </li>
          <li
            class="menu-item<?= in_array($active, ['laporan', 'lap-inventory', 'lap-purchasing', 'lap-penjualan', 'lap-keuangan'], true) ? ' active open' : '' ?>">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
              <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
              <div>Laporan</div>
            </a>
            <ul class="menu-sub">
              <li class="menu-item<?= menu_aktif('lap-inventory', $active) ?>">
                <a href="laporan-inventory.php" class="menu-link">
                  <div>Laporan Inventory</div>
                </a>
              </li>
              <li class="menu-item<?= menu_aktif('lap-purchasing', $active) ?>">
                <a href="laporan-purchasing.php" class="menu-link">
                  <div>Laporan Purchasing</div>
                </a>
              </li>
              <li class="menu-item<?= menu_aktif('lap-penjualan', $active) ?>">
                <a href="laporan-penjualan.php" class="menu-link">
                  <div>Laporan Penjualan</div>
                </a>
              </li>
              <li class="menu-item<?= menu_aktif('lap-keuangan', $active) ?>">
                <a href="laporan-keuangan.php" class="menu-link">
                  <div>Laporan Keuangan</div>
                </a>
              </li>
            </ul>
          </li>

          <?php else: ?>
          <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Laporan</span>
          </li>
          <li class="menu-item<?= menu_aktif('lap-keuangan', $active) ?>">
            <a href="laporan-keuangan.php" class="menu-link">
              <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
              <div>Laporan Keuangan Harian</div>
            </a>
          </li>
          <?php endif; ?>
        </ul>

        <div class="nero-sidebar-foot px-4 py-3">
          <small class="text-muted d-block">Koperasi ULBI</small>
        </div>
      </aside>

      <div class="layout-page">
        <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
          id="layout-navbar">
          <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
            <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
              <i class="bx bx-menu bx-sm"></i>
            </a>
          </div>

          <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
            <div class="navbar-nav align-items-center">
              <span class="navbar-text small text-muted d-none d-md-block">
                <i class="bx bx-buildings me-1"></i>NERO &middot; Koperasi ULBI
              </span>
            </div>

            <ul class="navbar-nav flex-row align-items-center ms-auto">
              <li class="nav-item d-flex align-items-center me-2">
                <button type="button" class="theme-toggle" data-theme-toggle title="Mode gelap"
                  aria-label="Aktifkan mode gelap">
                  <i class="bx bx-moon bx-sm"></i>
                </button>
              </li>
              <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                  <div class="avatar avatar-online">
                    <span class="avatar-initial rounded-circle bg-label-primary fw-bold">
                      <?= h(strtoupper(mb_substr($user['nama_lengkap'], 0, 1))) ?>
                    </span>
                  </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li>
                    <a class="dropdown-item" href="javascript:void(0);">
                      <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                          <div class="avatar avatar-online">
                            <span class="avatar-initial rounded-circle bg-label-primary fw-bold">
                              <?= h(strtoupper(mb_substr($user['nama_lengkap'], 0, 1))) ?>
                            </span>
                          </div>
                        </div>
                        <div class="flex-grow-1">
                          <span class="fw-semibold d-block"><?= h($user['nama_lengkap']) ?></span>
                          <small class="text-muted text-capitalize"><?= h($user['role']) ?></small>
                        </div>
                      </div>
                    </a>
                  </li>
                  <li><div class="dropdown-divider"></div></li>
                  <li>
                    <a class="dropdown-item" href="logout.php">
                      <i class="bx bx-power-off me-2"></i>
                      <span class="align-middle">Keluar</span>
                    </a>
                  </li>
                </ul>
              </li>
            </ul>
          </div>
        </nav>

        <div class="content-wrapper">
          <div class="container-xxl flex-grow-1 container-p-y">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
              <h4 class="fw-bold mb-0"><i class="bx <?= h($ikon) ?> me-1 text-primary"></i><?= h($judul) ?></h4>
              <div><?= $aksi_tombol ?? '' ?></div>
            </div>

            <?php if ($flash):
              $flashTipe = $flash['tipe'] ?? 'info';
              $flashIkon = $flashTipe === 'danger' ? 'bx-error-circle'
                : ($flashTipe === 'warning' ? 'bx-error' : 'bx-info-circle');
            ?>
              <div class="nm-toast-container no-print" aria-live="polite" aria-atomic="true">
                <div class="alert alert-<?= h($flashTipe) ?> alert-dismissible nm-toast" role="alert">
                  <div class="nm-toast-ikon" aria-hidden="true">
                    <?php if ($flashTipe === 'success'): ?>
                      <svg class="nm-check-svg" viewBox="0 0 24 24">
                        <circle class="nm-check-circle" cx="12" cy="12" r="10" />
                        <path class="nm-check-path" d="M7.5 12.5l3 3 6-6.5" />
                      </svg>
                    <?php else: ?>
                      <i class="bx <?= $flashIkon ?>"></i>
                    <?php endif; ?>
                  </div>
                  <div class="nm-toast-isi"><?= h($flash['pesan']) ?></div>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                  <div class="nm-toast-bar" aria-hidden="true"></div>
                </div>
              </div>
            <?php endif; ?>
