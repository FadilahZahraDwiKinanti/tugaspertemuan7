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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete = $db->prepare('DELETE FROM anggota WHERE id = ?');
    $delete->bind_param('i', $id);

    if ($delete->execute()) {
        anggota_delete_photo($record['foto'] ?? null);
        anggota_flash('success', 'Data anggota berhasil dihapus.');
        anggota_redirect('index.php');
    }

    anggota_flash('danger', 'Gagal menghapus data anggota.');
    anggota_redirect('index.php');
}

anggota_render_header('Hapus Anggota');
?>
<div class="page-header">
    <h1 class="page-title">Hapus Anggota</h1>
    <p class="page-subtitle">Konfirmasi diperlukan sebelum data dihapus. Foto juga akan ikut dihapus jika ada.</p>
</div>

<div class="card">
    <div class="flash flash-danger">
        Anda akan menghapus anggota berikut. Tindakan ini tidak bisa dibatalkan.
    </div>

    <div class="table-wrap" style="margin-bottom: 18px;">
        <table>
            <tr><th>Kode</th><td><?php echo anggota_h($record['kode_anggota'] ?? ''); ?></td></tr>
            <tr><th>Nama</th><td><?php echo anggota_h($record['nama'] ?? ''); ?></td></tr>
            <tr><th>Email</th><td><?php echo anggota_h($record['email'] ?? ''); ?></td></tr>
            <tr><th>Telepon</th><td><?php echo anggota_h($record['telepon'] ?? ''); ?></td></tr>
            <tr><th>Status</th><td><?php echo anggota_h($record['status'] ?? ''); ?></td></tr>
        </table>
    </div>

    <form method="post">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <div class="toolbar">
            <button class="btn btn-danger" type="submit">Ya, Hapus</button>
            <a class="btn btn-outline" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php
anggota_render_footer();
