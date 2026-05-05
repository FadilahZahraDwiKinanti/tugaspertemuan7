<?php
require_once __DIR__ . '/bootstrap.php';

$db = anggota_db();
$errors = [];
$values = [
    'kode_anggota' => '',
    'nama' => '',
    'email' => '',
    'telepon' => '',
    'tanggal_lahir' => '',
    'jenis_kelamin' => 'L',
    'status' => 'Aktif',
    'tanggal_daftar' => date('Y-m-d'),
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
    if ($values['tanggal_daftar'] === '') {
        $values['tanggal_daftar'] = date('Y-m-d');
    }

    $check = $db->prepare('SELECT id FROM anggota WHERE kode_anggota = ? OR email = ? LIMIT 1');
    $check->bind_param('ss', $values['kode_anggota'], $values['email']);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = 'Kode anggota atau email sudah digunakan.';
    }

    $photoName = null;
    if ($errors === [] && !empty($_FILES['foto']['name'])) {
        [$photoName, $uploadError] = anggota_upload_photo($_FILES['foto']);
        if ($uploadError) {
            $errors[] = $uploadError;
        }
    }

    if ($errors === []) {
        $stmt = $db->prepare('INSERT INTO anggota (kode_anggota, nama, email, telepon, tanggal_lahir, jenis_kelamin, status, tanggal_daftar, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param(
            'sssssssss',
            $values['kode_anggota'],
            $values['nama'],
            $values['email'],
            $values['telepon'],
            $values['tanggal_lahir'],
            $values['jenis_kelamin'],
            $values['status'],
            $values['tanggal_daftar'],
            $photoName
        );

        if ($stmt->execute()) {
            anggota_flash('success', 'Anggota baru berhasil ditambahkan.');
            anggota_redirect('index.php');
        }

        $errors[] = 'Gagal menyimpan data anggota.';
        if ($photoName) {
            anggota_delete_photo($photoName);
        }
    }
}

anggota_render_header('Tambah Anggota');
?>
<div class="page-header">
    <h1 class="page-title">Tambah Anggota</h1>
    <p class="page-subtitle">Semua field wajib diisi kecuali foto. Status default Aktif dan tanggal daftar default hari ini.</p>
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
                <label for="foto">Foto (opsional)</label>
                <input id="foto" name="foto" type="file" accept="image/*">
            </div>
        </div>

        <div class="toolbar" style="margin-top: 18px;">
            <button class="btn btn-primary" type="submit">Simpan Anggota</button>
            <a class="btn btn-outline" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php
anggota_render_footer();
