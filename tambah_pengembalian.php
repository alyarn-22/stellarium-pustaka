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

$tarifDendaPerHari = 2000;
$pesanError = "";
$pesanSukses = "";

$idPinjamForm   = $_GET['id_pinjam'] ?? $_GET['id'] ?? '';
$tglKembaliForm = date('Y-m-d');
$idUserLogin    = (int) ($_SESSION['id_user'] ?? $_SESSION['user_id'] ?? 1);

$sqlPinjam = "
    SELECT
        p.id_pinjam,
        p.id_anggota,
        p.id_buku,
        p.tgl_pinjam,
        p.jatuh_tempo,
        p.jumlah,
        a.nama_anggota,
        b.judul
    FROM peminjaman p
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    WHERE LOWER(p.status) IN ('pinjam', 'dipinjam')
    ORDER BY p.id_pinjam DESC
";

$dataPinjamList = [];
$resPinjam = mysqli_query($conn, $sqlPinjam);
if ($resPinjam) {
    while ($row = mysqli_fetch_assoc($resPinjam)) {
        $dataPinjamList[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPinjamForm   = trim($_POST['id_pinjam'] ?? '');
    $tglKembaliForm = trim($_POST['tgl_kembali'] ?? date('Y-m-d'));
    $idPinjam       = (int) $idPinjamForm;

    if ($idPinjam < 1 || $tglKembaliForm === '') {
        $pesanError = "Pilih data peminjaman dan masukkan tanggal pengembalian yang valid.";
    } else {
        $qPinjam = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_pinjam = $idPinjam AND LOWER(status) IN ('pinjam', 'dipinjam') LIMIT 1");
        if (!$qPinjam || mysqli_num_rows($qPinjam) === 0) {
            $pesanError = "Data peminjaman tidak ditemukan atau sudah dikembalikan.";
        } else {
            $pinjam       = mysqli_fetch_assoc($qPinjam);
            $idAnggota    = (int) $pinjam['id_anggota'];
            $idBuku       = (int) $pinjam['id_buku'];
            $jumlahPinjam = (int) ($pinjam['jumlah'] ?? 1);
            $tglTempoRaw  = $pinjam['jatuh_tempo'] ?? $tglKembaliForm;

            $tsTempo   = strtotime($tglTempoRaw);
            $tsKembali = strtotime($tglKembaliForm);

            $hariTelat = 0;
            if ($tsKembali > $tsTempo) {
                $hariTelat = (int) floor(($tsKembali - $tsTempo) / 86400);
            }

            $denda = $hariTelat * $tarifDendaPerHari * $jumlahPinjam;
            $tglKembaliAman = mysqli_real_escape_string($conn, $tglKembaliForm);

            $updPinjam = mysqli_query($conn, "UPDATE peminjaman SET status = 'kembali' WHERE id_pinjam = $idPinjam");
            $updBuku   = mysqli_query($conn, "UPDATE buku SET stok_buku = stok_buku + $jumlahPinjam WHERE id_buku = $idBuku");
            $insKembali = mysqli_query(
                $conn,
                "INSERT INTO pengembalian (id_anggota, id_pinjam, id_user, tgl_kembali, denda)
                 VALUES ($idAnggota, $idPinjam, $idUserLogin, '$tglKembaliAman', $denda)"
            );

            if ($updPinjam && $updBuku && $insKembali) {
                if ($hariTelat > 0) {
                    $pesanSukses = "Buku dikembalikan. Terlambat $hariTelat hari, total denda: Rp " . number_format($denda, 0, ",", ".");
                } else {
                    $pesanSukses = "Buku dikembalikan tepat waktu. Tidak ada denda.";
                }
                $idPinjamForm = "";

                $dataPinjamList = [];
                $resRefresh = mysqli_query($conn, $sqlPinjam);
                if ($resRefresh) {
                    while ($r = mysqli_fetch_assoc($resRefresh)) {
                        $dataPinjamList[] = $r;
                    }
                }
            } else {
                $pesanError = "Gagal memproses pengembalian buku.";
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
    <title>Form Pengembalian Buku | STELLARIUM PUSTAKA</title>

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

        .denda-box {
            border-radius: 14px;
            padding: 16px 18px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(23, 37, 84, 0.35);
            margin-bottom: 24px;
        }

        .denda-box.telat {
            border-color: rgba(248, 113, 113, 0.45);
            background: rgba(127, 29, 29, 0.25);
        }

        .denda-box.tepat {
            border-color: rgba(52, 211, 153, 0.35);
            background: rgba(6, 78, 59, 0.22);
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
            Form Pengembalian Buku
        </span>
        <h2 class="form-title mb-1">Formulir Pengembalian</h2>
        <p class="small mb-4" style="color: var(--text-muted);">
            Proses pengembalian koleksi buku dan cek denda keterlambatan secara otomatis.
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
                <label class="form-label">Transaksi Peminjaman Aktif</label>
                <select name="id_pinjam" id="id_pinjam" class="form-select" required onchange="hitungDendaOtomatis()">
                    <option value="">Pilih Data Peminjaman</option>
                    <?php foreach ($dataPinjamList as $p): ?>
                        <?php
                        $namaAnggota = !empty($p['nama_anggota']) ? $p['nama_anggota'] : ('Anggota #' . $p['id_anggota']);
                        $judulBuku   = !empty($p['judul']) ? $p['judul'] : ('Buku #' . $p['id_buku']);
                        ?>
                        <option
                            value="<?= (int) $p['id_pinjam'] ?>"
                            data-anggota="<?= htmlspecialchars($namaAnggota) ?>"
                            data-buku="<?= htmlspecialchars($judulBuku) ?>"
                            data-jumlah="<?= (int) ($p['jumlah'] ?? 1) ?>"
                            data-pinjam="<?= htmlspecialchars($p['tgl_pinjam']) ?>"
                            data-tempo="<?= htmlspecialchars($p['jatuh_tempo']) ?>"
                            <?= ($idPinjamForm == $p['id_pinjam']) ? 'selected' : '' ?>
                        >
                            ID <?= (int) $p['id_pinjam'] ?> — <?= htmlspecialchars($namaAnggota) ?> (<?= htmlspecialchars($judulBuku) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Anggota</label>
                    <input type="text" id="info_anggota" class="form-control" placeholder="Otomatis terisi" readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Judul Buku & Jumlah</label>
                    <input type="text" id="info_buku" class="form-control" placeholder="Otomatis terisi" readonly>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Jatuh Tempo</label>
                    <input type="text" id="info_tempo" class="form-control" placeholder="YYYY-MM-DD" readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal Pengembalian</label>
                    <input type="date" name="tgl_kembali" id="tgl_kembali" class="form-control" value="<?= htmlspecialchars($tglKembaliForm) ?>" required onchange="hitungDendaOtomatis()">
                </div>
            </div>

            <div id="denda_box" class="denda-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold">Status & Estimasi Denda</span>
                    <span id="status_badge" class="badge bg-secondary">Menunggu Pilihan</span>
                </div>
                <div id="denda_nominal" class="fs-5 fw-bold text-info">Rp 0</div>
                <div id="denda_detail" class="small mt-1" style="color: var(--text-muted);">
                    Tarif denda: Rp <?= number_format($tarifDendaPerHari, 0, ",", ".") ?> / hari per buku jika melewati jatuh tempo.
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-outline-custom">Batal</a>
                <button type="submit" class="btn btn-galaxy">
                    <i class="bi bi-check2-circle me-1"></i> Konfirmasi Pengembalian
                </button>
            </div>
        </form>
    </div>
</main>

<script>
var TARIF_PER_HARI = <?= (int) $tarifDendaPerHari ?>;

function formatRupiah(angka) {
    return "Rp " + Number(angka).toLocaleString("id-ID");
}

function hitungDendaOtomatis() {
    var select = document.getElementById("id_pinjam");
    var opt = select.options[select.selectedIndex];
    var tglKembaliStr = document.getElementById("tgl_kembali").value;

    var box = document.getElementById("denda_box");
    var badge = document.getElementById("status_badge");
    var nominalEl = document.getElementById("denda_nominal");
    var detailEl = document.getElementById("denda_detail");

    if (!opt || !opt.value) {
        document.getElementById("info_anggota").value = "";
        document.getElementById("info_buku").value = "";
        document.getElementById("info_tempo").value = "";
        box.className = "denda-box";
        badge.className = "badge bg-secondary";
        badge.textContent = "Menunggu Pilihan";
        nominalEl.className = "fs-5 fw-bold text-info";
        nominalEl.textContent = "Rp 0";
        detailEl.textContent = "Tarif denda: " + formatRupiah(TARIF_PER_HARI) + " / hari per buku jika melewati jatuh tempo.";
        return;
    }

    var anggota = opt.getAttribute("data-anggota") || "-";
    var buku = opt.getAttribute("data-buku") || "-";
    var jumlah = parseInt(opt.getAttribute("data-jumlah") || "1", 10);
    var tempoStr = opt.getAttribute("data-tempo") || "";

    document.getElementById("info_anggota").value = anggota;
    document.getElementById("info_buku").value = buku + " (" + jumlah + " unit)";
    document.getElementById("info_tempo").value = tempoStr;

    if (!tempoStr || !tglKembaliStr) return;

    var dTempo = new Date(tempoStr + "T00:00:00");
    var dKembali = new Date(tglKembaliStr + "T00:00:00");

    var diffMs = dKembali - dTempo;
    var hariTelat = diffMs > 0 ? Math.floor(diffMs / 86400000) : 0;

    if (hariTelat > 0) {
        var totalDenda = hariTelat * TARIF_PER_HARI * jumlah;
        box.className = "denda-box telat";
        badge.className = "badge bg-danger";
        badge.textContent = "Terlambat " + hariTelat + " Hari";
        nominalEl.className = "fs-5 fw-bold text-danger";
        nominalEl.textContent = formatRupiah(totalDenda);
        detailEl.textContent = hariTelat + " hari x " + jumlah + " buku x " + formatRupiah(TARIF_PER_HARI) + "/hari";
    } else {
        box.className = "denda-box tepat";
        badge.className = "badge bg-success";
        badge.textContent = "Tepat Waktu";
        nominalEl.className = "fs-5 fw-bold text-success";
        nominalEl.textContent = "Rp 0";
        detailEl.textContent = "Tidak ada denda keterlambatan.";
    }
}

window.onload = hitungDendaOtomatis;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>