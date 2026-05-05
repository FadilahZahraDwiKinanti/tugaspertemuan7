<?php
require_once __DIR__ . '/bootstrap.php';

$db = anggota_db();
$flash = anggota_consume_flash();
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$genderFilter = trim($_GET['jenis_kelamin'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$filters = [
    'search' => $search,
    'status' => $statusFilter,
    'jenis_kelamin' => $genderFilter,
];

$params = [];
$where = anggota_build_where($filters, $params);

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $sql = 'SELECT a.* FROM anggota a' . $where . ' ORDER BY a.nama ASC';
    $stmt = $db->prepare($sql);
    if ($params !== []) {
        anggota_bind_params($stmt, str_repeat('s', count($params)), $params);
    }
    $stmt->execute();
    $rows = $stmt->get_result();

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="data_anggota_' . date('Ymd_His') . '.xls"');
    echo "<html><head><meta charset='UTF-8'></head><body>";
    echo '<table border="1">';
    echo '<tr><th>Kode</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Tanggal Lahir</th><th>Jenis Kelamin</th><th>Status</th><th>Tanggal Daftar</th></tr>';
    while ($row = $rows->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . anggota_h($row['kode_anggota'] ?? '') . '</td>';
        echo '<td>' . anggota_h($row['nama'] ?? '') . '</td>';
        echo '<td>' . anggota_h($row['email'] ?? '') . '</td>';
        echo '<td>' . anggota_h($row['telepon'] ?? '') . '</td>';
        echo '<td>' . anggota_h($row['tanggal_lahir'] ?? '') . '</td>';
        echo '<td>' . anggota_h(anggota_gender_label((string) ($row['jenis_kelamin'] ?? ''))) . '</td>';
        echo '<td>' . anggota_h($row['status'] ?? '') . '</td>';
        echo '<td>' . anggota_h($row['tanggal_daftar'] ?? '') . '</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit;
}

$countSql = 'SELECT COUNT(*) AS total FROM anggota a' . $where;
$countStmt = $db->prepare($countSql);
if ($params !== []) {
    anggota_bind_params($countStmt, str_repeat('s', count($params)), $params);
}
$countStmt->execute();
$totalRows = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listSql = 'SELECT a.* FROM anggota a' . $where . ' ORDER BY a.nama ASC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
$listStmt = $db->prepare($listSql);
if ($params !== []) {
    anggota_bind_params($listStmt, str_repeat('s', count($params)), $params);
}
$listStmt->execute();
$rows = $listStmt->get_result();
$stats = anggota_stats();

anggota_render_header('Data Anggota');
?>
<div class="page-header">
    <h1 class="page-title">Data Anggota</h1>
    <p class="page-subtitle">Kelola anggota, gunakan search, filter, pagination, dan ekspor ke Excel dari halaman ini.</p>
    <div class="toolbar">
        <a class="btn btn-primary" href="create.php">Tambah Anggota</a>
        <a class="btn btn-secondary" href="?<?php echo http_build_query(array_merge($filters, ['export' => 'excel'])); ?>">Export Excel</a>
    </div>
</div>

<?php if ($flash): ?>
    <div class="flash flash-<?php echo anggota_h($flash['type']); ?>"><?php echo anggota_h($flash['message']); ?></div>
<?php endif; ?>

<div class="stats">
    <div class="stat"><div class="label">Total Anggota</div><div class="value"><?php echo (int) $stats['total']; ?></div></div>
    <div class="stat"><div class="label">Aktif</div><div class="value"><?php echo (int) $stats['aktif']; ?></div></div>
    <div class="stat"><div class="label">Nonaktif</div><div class="value"><?php echo (int) $stats['nonaktif']; ?></div></div>
    <div class="stat"><div class="label">Laki-laki</div><div class="value"><?php echo (int) $stats['laki_laki']; ?></div></div>
    <div class="stat"><div class="label">Perempuan</div><div class="value"><?php echo (int) $stats['perempuan']; ?></div></div>
</div>

<div class="card">
    <form class="filters" method="get">
        <div class="field">
            <label for="search">Search</label>
            <input id="search" type="text" name="search" value="<?php echo anggota_h($search); ?>" placeholder="Nama, email, atau telepon">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua</option>
                <option value="Aktif" <?php echo $statusFilter === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                <option value="Nonaktif" <?php echo $statusFilter === 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
            </select>
        </div>
        <div class="field">
            <label for="jenis_kelamin">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin">
                <option value="">Semua</option>
                <option value="L" <?php echo $genderFilter === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                <option value="P" <?php echo $genderFilter === 'P' ? 'selected' : ''; ?>>Perempuan</option>
            </select>
        </div>
        <div class="field" style="justify-content:end;">
            <button class="btn btn-outline" type="submit">Terapkan</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Jenis Kelamin</th>
                    <th>Status</th>
                    <th>Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows->num_rows === 0): ?>
                    <tr><td colspan="9"><div class="empty-state">Belum ada data anggota yang cocok dengan filter saat ini.</div></td></tr>
                <?php else: ?>
                    <?php while ($row = $rows->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['foto'])): ?>
                                    <img class="member-photo" src="uploads/<?php echo anggota_h($row['foto']); ?>" alt="Foto <?php echo anggota_h($row['nama'] ?? ''); ?>">
                                <?php else: ?>
                                    <div class="member-photo" aria-hidden="true"></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo anggota_h($row['kode_anggota'] ?? ''); ?></td>
                            <td><?php echo anggota_h($row['nama'] ?? ''); ?></td>
                            <td><?php echo anggota_h($row['email'] ?? ''); ?></td>
                            <td><?php echo anggota_h($row['telepon'] ?? ''); ?></td>
                            <td><span class="badge <?php echo anggota_gender_badge_class((string) ($row['jenis_kelamin'] ?? '')); ?>"><?php echo anggota_h(anggota_gender_label((string) ($row['jenis_kelamin'] ?? ''))); ?></span></td>
                            <td><span class="badge <?php echo anggota_status_badge_class((string) ($row['status'] ?? '')); ?>"><?php echo anggota_h($row['status'] ?? ''); ?></span></td>
                            <td><?php echo anggota_h($row['tanggal_daftar'] ?? ''); ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="edit.php?id=<?php echo (int) $row['id']; ?>">Edit</a>
                                    <a class="btn btn-danger" href="delete.php?id=<?php echo (int) $row['id']; ?>">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <div class="muted">Menampilkan <?php echo $totalRows; ?> data, halaman <?php echo $page; ?> dari <?php echo $totalPages; ?>.</div>
        <div class="pagination-links">
            <?php
            $prevQuery = array_merge($filters, ['page' => max(1, $page - 1)]);
            $nextQuery = array_merge($filters, ['page' => min($totalPages, $page + 1)]);
            ?>
            <a class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>" href="?<?php echo http_build_query($prevQuery); ?>">Prev</a>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $pageQuery = array_merge($filters, ['page' => $i]); ?>
                <a class="page-link <?php echo $i === $page ? 'active' : ''; ?>" href="?<?php echo http_build_query($pageQuery); ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <a class="page-link <?php echo $page >= $totalPages ? 'disabled' : ''; ?>" href="?<?php echo http_build_query($nextQuery); ?>">Next</a>
        </div>
    </div>
</div>
<?php
anggota_render_footer();
