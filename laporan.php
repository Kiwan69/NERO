<?php
require_once __DIR__ . '/config/auth.php';
require_login();
require_once __DIR__ . '/config/keuangan.php';
require_once __DIR__ . '/config/penjualan.php';

$awalBulan = date('Y-m-01');
$akhirBulan = date('Y-m-t');

$ringkasanBarang = $koneksi->query('SELECT COUNT(*) AS jenis,
  COALESCE(SUM(stok <= stok_minimum), 0) AS menipis FROM barang')->fetch_assoc();
$totalBarang = (int) $ringkasanBarang['jenis'];
$stokMenipis = (int) $ringkasanBarang['menipis'];

$stmt = $koneksi->prepare('SELECT COUNT(*) AS transaksi, COALESCE(SUM(total_pembelian), 0) AS nilai
  FROM pembelian WHERE tanggal_pembelian BETWEEN ? AND ?');
$stmt->bind_param('ss', $awalBulan, $akhirBulan);
$stmt->execute();
$purchasingBulan = $stmt->get_result()->fetch_assoc();

$penjualanBulan = penjualan_total($koneksi, $awalBulan, $akhirBulan);

$mutasiBulan = mutasi_keuangan($koneksi, $awalBulan, $akhirBulan);
$pemasukanBulan = total_mutasi($mutasiBulan, 'pemasukan');
$pengeluaranBulan = total_mutasi($mutasiBulan, 'pengeluaran');
$saldoAkhirBulan = saldo_sebelum($koneksi, date('Y-m-d', strtotime($akhirBulan . ' +1 day')));

$daftarLaporan = [
    [
        'judul' => 'Laporan Inventory',
        'isi' => 'Stok, nilai persediaan, fast & slow moving',
        'stat' => $totalBarang . ' jenis barang · ' . $stokMenipis . ' stok menipis',
        'url' => 'laporan-inventory.php',
        'ikon' => 'bx-package',
        'kelas' => 'quick-amber',
        'owner' => true,
    ],
    [
        'judul' => 'Laporan Purchasing',
        'isi' => 'Pembelian, PPN, ongkir, per periode dan supplier',
        'stat' => (int) $purchasingBulan['transaksi'] . ' transaksi · ' . rupiah($purchasingBulan['nilai']),
        'url' => 'laporan-purchasing.php',
        'ikon' => 'bx-cart',
        'kelas' => '',
        'owner' => true,
    ],
    [
        'judul' => 'Laporan Penjualan',
        'isi' => 'Per metode bayar, kasir, barang, dan laba kotor',
        'stat' => $penjualanBulan['transaksi'] . ' transaksi · ' . rupiah($penjualanBulan['total']),
        'url' => 'laporan-penjualan.php',
        'ikon' => 'bx-receipt',
        'kelas' => 'quick-green',
        'owner' => true,
    ],
    [
        'judul' => is_owner() ? 'Laporan Keuangan' : 'Laporan Keuangan Harian',
        'isi' => is_owner() ? 'Pemasukan, pengeluaran, dan saldo kas' : 'Rekap keuangan harian kasir',
        'stat' => 'Masuk ' . rupiah($pemasukanBulan) . ' · Keluar ' . rupiah($pengeluaranBulan) . ' · Saldo ' . rupiah($saldoAkhirBulan),
        'url' => 'laporan-keuangan.php',
        'ikon' => 'bx-wallet',
        'kelas' => 'quick-red',
        'owner' => false,
    ],
];

$judul = 'Laporan';
$active = 'laporan';
$ikon = 'bx-bar-chart-alt-2';
require __DIR__ . '/includes/header.php';
?>

<div class="card mb-4">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h5 class="mb-1">Laporan per Modul</h5>
      <p class="mb-0 text-muted small">Pilih modul untuk melihat dan mencetak laporan periode.</p>
    </div>
    <span class="badge bg-label-warning">Periode <?= tanggal_id(date('Y-m-01')) ?> &ndash; <?= tanggal_id(date('Y-m-t')) ?></span>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($daftarLaporan as $laporan): ?>
    <?php if ($laporan['owner'] && !is_owner()) { continue; } ?>
    <div class="<?= is_owner() ? 'col-md-6' : 'col-12' ?>">
      <a href="<?= h($laporan['url']) ?>" class="quick-tile <?= h($laporan['kelas']) ?> h-100">
        <span class="quick-icon"><i class="bx <?= h($laporan['ikon']) ?>"></i></span>
        <span class="min-w-0">
          <span class="quick-title d-block"><?= h($laporan['judul']) ?></span>
          <span class="quick-sub d-block"><?= h($laporan['isi']) ?></span>
          <span class="quick-sub d-block mt-1 text-truncate"><?= h($laporan['stat']) ?></span>
        </span>
        <i class="bx bx-right-arrow-alt ms-auto fs-4 opacity-50"></i>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-body">
    <div class="d-flex align-items-start gap-3">
      <div class="kpi-icon kpi-amber"><i class="bx bx-info-circle"></i></div>
      <div>
        <div class="fw-semibold">Catatan</div>
        <p class="mb-0 small text-muted">
          <?php if (is_owner()): ?>
            Owner dapat mengakses seluruh laporan: Inventory, Purchasing, Penjualan, dan Keuangan.
            Laporan Keuangan mencakup seluruh arus kas (pemasukan penjualan, pembelian, dan setoran konsinyasi)
            dengan periode bebas, sedangkan kasir hanya memperoleh laporan keuangan harian.
          <?php else: ?>
            Sebagai kasir, Anda hanya dapat mengakses Laporan Keuangan Harian sesuai pemisahan akses keuangan.
          <?php endif; ?>
        </p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
