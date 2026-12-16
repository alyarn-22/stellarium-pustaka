<?php
session_start();
include('koneksi.php');

// Cek login
if (!isset($_SESSION['id_user']) && !isset($_SESSION['id_anggota']) && !isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    echo '<meta content="0; url=login.php?pesan=belum_login" http-equiv="refresh">';
    exit;
}

// Blokir role anggota
if (strtolower(trim($_SESSION['role'] ?? '')) === 'anggota') {
    echo '<meta content="0; url=data.php?tabel=buku" http-equiv="refresh">';
    exit;
}

$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        p.id_pinjam,
        p.id_anggota,
        p.id_buku,
        p.id_user,
        p.tgl_pinjam,
        p.jatuh_tempo,
        p.status,
        p.jumlah,
        a.nama_anggota,
        b.judul,
        pg.id_kembali,
        pg.tgl_kembali
    FROM peminjaman p
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    LEFT JOIN pengembalian pg ON p.id_pinjam = pg.id_pinjam
";

if ($cari !== '') {
    $esc = mysqli_real_escape_string($conn, $cari);
    $sql .= " WHERE a.nama_anggota LIKE '%$esc%' OR b.judul LIKE '%$esc%' OR p.status LIKE '%$esc%'";
}

$sql .= " ORDER BY p.id_pinjam DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Peminjaman | STELLARIUM PUSTAKA</title>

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
            max-width: 1260px;
            margin: 36px auto;
            padding: 0 20px 40px;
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
            padding: 13px 14px;
            border: none;
            background: transparent;
            white-space: nowrap;
        }

        .table > tbody, .table > tbody tr, .table > tbody td {
            background: transparent;
        }

        .table > tbody td {
            padding: 13px 14px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            font-size: 13.5px;
            color: var(--accent-soft);
            font-weight: 500;
            white-space: nowrap;
        }

        .table-hover > tbody > tr:hover {
            background-color: rgba(59, 130, 246, 0.12);
            color: #ffffff;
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
            <div>
                <h2 class="page-title mb-0">Data Peminjaman Buku</h2>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="cari" class="form-control" placeholder="Cari anggota/buku/status..." value="<?= htmlspecialchars($cari) ?>">
                    <button type="submit" class="btn btn-galaxy">Cari</button>
                </form>
                <a href="tambah_peminjaman.php" class="btn btn-galaxy text-decoration-none">
                    <i class="bi bi-journal-plus me-1"></i> Form Peminjaman
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-uppercase small">No</th>
                        <th class="text-uppercase small">ID Pinjam</th>
                        <th class="text-uppercase small">Anggota</th>
                        <th class="text-uppercase small">Judul Buku</th>
                        <th class="text-uppercase small">Tgl Pinjam</th>
                        <th class="text-uppercase small">Jatuh Tempo</th>
                        <th class="text-uppercase small">Jumlah</th>
                        <th class="text-uppercase small">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                            $rawStatus = strtolower(trim($row['status'] ?? ''));
                            $sudahKembali = ($rawStatus === 'kembali' || $rawStatus === 'dikembalikan' || !empty($row['id_kembali']));
                            $labelStatus = $sudahKembali ? 'Dikembalikan' : 'Dipinjam';
                            $namaAnggota = !empty($row['nama_anggota']) ? $row['nama_anggota'] : ('Anggota #' . ($row['id_anggota'] ?? '-'));
                            $judulBuku   = !empty($row['judul']) ? $row['judul'] : ('Buku #' . ($row['id_buku'] ?? '-'));
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= (int) ($row['id_pinjam'] ?? 0) ?></td>
                                <td class="fw-semibold text-white"><?= htmlspecialchars($namaAnggota) ?></td>
                                <td><?= htmlspecialchars($judulBuku) ?></td>
                                <td><?= htmlspecialchars($row['tgl_pinjam'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['jatuh_tempo'] ?? '-') ?></td>
                                <td><?= (int) ($row['jumlah'] ?? 1) ?></td>
                                <td>
                                    <?php if ($sudahKembali): ?>
                                        <span class="badge text-bg-success"><?= htmlspecialchars($labelStatus) ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-primary"><?= htmlspecialchars($labelStatus) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">Belum ada data peminjaman.</td>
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