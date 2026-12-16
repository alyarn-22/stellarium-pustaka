<?php
session_start();
include('koneksi.php');

if (!isset($_SESSION['id_user']) && !isset($_SESSION['id_anggota']) && !isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    echo '<meta content="0; url=login.php?pesan=belum_login" http-equiv="refresh">';
    exit;
}

if (strtolower(trim($_SESSION['role'] ?? '')) === 'anggota') {
    echo '<meta content="0; url=data.php?tabel=buku" http-equiv="refresh">';
    exit;
}

$cari   = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT * FROM anggota";
if ($cari !== '') {
    $esc = mysqli_real_escape_string($conn, $cari);
    $sql .= " WHERE nama_anggota LIKE '%$esc%' OR email LIKE '%$esc%'";
}
$sql .= " ORDER BY id_anggota ASC";

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Anggota | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --page-bg: radial-gradient(circle at 15% 15%, #172554 0%, #0b1120 48%, #050811 100%);
            --topbar-bg: rgba(7, 13, 30, 0.9);
            --card-bg: rgba(15, 23, 42, 0.84);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-soft: #93c5fd;
            --border-glow: rgba(96, 165, 250, 0.22);
        }

        body {
            background: var(--page-bg);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: var(--topbar-bg);
            border-bottom: 1px solid rgba(96, 165, 250, 0.16);
            padding: 16px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand {
            margin: 0;
            color: #ffffff;
            font-family: 'Cormorant Garamond', serif;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 2.2px;
            text-decoration: none;
        }

        .brand-pill {
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(147, 197, 253, 0.5);
            padding: 2px 7px;
            border-radius: 6px;
        }

        .main-container {
            max-width: 1320px;
            margin: 36px auto;
            padding: 0 20px 40px;
            flex: 1;
            width: 100%;
        }

        .table-card {
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            padding: 32px;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 700;
            color: var(--text-main);
        }

        .form-control {
            background: rgba(23, 37, 84, 0.45);
            border: 1px solid rgba(148, 163, 184, 0.24);
            color: var(--accent-soft);
            border-radius: 11px;
            padding: 10px 15px;
            font-size: 14px;
            font-weight: 500;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-control:focus {
            background: rgba(29, 78, 216, 0.25);
            border-color: #60a5fa;
            color: #ffffff;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.25);
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            border: 1px solid rgba(147, 197, 253, 0.35);
            color: #ffffff;
            border-radius: 11px;
            padding: 10px 18px;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
        }

        .table {
            color: var(--accent-soft);
            margin-bottom: 0;
            background: transparent;
        }

        .table > thead {
            background: rgba(23, 37, 84, 0.55);
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }

        .table > thead th {
            color: var(--accent-soft);
            font-weight: 600;
            font-size: 12px;
            letter-spacing: 0.8px;
            padding: 13px 12px;
            border: none;
            background: transparent;
            white-space: nowrap;
        }

        .table > tbody, .table > tbody tr, .table > tbody td {
            background: transparent;
        }

        .table > tbody td {
            padding: 13px 12px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            font-size: 13.5px;
            color: var(--accent-soft);
            font-weight: 500;
            white-space: nowrap;
        }

        .table td.wrap-text {
            white-space: normal;
            max-width: 180px;
        }

        .table td.col-email {
            white-space: nowrap;
            padding-right: 20px;
        }

        .table-hover > tbody > tr:hover {
            background-color: rgba(59, 130, 246, 0.12);
            color: #ffffff;
        }

        .action-btns {
            display: flex;
            gap: 4px;
            justify-content: flex-end;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand-wrap">
        <a href="index.php" class="brand">STELLARIUM</a>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <a href="index.php" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
        <i class="bi bi-grid-1x2 me-1"></i> Menu Utama
    </a>
</header>

<main class="main-container">
    <div class="table-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <h2 class="page-title mb-0">Data Anggota Perpustakaan</h2>

            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="cari" class="form-control" placeholder="Cari nama/email..." value="<?= htmlspecialchars($cari) ?>">
                    <button type="submit" class="btn btn-galaxy">Cari</button>
                </form>
                <a href="tambah_anggota.php" class="btn btn-galaxy text-decoration-none">
                    <i class="bi bi-person-plus me-1"></i> Tambah Anggota
                </a>
            </div>
        </div>

        <?php if ($status === 'tambah_berhasil'): ?>
            <div class="alert alert-success bg-success bg-opacity-10 border border-success border-opacity-25 text-success small mb-4">
                <i class="bi bi-check-circle-fill me-1"></i> Data anggota baru berhasil disimpan.
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-uppercase small">No</th>
                        <th class="text-uppercase small">ID</th>
                        <th class="text-uppercase small">Nama Anggota</th>
                        <th class="text-uppercase small">L/P</th>
                        <th class="text-uppercase small">Alamat</th>
                        <th class="text-uppercase small">Tgl Lahir</th>
                        <th class="text-uppercase small">Email</th>
                        <th class="text-uppercase small">Tgl Daftar</th>
                        <th class="text-uppercase small">Masa Berlaku</th>
                        <th class="text-uppercase small text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): $idAgt = (int) ($row['id_anggota'] ?? 0); ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= $idAgt ?></td>
                                <td class="fw-semibold text-white"><?= htmlspecialchars($row['nama_anggota'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-') ?></td>
                                <td class="wrap-text"><?= htmlspecialchars($row['alamat'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['tgl_lahir'] ?? '-') ?></td>
                                <td class="col-email"><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['tgl_daftar'] ?? '-') ?></td>
                                <td><?= htmlspecialchars((string) ($row['masa_berlaku'] ?? '0')) ?> Tahun</td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <a href="cetak_anggota.php?id=<?= $idAgt ?>" class="btn btn-outline-success btn-sm px-2 py-1" title="Cetak Kartu" target="_blank">
                                            <i class="bi bi-card-heading"></i>
                                        </a>
                                        <a href="edit_anggota.php?id=<?= $idAgt ?>" class="btn btn-outline-primary btn-sm px-2 py-1" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="hapus_anggota.php?id=<?= $idAgt ?>" class="btn btn-outline-danger btn-sm px-2 py-1" title="Hapus" onclick="return confirm('Hapus anggota ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-secondary py-5">Belum ada data anggota.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>