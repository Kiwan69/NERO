<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

$daftar = $koneksi->query('SELECT b.kode_barang, b.nama_barang, b.satuan, b.harga_beli, b.stok,
    b.stok_minimum, k.nama_kategori
  FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
  ORDER BY k.nama_kategori, b.nama_barang');

$totalJenis = 0;
$totalUnit = 0;
$totalNilai = 0;
$jumlahMenipis = 0;
$jumlahHabis = 0;
$baris = [];
while ($b = $daftar->fetch_assoc()) {
    $b['nilai'] = (float) $b['harga_beli'] * (int) $b['stok'];
    if ((int) $b['stok'] === 0) {
        $b['status'] = 'habis';
        $jumlahHabis++;
    } elseif ((int) $b['stok'] <= (int) $b['stok_minimum']) {
        $b['status'] = 'menipis';
        $jumlahMenipis++;
    } else {
        $b['status'] = 'aman';
    }
    $totalJenis++;
    $totalUnit += (int) $b['stok'];
    $totalNilai += $b['nilai'];
    $baris[] = $b;
}

if (($_GET['export'] ?? '') !== '') {
    require_once __DIR__ . '/config/export.php';
    $data = [];
    foreach ($baris as $b) {
        $status = $b['status'] === 'habis' ? 'Habis' : ($b['status'] === 'menipis' ? 'Menipis' : 'Aman');
        $data[] = [
            $b['kode_barang'], $b['nama_barang'], $b['nama_kategori'], $b['satuan'],
            $b['harga_beli'], $b['stok'], $b['stok_minimum'], $b['nilai'], $status,
        ];
    }
    $data[] = ['', '', '', 'TOTAL', '', $totalUnit, '', $totalNilai, ''];
    kirim_csv(
        'laporan-inventory-' . date('Y-m-d') . '.csv',
        ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Harga Beli', 'Stok', 'Stok Minimum', 'Nilai Stok', 'Status'],
        $data
    );
}

$judul = 'Laporan Inventory';
$active = 'lap-inventory';
$ikon = 'bx-package';
$aksi_tombol = '<a href="laporan-inventory.php?export=1" class="btn btn-outline-primary no-print">
    <i class="bx bx-download me-1"></i>Export Excel</a>
  <button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Laporan</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Laporan Inventory - NERO Koperasi ULBI</h5>
  <div class="small">Posisi stok per <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-package"></i></div>
        <div class="kpi-value"><?= $totalJenis ?></div>
        <div class="kpi-label">Jenis barang</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-cube"></i></div>
        <div class="kpi-value"><?= number_format($totalUnit, 0, ',', '.') ?></div>
        <div class="kpi-label">Total unit stok</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-wallet-alt"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($totalNilai) ?></div>
        <div class="kpi-label">Nilai persediaan</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-red mb-3"><i class="bx bx-error-circle"></i></div>
        <div class="kpi-value"><?= $jumlahMenipis + $jumlahHabis ?></div>
        <div class="kpi-label">Perlu restock (<?= $jumlahHabis ?> habis)</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Posisi Stok per Barang</h5>
    <small class="text-muted">Snapshot <?= tanggal_id(date('Y-m-d')) ?></small>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Barang</th>
          <th>Kategori</th>
          <th class="text-end">Harga Beli</th>
          <th class="text-center">Stok</th>
          <th class="text-center">Minimum</th>
          <th class="text-end">Nilai Stok</th>
          <th class="text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($baris) === 0): ?>
          <tr><td colspan="7" class="empty-state"><i class="bx bx-package"></i>Belum ada data barang.</td></tr>
        <?php else: ?>
          <?php foreach ($baris as $b): ?>
            <tr>
              <td>
                <div class="fw-semibold small"><?= h($b['nama_barang']) ?></div>
                <small class="text-muted table-kode"><?= h($b['kode_barang']) ?></small>
              </td>
              <td class="small"><?= h($b['nama_kategori']) ?></td>
              <td class="text-end small"><?= rupiah($b['harga_beli']) ?></td>
              <td class="text-center"><?= (int) $b['stok'] ?> <?= h($b['satuan']) ?></td>
              <td class="text-center"><?= (int) $b['stok_minimum'] ?></td>
              <td class="text-end"><?= rupiah($b['nilai']) ?></td>
              <td class="text-center">
                <?php if ($b['status'] === 'habis'): ?>
                  <span class="badge bg-label-danger">Habis</span>
                <?php elseif ($b['status'] === 'menipis'): ?>
                  <span class="badge bg-label-warning">Menipis</span>
                <?php else: ?>
                  <span class="badge bg-label-success">Aman</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Total</th>
          <th class="text-center"><?= number_format($totalUnit, 0, ',', '.') ?></th>
          <th></th>
          <th class="text-end"><?= rupiah($totalNilai) ?></th>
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
