<?php
session_start();
include('koneksi.php');

// Cek apakah sudah login
if (!isset($_SESSION['id_user']) && !isset($_SESSION['id_anggota']) && !isset($_SESSION['user_id']) && !isset($_SESSION['id'])) {
    echo '<meta content="0; url=login.php?pesan=belum_login" http-equiv="refresh">';
    exit;
}

// Ambil data sesi user
$idLogin = (int) ($_SESSION['id_user'] ?? $_SESSION['id_anggota'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$nama    = $_SESSION['nama_user'] ?? $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';
$role    = $_SESSION['role'] ?? 'Pustakawan';

// Sinkronkan nama & role dari tabel users jika login sebagai petugas/kabid
if ($idLogin > 0 && strtolower(trim($role)) !== 'anggota') {
    $qUser = mysqli_query($conn, "SELECT nama_user, username, role FROM users WHERE id_user = $idLogin LIMIT 1");
    if ($qUser && mysqli_num_rows($qUser) > 0) {
        $dUser = mysqli_fetch_assoc($qUser);
        if (!empty($dUser['nama_user'])) {
            $nama = $dUser['nama_user'];
        } elseif (!empty($dUser['username'])) {
            $nama = $dUser['username'];
        }
        if (!empty($dUser['role'])) {
            $role = $dUser['role'];
        }
        $_SESSION['nama_user'] = $nama;
        $_SESSION['role'] = $role;
    }
}

// Tentukan peran pengguna
$roleKecil    = strtolower(trim($role));
$isKabid      = (strpos($roleKecil, 'kabid') !== false || strpos($roleKecil, 'kepala') !== false || $roleKecil === 'admin');
$isAnggota    = ($roleKecil === 'anggota');
$isPustakawan = (!$isKabid && !$isAnggota);

// Fungsi sederhana menghitung jumlah baris tabel
function hitungData($conn, $tabel) {
    $boleh = ['buku', 'anggota', 'kategori', 'peminjaman', 'pengembalian', 'users', 'kunjungan'];
    if (!in_array($tabel, $boleh, true)) {
        return 0;
    }
    $query = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM `$tabel`");
    if (!$query) {
        return 0;
    }
    $data = mysqli_fetch_assoc($query);
    return (int) ($data['jml'] ?? 0);
}

$jmlBuku         = hitungData($conn, 'buku');
$jmlAnggota      = hitungData($conn, 'anggota');
$jmlKunjungan    = hitungData($conn, 'kunjungan');
$jmlKategori     = hitungData($conn, 'kategori');
$jmlPeminjaman   = hitungData($conn, 'peminjaman');
$jmlPengembalian = hitungData($conn, 'pengembalian');
$jmlUsers        = hitungData($conn, 'users');

// Daftar kartu menu sesuai hak akses
$kartuMenu = [];

if ($isKabid || $isPustakawan) {
    $kartuMenu[] = [
        'judul'     => 'Katalog OPAC',
        'jumlah'    => $jmlBuku,
        'ikon'      => 'bi-book',
        'deskripsi' => 'Cari & lihat ketersediaan koleksi buku perpustakaan',
        'url'       => 'data.php?tabel=buku'
    ];
    $kartuMenu[] = [
        'judul'     => 'Kelola Buku',
        'jumlah'    => $jmlBuku,
        'ikon'      => 'bi-journal-plus',
        'deskripsi' => 'Tambah data koleksi buku baru',
        'url'       => 'kelola_buku.php'
    ];
    $kartuMenu[] = [
        'judul'     => 'Total Anggota',
        'jumlah'    => $jmlAnggota,
        'ikon'      => 'bi-people',
        'deskripsi' => 'Data anggota perpustakaan',
        'url'       => 'data_anggota.php'
    ];
    $kartuMenu[] = [
        'judul'     => 'Daftar Kunjungan',
        'jumlah'    => $jmlKunjungan,
        'ikon'      => 'bi-clipboard-check',
        'deskripsi' => 'Form & riwayat kunjungan perpustakaan',
        'url'       => 'daftar_kunjungan.php'
    ];
}

if ($isKabid) {
    $kartuMenu[] = [
        'judul'     => 'Kategori Buku',
        'jumlah'    => $jmlKategori,
        'ikon'      => 'bi-bookmarks',
        'deskripsi' => 'Kategori koleksi buku',
        'url'       => 'data.php?tabel=kategori'
    ];
}

if ($isKabid || $isPustakawan) {
    $kartuMenu[] = [
        'judul'     => 'Peminjaman',
        'jumlah'    => $jmlPeminjaman,
        'ikon'      => 'bi-journal-arrow-up',
        'deskripsi' => 'Data transaksi peminjaman',
        'url'       => 'data_peminjaman.php'
    ];
    $kartuMenu[] = [
        'judul'     => 'Pengembalian',
        'jumlah'    => $jmlPengembalian,
        'ikon'      => 'bi-journal-check',
        'deskripsi' => 'Data pengembalian & denda buku',
        'url'       => 'tambah_pengembalian.php'
    ];
    $kartuMenu[] = [
        'judul'     => 'Laporan Perpustakaan',
        'jumlah'    => $jmlKunjungan,
        'ikon'      => 'bi-file-earmark-bar-graph',
        'deskripsi' => 'Rekap kunjungan, peminjaman & denda bulanan/tahunan',
        'url'       => 'laporan.php'
    ];
}

if ($isKabid) {
    $kartuMenu[] = [
        'judul'     => 'Kelola Pustakawan',
        'jumlah'    => $jmlUsers,
        'ikon'      => 'bi-person-badge',
        'deskripsi' => 'Akun petugas & kepala bidang',
        'url'       => 'data.php?tabel=users'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Utama | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-bg: rgba(7, 13, 30, 0.94);
            --sidebar-hover: rgba(96, 165, 250, 0.12);
            --sidebar-active: rgba(37, 99, 235, 0.28);
            --page-bg: radial-gradient(circle at 15% 15%, #172554 0%, #0b1120 48%, #050811 100%);
            --card-bg: rgba(15, 23, 42, 0.78);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-soft: rgba(148, 163, 184, 0.18);
            --accent-blue: #60a5fa;
            --accent-soft: #93c5fd;
            --banner-grad: linear-gradient(125deg, rgba(29, 78, 216, 0.36) 0%, rgba(79, 70, 229, 0.28) 55%, rgba(15, 23, 42, 0.88) 100%);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--page-bg);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: var(--sidebar-bg);
            border-right: 1px solid rgba(96, 165, 250, 0.16);
            color: var(--accent-soft);
            padding: 16px 12px 32px;
            overflow-y: auto;
        }

        .sidebar-brand {
            padding: 2px 6px 12px;
            border-bottom: 1px solid rgba(147, 197, 253, 0.16);
            margin-bottom: 8px;
        }

        .brand-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        .logo {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px;
            letter-spacing: 2px;
            font-weight: 700;
            color: #ffffff;
        }

        .brand-pill {
            font-size: 8.5px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(147, 197, 253, 0.5);
            padding: 2px 6px;
            border-radius: 6px;
        }

        .logo-sub {
            font-size: 9.5px;
            color: var(--accent-soft);
            opacity: 0.85;
            margin-top: 5px;
        }

        .menu-title {
            font-size: 9.5px;
            letter-spacing: 1.1px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 600;
            margin: 11px 12px 4px;
        }

        .side-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            margin-bottom: 3px;
            border-radius: 9px;
            color: var(--accent-soft);
            text-decoration: none;
            font-size: 12.5px;
        }

        .side-link:hover {
            background: var(--sidebar-hover);
            color: #ffffff;
        }

        .side-link.active {
            background: var(--sidebar-active);
            border: 1px solid rgba(96, 165, 250, 0.35);
            color: #ffffff;
            font-weight: 500;
        }

        .main {
            margin-left: 260px;
            padding: 24px 34px 40px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 22px;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 31px;
            font-weight: 700;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card-bg);
            padding: 6px 14px;
            border-radius: 12px;
            border: 1px solid var(--border-soft);
        }

        .avatar {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(59, 130, 246, 0.18);
            border-radius: 9px;
            color: var(--accent-blue);
        }

        .welcome {
            background: var(--banner-grad);
            border: 1px solid rgba(96, 165, 250, 0.25);
            border-radius: 18px;
            padding: 28px 30px;
            margin-bottom: 26px;
            position: relative;
            overflow: hidden;
        }

        .welcome::after {
            content: "\f194";
            font-family: "bootstrap-icons";
            position: absolute;
            right: 28px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 104px;
            color: #93c5fd;
            opacity: 0.14;
            pointer-events: none;
        }

        .welcome-badge {
            display: inline-block;
            background: rgba(37, 99, 235, 0.35);
            border: 1px solid rgba(147, 197, 253, 0.4);
            color: #bfdbfe;
            font-size: 10px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .stat-card {
            height: 100%;
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 20px;
        }

        .stat-card:hover {
            border-color: rgba(96, 165, 250, 0.45);
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(59, 130, 246, 0.16);
            color: var(--accent-soft);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--accent-soft);
            margin: 4px 0;
        }

        .bottom-card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 22px 24px;
            height: 100%;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            padding: 11px 0;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            font-size: 13px;
        }

        .stat-row:last-child {
            border-bottom: none;
        }

        .logout-btn {
            border: 1px solid var(--border-soft);
            background: var(--card-bg);
            color: var(--text-main);
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 12.5px;
            text-decoration: none;
        }

        @media (max-width: 991px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }
            .main {
                margin-left: 0;
                padding: 20px 16px 32px;
            }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-row">
            <div class="logo">STELLARIUM</div>
            <span class="brand-pill">PUSTAKA</span>
        </div>
        <div class="logo-sub">Library &amp; Integrated System</div>
    </div>

    <?php if ($isAnggota): ?>
        <div class="menu-title">Portal Anggota</div>
    <?php else: ?>
        <div class="menu-title">Menu Utama</div>
        <a href="index.php" class="side-link active">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <div class="menu-title">Sirkulasi &amp; Layanan</div>
        <a href="tambah_peminjaman.php" class="side-link">
            <i class="bi bi-journal-plus"></i>
            <span>Form Peminjaman</span>
        </a>
        <a href="data_peminjaman.php" class="side-link">
            <i class="bi bi-journal-arrow-up"></i>
            <span>Data Peminjaman</span>
        </a>
        <a href="tambah_pengembalian.php" class="side-link">
            <i class="bi bi-journal-check"></i>
            <span>Pengembalian &amp; Denda</span>
        </a>
        <a href="data.php?tabel=pengembalian" class="side-link">
            <i class="bi bi-receipt"></i>
            <span>Riwayat Pengembalian</span>
        </a>
        <a href="laporan.php" class="side-link">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan Perpustakaan</span>
        </a>

        <div class="menu-title">Katalog &amp; Koleksi</div>
        <a href="data.php?tabel=buku" class="side-link">
            <i class="bi bi-book"></i>
            <span>Cari Buku (OPAC)</span>
        </a>
        <a href="kelola_buku.php" class="side-link">
            <i class="bi bi-journal-plus"></i>
            <span>Kelola Buku</span>
        </a>
        <?php if ($isKabid): ?>
            <a href="data.php?tabel=kategori" class="side-link">
                <i class="bi bi-bookmark"></i>
                <span>Kategori Buku</span>
            </a>
        <?php endif; ?>

        <div class="menu-title">Keanggotaan &amp; Kunjungan</div>
        <a href="data_anggota.php" class="side-link">
            <i class="bi bi-people"></i>
            <span>Kelola Anggota</span>
        </a>
        <a href="daftar_kunjungan.php" class="side-link">
            <i class="bi bi-clipboard-check"></i>
            <span>Daftar Kunjungan</span>
        </a>

        <?php if ($isKabid): ?>
            <div class="menu-title">Administrasi</div>
            <a href="data.php?tabel=users" class="side-link">
                <i class="bi bi-person-badge"></i>
                <span>Kelola Pustakawan</span>
            </a>
        <?php endif; ?>
    <?php endif; ?>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <div class="small text-secondary">Sistem Informasi Perpustakaan</div>
            <h1 class="page-title mb-0"><?= $isAnggota ? "Portal Anggota" : "Dashboard Utama" ?></h1>
        </div>

        <div class="d-flex align-items-center gap-2">
            <div class="profile">
                <div class="avatar"><i class="bi bi-person"></i></div>
                <div>
                    <div class="fw-semibold small"><?= htmlspecialchars($nama) ?></div>
                    <div class="text-secondary" style="font-size: 11px;"><?= htmlspecialchars($role) ?></div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>

    <section class="welcome">
        <span class="welcome-badge"><?= $isAnggota ? "Akun Anggota" : "Sistem Terpadu Perpustakaan" ?></span>
        <h2 class="mt-2 mb-1 fw-bold fs-4">Selamat datang, <?= htmlspecialchars($nama) ?>!</h2>
        <p class="mb-0 small text-light opacity-75">
            <?php if ($isAnggota): ?>
                Akses Katalog OPAC dan Daftar Kunjungan untuk akun anggota telah dinonaktifkan.
            <?php else: ?>
                Kelola pelayanan sirkulasi peminjaman, pengembalian, denda, keanggotaan, kunjungan, dan laporan perpustakaan.
            <?php endif; ?>
        </p>
    </section>

    <section class="mb-4">
        <h2 class="fs-6 fw-bold mb-1">Ringkasan Data</h2>
        <p class="small text-secondary mb-3">Informasi jumlah data yang tersedia sesuai hak akses akun.</p>

        <div class="row g-3">
            <?php if (!empty($kartuMenu)): ?>
                <?php foreach ($kartuMenu as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-4">
                        <a href="<?= htmlspecialchars($item['url']) ?>" class="text-decoration-none text-reset d-block h-100">
                            <div class="stat-card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold small"><?= htmlspecialchars($item['judul']) ?></span>
                                    <div class="stat-icon"><i class="bi <?= htmlspecialchars($item['ikon']) ?>"></i></div>
                                </div>
                                <div class="stat-number"><?= $item['jumlah'] ?></div>
                                <div class="small text-secondary"><?= htmlspecialchars($item['deskripsi']) ?></div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="stat-card">
                        <div class="small text-secondary">Tidak ada menu yang tersedia untuk akun anggota.</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!$isAnggota): ?>
    <div class="row g-3 mt-1">
        <div class="col-12 col-lg-7">
            <section class="bottom-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="fs-6 fw-bold mb-0">Statistik Data Perpustakaan</h2>
                        <span class="small text-secondary">Grafik jumlah data utama</span>
                    </div>
                    <a href="laporan.php" class="btn btn-sm btn-outline-info">Detail Laporan</a>
                </div>
                <div style="height: 250px;">
                    <canvas id="grafikPerpus"></canvas>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-5">
            <section class="bottom-card">
                <h2 class="fs-6 fw-bold mb-1">Ringkasan Statistik</h2>
                <p class="small text-secondary mb-2">Rekap singkat data perpustakaan.</p>

                <div class="stat-row">
                    <span class="text-secondary">Koleksi Buku</span>
                    <strong><?= $jmlBuku ?> judul</strong>
                </div>
                <div class="stat-row">
                    <span class="text-secondary">Anggota Terdaftar</span>
                    <strong><?= $jmlAnggota ?> orang</strong>
                </div>
                <div class="stat-row">
                    <span class="text-secondary">Total Kunjungan</span>
                    <strong><?= $jmlKunjungan ?> kunjungan</strong>
                </div>
                <div class="stat-row">
                    <span class="text-secondary">Peminjaman / Pengembalian</span>
                    <strong><?= $jmlPeminjaman ?> / <?= $jmlPengembalian ?></strong>
                </div>
            </section>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php if (!$isAnggota): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    var canvas = document.getElementById("grafikPerpus");
    if (canvas) {
        new Chart(canvas, {
            type: "bar",
            data: {
                labels: ["Buku", "Anggota", "Kunjungan", "Peminjaman", "Pengembalian"],
                datasets: [{
                    label: "Jumlah",
                    data: [<?= $jmlBuku ?>, <?= $jmlAnggota ?>, <?= $jmlKunjungan ?>, <?= $jmlPeminjaman ?>, <?= $jmlPengembalian ?>],
                    backgroundColor: ["#3b82f6", "#6366f1", "#38bdf8", "#10b981", "#f59e0b"],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: "#94a3b8" }, grid: { color: "rgba(148,163,184,0.08)" } },
                    y: { beginAtZero: true, ticks: { color: "#94a3b8", precision: 0 }, grid: { color: "rgba(148,163,184,0.12)" } }
                }
            }
        });
    }
</script>
<?php endif; ?>
</body>
</html>