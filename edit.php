<?php
require_once __DIR__ . '/bootstrap.php';

$db = anggota_db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    anggota_flash('danger', 'Data anggota tidak ditemukan.');
    anggota_redirect('index.php');
}

$stmt = $db->prepare('SELECT * FROM anggota WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();

if (!$record) {
    anggota_flash('danger', 'Data anggota tidak ditemukan.');
    anggota_redirect('index.php');
}

$errors = [];
$values = [
    'kode_anggota' => $record['kode_anggota'] ?? '',
    'nama' => $record['nama'] ?? '',
    'email' => $record['email'] ?? '',
    'telepon' => $record['telepon'] ?? '',
    'tanggal_lahir' => $record['tanggal_lahir'] ?? '',
    'jenis_kelamin' => $record['jenis_kelamin'] ?? 'L',
    'status' => $record['status'] ?? 'Aktif',
    'tanggal_daftar' => $record['tanggal_daftar'] ?? date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $values[$key] = trim($_POST[$key] ?? $default);
    }

    if ($values['kode_anggota'] === '') {
        $errors[] = 'Kode anggota wajib diisi.';
    }
    if ($values['nama'] === '') {
        $errors[] = 'Nama anggota wajib diisi.';
    }
    if ($values['email'] === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($values['telepon'] === '') {
        $errors[] = 'Telepon wajib diisi.';
    } elseif (!anggota_phone_is_valid($values['telepon'])) {
        $errors[] = 'Format telepon harus diawali 08 dan hanya berisi angka.';
    }
    if ($values['tanggal_lahir'] === '') {
        $errors[] = 'Tanggal lahir wajib diisi.';
    } elseif (!anggota_age_is_valid($values['tanggal_lahir'], 10)) {
        $errors[] = 'Umur anggota minimal 10 tahun.';
    }
    if (!in_array($values['jenis_kelamin'], anggota_allowed_genders(), true)) {
        $errors[] = 'Jenis kelamin tidak valid.';
    }
    if (!in_array($values['status'], anggota_allowed_statuses(), true)) {
        $errors[] = 'Status tidak valid.';
    }

    $check = $db->prepare('SELECT id FROM anggota WHERE (kode_anggota = ? OR email = ?) AND id <> ? LIMIT 1');
    $check->bind_param('ssi', $values['kode_anggota'], $values['email'], $id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = 'Kode anggota atau email sudah digunakan oleh data lain.';
    }

    $photoName = $record['foto'] ?? null;
    if ($errors === [] && !empty($_FILES['foto']['name'])) {
        [$newPhoto, $uploadError] = anggota_upload_photo($_FILES['foto']);
        if ($uploadError) {
            $errors[] = $uploadError;
        } else {
            anggota_delete_photo($photoName);
            $photoName = $newPhoto;
        }
    }

    if ($errors === []) {
        $update = $db->prepare('UPDATE anggota SET kode_anggota = ?, nama = ?, email = ?, telepon = ?, tanggal_lahir = ?, jenis_kelamin = ?, status = ?, tanggal_daftar = ?, foto = ? WHERE id = ?');
        $update->bind_param(
            'sssssssssi',
            $values['kode_anggota'],
            $values['nama'],
            $values['email'],
            $values['telepon'],
            $values['tanggal_lahir'],
            $values['jenis_kelamin'],
            $values['status'],
            $values['tanggal_daftar'],
            $photoName,
            $id
        );

        if ($update->execute()) {
            anggota_flash('success', 'Data anggota berhasil diperbarui.');
            anggota_redirect('index.php');
        }

        $errors[] = 'Gagal memperbarui data anggota.';
    }
}

anggota_render_header('Edit Anggota');
?>
<div class="page-header">
    <h1 class="page-title">Edit Anggota</h1>
    <p class="page-subtitle">Data lama sudah dipopulate. Ubah seperlunya, termasuk foto bila diperlukan.</p>
    <div class="toolbar">
        <a class="btn btn-secondary" href="index.php">Kembali ke daftar</a>
    </div>
</div>

<div class="card">
    <?php if ($errors): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <div><?php echo anggota_h($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="kode_anggota">Kode Anggota</label>
                <input id="kode_anggota" name="kode_anggota" type="text" value="<?php echo anggota_h($values['kode_anggota']); ?>" required>
            </div>
            <div class="form-group">
                <label for="nama">Nama</label>
                <input id="nama" name="nama" type="text" value="<?php echo anggota_h($values['nama']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?php echo anggota_h($values['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="telepon">Telepon</label>
                <input id="telepon" name="telepon" type="text" value="<?php echo anggota_h($values['telepon']); ?>" placeholder="08xxxxxxxxxx" required>
                <div class="help">Gunakan format 08xxxxxxxxxx.</div>
            </div>
            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="<?php echo anggota_h($values['tanggal_lahir']); ?>" required>
            </div>
            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="L" <?php echo $values['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                    <option value="P" <?php echo $values['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="Aktif" <?php echo $values['status'] === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="Nonaktif" <?php echo $values['status'] === 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-group">
                <label for="tanggal_daftar">Tanggal Daftar</label>
                <input id="tanggal_daftar" name="tanggal_daftar" type="date" value="<?php echo anggota_h($values['tanggal_daftar']); ?>" required>
            </div>
            <div class="form-group full">
                <label for="foto">Foto Baru (opsional)</label>
                <input id="foto" name="foto" type="file" accept="image/*">
                <?php if (!empty($record['foto'])): ?>
                    <div class="help">Foto saat ini: <a href="uploads/<?php echo anggota_h($record['foto']); ?>" target="_blank" rel="noopener">lihat file</a></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="toolbar" style="margin-top: 18px;">
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn btn-outline" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php
anggota_render_footer();
