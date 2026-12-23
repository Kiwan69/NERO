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
$jenis = $_GET['jenis'] ?? 'semua';
if (!in_array($jenis, ['semua', 'reguler', 'konsinyasi'], true)) {
    $jenis = 'semua';
}

$kondisi = 'm.tanggal_pembelian BETWEEN ? AND ?';
$tipe = 'ss';
$param = [$dari, $sampai];
if ($jenis !== 'semua') {
    $kondisi .= ' AND m.jenis = ?';
    $tipe .= 's';
    $param[] = $jenis;
}

$stmt = $koneksi->prepare("SELECT m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, m.jenis, m.subtotal,
    m.ppn_nominal, m.ongkir, m.total_pembelian, s.nama_supplier, u.nama_lengkap,
    COALESCE((SELECT SUM(d.jumlah) FROM detail_pembelian d WHERE d.id_pembelian = m.id_pembelian), 0) AS unit
  FROM pembelian m
  JOIN supplier s ON s.id_supplier = m.id_supplier
  JOIN users u ON u.id_user = m.id_user
  WHERE $kondisi
  ORDER BY m.tanggal_pembelian DESC, m.id_pembelian DESC");
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$perSupplier = [];
$totalUnit = 0;
$totalSubtotal = 0.0;
$totalPpn = 0.0;
$totalOngkir = 0.0;
$totalNilai = 0.0;
$nilaiReguler = 0.0;
$nilaiKonsinyasi = 0.0;
foreach ($daftar as $d) {
    $totalUnit += (int) $d['unit'];
    $totalSubtotal += (float) $d['subtotal'];
    $totalPpn += (float) $d['ppn_nominal'];
    $totalOngkir += (float) $d['ongkir'];
    $totalNilai += (float) $d['total_pembelian'];
    if ($d['jenis'] === 'konsinyasi') {
        $nilaiKonsinyasi += (float) $d['total_pembelian'];
    } else {
        $nilaiReguler += (float) $d['total_pembelian'];
    }
    $s = $d['nama_supplier'];
    $perSupplier[$s] = $perSupplier[$s] ?? ['jml' => 0, 'unit' => 0, 'nilai' => 0.0];
    $perSupplier[$s]['jml']++;
    $perSupplier[$s]['unit'] += (int) $d['unit'];
    $perSupplier[$s]['nilai'] += (float) $d['total_pembelian'];
}
uasort($perSupplier, function ($a, $b) {
    return $b['nilai'] <=> $a['nilai'];
});

if (($_GET['export'] ?? '') !== '') {
    require_once __DIR__ . '/config/export.php';
    $data = [];
    foreach ($daftar as $d) {
        $data[] = [
            $d['no_transaksi'], $d['tanggal_pembelian'], $d['jenis'] === 'konsinyasi' ? 'Konsinyasi' : 'Reguler',
            $d['nama_supplier'], $d['nama_lengkap'], (int) $d['unit'],
            (float) $d['subtotal'], (float) $d['ppn_nominal'], (float) $d['ongkir'], (float) $d['total_pembelian'],
        ];
    }
    $data[] = ['', '', '', '', 'TOTAL', $totalUnit, $totalSubtotal, $totalPpn, $totalOngkir, $totalNilai];
    kirim_csv(
        'laporan-purchasing-' . $dari . '_' . $sampai . '.csv',
        ['No. Bukti', 'Tanggal', 'Jenis', 'Supplier', 'Petugas', 'Unit', 'Subtotal', 'PPN', 'Ongkir', 'Total'],
        $data
    );
}

$judul = 'Laporan Purchasing';
$active = 'lap-purchasing';
$ikon = 'bx-cart';
$aksi_tombol = '<a href="laporan-purchasing.php?export=1&amp;dari=' . h($dari) . '&amp;sampai=' . h($sampai) . '&amp;jenis=' . h($jenis) . '"
    class="btn btn-outline-primary no-print"><i class="bx bx-download me-1"></i>Export Excel</a>
  <button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Laporan</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Laporan Purchasing - NERO Koperasi ULBI</h5>
  <div class="small">Periode <?= tanggal_id($dari) ?> s.d. <?= tanggal_id($sampai) ?> &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="get" action="laporan-purchasing.php" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label" for="dari">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="sampai">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="jenis">Jenis</label>
        <select class="form-select" id="jenis" name="jenis">
          <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua</option>
          <option value="reguler" <?= $jenis === 'reguler' ? 'selected' : '' ?>>Reguler</option>
          <option value="konsinyasi" <?= $jenis === 'konsinyasi' ? 'selected' : '' ?>>Konsinyasi</option>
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
      <div class="kpi-icon kpi-green mb-3"><i class="bx bx-cart"></i></div>
      <div class="kpi-value"><?= count($daftar) ?></div>
      <div class="kpi-label">Transaksi purchasing</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-cube"></i></div>
      <div class="kpi-value"><?= number_format($totalUnit, 0, ',', '.') ?></div>
      <div class="kpi-label">Unit dibeli</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-money"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($totalNilai) ?></div>
      <div class="kpi-label">Total nilai (reguler <?= rupiah($nilaiReguler) ?> &middot; konsinyasi <?= rupiah($nilaiKonsinyasi) ?>)</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-red mb-3"><i class="bx bx-receipt"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($totalPpn + $totalOngkir) ?></div>
      <div class="kpi-label">PPN <?= rupiah($totalPpn) ?> + ongkir <?= rupiah($totalOngkir) ?></div>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-0">Rekap per Supplier</h5>
        <small class="text-muted"><?= count($perSupplier) ?> supplier &middot; <?= tanggal_id($dari) ?> &ndash; <?= tanggal_id($sampai) ?></small>
      </div>
      <div class="table-responsive">
        <table class="table tabel-nero mb-0">
          <thead>
            <tr>
              <th>Supplier</th>
              <th class="text-center">Trx</th>
              <th class="text-center">Unit</th>
              <th class="text-end">Nilai</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($perSupplier) === 0): ?>
              <tr><td colspan="4" class="empty-state"><i class="bx bx-info-circle"></i>Tidak ada pembelian pada periode ini.</td></tr>
            <?php else: ?>
              <?php foreach ($perSupplier as $nama => $s): ?>
                <tr>
                  <td class="small fw-semibold"><?= h($nama) ?></td>
                  <td class="text-center"><?= (int) $s['jml'] ?></td>
                  <td class="text-center"><?= number_format($s['unit'], 0, ',', '.') ?></td>
                  <td class="text-end"><?= rupiah($s['nilai']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="2" class="text-end">Total</th>
              <th class="text-center"><?= number_format($totalUnit, 0, ',', '.') ?></th>
              <th class="text-end"><?= rupiah($totalNilai) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-0">Detail Transaksi Purchasing</h5>
        <small class="text-muted"><?= count($daftar) ?> transaksi</small>
      </div>
      <div class="table-responsive">
        <table class="table tabel-nero mb-0">
          <thead>
            <tr>
              <th>No. Bukti</th>
              <th>Tanggal</th>
              <th>Supplier</th>
              <th class="text-center">Jenis</th>
              <th class="text-end">Subtotal</th>
              <th class="text-end">PPN</th>
              <th class="text-end">Ongkir</th>
              <th class="text-end">Total</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($daftar) === 0): ?>
              <tr><td colspan="8" class="empty-state"><i class="bx bx-info-circle"></i>Tidak ada transaksi purchasing pada periode ini.</td></tr>
            <?php else: ?>
              <?php foreach ($daftar as $d): ?>
                <tr>
                  <td><a href="purchasing.php?detail=<?= (int) $d['id_pembelian'] ?>"
                      class="table-kode text-decoration-none"><?= h($d['no_transaksi']) ?></a></td>
                  <td class="small text-nowrap"><?= date('d/m/Y', strtotime($d['tanggal_pembelian'])) ?></td>
                  <td class="small"><?= h($d['nama_supplier']) ?></td>
                  <td class="text-center">
                    <span class="badge <?= $d['jenis'] === 'konsinyasi' ? 'bg-label-warning' : 'bg-label-primary' ?>">
                      <?= $d['jenis'] === 'konsinyasi' ? 'Konsinyasi' : 'Reguler' ?>
                    </span>
                  </td>
                  <td class="text-end text-nowrap small"><?= rupiah($d['subtotal']) ?></td>
                  <td class="text-end text-nowrap small"><?= (float) $d['ppn_nominal'] > 0 ? rupiah($d['ppn_nominal']) : '-' ?></td>
                  <td class="text-end text-nowrap small"><?= (float) $d['ongkir'] > 0 ? rupiah($d['ongkir']) : '-' ?></td>
                  <td class="text-end text-nowrap fw-semibold"><?= rupiah($d['total_pembelian']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="4" class="text-end">Total</th>
              <th class="text-end text-nowrap"><?= rupiah($totalSubtotal) ?></th>
              <th class="text-end text-nowrap"><?= rupiah($totalPpn) ?></th>
              <th class="text-end text-nowrap"><?= rupiah($totalOngkir) ?></th>
              <th class="text-end text-nowrap"><?= rupiah($totalNilai) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="print-only mt-4">
  <div class="row">
    <div class="col-6 small text-muted">Dicetak dari NERO &middot; Sistem Informasi Koperasi ULBI</div>
    <div class="col-6 text-end small">Kepala Koperasi: ____________________</div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
