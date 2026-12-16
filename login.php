<?php
session_start();

$roleSession = strtolower(trim($_SESSION['role'] ?? ''));
if ($roleSession === 'anggota' || (!empty($_SESSION['id_anggota']) && empty($_SESSION['id_user']))) {
    session_unset();
    session_destroy();
} elseif (isset($_SESSION['id_user']) && (int) $_SESSION['id_user'] > 0) {
    echo '<meta content="0; url=index.php" http-equiv="refresh">';
    exit;
}

$pesan = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | STELLARIUM PUSTAKA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --page-bg: radial-gradient(circle at 15% 15%, #172554 0%, #0b1120 48%, #050811 100%);
            --card-bg: rgba(15, 23, 42, 0.84);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-soft: #93c5fd;
            --border-glow: rgba(96, 165, 250, 0.22);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--page-bg);
            color: var(--text-main);
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            padding: 38px;
        }

        .brand-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 34px;
            font-weight: 700;
            letter-spacing: 3px;
            color: #ffffff;
            text-transform: uppercase;
            line-height: 1;
        }

        .brand-pill {
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #bfdbfe;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(147, 197, 253, 0.5);
            padding: 2px 7px;
            border-radius: 6px;
        }

        .brand-subtitle {
            font-size: 11px;
            letter-spacing: 3px;
            color: var(--accent-soft);
            font-weight: 500;
            margin-top: 6px;
        }

        .divider {
            width: 48px;
            height: 2px;
            background: linear-gradient(90deg, #3b82f6, #818cf8);
            margin: 18px auto;
            border-radius: 2px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 500;
            color: #cbd5e1;
        }

        .form-control {
            padding: 12px 14px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 11px;
            background: rgba(23, 37, 84, 0.45);
            color: #f8fafc;
            font-size: 14px;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-control:focus {
            background: rgba(29, 78, 216, 0.25);
            border-color: #60a5fa;
            color: #ffffff;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.22);
        }

        .btn-galaxy {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            border: 1px solid rgba(147, 197, 253, 0.35);
            color: #ffffff;
            padding: 12px;
            border-radius: 11px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.6px;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
        }

        .footer-text {
            font-size: 11px;
            color: var(--text-muted);
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center align-items-center min-vh-100 py-4">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="brand-row">
                <div class="brand">STELLARIUM</div>
                <span class="brand-pill">PUSTAKA</span>
            </div>
            <div class="brand-subtitle">DIGITAL LIBRARY</div>
            <div class="divider"></div>
            <h1 class="h4 fw-semibold text-white mb-1" style="font-family: 'Cormorant Garamond', serif; font-size: 26px;">Selamat Datang</h1>
            <p class="small mb-0" style="color: var(--text-muted);">Masuk untuk mengakses layanan perpustakaan</p>
        </div>

        <?php if ($pesan === 'gagal'): ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-circle me-1"></i> Username/email atau password salah.
            </div>
        <?php elseif ($pesan === 'kosong'): ?>
            <div class="alert alert-warning py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i> Semua kolom wajib diisi.
            </div>
        <?php elseif ($pesan === 'belum_login'): ?>
            <div class="alert alert-warning py-2 small">
                <i class="bi bi-shield-lock me-1"></i> Silakan login terlebih dahulu.
            </div>
        <?php elseif ($pesan === 'logout'): ?>
            <div class="alert alert-info py-2 small">
                <i class="bi bi-check-circle me-1"></i> Anda telah keluar dari sistem.
            </div>
        <?php elseif ($pesan === 'anggota_dilarang_login' || $pesan === 'akses_ditolak'): ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-shield-x me-1"></i> Akun anggota tidak memiliki akses login ke sistem.
            </div>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label">Username atau Email</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username atau email" autocomplete="username" required>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-galaxy w-100">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="footer-text mb-0">&copy; 2026 STELLARIUM PUSTAKA Sistem Perpustakaan Digital.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>