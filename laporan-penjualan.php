<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $dari)) {
    $dari = date('Y-m-01');
}
if (!DateTime::createFromFormat('Y-m-d', $sampai)) {
    $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$metode = $_GET['metode'] ?? 'semua';
if (!in_array($metode, ['semua', 'tunai', 'qris'], true)) {
    $metode = 'semua';
}
$idKasir = (int) ($_GET['kasir'] ?? 0);

$daftarKasir = $koneksi->query('SELECT id_user, nama_lengkap FROM users ORDER BY nama_lengkap')->fetch_all(MYSQLI_ASSOC);

// Saringan bersama untuk semua query
$kondisi = ['DATE(p.tanggal_penjualan) BETWEEN ? AND ?'];
$tipe = 'ss';
$param = [$dari, $sampai];
if ($metode !== 'semua') {
    $kondisi[] = 'p.metode_bayar = ?';
    $tipe .= 's';
    $param[] = $metode;
}
if ($idKasir > 0) {
    $kondisi[] = 'p.id_user = ?';
    $tipe .= 'i';
    $param[] = $idKasir;
}
$where = implode(' AND ', $kondisi);

// Detail transaksi (termasuk retur, supaya terlihat; retur tidak dihitung pada total)
$stmt = $koneksi->prepare("SELECT p.id_penjualan, p.no_nota, p.tanggal_penjualan, p.total, p.bayar, p.kembalian,
    p.metode_bayar, p.status, p.alasan_retur, u.nama_lengkap AS kasir,
    (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_penjualan d WHERE d.id_penjualan = p.id_penjualan) AS item
  FROM penjualan p JOIN users u ON u.id_user = p.id_user
  WHERE $where ORDER BY p.tanggal_penjualan DESC, p.id_penjualan DESC");
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Penjualan per barang (hanya yang selesai)
$stmt = $koneksi->prepare("SELECT b.kode_barang, b.nama_barang, b.satuan, b.tipe,
    SUM(d.jumlah) AS unit, SUM(d.subtotal) AS omzet, SUM(d.jumlah * d.harga_beli) AS hpp
  FROM detail_penjualan d
  JOIN penjualan p ON p.id_penjualan = d.id_penjualan
  JOIN barang b ON b.id_barang = d.id_barang
  WHERE p.status = 'selesai' AND $where
  GROUP BY b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.tipe
  ORDER BY omzet DESC, b.nama_barang");
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$perBarang = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalPenjualan = 0.0;
$jumlahSelesai = 0;
$jumlahRetur = 0;
$nilaiRetur = 0.0;
$perMetode = ['tunai' => ['trx' => 0, 'total' => 0.0], 'qris' => ['trx' => 0, 'total' => 0.0]];
$perKasir = [];
$perHari = [];
foreach ($transaksi as $t) {
    if ($t['status'] === 'retur') {
        $jumlahRetur++;
        $nilaiRetur += (float) $t['total'];
        continue;
    }
    $jumlahSelesai++;
    $totalPenjualan += (float) $t['total'];
    $perMetode[$t['metode_bayar']]['trx']++;
    $perMetode[$t['metode_bayar']]['total'] += (float) $t['total'];
    $k = $t['kasir'];
    $perKasir[$k] = $perKasir[$k] ?? ['trx' => 0, 'total' => 0.0];
    $perKasir[$k]['trx']++;
    $perKasir[$k]['total'] += (float) $t['total'];
    $tgl = substr($t['tanggal_penjualan'], 0, 10);
    $perHari[$tgl] = $perHari[$tgl] ?? ['trx' => 0, 'total' => 0.0];
    $perHari[$tgl]['trx']++;
    $perHari[$tgl]['total'] += (float) $t['total'];
}
krsort($perHari);
uasort($perKasir, function ($a, $b) {
    return $b['total'] <=> $a['total'];
});

$unitTerjual = 0;
$totalHpp = 0.0;
$omzetBarang = 0.0;
foreach ($perBarang as $b) {
    $unitTerjual += (int) $b['unit'];
    $totalHpp += (float) $b['hpp'];
    $omzetBarang += (float) $b['omzet'];
}
$labaKotor = $omzetBarang - $totalHpp;
$margin = $omzetBarang > 0 ? $labaKotor / $omzetBarang * 100 : 0;
$maksOmzet = 1.0;
foreach ($perBarang as $b) {
    $maksOmzet = max($maksOmzet, (float) $b['omzet']);
}

if (($_GET['export'] ?? '') !== '') {
    require_once __DIR__ . '/config/export.php';
    $data = [];
    foreach ($transaksi as $t) {
        $data[] = [
            $t['no_nota'], $t['tanggal_penjualan'], $t['kasir'], $t['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai',
            (int) $t['item'], (float) $t['total'], (float) $t['bayar'], (float) $t['kembalian'],
            $t['status'] === 'retur' ? 'Retur' : 'Selesai', (string) $t['alasan_retur'],
        ];
    }
    $data[] = ['', '', '', 'TOTAL (tanpa retur)', $unitTerjual, $totalPenjualan, '', '', '', ''];
    kirim_csv(
        'laporan-penjualan-' . $dari . '_' . $sampai . '.csv',
        ['No. Nota', 'Waktu', 'Kasir', 'Metode', 'Item', 'Total', 'Bayar', 'Kembalian', 'Status', 'Alasan Retur'],
        $data
    );
}

$judul = 'Laporan Penjualan';
$active = 'lap-penjualan';
$ikon = 'bx-receipt';
$aksi_tombol = '<a href="laporan-penjualan.php?export=1&amp;dari=' . h($dari) . '&amp;sampai=' . h($sampai)
    . '&amp;metode=' . h($metode) . '&amp;kasir=' . $idKasir . '" class="btn btn-outline-primary no-print">
    <i class="bx bx-download me-1"></i>Export Excel</a>
  <button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Laporan</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Laporan Penjualan - NERO Koperasi ULBI</h5>
  <div class="small">Periode <?= tanggal_id($dari) ?> s.d. <?= tanggal_id($sampai) ?>
    <?= $metode !== 'semua' ? ' &middot; Metode ' . ($metode === 'qris' ? 'QRIS' : 'Tunai') : '' ?>
    &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="get" action="laporan-penjualan.php" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label" for="dari">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="sampai">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="metode">Metode</label>
        <select class="form-select" id="metode" name="metode">
          <option value="semua" <?= $metode === 'semua' ? 'selected' : '' ?>>Semua</option>
          <option value="tunai" <?= $metode === 'tunai' ? 'selected' : '' ?>>Tunai</option>
          <option value="qris" <?= $metode === 'qris' ? 'selected' : '' ?>>QRIS</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="kasir">Kasir</label>
        <select class="form-select" id="kasir" name="kasir">
          <option value="0">Semua kasir</option>
          <?php foreach ($daftarKasir as $u): ?>
            <option value="<?= (int) $u['id_user'] ?>" <?= $idKasir === (int) $u['id_user'] ? 'selected' : '' ?>><?= h($u['nama_lengkap']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary"><i class="bx bx-filter me-1"></i>Tampilkan</button>
      </div>
    </form>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-green mb-3"><i class="bx bx-money"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($totalPenjualan) ?></div>
      <div class="kpi-label">Total penjualan (tanpa retur)</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-receipt"></i></div>
      <div class="kpi-value"><?= $jumlahSelesai ?></div>
      <div class="kpi-label">Transaksi selesai &middot; <?= $jumlahRetur ?> retur (<?= rupiah($nilaiRetur) ?>)</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-cube"></i></div>
      <div class="kpi-value"><?= number_format($unitTerjual, 0, ',', '.') ?></div>
      <div class="kpi-label">Unit terjual</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-red mb-3"><i class="bx bx-trending-up"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($labaKotor) ?></div>
      <div class="kpi-label">Laba kotor &middot; margin <?= number_format($margin, 1, ',', '.') ?>%</div>
    </div></div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Per Metode Pembayaran</h5></div>
      <div class="card-body">
        <?php foreach (['tunai' => 'Tunai', 'qris' => 'QRIS'] as $kode => $nama): ?>
          <?php $pm = $perMetode[$kode]; $persen = $totalPenjualan > 0 ? $pm['total'] / $totalPenjualan * 100 : 0; ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="fw-semibold"><?= $nama ?> <small class="text-muted">&middot; <?= $pm['trx'] ?> transaksi</small></span>
              <span class="fw-semibold"><?= rupiah($pm['total']) ?></span>
            </div>
            <div class="stok-bar is-ok"><span style="width: <?= max(2, (int) round($persen)) ?>%"></span></div>
            <small class="text-muted"><?= number_format($persen, 1, ',', '.') ?>% dari total</small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Per Kasir</h5></div>
      <div class="table-responsive">
        <table class="table tabel-nero mb-0">
          <thead><tr><th>Kasir</th><th class="text-center">Trx</th><th class="text-end">Total</th></tr></thead>
          <tbody>
            <?php if (count($perKasir) === 0): ?>
              <tr><td colspan="3" class="empty-state"><i class="bx bx-user"></i>Tidak ada data.</td></tr>
            <?php else: ?>
              <?php foreach ($perKasir as $nama => $k): ?>
                <tr><td class="small fw-semibold"><?= h($nama) ?></td><td class="text-center"><?= $k['trx'] ?></td><td class="text-end"><?= rupiah($k['total']) ?></td></tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Per Hari</h5></div>
      <div class="table-responsive" style="max-height:260px">
        <table class="table tabel-nero mb-0">
          <thead><tr><th>Tanggal</th><th class="text-center">Trx</th><th class="text-end">Total</th></tr></thead>
          <tbody>
            <?php if (count($perHari) === 0): ?>
              <tr><td colspan="3" class="empty-state"><i class="bx bx-calendar"></i>Tidak ada data.</td></tr>
            <?php else: ?>
              <?php foreach ($perHari as $tgl => $hr): ?>
                <tr><td class="small text-nowrap"><?= tanggal_id($tgl) ?></td><td class="text-center"><?= $hr['trx'] ?></td><td class="text-end"><?= rupiah($hr['total']) ?></td></tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Penjualan per Barang</h5>
      <small class="text-muted">Diurutkan dari hasil penjualan terbesar</small>
    </div>
    <span class="badge bg-label-warning"><?= count($perBarang) ?> barang</span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Barang</th>
          <th class="text-center">Unit</th>
          <th class="text-end">Hasil Penjualan</th>
          <th class="text-end">HPP</th>
          <th class="text-end">Laba Kotor</th>
          <th style="width:18%">Porsi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($perBarang) === 0): ?>
          <tr><td colspan="6" class="empty-state"><i class="bx bx-package"></i>Belum ada penjualan pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($perBarang as $b): ?>
            <?php $laba = (float) $b['omzet'] - (float) $b['hpp']; ?>
            <tr>
              <td>
                <div class="fw-semibold small"><?= h($b['nama_barang']) ?>
                  <?php if ($b['tipe'] === 'konsinyasi'): ?><span class="badge bg-label-warning ms-1">Konsinyasi</span><?php endif; ?>
                </div>
                <small class="text-muted table-kode"><?= h($b['kode_barang']) ?></small>
              </td>
              <td class="text-center"><?= (int) $b['unit'] ?> <?= h($b['satuan']) ?></td>
              <td class="text-end"><?= rupiah($b['omzet']) ?></td>
              <td class="text-end small"><?= rupiah($b['hpp']) ?></td>
              <td class="text-end fw-semibold <?= $laba >= 0 ? 'nominal-in' : 'nominal-out' ?>"><?= rupiah($laba) ?></td>
              <td><div class="stok-bar is-ok"><span style="width: <?= max(4, (int) round((float) $b['omzet'] / $maksOmzet * 100)) ?>%"></span></div></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th class="text-end">Total</th>
          <th class="text-center"><?= number_format($unitTerjual, 0, ',', '.') ?></th>
          <th class="text-end"><?= rupiah($omzetBarang) ?></th>
          <th class="text-end"><?= rupiah($totalHpp) ?></th>
          <th class="text-end"><?= rupiah($labaKotor) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Detail Transaksi Penjualan</h5>
      <small class="text-muted"><?= count($transaksi) ?> transaksi (retur ditampilkan tetapi tidak dihitung)</small>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>No. Nota</th>
          <th>Waktu</th>
          <th>Kasir</th>
          <th class="text-center">Metode</th>
          <th class="text-center">Item</th>
          <th class="text-end">Total</th>
          <th class="text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($transaksi) === 0): ?>
          <tr><td colspan="7" class="empty-state"><i class="bx bx-receipt"></i>Tidak ada transaksi pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($transaksi as $t): ?>
            <?php $retur = $t['status'] === 'retur'; ?>
            <tr>
              <td><a href="penjualan.php?detail=<?= (int) $t['id_penjualan'] ?>" class="table-kode text-decoration-none"><?= h($t['no_nota']) ?></a></td>
              <td class="small text-nowrap"><?= date('d/m/Y H:i', strtotime($t['tanggal_penjualan'])) ?></td>
              <td class="small"><?= h($t['kasir']) ?></td>
              <td class="text-center"><span class="badge <?= $t['metode_bayar'] === 'qris' ? 'bg-label-info' : 'bg-label-success' ?>"><?= $t['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?></span></td>
              <td class="text-center"><?= (int) $t['item'] ?></td>
              <td class="text-end text-nowrap <?= $retur ? 'text-decoration-line-through text-muted' : '' ?>"><?= rupiah($t['total']) ?></td>
              <td class="text-center"><span class="badge <?= $retur ? 'bg-label-danger' : 'bg-label-success' ?>"><?= $retur ? 'Retur' : 'Selesai' ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="4" class="text-end">Total (tanpa retur)</th>
          <th class="text-center"><?= number_format($unitTerjual, 0, ',', '.') ?></th>
          <th class="text-end"><?= rupiah($totalPenjualan) ?></th>
          <th></th>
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
