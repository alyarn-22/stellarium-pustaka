<?php
require_once "cek_login.php";
require_once "koneksi.php";

$error = "";

$nama = "";
$jenis_kelamin = "";
$email = "";
$alamat = "";
$tgl_lahir = "";
$tgl_daftar = date('Y-m-d');
$masa_berlaku = 1;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama          = trim($_POST["nama_anggota"] ?? "");
    $jenis_kelamin = trim($_POST["jenis_kelamin"] ?? "");
    $email         = trim($_POST["email"] ?? "");
    $password_raw  = $_POST["password"] ?? "";
    $alamat        = trim($_POST["alamat"] ?? "");
    $tgl_lahir     = trim($_POST["tgl_lahir"] ?? "");
    $tgl_daftar    = $_POST["tgl_daftar"] ?? date('Y-m-d');
    $masa_berlaku  = filter_input(
        INPUT_POST,
        "masa_berlaku",
        FILTER_VALIDATE_INT
    ) ?: 1;

    if (
        $nama === "" ||
        $jenis_kelamin === "" ||
        $email === "" ||
        $password_raw === "" ||
        $alamat === "" ||
        $tgl_lahir === "" ||
        $tgl_daftar === ""
    ) {
        $error = "Semua kolom wajib diisi!";
    } elseif (
        !in_array($jenis_kelamin, ["Laki-Laki", "Perempuan"], true)
    ) {
        $error = "Jenis kelamin tidak valid.";
    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $tgl_lahir) ||
        DateTime::createFromFormat('!Y-m-d', $tgl_lahir)->format('Y-m-d') !== $tgl_lahir
    ) {
        $error = "Tanggal lahir tidak valid.";
    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $tgl_daftar) ||
        DateTime::createFromFormat('!Y-m-d', $tgl_daftar)->format('Y-m-d') !== $tgl_daftar
    ) {
        $error = "Tanggal daftar tidak valid.";
    } elseif ($masa_berlaku < 1 || $masa_berlaku > 100) {
        $error = "Masa berlaku harus antara 1 sampai 100 tahun.";
    } else {
        $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO anggota 
            (nama_anggota, jenis_kelamin, alamat, tgl_lahir, email, password, tgl_daftar, masa_berlaku) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssi",
                $nama,
                $jenis_kelamin,
                $alamat,
                $tgl_lahir,
                $email,
                $password_hash,
                $tgl_daftar,
                $masa_berlaku
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: data_anggota.php?status=tambah_berhasil");
                exit;
            } else {
                $error = "Gagal menyimpan data anggota: " . mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            $error = "Gagal menyiapkan penyimpanan data: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Anggota | STELLARIUM PUSTAKA</title>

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
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--text-main);
            min-height: 100vh;
            margin: 0;
        }

        .topbar {
            background: var(--topbar-bg);
            backdrop-filter: blur(14px);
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
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(147, 197, 253, 0.5);
            padding: 2px 7px;
            border-radius: 6px;
            text-shadow: 0 0 10px rgba(147, 197, 253, 0.85);
            box-shadow: 0 0 14px rgba(59, 130, 246, 0.38);
        }

        .card-form {
            max-width: 700px;
            margin: 36px auto;
            padding: 36px;
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            box-shadow: 0 20px 45px rgba(2, 6, 23, 0.55);
        }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: 0.4px;
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff;
            border: 1px solid rgba(147, 197, 253, 0.35);
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.4);
        }

        .btn-outline-custom {
            border: 1px solid rgba(148, 163, 184, 0.3);
            color: #cbd5e1;
            background: transparent;
            border-radius: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-outline-custom:hover {
            background: rgba(96, 165, 250, 0.1);
            color: #ffffff;
            border-color: rgba(147, 197, 253, 0.5);
        }

        .form-label {
            font-weight: 500;
            font-size: 13px;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            padding: 11px 14px;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: rgba(23, 37, 84, 0.45) !important;
            color: var(--accent-soft) !important;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .form-select option {
            background: #0b1120;
            color: #f8fafc;
        }

        .form-control::placeholder {
            color: #64748b !important;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(29, 78, 216, 0.25) !important;
            border-color: #60a5fa;
            color: #ffffff !important;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.25);
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand-wrap">
        <a href="index.php" class="brand">STELLARIUM</a>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <a href="data_anggota.php" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</header>

<div class="container px-3 py-3">
    <div class="card-form">
        <span class="badge bg-primary bg-opacity-25 text-info border border-primary border-opacity-25 mb-2 px-3 py-1">Manajemen Anggota</span>
        <h3 class="form-title mb-1">Tambah Anggota Baru</h3>
        <p class="small mb-4" style="color: var(--text-muted);">Daftarkan anggota baru ke dalam sistem perpustakaan.</p>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="nama_anggota" class="form-label">Nama Anggota</label>
                <input type="text" id="nama_anggota" name="nama_anggota" class="form-control" value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="mb-3">
                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="Laki-Laki" <?= ($jenis_kelamin === "Laki-Laki") ? "selected" : "" ?>>Laki-Laki</option>
                    <option value="Perempuan" <?= ($jenis_kelamin === "Perempuan") ? "selected" : "" ?>>Perempuan</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="tgl_lahir" class="form-label">Tanggal Lahir</label>
                <input type="date" id="tgl_lahir" name="tgl_lahir" class="form-control" value="<?= htmlspecialchars($tgl_lahir, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="contoh@email.com" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password Akun</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password login anggota" required>
            </div>

            <div class="mb-3">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" name="alamat" class="form-control" rows="3" placeholder="Alamat lengkap anggota" required><?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="mb-3">
                <label for="tgl_daftar" class="form-label">Tanggal Daftar</label>
                <input type="date" id="tgl_daftar" name="tgl_daftar" class="form-control" value="<?= htmlspecialchars($tgl_daftar, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="mb-4">
                <label for="masa_berlaku" class="form-label">Masa Berlaku (Tahun)</label>
                <input type="number" id="masa_berlaku" name="masa_berlaku" class="form-control" value="<?= (int)$masa_berlaku ?>" min="1" max="100" required>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-galaxy px-4 py-2">
                    <i class="bi bi-save me-1"></i> Simpan Data
                </button>
                <a href="data_anggota.php" class="btn btn-outline-custom px-4 py-2">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>