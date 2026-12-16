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

$periode = (($_GET['periode'] ?? 'bulan') === 'tahun') ? 'tahun' : 'bulan';
$tahun   = (int) ($_GET['tahun'] ?? date('Y'));
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

$bulan = (int) ($_GET['bulan'] ?? date('n'));
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('n');
}

$jenisLaporan = $_GET['jenis'] ?? 'semua';
if (!in_array($jenisLaporan, ['semua', 'peminjaman', 'pengembalian', 'kunjungan'], true)) {
    $jenisLaporan = 'semua';
}

$namaBulan = [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$labelPeriode = ($periode === 'tahun')
    ? 'Tahun ' . $tahun
    : ($namaBulan[$bulan] . ' ' . $tahun);

// 1. Data Peminjaman
if ($periode === 'tahun') {
    $filterPinjam = "YEAR(p.tgl_pinjam) = $tahun";
} else {
    $filterPinjam = "YEAR(p.tgl_pinjam) = $tahun AND MONTH(p.tgl_pinjam) = $bulan";
}

$sqlPinjam = "
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.jatuh_tempo,
        p.status,
        p.jumlah,
        a.nama_anggota,
        b.judul,
        pg.id_kembali
    FROM peminjaman p
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    LEFT JOIN pengembalian pg ON p.id_pinjam = pg.id_pinjam
    WHERE $filterPinjam
    ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC
";

$dataPinjam = [];
$totalEksemplarPinjam = 0;
$resPinjam = mysqli_query($conn, $sqlPinjam);
if ($resPinjam) {
    while ($row = mysqli_fetch_assoc($resPinjam)) {
        $jml = (int) ($row['jumlah'] ?? 1);
        if ($jml < 1) {
            $jml = 1;
        }
        $row['jumlah'] = $jml;
        $totalEksemplarPinjam += $jml;
        $dataPinjam[] = $row;
    }
}

// 2. Data Pengembalian & Denda
if ($periode === 'tahun') {
    $filterKembali = "YEAR(pg.tgl_kembali) = $tahun";
} else {
    $filterKembali = "YEAR(pg.tgl_kembali) = $tahun AND MONTH(pg.tgl_kembali) = $bulan";
}

$sqlKembali = "
    SELECT
        pg.id_kembali,
        pg.id_pinjam,
        pg.tgl_kembali,
        pg.denda,
        a.nama_anggota,
        b.judul
    FROM pengembalian pg
    LEFT JOIN peminjaman p ON pg.id_pinjam = p.id_pinjam
    LEFT JOIN anggota a ON pg.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    WHERE $filterKembali
    ORDER BY pg.tgl_kembali DESC, pg.id_kembali DESC
";

$dataKembali = [];
$totalDenda = 0;
$resKembali = mysqli_query($conn, $sqlKembali);
if ($resKembali) {
    while ($row = mysqli_fetch_assoc($resKembali)) {
        $denda = (float) ($row['denda'] ?? 0);
        $totalDenda += $denda;
        $dataKembali[] = $row;
    }
}

// 3. Data Kunjungan
$kolomTanggalKunjungan = "";
$kandidatTanggal = ['tgl_kunjungan', 'tanggal_kunjungan', 'tanggal', 'tgl', 'waktu_kunjungan', 'created_at'];
$qContoh = mysqli_query($conn, "SELECT * FROM kunjungan LIMIT 1");
if ($qContoh && mysqli_num_rows($qContoh) > 0) {
    $contoh = mysqli_fetch_assoc($qContoh);
    foreach (array_keys($contoh) as $colName) {
        if (in_array(strtolower($colName), $kandidatTanggal, true)) {
            $kolomTanggalKunjungan = $colName;
            break;
        }
    }
}

if ($kolomTanggalKunjungan !== "") {
    if ($periode === 'tahun') {
        $filterKunjungan = "WHERE YEAR(`$kolomTanggalKunjungan`) = $tahun";
    } else {
        $filterKunjungan = "WHERE YEAR(`$kolomTanggalKunjungan`) = $tahun AND MONTH(`$kolomTanggalKunjungan`) = $bulan";
    }
    $orderKunjungan = "ORDER BY `$kolomTanggalKunjungan` DESC";
} else {
    $filterKunjungan = "";
    $orderKunjungan  = "";
}

$dataKunjungan = [];
$resKunjungan = mysqli_query($conn, "SELECT * FROM kunjungan $filterKunjungan $orderKunjungan");
if ($resKunjungan) {
    while ($row = mysqli_fetch_assoc($resKunjungan)) {
        $dataKunjungan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Perpustakaan | STELLARIUM PUSTAKA</title>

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
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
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
            margin: 32px auto 48px;
            padding: 0 20px;
        }

        .panel-card {
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 20px;
            padding: 26px 28px;
        }

        .page-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-main);
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        .form-select,
        .form-control {
            background: rgba(23, 37, 84, 0.45);
            border: 1px solid rgba(148, 163, 184, 0.24);
            color: var(--accent-soft);
            border-radius: 11px;
            padding: 10px 14px;
            font-size: 13.5px;
            font-weight: 500;
        }

        .form-select option {
            background: #0b1120;
            color: #f8fafc;
        }

        .form-select:focus,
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
            font-size: 13.5px;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
        }

        .summary-box {
            background: rgba(23, 37, 84, 0.55);
            border: 1px solid rgba(96, 165, 250, 0.28);
            border-radius: 16px;
            padding: 18px 20px;
            height: 100%;
        }

        .summary-label {
            font-size: 12px;
            color: #cbd5e1;
            font-weight: 600;
        }

        .summary-value {
            font-size: 26px;
            font-weight: 700;
            color: #ffffff;
            margin: 4px 0 2px;
        }

        .summary-sub {
            font-size: 11.5px;
            color: #93c5fd;
        }

        .section-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 14px;
        }

        .table {
            color: #e2e8f0;
            margin-bottom: 0;
            background: transparent;
        }

        .table > thead {
            background: rgba(30, 58, 138, 0.65);
            border-bottom: 1px solid rgba(147, 197, 253, 0.28);
        }

        .table > thead th {
            color: #bfdbfe;
            font-weight: 600;
            font-size: 12px;
            letter-spacing: 0.7px;
            padding: 12px 14px;
            border: none;
            background: transparent;
            white-space: nowrap;
        }

        .table > tbody, .table > tbody tr, .table > tbody td {
            background: transparent;
        }

        .table > tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(148, 163, 184, 0.14);
            font-size: 13px;
            color: #e2e8f0;
            white-space: nowrap;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            body {
                background: #0b1120 !important;
                color: #f8fafc !important;
                margin: 0 !important;
                padding: 12px !important;
            }
            .topbar, .no-print {
                display: none !important;
            }
            .main-container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .panel-card {
                background: #0f172a !important;
                color: #f8fafc !important;
                border: 1px solid #3b82f6 !important;
                padding: 16px !important;
                margin-bottom: 14px !important;
            }
            .summary-box {
                background: #172554 !important;
                color: #ffffff !important;
                border: 1px solid #60a5fa !important;
            }
            .summary-value, .page-title, .section-title {
                color: #ffffff !important;
            }
            .summary-label, .summary-sub {
                color: #93c5fd !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table {
                width: 100% !important;
                font-size: 11px !important;
                color: #f8fafc !important;
            }
            .table > thead {
                background: #1e3a8a !important;
            }
            .table > thead th {
                color: #bfdbfe !important;
                padding: 7px 8px !important;
                white-space: normal !important;
            }
            .table > tbody td {
                color: #f8fafc !important;
                padding: 7px 8px !important;
                white-space: normal !important;
                word-break: break-word !important;
                border-color: rgba(148, 163, 184, 0.25) !important;
            }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand-wrap">
        <a href="index.php" class="brand">STELLARIUM</a>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-galaxy btn-sm px-3 py-2">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
        <a href="index.php" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
            <i class="bi bi-grid-1x2 me-1"></i> Menu Utama
        </a>
    </div>
</header>

<main class="main-container">
    <div class="panel-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <div class="small text-info mb-1">Rekapitulasi &amp; Statistik Perpustakaan</div>
                <h1 class="page-title mb-1">Laporan Perpustakaan</h1>
                <div class="small" style="color: var(--accent-soft);">
                    Periode: <strong><?= htmlspecialchars($labelPeriode) ?></strong> (<?= htmlspecialchars(ucfirst($periode)) ?>)
                </div>
            </div>
        </div>

        <form method="GET" action="laporan.php" class="row g-3 align-items-end no-print">
            <div class="col-12 col-sm-6 col-md-3">
                <label for="periode" class="form-label">Rentang Waktu</label>
                <select id="periode" name="periode" class="form-select" onchange="toggleBulanField()">
                    <option value="bulan" <?= $periode === 'bulan' ? 'selected' : '' ?>>Per Bulan</option>
                    <option value="tahun" <?= $periode === 'tahun' ? 'selected' : '' ?>>Per Tahun</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3" id="wrapBulan">
                <label for="bulan" class="form-label">Bulan</label>
                <select id="bulan" name="bulan" class="form-select">
                    <?php foreach ($namaBulan as $num => $bln): ?>
                        <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= htmlspecialchars($bln) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label for="tahun" class="form-label">Tahun</label>
                <input type="number" id="tahun" name="tahun" class="form-control" min="2000" max="2100" value="<?= (int) $tahun ?>">
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label for="jenis" class="form-label">Jenis Laporan</label>
                <select id="jenis" name="jenis" class="form-select">
                    <option value="semua" <?= $jenisLaporan === 'semua' ? 'selected' : '' ?>>Semua Data</option>
                    <option value="peminjaman" <?= $jenisLaporan === 'peminjaman' ? 'selected' : '' ?>>Peminjaman</option>
                    <option value="pengembalian" <?= $jenisLaporan === 'pengembalian' ? 'selected' : '' ?>>Pengembalian &amp; Denda</option>
                    <option value="kunjungan" <?= $jenisLaporan === 'kunjungan' ? 'selected' : '' ?>>Kunjungan</option>
                </select>
            </div>

            <div class="col-12 col-md-2 d-grid">
                <button type="submit" class="btn btn-galaxy">
                    <i class="bi bi-funnel me-1"></i> Tampilkan
                </button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="summary-box">
                <div class="summary-label">Total Kunjungan</div>
                <div class="summary-value"><?= count($dataKunjungan) ?></div>
                <div class="summary-sub">Pengunjung tercatat (<?= htmlspecialchars($labelPeriode) ?>)</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="summary-box">
                <div class="summary-label">Transaksi Peminjaman</div>
                <div class="summary-value"><?= count($dataPinjam) ?></div>
                <div class="summary-sub"><?= (int) $totalEksemplarPinjam ?> eksemplar dipinjam</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="summary-box">
                <div class="summary-label">Transaksi Pengembalian</div>
                <div class="summary-value"><?= count($dataKembali) ?></div>
                <div class="summary-sub">Buku dikembalikan (<?= htmlspecialchars($labelPeriode) ?>)</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="summary-box">
                <div class="summary-label">Total Denda</div>
                <div class="summary-value">Rp <?= number_format($totalDenda, 0, ',', '.') ?></div>
                <div class="summary-sub">Akumulasi denda periode ini</div>
            </div>
        </div>
    </div>

    <?php if ($jenisLaporan === 'semua' || $jenisLaporan === 'peminjaman'): ?>
        <section class="panel-card mb-4">
            <h2 class="section-title">Laporan Peminjaman Buku (<?= htmlspecialchars($labelPeriode) ?>)</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Pinjam</th>
                            <th>Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tgl Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dataPinjam)): ?>
                            <?php foreach ($dataPinjam as $i => $row): ?>
                                <?php
                                $st = strtolower(trim($row['status'] ?? ''));
                                $kembali = ($st === 'kembali' || $st === 'dikembalikan' || !empty($row['id_kembali']));
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>#<?= (int) $row['id_pinjam'] ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama_anggota'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['judul'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['tgl_pinjam'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['jatuh_tempo'] ?? '-') ?></td>
                                    <td><?= (int) $row['jumlah'] ?></td>
                                    <td>
                                        <span class="badge <?= $kembali ? 'text-bg-success' : 'text-bg-primary' ?>">
                                            <?= $kembali ? 'Dikembalikan' : 'Dipinjam' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-secondary py-4">Tidak ada data peminjaman pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($jenisLaporan === 'semua' || $jenisLaporan === 'pengembalian'): ?>
        <section class="panel-card mb-4">
            <h2 class="section-title">Laporan Pengembalian &amp; Denda (<?= htmlspecialchars($labelPeriode) ?>)</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Kembali</th>
                            <th>ID Pinjam</th>
                            <th>Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tgl Kembali</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dataKembali)): ?>
                            <?php foreach ($dataKembali as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>#<?= (int) $row['id_kembali'] ?></td>
                                    <td>#<?= (int) ($row['id_pinjam'] ?? 0) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama_anggota'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['judul'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['tgl_kembali'] ?? '-') ?></td>
                                    <td>Rp <?= number_format((float) ($row['denda'] ?? 0), 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">Tidak ada data pengembalian pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($jenisLaporan === 'semua' || $jenisLaporan === 'kunjungan'): ?>
        <section class="panel-card">
            <h2 class="section-title">Laporan Kunjungan Perpustakaan (<?= htmlspecialchars($labelPeriode) ?>)</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <?php if (!empty($dataKunjungan)): ?>
                                <?php foreach (array_keys($dataKunjungan[0]) as $kol): ?>
                                    <th><?= htmlspecialchars(str_replace('_', ' ', strtoupper($kol))) ?></th>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <th>Informasi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dataKunjungan)): ?>
                            <?php foreach ($dataKunjungan as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <?php foreach ($row as $val): ?>
                                        <td><?= htmlspecialchars((string) ($val ?? '-')) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="text-center text-secondary py-4">Tidak ada data kunjungan pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
function toggleBulanField() {
    var periode = document.getElementById("periode").value;
    var wrapBulan = document.getElementById("wrapBulan");
    wrapBulan.style.display = (periode === "tahun") ? "none" : "";
}
window.onload = toggleBulanField;
</script>
</body>
</html>