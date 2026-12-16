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

$idAnggota = (int) ($_GET['id'] ?? $_GET['id_anggota'] ?? 0);
if ($idAnggota < 1) {
    die("ID Anggota tidak valid.");
}

$qAnggota = mysqli_query($conn, "SELECT * FROM anggota WHERE id_anggota = $idAnggota LIMIT 1");
if (!$qAnggota || mysqli_num_rows($qAnggota) === 0) {
    die("Data anggota tidak ditemukan.");
}
$anggota = mysqli_fetch_assoc($qAnggota);

// Cek foto anggota jika ada
$fotoFile = trim((string) ($anggota['foto'] ?? ''));
$pathFoto = "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg";

if ($fotoFile !== '') {
    $bersih = ltrim($fotoFile, '/');
    $kandidat = [
        $bersih,
        "uploads/anggota/" . $bersih,
        "gambar/anggota/" . $bersih,
        "gambar/" . $bersih,
        "uploads/" . $bersih
    ];
    foreach ($kandidat as $p) {
        if (file_exists(__DIR__ . '/' . $p)) {
            $pathFoto = $p;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Kartu Anggota - #<?= (int) $anggota['id_anggota'] ?> | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1e293b;
            padding: 30px 0;
        }

        .id-card {
            width: 380px;
            height: 230px;
            background: radial-gradient(circle at 15% 20%, #1e3a8a 0%, #0f172a 60%, #060913 100%);
            border-radius: 16px;
            color: #ffffff;
            padding: 20px;
            position: relative;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.3);
            border: 1px solid rgba(147, 197, 253, 0.3);
            overflow: hidden;
            margin: 0 auto;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .card-header-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: #f8fafc;
        }

        .card-sub-brand {
            font-size: 8px;
            letter-spacing: 1.2px;
            color: #93c5fd;
            text-transform: uppercase;
        }

        .card-badge {
            font-size: 9px;
            background: rgba(37, 99, 235, 0.55);
            border: 1px solid rgba(125, 211, 252, 0.35);
            color: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .card-avatar {
            width: 75px;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            background: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .card-label {
            font-size: 9px;
            color: #93c5fd;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1px;
        }

        .card-value {
            font-size: 12px;
            font-weight: 600;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-footer-info {
            font-size: 9px;
            color: #cbd5e1;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .id-card {
                background: radial-gradient(circle at 15% 20%, #1e3a8a 0%, #0f172a 60%, #060913 100%) !important;
                color: #ffffff !important;
                box-shadow: none !important;
                border: 1px solid #0f172a !important;
                page-break-inside: avoid;
            }
            .card-header-brand,
            .card-value,
            .card-badge {
                color: #ffffff !important;
            }
            .card-sub-brand,
            .card-label {
                color: #93c5fd !important;
            }
            .card-footer-info {
                color: #cbd5e1 !important;
            }
        }
    </style>
</head>
<body>

<div class="container text-center">
    <div class="no-print mb-4">
        <h3 class="fw-bold" style="font-family: 'Cormorant Garamond', serif;">Cetak Kartu Anggota</h3>
        <p class="text-secondary small">Pastikan printer terhubung dengan baik sebelum melakukan pencetakan.</p>
        <div class="d-flex justify-content-center gap-2">
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm px-4">
                <i class="bi bi-printer me-1"></i> Cetak Kartu
            </button>
            <a href="data_anggota.php" class="btn btn-outline-secondary btn-sm px-4">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <div class="id-card d-flex flex-column justify-content-between">
        <div class="d-flex justify-content-between align-items-start border-bottom border-light border-opacity-10 pb-2">
            <div>
                <div class="card-header-brand">STELLARIUM PUSTAKA</div>
                <div class="card-sub-brand">Perpustakaan Digital &amp; Terpadu</div>
            </div>
            <span class="badge card-badge">
                MEMBER CARD
            </span>
        </div>

        <div class="row align-items-center g-2 my-auto">
            <div class="col-auto">
                <img
                    src="<?= htmlspecialchars($pathFoto) ?>"
                    alt="Foto Anggota"
                    class="card-avatar"
                    onerror="this.src='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg'"
                >
            </div>
            <div class="col text-start ps-2">
                <div class="mb-1">
                    <div class="card-label">ID Anggota</div>
                    <div class="card-value" style="font-size: 13px; color: #60a5fa;">#<?= (int) $anggota['id_anggota'] ?></div>
                </div>
                <div class="mb-1">
                    <div class="card-label">Nama Lengkap</div>
                    <div class="card-value"><?= htmlspecialchars($anggota['nama_anggota'] ?? '-') ?></div>
                </div>
                <div>
                    <div class="card-label">Jenis Kelamin</div>
                    <div class="card-value"><?= htmlspecialchars($anggota['jenis_kelamin'] ?? '-') ?></div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-light border-opacity-10 card-footer-info">
            <div>Terdaftar: <?= htmlspecialchars($anggota['tgl_daftar'] ?? '-') ?></div>
            <div>Masa Berlaku: <strong><?= (int) ($anggota['masa_berlaku'] ?? 0) ?> Tahun</strong></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>