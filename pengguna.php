<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

$saya = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';
    $id = (int) ($_POST['id_user'] ?? 0);

    if (!in_array($role, ['owner', 'kasir'], true)) {
        $role = 'kasir';
    }

    if ($aksi === 'tambah' || $aksi === 'edit') {
        if ($nama === '' || $username === '') {
            set_flash('danger', 'Nama lengkap dan username wajib diisi.');
            redirect('pengguna.php');
        }
        if ($aksi === 'tambah' && strlen($password) < 6) {
            set_flash('danger', 'Password minimal 6 karakter.');
            redirect('pengguna.php');
        }
        if ($aksi === 'edit' && $password !== '' && strlen($password) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
            redirect('pengguna.php');
        }

        try {
            if ($aksi === 'tambah') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare('INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $nama, $username, $hash, $role);
                $stmt->execute();
                set_flash('success', 'Pengguna "' . $username . '" berhasil ditambahkan.');
            } else {
                if ($id === (int) $saya['id_user'] && $role !== 'owner') {
                    set_flash('danger', 'Role akun sendiri tidak dapat diturunkan.');
                    redirect('pengguna.php');
                }
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $koneksi->prepare('UPDATE users SET nama_lengkap = ?, username = ?, password = ?, role = ? WHERE id_user = ?');
                    $stmt->bind_param('ssssi', $nama, $username, $hash, $role, $id);
                } else {
                    $stmt = $koneksi->prepare('UPDATE users SET nama_lengkap = ?, username = ?, role = ? WHERE id_user = ?');
                    $stmt->bind_param('sssi', $nama, $username, $role, $id);
                }
                $stmt->execute();
                if ($id === (int) $saya['id_user']) {
                    $_SESSION['user']['nama_lengkap'] = $nama;
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['role'] = $role;
                }
                set_flash('success', 'Data pengguna berhasil diperbarui.');
            }
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Username sudah dipakai pengguna lain.');
        }
        redirect('pengguna.php');
    }

    if ($aksi === 'hapus') {
        if ($id === (int) $saya['id_user']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun sendiri.');
            redirect('pengguna.php');
        }
        try {
            $stmt = $koneksi->prepare('DELETE FROM users WHERE id_user = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            set_flash('success', 'Pengguna berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Pengguna tidak bisa dihapus karena tercatat pada transaksi.');
        }
        redirect('pengguna.php');
    }
}

$daftar = $koneksi->query("SELECT * FROM users ORDER BY FIELD(role, 'owner', 'kasir'), nama_lengkap");

$judul = 'Pengguna';
$active = 'pengguna';
$ikon = 'bx-user-circle';
$aksi_tombol = '<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
  <i class="bx bx-plus me-1"></i>Tambah Pengguna</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th style="width:60px">No</th>
          <th>Nama Lengkap</th>
          <th>Username</th>
          <th>Role</th>
          <th class="text-end" style="width:140px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($daftar->num_rows === 0): ?>
          <tr><td colspan="5" class="empty-state"><i class="bx bx-user"></i>Belum ada pengguna.</td></tr>
        <?php else: ?>
          <?php $no = 1; while ($u = $daftar->fetch_assoc()): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td>
                <div class="fw-semibold"><?= h($u['nama_lengkap']) ?></div>
                <?php if ((int) $u['id_user'] === (int) $saya['id_user']): ?>
                  <small class="text-muted">Akun Anda</small>
                <?php endif; ?>
              </td>
              <td class="table-kode"><?= h($u['username']) ?></td>
              <td>
                <span class="badge <?= $u['role'] === 'owner' ? 'bg-label-primary' : 'bg-label-success' ?> text-capitalize">
                  <?= h($u['role']) ?>
                </span>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-primary btn-icon btn-edit"
                  data-bs-toggle="modal" data-bs-target="#modalEdit"
                  data-id="<?= (int) $u['id_user'] ?>"
                  data-nama="<?= h($u['nama_lengkap']) ?>"
                  data-username="<?= h($u['username']) ?>"
                  data-role="<?= h($u['role']) ?>">
                  <i class="bx bx-edit"></i>
                </button>
                <?php if ((int) $u['id_user'] !== (int) $saya['id_user']): ?>
                  <form method="post" action="pengguna.php" class="d-inline"
                    onsubmit="return confirm('Hapus pengguna ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bx bx-trash"></i></button>
                  </form>
                <?php endif; ?>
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
    <form method="post" action="pengguna.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <div class="mb-3">
          <label class="form-label" for="tambahNama">Nama Lengkap</label>
          <input type="text" class="form-control" id="tambahNama" name="nama_lengkap" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="tambahUsername">Username</label>
          <input type="text" class="form-control" id="tambahUsername" name="username" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="tambahPassword">Password</label>
          <input type="password" class="form-control" id="tambahPassword" name="password" minlength="6" required />
        </div>
        <div>
          <label class="form-label" for="tambahRole">Role</label>
          <select class="form-select" id="tambahRole" name="role">
            <option value="kasir">Kasir</option>
            <option value="owner">Owner</option>
          </select>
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
    <form method="post" action="pengguna.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id_user" id="editId">
        <div class="mb-3">
          <label class="form-label" for="editNama">Nama Lengkap</label>
          <input type="text" class="form-control" id="editNama" name="nama_lengkap" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="editUsername">Username</label>
          <input type="text" class="form-control" id="editUsername" name="username" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="editPassword">Password Baru</label>
          <input type="password" class="form-control" id="editPassword" name="password"
            placeholder="Kosongkan jika tidak diubah" />
        </div>
        <div>
          <label class="form-label" for="editRole">Role</label>
          <select class="form-select" id="editRole" name="role">
            <option value="kasir">Kasir</option>
            <option value="owner">Owner</option>
          </select>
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
      document.getElementById("editUsername").value = this.dataset.username;
      document.getElementById("editRole").value = this.dataset.role;
      document.getElementById("editPassword").value = "";
    });
  });
</script>';
require __DIR__ . '/includes/footer.php';
