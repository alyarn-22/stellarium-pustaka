<?php
require_once "cek_login.php";
require_once "koneksi.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("ID anggota tidak valid.");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM anggota WHERE id_anggota = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$anggota = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$anggota) {
    die("Data anggota tidak ditemukan.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_anggota"] ?? "");
    $jenis_kelamin = trim($_POST["jenis_kelamin"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $tgl_daftar = $_POST["tgl_daftar"] ?? "";
    $masa_berlaku = filter_input(INPUT_POST, "masa_berlaku", FILTER_VALIDATE_INT);

    $tanggal = DateTime::createFromFormat("!Y-m-d", $tgl_daftar);
    $tanggal_valid = $tanggal && $tanggal->format("Y-m-d") === $tgl_daftar;

    if (
        $nama === "" ||
        $jenis_kelamin === "" ||
        $email === "" ||
        $alamat === "" ||
        !$tanggal_valid ||
        $masa_berlaku === false ||
        $masa_berlaku === null ||
        $masa_berlaku < 1 ||
        $masa_berlaku > 100
    ) {
        $error = "Periksa kembali semua data yang kamu masukkan, pastikan jenis kelamin dipilih.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE anggota
             SET nama_anggota = ?, jenis_kelamin = ?, email = ?, alamat = ?, tgl_daftar = ?, masa_berlaku = ?
             WHERE id_anggota = ?"
        );

        mysqli_stmt_bind_param($stmt, "sssssii", $nama, $jenis_kelamin, $email, $alamat, $tgl_daftar, $masa_berlaku, $id);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: data.php?tabel=anggota&status=edit_berhasil");
            exit;
        } else {
            $error = "Gagal memperbarui data anggota.";
        }
        mysqli_stmt_close($stmt);
    }

    $anggota["nama_anggota"] = $nama;
    $anggota["jenis_kelamin"] = $jenis_kelamin;
    $anggota["email"] = $email;
    $anggota["alamat"] = $alamat;
    $anggota["tgl_daftar"] = $tgl_daftar;
    $anggota["masa_berlaku"] = $masa_berlaku;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Anggota | LIBRARCHIVE</title>

    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1e293b;
        }

        .edit-card {
            max-width: 700px;
            margin: 40px auto;
            padding: 34px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }

        .page-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 24px;
        }

        .form-label {
            font-weight: 600;
            font-size: 13px;
        }

        .form-control, .form-select {
            padding: 11px 13px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }

        .form-control:focus, .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.22rem rgba(37, 99, 235, 0.18);
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: white;
            border: none;
            font-weight: 600;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1e40af 0%, #3730a3 100%);
            color: white;
        }
    </style>
</head>
<body>

<div class="container px-3 py-4">
    <div class="edit-card">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="page-icon">
                <i class="bi bi-person-gear"></i>
            </div>
            <div>
                <h3 class="mb-1 fw-bold" style="font-family: 'Fraunces', serif;">Edit Anggota</h3>
                <p class="text-secondary small mb-0">Perbarui informasi data anggota perpustakaan.</p>
            </div>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_anggota.php?id=<?= (int)$id ?>">
            <div class="mb-3">
                <label class="form-label">ID Anggota</label>
                <input type="text" class="form-control bg-light" value="#<?= (int)$anggota['id_anggota'] ?>" readonly>
            </div>

            <div class="mb-3">
                <label for="nama_anggota" class="form-label">Nama Anggota</label>
                <input type="text" id="nama_anggota" name="nama_anggota" class="form-control" maxlength="150" value="<?= e($anggota['nama_anggota']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="Laki-Laki" <?= (isset($anggota['jenis_kelamin']) && $anggota['jenis_kelamin'] === 'Laki-Laki') ? 'selected' : '' ?>>Laki-Laki</option>
                    <option value="Perempuan" <?= (isset($anggota['jenis_kelamin']) && $anggota['jenis_kelamin'] === 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="254" value="<?= e($anggota['email']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" name="alamat" class="form-control" rows="3" required><?= e($anggota['alamat']) ?></textarea>
            </div>

            <div class="mb-3">
                <label for="tgl_daftar" class="form-label">Tanggal Daftar</label>
                <input type="date" id="tgl_daftar" name="tgl_daftar" class="form-control" value="<?= e($anggota['tgl_daftar']) ?>" required>
            </div>

            <div class="mb-4">
                <label for="masa_berlaku" class="form-label">Masa Berlaku (Tahun)</label>
                <input type="number" id="masa_berlaku" name="masa_berlaku" class="form-control" min="1" max="100" value="<?= e($anggota['masa_berlaku']) ?>" required>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-galaxy px-4">
                    <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                </button>
                <a href="data.php?tabel=anggota" class="btn btn-outline-secondary px-4">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>