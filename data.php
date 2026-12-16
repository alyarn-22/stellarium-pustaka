<?php
session_start();
include('koneksi.php');

// Cek login
if (!isset($_SESSION['id_user']) && !isset($_SESSION['id_anggota']) && !isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    echo '<meta content="0; url=login.php?pesan=belum_login" http-equiv="refresh">';
    exit;
}

$roleSession = strtolower(trim($_SESSION['role'] ?? ''));
$isAnggota   = ($roleSession === 'anggota') || (!empty($_SESSION['id_anggota']) && empty($_SESSION['id_user']));

// Hapus hak akses login anggota untuk OPAC / halaman data.php
if ($isAnggota) {
    echo '<meta content="0; url=login.php?pesan=akses_ditolak" http-equiv="refresh">';
    exit;
}

$tabel = $_GET['tabel'] ?? 'users';
$bolehTabel = ['users', 'buku', 'kategori', 'pengembalian'];

if (!in_array($tabel, $bolehTabel, true)) {
    $tabel = 'users';
}

$judulHalaman = "Data Perpustakaan";
if ($tabel === 'users') {
    $judulHalaman = "Data Pustakawan & Akun";
} elseif ($tabel === 'buku') {
    $judulHalaman = "Katalog Buku (OPAC)";
} elseif ($tabel === 'kategori') {
    $judulHalaman = "Kategori Buku";
} elseif ($tabel === 'pengembalian') {
    $judulHalaman = "Pengembalian & Denda";
}

function cariCover($namaFile) {
    $namaFile = trim((string) $namaFile);
    if ($namaFile === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $namaFile)) {
        return $namaFile;
    }

    $bersih = ltrim($namaFile, '/');
    $folder = [
        $bersih,
        'gambar/' . $bersih,
        'uploads/buku/' . $bersih,
        'uploads/' . $bersih,
        'assets/img/' . $bersih,
        'assets/cover/' . $bersih,
        'img/' . $bersih
    ];

    foreach ($folder as $path) {
        if (file_exists(__DIR__ . '/' . $path)) {
            return $path;
        }
    }

    return 'gambar/' . $bersih;
}

$rows = [];
if ($tabel === 'users') {
    $q = mysqli_query($conn, "SELECT id_user, nama_user, username, role FROM users ORDER BY id_user ASC");
} elseif ($tabel === 'pengembalian') {
    $q = mysqli_query($conn, "
        SELECT
            pg.*,
            a.nama_anggota,
            u.nama_user,
            u.username,
            p.id_buku,
            b.judul
        FROM pengembalian pg
        LEFT JOIN anggota a ON pg.id_anggota = a.id_anggota
        LEFT JOIN users u ON pg.id_user = u.id_user
        LEFT JOIN peminjaman p ON pg.id_pinjam = p.id_pinjam
        LEFT JOIN buku b ON p.id_buku = b.id_buku
        ORDER BY pg.id_kembali DESC
    ");
} else {
    $q = mysqli_query($conn, "SELECT * FROM `$tabel`");
}

if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $rows[] = $r;
    }
}

$kolomTampil = [];
if ($tabel === 'users') {
    $kolomTampil = ['id_user', 'nama_user', 'username', 'role'];
} elseif ($tabel === 'pengembalian' && !empty($rows)) {
    foreach (array_keys($rows[0]) as $k) {
        if (!in_array($k, ['nama_anggota', 'nama_user', 'username', 'id_buku', 'judul'], true)) {
            $kolomTampil[] = $k;
        }
    }
} elseif (!empty($rows)) {
    $kolomTampil = array_keys($rows[0]);
}

$kamusLabel = [
    'id_user'       => 'Petugas',
    'nama_user'     => 'Nama Lengkap',
    'username'      => 'Username',
    'role'          => 'Peran',
    'id_buku'       => 'ID Buku',
    'id_anggota'    => 'Anggota',
    'cover'         => 'Cover',
    'gambar'        => 'Cover',
    'foto'          => 'Cover',
    'judul'         => 'Judul Buku',
    'pengarang'     => 'Pengarang',
    'penerbit'      => 'Penerbit',
    'thn_terbit'    => 'Tahun Terbit',
    'tahun_terbit'  => 'Tahun Terbit',
    'stok_buku'     => 'Stok',
    'stok'          => 'Stok',
    'id_kategori'   => 'Kategori',
    'nama_kategori' => 'Nama Kategori',
    'id_kembali'    => 'ID Kembali',
    'id_pinjam'     => 'Pinjaman & Buku',
    'tgl_pinjam'    => 'Tanggal Pinjam',
    'jatuh_tempo'   => 'Jatuh Tempo',
    'tgl_kembali'   => 'Tanggal Kembali',
    'denda'         => 'Denda',
    'status'        => 'Status',
    'jumlah'        => 'Jumlah'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judulHalaman) ?> | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at 20% 15%, #162238 0%, #091122 55%, #050914 100%);
            color: #e2e8f0;
            min-height: 100vh;
            margin: 0;
        }

        .top-bar {
            background: rgba(9, 17, 34, 0.92);
            border-bottom: 1px solid rgba(148, 163, 184, 0.14);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .brand-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 3px;
            color: #f8fafc;
            text-decoration: none;
        }

        .brand-pill {
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(37, 99, 235, 0.28);
            border: 1px solid rgba(147, 197, 253, 0.5);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .btn-menu-utama {
            background: rgba(15, 23, 42, 0.85);
            color: #e2e8f0;
            border: 1px solid rgba(148, 163, 184, 0.28);
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .btn-menu-utama:hover {
            background: rgba(30, 41, 59, 0.95);
            color: #ffffff;
        }

        .content-wrap {
            max-width: 1180px;
            margin: 34px auto;
            padding: 0 24px 40px;
        }

        .panel-card {
            background: rgba(13, 22, 42, 0.78);
            border: 1px solid rgba(96, 165, 250, 0.16);
            border-radius: 16px;
            padding: 28px 30px;
        }

        .panel-heading {
            font-size: 24px;
            font-weight: 600;
            color: #f8fafc;
            margin-bottom: 22px;
        }

        .table-custom {
            --bs-table-bg: transparent;
            --bs-table-color: #cbd5e1;
            --bs-table-border-color: rgba(148, 163, 184, 0.14);
            margin-bottom: 0;
        }

        .table-custom thead th {
            color: #93c5fd;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.4px;
            white-space: nowrap;
            border-bottom: 1px solid rgba(148, 163, 184, 0.22);
            padding: 12px 16px;
        }

        .table-custom tbody td {
            padding: 14px 16px;
            font-size: 13.5px;
            vertical-align: middle;
        }

        .table-custom tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .cover-thumb {
            width: 46px;
            height: 64px;
            object-fit: cover;
            border-radius: 7px;
            border: 1px solid rgba(148, 163, 184, 0.22);
        }

        .cover-placeholder {
            width: 46px;
            height: 64px;
            border-radius: 7px;
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(148, 163, 184, 0.2);
            color: #93c5fd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
    </style>
</head>
<body>

<header class="top-bar">
    <div class="brand-group">
        <a href="index.php" class="brand-title">STELLARIUM</a>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <a href="index.php" class="btn-menu-utama">
        <i class="bi bi-grid"></i>
        <span>Menu Utama</span>
    </a>
</header>

<main class="content-wrap">
    <section class="panel-card">
        <h1 class="panel-heading"><?= htmlspecialchars($judulHalaman) ?></h1>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <?php foreach ($kolomTampil as $col): ?>
                            <?php
                            $key = strtolower(trim($col));
                            $label = $kamusLabel[$key] ?? ucwords(str_replace('_', ' ', $key));
                            ?>
                            <th><?= htmlspecialchars($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($kolomTampil as $col): ?>
                                    <?php
                                    $colLower = strtolower(trim($col));
                                    $nilai = $row[$col] ?? '-';

                                    if ($tabel === 'pengembalian' && $colLower === 'id_anggota') {
                                        $idAng = (int) ($row['id_anggota'] ?? 0);
                                        $nmAng = $row['nama_anggota'] ?? '';
                                        $nilai = $nmAng !== '' ? ($nmAng . " (ID " . $idAng . ")") : ("Anggota #" . $idAng);
                                    } elseif ($tabel === 'pengembalian' && $colLower === 'id_user') {
                                        $idUsr = (int) ($row['id_user'] ?? 0);
                                        $nmUsr = !empty($row['nama_user']) ? $row['nama_user'] : ($row['username'] ?? '');
                                        $nilai = $nmUsr !== '' ? ($nmUsr . " (ID " . $idUsr . ")") : ("User #" . $idUsr);
                                    } elseif ($tabel === 'pengembalian' && $colLower === 'id_pinjam') {
                                        $idPnj = (int) ($row['id_pinjam'] ?? 0);
                                        $jdBku = $row['judul'] ?? '';
                                        $nilai = $jdBku !== '' ? ("#" . $idPnj . " — " . $jdBku) : ("#" . $idPnj);
                                    } elseif ($tabel === 'pengembalian' && $colLower === 'denda') {
                                        $nilai = "Rp " . number_format((float) $nilai, 0, ',', '.');
                                    }
                                    ?>
                                    <td>
                                        <?php if ($tabel === 'buku' && in_array($colLower, ['cover', 'gambar', 'foto'], true)): ?>
                                            <?php $srcCover = cariCover($row[$col] ?? ''); ?>
                                            <?php if ($srcCover !== ''): ?>
                                                <img
                                                    src="<?= htmlspecialchars($srcCover) ?>"
                                                    alt="<?= htmlspecialchars($row['judul'] ?? 'Cover Buku') ?>"
                                                    class="cover-thumb"
                                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                >
                                                <div class="cover-placeholder" style="display:none;"><i class="bi bi-book"></i></div>
                                            <?php else: ?>
                                                <div class="cover-placeholder"><i class="bi bi-book"></i></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?= htmlspecialchars((string) $nilai) ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= max(1, count($kolomTampil)) ?>" class="text-center text-secondary py-4">
                                Belum ada data.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>