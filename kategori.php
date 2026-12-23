<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        if ($nama === '') {
            set_flash('danger', 'Nama kategori wajib diisi.');
            redirect('kategori.php');
        }
        if ($aksi === 'tambah') {
            $stmt = $koneksi->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
            $stmt->bind_param('s', $nama);
            $stmt->execute();
            set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
        } else {
            $stmt = $koneksi->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?');
            $stmt->bind_param('si', $nama, $id);
            $stmt->execute();
            set_flash('success', 'Kategori berhasil diperbarui.');
        }
        redirect('kategori.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        try {
            $stmt = $koneksi->prepare('DELETE FROM kategori WHERE id_kategori = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            set_flash('success', 'Kategori berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Kategori tidak bisa dihapus karena masih dipakai oleh data barang.');
        }
        redirect('kategori.php');
    }
}

$daftar = $koneksi->query('SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_barang) AS jml_barang
  FROM kategori k LEFT JOIN barang b ON b.id_kategori = k.id_kategori
  GROUP BY k.id_kategori, k.nama_kategori ORDER BY k.nama_kategori');

$judul = 'Kategori Barang';
$active = 'kategori';
$ikon = 'bx-category';
$aksi_tombol = '<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
  <i class="bx bx-plus me-1"></i>Tambah Kategori</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th style="width:60px">No</th>
          <th>Nama Kategori</th>
          <th class="text-center">Jumlah Barang</th>
          <th class="text-end" style="width:140px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($daftar->num_rows === 0): ?>
          <tr><td colspan="4" class="empty-state"><i class="bx bx-category"></i>Belum ada kategori.</td></tr>
        <?php else: ?>
          <?php $no = 1; while ($k = $daftar->fetch_assoc()): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= h($k['nama_kategori']) ?></td>
              <td class="text-center"><span class="badge bg-label-primary"><?= (int) $k['jml_barang'] ?></span></td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-primary btn-icon btn-edit"
                  data-bs-toggle="modal" data-bs-target="#modalEdit"
                  data-id="<?= (int) $k['id_kategori'] ?>" data-nama="<?= h($k['nama_kategori']) ?>">
                  <i class="bx bx-edit"></i>
                </button>
                <form method="post" action="kategori.php" class="d-inline"
                  onsubmit="return confirm('Hapus kategori ini?')">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id_kategori" value="<?= (int) $k['id_kategori'] ?>">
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
    <form method="post" action="kategori.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <label class="form-label" for="namaTambah">Nama Kategori</label>
        <input type="text" class="form-control" id="namaTambah" name="nama_kategori" required />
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
    <form method="post" action="kategori.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id_kategori" id="editId">
        <label class="form-label" for="editNama">Nama Kategori</label>
        <input type="text" class="form-control" id="editNama" name="nama_kategori" required />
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
    });
  });
</script>';
require __DIR__ . '/includes/footer.php';
