<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_supplier'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $telepon = trim($_POST['no_telepon'] ?? '');

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id = (int) ($_POST['id_supplier'] ?? 0);
        if ($nama === '') {
            set_flash('danger', 'Nama supplier wajib diisi.');
            redirect('supplier.php');
        }
        if ($aksi === 'tambah') {
            $stmt = $koneksi->prepare('INSERT INTO supplier (nama_supplier, alamat, no_telepon) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $nama, $alamat, $telepon);
            $stmt->execute();
            set_flash('success', 'Supplier "' . $nama . '" berhasil ditambahkan.');
        } else {
            $stmt = $koneksi->prepare('UPDATE supplier SET nama_supplier = ?, alamat = ?, no_telepon = ? WHERE id_supplier = ?');
            $stmt->bind_param('sssi', $nama, $alamat, $telepon, $id);
            $stmt->execute();
            set_flash('success', 'Data supplier berhasil diperbarui.');
        }
        redirect('supplier.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_supplier'] ?? 0);
        try {
            $stmt = $koneksi->prepare('DELETE FROM supplier WHERE id_supplier = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            set_flash('success', 'Supplier berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Supplier tidak bisa dihapus karena masih memiliki transaksi purchasing.');
        }
        redirect('supplier.php');
    }
}

$daftar = $koneksi->query('SELECT s.*, COUNT(m.id_pembelian) AS jml_transaksi
  FROM supplier s LEFT JOIN pembelian m ON m.id_supplier = s.id_supplier
  GROUP BY s.id_supplier, s.nama_supplier, s.alamat, s.no_telepon ORDER BY s.nama_supplier');

$judul = 'Supplier';
$active = 'supplier';
$ikon = 'bx-store';
$aksi_tombol = '<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
  <i class="bx bx-plus me-1"></i>Tambah Supplier</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th style="width:60px">No</th>
          <th>Nama Supplier</th>
          <th>Alamat</th>
          <th>No. Telepon</th>
          <th class="text-center">Transaksi Masuk</th>
          <th class="text-end" style="width:140px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($daftar->num_rows === 0): ?>
          <tr><td colspan="6" class="empty-state"><i class="bx bx-store"></i>Belum ada supplier.</td></tr>
        <?php else: ?>
          <?php $no = 1; while ($s = $daftar->fetch_assoc()): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= h($s['nama_supplier']) ?></td>
              <td class="small"><?= h($s['alamat'] ?: '-') ?></td>
              <td class="small"><?= h($s['no_telepon'] ?: '-') ?></td>
              <td class="text-center"><span class="badge bg-label-primary"><?= (int) $s['jml_transaksi'] ?></span></td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-primary btn-icon btn-edit"
                  data-bs-toggle="modal" data-bs-target="#modalEdit"
                  data-id="<?= (int) $s['id_supplier'] ?>"
                  data-nama="<?= h($s['nama_supplier']) ?>"
                  data-alamat="<?= h($s['alamat']) ?>"
                  data-telp="<?= h($s['no_telepon']) ?>">
                  <i class="bx bx-edit"></i>
                </button>
                <form method="post" action="supplier.php" class="d-inline"
                  onsubmit="return confirm('Hapus supplier ini?')">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id_supplier" value="<?= (int) $s['id_supplier'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bx bx-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="supplier.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Supplier</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <div class="mb-3">
          <label class="form-label" for="tambahNama">Nama Supplier</label>
          <input type="text" class="form-control" id="tambahNama" name="nama_supplier" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="tambahAlamat">Alamat</label>
          <textarea class="form-control" id="tambahAlamat" name="alamat" rows="2"></textarea>
        </div>
        <div>
          <label class="form-label" for="tambahTelp">No. Telepon</label>
          <input type="text" class="form-control" id="tambahTelp" name="no_telepon" />
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="supplier.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Supplier</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id_supplier" id="editId">
        <div class="mb-3">
          <label class="form-label" for="editNama">Nama Supplier</label>
          <input type="text" class="form-control" id="editNama" name="nama_supplier" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="editAlamat">Alamat</label>
          <textarea class="form-control" id="editAlamat" name="alamat" rows="2"></textarea>
        </div>
        <div>
          <label class="form-label" for="editTelp">No. Telepon</label>
          <input type="text" class="form-control" id="editTelp" name="no_telepon" />
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<?php
$extra_js = '<script>
  document.querySelectorAll(".btn-edit").forEach(function (tombol) {
    tombol.addEventListener("click", function () {
      document.getElementById("editId").value = this.dataset.id;
      document.getElementById("editNama").value = this.dataset.nama;
      document.getElementById("editAlamat").value = this.dataset.alamat;
      document.getElementById("editTelp").value = this.dataset.telp;
    });
  });
</script>';
require __DIR__ . '/includes/footer.php';
