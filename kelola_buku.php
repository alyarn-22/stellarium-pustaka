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

$pesanError  = "";
$pesanSukses = "";

$judul      = "";
$pengarang  = "";
$penerbit   = "";
$thnTerbit  = date('Y');
$stokBuku   = "1";
$idKategori = "";

// Ambil daftar kategori untuk dropdown
$daftarKategori = [];
$qKat = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori ASC");
if ($qKat) {
    while ($rowKat = mysqli_fetch_assoc($qKat)) {
        $idK = $rowKat['id_kategori'] ?? '';
        $nmK = $rowKat['nama_kategori'] ?? $rowKat['kategori'] ?? ('Kategori #' . $idK);
        if ($idK !== '') {
            $daftarKategori[] = [
                'id'   => (int) $idK,
                'nama' => (string) $nmK
            ];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul      = trim($_POST['judul'] ?? '');
    $pengarang  = trim($_POST['pengarang'] ?? '');
    $penerbit   = trim($_POST['penerbit'] ?? '');
    $thnTerbit  = trim($_POST['thn_terbit'] ?? date('Y'));
    $stokBuku   = trim($_POST['stok_buku'] ?? '0');
    $idKategori = trim($_POST['id_kategori'] ?? '');

    $thnAngka  = (int) $thnTerbit;
    $stokAngka = (int) $stokBuku;
    $katAngka  = (int) $idKategori;

    if ($judul === '' || $pengarang === '' || $penerbit === '' || $thnAngka < 1000 || $thnAngka > 2100 || $stokAngka < 0 || $katAngka < 1) {
        $pesanError = "Lengkapi semua kolom buku dengan benar (tahun, stok, dan kategori wajib valid).";
    } else {
        $namaCover = "";

        if (isset($_FILES['cover']) && !empty($_FILES['cover']['name']) && (int) $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ((int) $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
                $pesanError = "Gagal mengupload file cover.";
            } else {
                $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
                $bolehExt = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($ext, $bolehExt, true)) {
                    $pesanError = "Format cover harus JPG, JPEG, PNG, atau WEBP.";
                } elseif ((int) $_FILES['cover']['size'] > 2 * 1024 * 1024) {
                    $pesanError = "Ukuran file cover maksimal 2 MB.";
                } else {
                    $folderCover = __DIR__ . '/gambar';
                    if (!is_dir($folderCover)) {
                        mkdir($folderCover, 0777, true);
                    }
                    $namaCover = 'cover_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['cover']['tmp_name'], $folderCover . '/' . $namaCover)) {
                        $pesanError = "Gagal menyimpan file cover ke folder gambar.";
                    }
                }
            }
        }

        if ($pesanError === "") {
            $judulAman     = mysqli_real_escape_string($conn, $judul);
            $pengarangAman = mysqli_real_escape_string($conn, $pengarang);
            $penerbitAman  = mysqli_real_escape_string($conn, $penerbit);
            $coverAman     = mysqli_real_escape_string($conn, $namaCover);

            $sqlInsert = "
                INSERT INTO buku (judul, pengarang, penerbit, thn_terbit, stok_buku, id_kategori, cover)
                VALUES ('$judulAman', '$pengarangAman', '$penerbitAman', $thnAngka, $stokAngka, $katAngka, '$coverAman')
            ";
            $simpan = mysqli_query($conn, $sqlInsert);

            if (!$simpan) {
                $sqlAlt = "
                    INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, stok, id_kategori, gambar)
                    VALUES ('$judulAman', '$pengarangAman', '$penerbitAman', $thnAngka, $stokAngka, $katAngka, '$coverAman')
                ";
                $simpan = mysqli_query($conn, $sqlAlt);
            }

            if ($simpan) {
                $pesanSukses = "Data buku \"" . $judul . "\" berhasil ditambahkan ke katalog.";
                $judul      = "";
                $pengarang  = "";
                $penerbit   = "";
                $thnTerbit  = date('Y');
                $stokBuku   = "1";
                $idKategori = "";
            } else {
                $pesanError = "Gagal menyimpan data buku ke database.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Buku | STELLARIUM PUSTAKA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --page-bg: radial-gradient(circle at 15% 15%, #172554 0%, #0b1120 48%, #050811 100%);
            --topbar-bg: rgba(7, 13, 30, 0.92);
            --card-bg: rgba(15, 23, 42, 0.86);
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

        .form-container {
            max-width: 760px;
            margin: 34px auto 48px;
            padding: 0 18px;
            flex: 1;
            width: 100%;
        }

        .form-card {
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            padding: 34px 36px;
            box-shadow: 0 22px 50px rgba(2, 6, 23, 0.55);
        }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-main);
        }

        .form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 7px;
            letter-spacing: 0.2px;
        }

        .form-control, .form-select {
            padding: 11px 15px;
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

        .form-control::placeholder {
            color: #64748b;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(29, 78, 216, 0.25);
            border-color: #60a5fa;
            color: #ffffff;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.25);
        }

        .upload-box {
            background: rgba(23, 37, 84, 0.34);
            border: 1px dashed rgba(147, 197, 253, 0.36);
            border-radius: 15px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .cover-preview {
            width: 64px;
            height: 88px;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: #93c5fd;
            font-size: 22px;
        }

        .cover-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            border: 1px solid rgba(147, 197, 253, 0.35);
            color: #ffffff;
            border-radius: 12px;
            padding: 11px 22px;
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
            padding: 11px 20px;
            font-weight: 500;
            font-size: 14px;
            text-decoration: none;
        }

        .btn-outline-custom:hover {
            background: rgba(96, 165, 250, 0.12);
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
    <div class="d-flex gap-2">
        <a href="data.php?tabel=buku" class="btn btn-outline-info btn-sm fw-semibold px-3 py-2 rounded-3">
            <i class="bi bi-book me-1"></i> Katalog Buku
        </a>
        <a href="index.php" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
            <i class="bi bi-arrow-left me-1"></i> Menu Utama
        </a>
    </div>
</header>

<main class="form-container">
    <div class="form-card">
        <span class="badge bg-primary bg-opacity-25 text-info border border-primary border-opacity-25 mb-2 px-3 py-1">
            <i class="bi bi-journal-plus me-1"></i> Kelola Koleksi Buku
        </span>
        <h1 class="form-title mb-1">Tambah Buku Baru</h1>
        <p class="small mb-4" style="color: var(--text-muted);">
            Tambahkan koleksi buku baru ke katalog perpustakaan beserta kategori, stok, dan cover.
        </p>

        <?php if ($pesanError !== ""): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($pesanError) ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanSukses !== ""): ?>
            <div class="alert alert-success bg-success bg-opacity-10 border border-success border-opacity-25 text-success small mb-4">
                <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($pesanSukses) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="judul" class="form-label">Judul Buku</label>
                <input type="text" id="judul" name="judul" class="form-control" placeholder="Masukkan judul buku" value="<?= htmlspecialchars($judul) ?>" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="pengarang" class="form-label">Pengarang</label>
                    <input type="text" id="pengarang" name="pengarang" class="form-control" placeholder="Nama pengarang" value="<?= htmlspecialchars($pengarang) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="penerbit" class="form-label">Penerbit</label>
                    <input type="text" id="penerbit" name="penerbit" class="form-control" placeholder="Nama penerbit" value="<?= htmlspecialchars($penerbit) ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="thn_terbit" class="form-label">Tahun Terbit</label>
                    <input type="number" id="thn_terbit" name="thn_terbit" class="form-control" min="1000" max="2100" value="<?= htmlspecialchars($thnTerbit) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stok_buku" class="form-label">Stok Buku</label>
                    <input type="number" id="stok_buku" name="stok_buku" class="form-control" min="0" value="<?= htmlspecialchars($stokBuku) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="id_kategori" class="form-label">Kategori</label>
                    <select id="id_kategori" name="id_kategori" class="form-select" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($daftarKategori as $kat): ?>
                            <option value="<?= (int) $kat['id'] ?>" <?= ((string) $idKategori === (string) $kat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Cover Buku (Opsional)</label>
                <div class="upload-box">
                    <div class="cover-preview" id="previewBox">
                        <i class="bi bi-image" id="previewIcon"></i>
                        <img id="previewImg" src="" alt="Preview Cover" style="display: none;">
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <label for="cover" class="btn btn-sm btn-outline-info rounded-3 px-3 py-1.5 mb-0" style="cursor: pointer;">
                                <i class="bi bi-upload me-1"></i> Pilih Gambar Cover
                            </label>
                            <span id="namaFileCover" class="small" style="color: var(--text-muted);">Belum ada gambar dipilih</span>
                        </div>
                        <input type="file" id="cover" name="cover" class="d-none" accept=".jpg,.jpeg,.png,.webp,image/*" onchange="tampilPreviewCover(this)">
                        <div class="small" style="color: var(--text-muted);">
                            Format JPG, JPEG, PNG, atau WEBP (maksimal 2 MB).
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-1">
                <a href="index.php" class="btn btn-outline-custom">Batal</a>
                <button type="submit" class="btn btn-galaxy">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Buku
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function tampilPreviewCover(input) {
    var namaLabel = document.getElementById("namaFileCover");
    var img = document.getElementById("previewImg");
    var icon = document.getElementById("previewIcon");

    if (input.files && input.files[0]) {
        var file = input.files[0];
        namaLabel.textContent = file.name;

        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            img.style.display = "block";
            icon.style.display = "none";
        };
        reader.readAsDataURL(file);
    } else {
        namaLabel.textContent = "Belum ada gambar dipilih";
        img.src = "";
        img.style.display = "none";
        icon.style.display = "block";
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>