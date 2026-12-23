<?php
require_once __DIR__ . '/config/auth.php';
require_login();
require_once __DIR__ . '/config/keuangan.php';

$periode = $_GET['periode'] ?? date('Y-m');
$semua = $periode === 'semua';
if (!$semua && !preg_match('/^\d{4}-\d{2}$/', $periode)) {
    $periode = date('Y-m');
}

if ($semua) {
    $dari = '1970-01-01';
    $sampai = date('Y-m-d');
    $saldoAwal = saldo_awal_kas();
    $labelPeriode = 'Semua periode';
} else {
    $dari = $periode . '-01';
    $sampai = date('Y-m-t', strtotime($dari));
    $saldoAwal = saldo_sebelum($koneksi, $dari);
    $labelPeriode = tanggal_id($dari) . ' – ' . tanggal_id($sampai);
}

$buku = susun_buku_kas(mutasi_keuangan($koneksi, $dari, $sampai), $saldoAwal);
$mutasi = $buku['mutasi'];
$saldoAkhir = $buku['saldo_akhir'];
$totalPemasukan = total_mutasi($mutasi, 'pemasukan');
$totalPengeluaran = total_mutasi($mutasi, 'pengeluaran');
$jumlahTransaksi = count($mutasi);

if (($_GET['export'] ?? '') !== '') {
    require_once __DIR__ . '/config/export.php';
    $data = [['', '', 'Saldo awal', '', '', '', $saldoAwal]];
    foreach ($mutasi as $m) {
        $data[] = [$m['tanggal'], $m['no_bukti'], $m['keterangan'], $m['kategori'], $m['masuk'], $m['keluar'], $m['saldo']];
    }
    $data[] = ['', '', 'TOTAL', '', $totalPemasukan, $totalPengeluaran, $saldoAkhir];
    kirim_csv(
        'buku-keuangan-' . ($semua ? 'semua-periode' : $periode) . '.csv',
        ['Tanggal', 'No. Bukti', 'Keterangan', 'Modul', 'Pemasukan', 'Pengeluaran', 'Saldo'],
        $data
    );
}

$badgeModul = [
    'Penjualan' => 'bg-label-success',
    'Pembelian' => 'bg-label-danger',
    'Setoran konsinyasi' => 'bg-label-warning',
];

$judul = 'Buku Keuangan';
$active = 'keuangan';
$ikon = 'bx-wallet';
$aksi_tombol = '<a href="buku-keuangan.php?export=1&amp;periode=' . h($semua ? 'semua' : $periode) . '"
    class="btn btn-outline-primary no-print"><i class="bx bx-download me-1"></i>Export Excel</a>
  <button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Buku</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Buku Keuangan - NERO Koperasi ULBI</h5>
  <div class="small">Periode <?= $labelPeriode ?> &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="get" action="buku-keuangan.php" class="row g-2 align-items-end">
      <div class="col-sm-5 col-md-4">
        <label class="form-label" for="periode">Periode</label>
        <input type="month" class="form-control" id="periode" name="periode"
          value="<?= h($semua ? date('Y-m') : $periode) ?>" />
      </div>
      <div class="col-sm-7 col-md-8 d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><i class="bx bx-filter me-1"></i>Tampilkan</button>
        <a href="buku-keuangan.php?periode=<?= date('Y-m') ?>" class="btn btn-outline-primary">Bulan ini</a>
        <a href="buku-keuangan.php?periode=semua"
          class="btn <?= $semua ? 'btn-primary' : 'btn-outline-primary' ?>">Semua periode</a>
      </div>
    </form>
    <div class="small text-muted mt-3">
      <i class="bx bx-info-circle me-1"></i>Buku keuangan terbentuk otomatis dari seluruh transaksi:
      <strong>pemasukan</strong> dari Penjualan (tunai dan QRIS, tanpa retur), <strong>pengeluaran</strong> dari
      Pembelian reguler (termasuk PPN dan ongkir) dan Setoran Konsinyasi. Saldo awal <?= rupiah(saldo_awal_kas()) ?>
      merupakan modal awal koperasi.
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-wallet"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($saldoAwal) ?></div>
        <div class="kpi-label">Saldo awal</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-down-arrow-circle"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($totalPemasukan) ?></div>
        <div class="kpi-label">Total pemasukan</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-red mb-3"><i class="bx bx-up-arrow-circle"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($totalPengeluaran) ?></div>
        <div class="kpi-label">Total pengeluaran</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-coin-stack"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($saldoAkhir) ?></div>
        <div class="kpi-label">Saldo akhir</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h5 class="mb-0">Mutasi Keuangan</h5>
      <small class="text-muted"><?= $labelPeriode ?> &middot; <?= $jumlahTransaksi ?> transaksi</small>
    </div>
    <span class="badge bg-label-primary">Saldo berjalan</span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>No. Bukti</th>
          <th>Keterangan</th>
          <th>Modul</th>
          <th class="text-end">Pemasukan</th>
          <th class="text-end">Pengeluaran</th>
          <th class="text-end">Saldo</th>
        </tr>
      </thead>
      <tbody>
        <tr class="table-light">
          <td colspan="6" class="text-end small fw-semibold">Saldo awal periode</td>
          <td class="text-end text-nowrap fw-semibold"><?= rupiah($saldoAwal) ?></td>
        </tr>
        <?php if ($jumlahTransaksi === 0): ?>
          <tr>
            <td colspan="7" class="empty-state"><i class="bx bx-wallet"></i>Belum ada mutasi keuangan pada periode ini.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($mutasi as $m): ?>
            <tr>
              <td class="small text-nowrap"><?= tanggal_id($m['tanggal']) ?></td>
              <td class="table-kode"><?= h($m['no_bukti']) ?></td>
              <td class="small"><?= h($m['keterangan']) ?></td>
              <td><span class="badge <?= $badgeModul[$m['kategori']] ?? 'bg-label-secondary' ?>"><?= h($m['kategori']) ?></span></td>
              <td class="text-end text-nowrap <?= $m['masuk'] > 0 ? 'nominal-in' : 'text-muted' ?>"><?= $m['masuk'] > 0 ? rupiah($m['masuk']) : '-' ?></td>
              <td class="text-end text-nowrap <?= $m['keluar'] > 0 ? 'nominal-out' : 'text-muted' ?>"><?= $m['keluar'] > 0 ? rupiah($m['keluar']) : '-' ?></td>
              <td class="text-end text-nowrap fw-semibold"><?= rupiah($m['saldo']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="4" class="text-end">Total</th>
          <th class="text-end text-nowrap nominal-in"><?= rupiah($totalPemasukan) ?></th>
          <th class="text-end text-nowrap nominal-out"><?= rupiah($totalPengeluaran) ?></th>
          <th class="text-end text-nowrap"><?= rupiah($saldoAkhir) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<div class="print-only mt-4">
  <div class="row">
    <div class="col-6 small text-muted">Dicetak dari NERO &middot; Sistem Informasi Koperasi ULBI</div>
    <div class="col-6 text-end small">Kepala Koperasi: ____________________</div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
