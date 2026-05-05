<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function anggota_db(): mysqli
{
    static $db = null;

    if ($db instanceof mysqli) {
        return $db;
    }

    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $user = defined('DB_USER') ? DB_USER : 'root';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $name = defined('DB_NAME') ? DB_NAME : 'perpustakaan';

    $db = @new mysqli($host, $user, $pass, $name);

    if ($db->connect_errno) {
        http_response_code(500);
        exit('Koneksi database gagal: ' . htmlspecialchars($db->connect_error, ENT_QUOTES, 'UTF-8'));
    }

    $db->set_charset('utf8mb4');

    return $db;
}

function anggota_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function anggota_flash(string $type, string $message): void
{
    $_SESSION['anggota_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function anggota_consume_flash(): ?array
{
    if (empty($_SESSION['anggota_flash'])) {
        return null;
    }

    $flash = $_SESSION['anggota_flash'];
    unset($_SESSION['anggota_flash']);

    return $flash;
}

function anggota_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function anggota_allowed_statuses(): array
{
    return ['Aktif', 'Nonaktif'];
}

function anggota_allowed_genders(): array
{
    return ['L', 'P'];
}

function anggota_gender_label(string $gender): string
{
    return $gender === 'P' ? 'Perempuan' : 'Laki-laki';
}

function anggota_gender_badge_class(string $gender): string
{
    return $gender === 'P' ? 'badge-secondary' : 'badge-info';
}

function anggota_status_badge_class(string $status): string
{
    return $status === 'Aktif' ? 'badge-success' : 'badge-danger';
}

function anggota_phone_is_valid(string $phone): bool
{
    return (bool) preg_match('/^08\d{8,12}$/', $phone);
}

function anggota_age_is_valid(string $birthDate, int $minimumAge = 10): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $birthDate);

    if (!$date || $date->format('Y-m-d') !== $birthDate) {
        return false;
    }

    $today = new DateTime('today');
    $age = $today->diff($date)->y;

    return $age >= $minimumAge;
}

function anggota_bind_params(mysqli_stmt $stmt, string $types, array &$params): void
{
    if ($params === []) {
        return;
    }

    $bind = [$types];

    foreach ($params as $key => $value) {
        $bind[$key + 1] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $bind);
}

function anggota_unique_filename(string $originalName): string
{
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $extension = $extension !== '' ? '.' . preg_replace('/[^a-z0-9]/', '', $extension) : '';

    return 'anggota_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . $extension;
}

function anggota_upload_photo(array $file): array
{
    if (empty($file['name']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload foto gagal.'];
    }

    if ((int) $file['size'] > 2 * 1024 * 1024) {
        return [null, 'Ukuran foto maksimal 2MB.'];
    }

    $tmp = $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return [null, 'Foto harus berupa gambar JPG, PNG, GIF, atau WEBP.'];
    }

    $filename = anggota_unique_filename($file['name']);
    $destination = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        return [null, 'Gagal menyimpan foto.'];
    }

    return [$filename, null];
}

function anggota_delete_photo(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;

    if (is_file($path)) {
        @unlink($path);
    }
}

function anggota_build_where(array $filters, array &$params): string
{
    $clauses = [];

    if (!empty($filters['search'])) {
        $clauses[] = '(a.nama LIKE ? OR a.email LIKE ? OR a.telepon LIKE ?)';
        $term = '%' . $filters['search'] . '%';
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if (!empty($filters['status']) && in_array($filters['status'], anggota_allowed_statuses(), true)) {
        $clauses[] = 'a.status = ?';
        $params[] = $filters['status'];
    }

    if (!empty($filters['jenis_kelamin']) && in_array($filters['jenis_kelamin'], anggota_allowed_genders(), true)) {
        $clauses[] = 'a.jenis_kelamin = ?';
        $params[] = $filters['jenis_kelamin'];
    }

    return $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
}

function anggota_stats(): array
{
    $db = anggota_db();
    $result = $db->query(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = "Aktif" THEN 1 ELSE 0 END) AS aktif,
            SUM(CASE WHEN status = "Nonaktif" THEN 1 ELSE 0 END) AS nonaktif,
            SUM(CASE WHEN jenis_kelamin = "L" THEN 1 ELSE 0 END) AS laki_laki,
            SUM(CASE WHEN jenis_kelamin = "P" THEN 1 ELSE 0 END) AS perempuan
        FROM anggota'
    );

    $stats = [
        'total' => 0,
        'aktif' => 0,
        'nonaktif' => 0,
        'laki_laki' => 0,
        'perempuan' => 0,
    ];

    if ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
        $stats = array_map('intval', $row);
    }

    return $stats;
}

function anggota_render_header(string $title): void
{
    $title = anggota_h($title);
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --surface: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --primary: #0f766e;
            --primary-dark: #115e59;
            --danger: #b91c1c;
            --success: #15803d;
            --info: #0369a1;
            --warning: #b45309;
            --border: #dbe4ee;
            --shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(180deg, #f8fbfd 0%, #eef4f8 100%);
            color: var(--text);
        }

        .container {
            width: min(1200px, calc(100% - 32px));
            margin: 32px auto 48px;
        }

        .page-header, .card {
            background: var(--surface);
            border: 1px solid rgba(219, 228, 238, 0.9);
            border-radius: 18px;
            box-shadow: var(--shadow);
        }

        .page-header {
            padding: 24px 28px;
            margin-bottom: 20px;
        }

        .page-title {
            margin: 0 0 8px;
            font-size: 30px;
            letter-spacing: -0.03em;
        }

        .page-subtitle {
            margin: 0;
            color: var(--muted);
        }

        .toolbar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            border-radius: 12px;
            padding: 11px 16px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: #e5eef5; color: #0f172a; }
        .btn-danger { background: #fee2e2; color: var(--danger); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }

        .stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .stat {
            background: var(--surface);
            border: 1px solid rgba(219, 228, 238, 0.9);
            border-radius: 16px;
            padding: 18px;
            box-shadow: var(--shadow);
        }

        .stat .label { color: var(--muted); font-size: 13px; margin-bottom: 8px; }
        .stat .value { font-size: 28px; font-weight: 800; letter-spacing: -0.04em; }

        .card { padding: 20px; }

        .flash {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            border: 1px solid transparent;
        }

        .flash-success { background: #ecfdf5; color: #166534; border-color: #bbf7d0; }
        .flash-danger { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        .flash-info { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

        .filters {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 12px;
            margin-bottom: 18px;
        }

        .field, .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field input, .field select, .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 11px 12px;
            font: inherit;
            background: white;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .form-grid .full { grid-column: 1 / -1; }

        .help { font-size: 13px; color: var(--muted); }
        .error-list { margin: 0 0 16px; padding: 14px 16px 14px 34px; background: #fef2f2; color: #991b1b; border-radius: 12px; border: 1px solid #fecaca; }

        table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            text-align: left;
        }

        th { color: #475569; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; }
        .table-wrap { overflow-x: auto; }

        .member-photo {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            object-fit: cover;
            background: #eef2f7;
            border: 1px solid var(--border);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-info { background: #e0f2fe; color: #075985; }
        .badge-secondary { background: #e5e7eb; color: #374151; }

        .actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .pagination {
            display: flex;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .pagination-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: white;
            color: var(--text);
            text-decoration: none;
        }

        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
        .page-link.disabled { pointer-events: none; opacity: 0.45; }

        .empty-state {
            padding: 32px 16px;
            text-align: center;
            color: var(--muted);
        }

        .muted { color: var(--muted); }

        @media (max-width: 960px) {
            .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filters, .form-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 640px) {
            .container { width: min(100% - 20px, 1200px); margin: 20px auto 32px; }
            .page-header { padding: 20px; }
            .page-title { font-size: 24px; }
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
HTML;
}

function anggota_render_footer(): void
{
    echo '</div></body></html>';
}
