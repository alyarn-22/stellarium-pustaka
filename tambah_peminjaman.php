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

$pesanError = "";
$pesanSukses = "";

$idAnggotaForm      = "";
$idBukuForm         = "";
$jumlahForm         = 1;
$tanggalPinjamForm  = date("Y-m-d");
$tanggalKembaliForm = date("Y-m-d", strtotime("+7 days"));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idAnggotaForm      = trim($_POST["id_anggota"] ?? "");
    $idBukuForm         = trim($_POST["id_buku"] ?? "");
    $jumlahForm         = (int) ($_POST["jumlah"] ?? 1);
    $tanggalPinjamForm  = trim($_POST["tanggal_pinjam"] ?? "");
    $tanggalKembaliForm = trim($_POST["tanggal_kembali"] ?? "");

    $idAnggota = (int) $idAnggotaForm;
    $idBuku    = (int) $idBukuForm;
    $idUser    = (int) ($_SESSION["id_user"] ?? 1);

    if ($idAnggota < 1 || $idBuku < 1 || $jumlahForm < 1 || $tanggalPinjamForm === "" || $tanggalKembaliForm === "") {
        $pesanError = "Harap lengkapi seluruh kolom formulir dengan benar.";
    } elseif ($tanggalKembaliForm < $tanggalPinjamForm) {
        $pesanError = "Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.";
    } else {
        $qAnggota = mysqli_query($conn, "SELECT id_anggota FROM anggota WHERE id_anggota = $idAnggota LIMIT 1");
        $qBuku    = mysqli_query($conn, "SELECT id_buku, judul, stok_buku FROM buku WHERE id_buku = $idBuku LIMIT 1");

        if (!$qAnggota || mysqli_num_rows($qAnggota) === 0) {
            $pesanError = "ID Anggota tidak ditemukan.";
        } elseif (!$qBuku || mysqli_num_rows($qBuku) === 0) {
            $pesanError = "Data buku tidak ditemukan.";
        } else {
            $dBuku = mysqli_fetch_assoc($qBuku);
            $judulBuku = $dBuku["judul"];
            $stokBuku  = (int) $dBuku["stok_buku"];

            if ($stokBuku < $jumlahForm) {
                $pesanError = "Stok buku '" . $judulBuku . "' tidak mencukupi (tersisa " . $stokBuku . ").";
            } else {
                $tglPinjamAman  = mysqli_real_escape_string($conn, $tanggalPinjamForm);
                $tglKembaliAman = mysqli_real_escape_string($conn, $tanggalKembaliForm);

                $simpan = mysqli_query(
                    $conn,
                    "INSERT INTO peminjaman (id_anggota, id_buku, id_user, tgl_pinjam, jatuh_tempo, status, jumlah)
                     VALUES ($idAnggota, $idBuku, $idUser, '$tglPinjamAman', '$tglKembaliAman', 'pinjam', $jumlahForm)"
                );

                if ($simpan) {
                    mysqli_query($conn, "UPDATE buku SET stok_buku = stok_buku - $jumlahForm WHERE id_buku = $idBuku");
                    $pesanSukses = "Peminjaman berhasil dicatat. Buku '" . $judulBuku . "' sebanyak " . $jumlahForm . " unit berhasil dipinjam.";
                    $idAnggotaForm = "";
                    $idBukuForm = "";
                    $jumlahForm = 1;
                } else {
                    $pesanError = "Gagal menyimpan data peminjaman.";
                }
            }
        }
    }
}

$resAnggota = mysqli_query($conn, "SELECT id_anggota, nama_anggota FROM anggota ORDER BY id_anggota ASC");
$resBuku    = mysqli_query($conn, "SELECT id_buku, judul, stok_buku FROM buku WHERE stok_buku > 0 ORDER BY id_buku ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form Pinjam Buku | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --page-bg: radial-gradient(circle at 15% 15%, #172554 0%, #0b1120 48%, #050811 100%);
            --topbar-bg: rgba(7, 13, 30, 0.9);
            --card-bg: rgba(15, 23, 42, 0.82);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-soft: #93c5fd;
            --border-glow: rgba(96, 165, 250, 0.24);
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

        .form-container {
            max-width: 680px;
            margin: 40px auto;
            padding: 0 16px;
            flex: 1;
            width: 100%;
        }

        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            padding: 38px;
        }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-main);
        }

        .form-label {
            font-size: 13px;
            font-weight: 500;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: rgba(23, 37, 84, 0.45);
            color: var(--accent-soft);
            font-size: 14px;
            font-weight: 500;
        }

        .form-select option {
            background: #0b1120;
            color: #f8fafc;
        }

        .form-control[readonly] {
            background: rgba(7, 13, 30, 0.72);
            color: #cbd5e1;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(29, 78, 216, 0.25);
            border-color: #60a5fa;
            color: #ffffff;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.25);
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff;
            border: 1px solid rgba(147, 197, 253, 0.35);
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
        }

        .btn-outline-custom {
            border: 1px solid rgba(148, 163, 184, 0.3);
            color: #cbd5e1;
            background: transparent;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 500;
            font-size: 14px;
            text-decoration: none;
        }

        .btn-outline-custom:hover {
            background: rgba(96, 165, 250, 0.1);
            color: #ffffff;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand-wrap">
        <h1 class="brand">STELLARIUM</h1>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <a href="index.php" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
        <i class="bi bi-arrow-left me-1"></i> Menu Utama
    </a>
</header>

<main class="form-container">
    <div class="form-card">
        <span class="badge bg-primary bg-opacity-25 text-info border border-primary border-opacity-25 mb-2 px-3 py-1">
            Form Pinjam Buku
        </span>
        <h2 class="form-title mb-1">Formulir Peminjaman</h2>
        <p class="small mb-4" style="color: var(--text-muted);">
            Catat transaksi peminjaman buku perpustakaan dengan cepat dan akurat.
        </p>

        <?php if ($pesanError !== ""): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($pesanError) ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanSukses !== ""): ?>
            <div class="alert alert-success bg-success bg-opacity-10 border border-success border-opacity-25 text-success small">
                <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($pesanSukses) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">ID Anggota</label>
                <select name="id_anggota" class="form-select" required>
                    <option value="">Pilih ID & Nama Anggota</option>
                    <?php while ($a = mysqli_fetch_assoc($resAnggota)): ?>
                        <option value="<?= (int) $a['id_anggota'] ?>" <?= ($idAnggotaForm == $a['id_anggota']) ? 'selected' : '' ?>>
                            ID <?= (int) $a['id_anggota'] ?> — <?= htmlspecialchars($a['nama_anggota']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">ID Buku & Judul Buku</label>
                <select name="id_buku" id="id_buku" class="form-select" required onchange="updateInfoBuku()">
                    <option value="" data-judul="" data-stok="">Pilih Koleksi Buku</option>
                    <?php while ($b = mysqli_fetch_assoc($resBuku)): ?>
                        <option
                            value="<?= (int) $b['id_buku'] ?>"
                            data-judul="<?= htmlspecialchars($b['judul']) ?>"
                            data-stok="<?= (int) $b['stok_buku'] ?>"
                            <?= ($idBukuForm == $b['id_buku']) ? 'selected' : '' ?>
                        >
                            ID <?= (int) $b['id_buku'] ?> — <?= htmlspecialchars($b['judul']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Judul Buku (Terisi Otomatis)</label>
                <input type="text" id="judul_buku_preview" class="form-control" placeholder="Judul buku akan muncul otomatis" readonly>
                <div id="info_stok" class="form-text text-info small mt-1" style="display: none;"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">Jumlah Pinjam</label>
                <input type="number" name="jumlah" class="form-control" value="<?= (int) $jumlahForm ?>" min="1" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal Pinjam</label>
                    <input type="date" name="tanggal_pinjam" class="form-control" value="<?= htmlspecialchars($tanggalPinjamForm) ?>" required>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="form-label">Jatuh Tempo (Tanggal Kembali)</label>
                    <input type="date" name="tanggal_kembali" class="form-control" value="<?= htmlspecialchars($tanggalKembaliForm) ?>" required>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-outline-custom">Batal</a>
                <button type="submit" class="btn btn-galaxy">
                    <i class="bi bi-save me-1"></i> Simpan Peminjaman
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function updateInfoBuku() {
    var select = document.getElementById("id_buku");
    var opt = select.options[select.selectedIndex];
    var judul = opt ? (opt.getAttribute("data-judul") || "") : "";
    var stok = opt ? (opt.getAttribute("data-stok") || "") : "";

    document.getElementById("judul_buku_preview").value = judul;

    var infoStok = document.getElementById("info_stok");
    if (stok !== "") {
        infoStok.style.display = "block";
        infoStok.innerHTML = '<i class="bi bi-info-circle me-1"></i> Stok tersedia: <strong>' + stok + ' unit</strong>';
    } else {
        infoStok.style.display = "none";
        infoStok.innerHTML = "";
    }
}
window.onload = updateInfoBuku;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>