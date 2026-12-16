<?php
session_start();
include('koneksi.php');

$roleSession    = strtolower(trim($_SESSION['role'] ?? ''));
$isAnggotaLogin = ($roleSession === 'anggota') || (!empty($_SESSION['id_anggota']) && empty($_SESSION['id_user']));
$isPetugasLogin = !empty($_SESSION['id_user']) && !$isAnggotaLogin;

if ($isPetugasLogin) {
    $linkKembali  = 'index.php';
    $labelKembali = 'Menu Utama';
} elseif ($isAnggotaLogin) {
    $linkKembali  = 'index.php';
    $labelKembali = 'Kembali ke Portal';
} else {
    $linkKembali  = 'login.php';
    $labelKembali = 'Login Petugas';
}

$anggotaList = [];
$queryAnggota = mysqli_query($conn, "SELECT id_anggota, nama_anggota, alamat, email FROM anggota ORDER BY id_anggota ASC");
if ($queryAnggota) {
    while ($row = mysqli_fetch_assoc($queryAnggota)) {
        $anggotaList[] = [
            'id'     => (string) (int) $row['id_anggota'],
            'nama'   => (string) ($row['nama_anggota'] ?? ''),
            'alamat' => (string) ($row['alamat'] ?? ''),
            'email'  => (string) ($row['email'] ?? '')
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Form Daftar Kunjungan | STELLARIUM PUSTAKA</title>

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
            max-width: 720px;
            margin: 36px auto 44px;
            padding: 0 16px;
            flex: 1;
            width: 100%;
        }

        .panel-card {
            background: var(--card-bg);
            border: 1px solid var(--border-glow);
            border-radius: 22px;
            padding: 34px;
        }

        .page-title {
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
            border: 1px solid rgba(147, 197, 253, 0.35);
            color: #ffffff;
            border-radius: 12px;
            padding: 12px 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-galaxy:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            color: #ffffff;
        }

        .visitor-item {
            background: rgba(23, 37, 84, 0.35);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 14px;
            padding: 14px 16px;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand-wrap">
        <a href="<?= htmlspecialchars($linkKembali) ?>" class="brand">STELLARIUM</a>
        <span class="brand-pill">PUSTAKA</span>
    </div>
    <a href="<?= htmlspecialchars($linkKembali) ?>" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3 border-opacity-25">
        <i class="bi bi-arrow-left me-1"></i> <?= htmlspecialchars($labelKembali) ?>
    </a>
</header>

<main class="form-container">
    <section class="panel-card <?= $isPetugasLogin ? 'mb-4' : '' ?>">
        <span class="badge bg-primary bg-opacity-25 text-info border border-primary border-opacity-25 mb-2 px-3 py-1">
            Buku Tamu &amp; Kunjungan
        </span>
        <h1 class="page-title mb-1">Formulir Daftar Kunjungan</h1>
        <p class="small mb-4" style="color: var(--text-muted);">
            <?php if ($isAnggotaLogin): ?>
                Catat kehadiran kunjungan anggota perpustakaan dengan cepat dan akurat.
            <?php else: ?>
                Catat kehadiran pengunjung anggota maupun non-anggota perpustakaan dengan cepat dan akurat.
            <?php endif; ?>
        </p>

        <?php if (!$isAnggotaLogin): ?>
        <div class="btn-group w-100 mb-4" role="group">
            <button type="button" id="tabAnggota" class="btn btn-primary fw-semibold py-2" onclick="switchVisitorType('anggota')">
                <i class="bi bi-person-vcard me-1"></i> Anggota Perpustakaan
            </button>
            <button type="button" id="tabNonAnggota" class="btn btn-outline-secondary text-light fw-semibold py-2" onclick="switchVisitorType('non-anggota')">
                <i class="bi bi-person-plus me-1"></i> Non-Anggota / Umum
            </button>
        </div>
        <?php endif; ?>

        <div id="pesanBox" class="alert d-none small mb-3" role="alert"></div>

        <form id="visitForm" onsubmit="handleFormSubmit(event)">
            <div id="sectionAnggota">
                <div class="mb-3">
                    <label for="memberSelect" class="form-label">ID &amp; Nama Anggota</label>
                    <select id="memberSelect" class="form-select" onchange="handleMemberSelect()">
                        <option value="">Pilih ID &amp; Nama Anggota</option>
                        <?php foreach ($anggotaList as $agt): ?>
                            <?php $labelAgt = $agt['id'] . ' — ' . $agt['nama'] . ($agt['alamat'] !== '' ? ' (' . $agt['alamat'] . ')' : ''); ?>
                            <option value="<?= htmlspecialchars($agt['id']) ?>"><?= htmlspecialchars($labelAgt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="memberAutoName" class="form-label">Nama Lengkap (Terisi Otomatis)</label>
                    <input type="text" id="memberAutoName" class="form-control" placeholder="Nama anggota akan muncul otomatis" readonly>
                </div>

                <div class="mb-3">
                    <label for="memberAutoUnit" class="form-label">Alamat &amp; Email (Terisi Otomatis)</label>
                    <input type="text" id="memberAutoUnit" class="form-control" placeholder="Alamat dan email akan muncul otomatis" readonly>
                </div>
            </div>

            <?php if (!$isAnggotaLogin): ?>
            <div id="sectionNonAnggota" class="d-none">
                <div class="mb-3">
                    <label for="guestName" class="form-label">Nama Lengkap Pengunjung</label>
                    <input type="text" id="guestName" class="form-control" placeholder="Masukkan nama lengkap pengunjung">
                </div>

                <div class="mb-3">
                    <label for="guestInstitution" class="form-label">Instansi / Asal Sekolah / Umum</label>
                    <input type="text" id="guestInstitution" class="form-control" placeholder="Contoh: Umum, SMAN 1, Mahasiswa Tamu">
                </div>

                <div class="mb-3">
                    <label for="guestIdentity" class="form-label">Nomor Identitas / Telepon</label>
                    <input type="text" id="guestIdentity" class="form-control" placeholder="NIK / NIM / No. HP aktif">
                </div>
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="visitPurpose" class="form-label">Keperluan Kunjungan</label>
                <select id="visitPurpose" class="form-select">
                    <option value="Membaca di Tempat">Membaca di Tempat</option>
                    <option value="Meminjam / Mengembalikan Buku">Meminjam / Mengembalikan Buku</option>
                    <option value="Mengerjakan Tugas / Riset">Mengerjakan Tugas / Riset</option>
                </select>
            </div>

            <div class="mb-4">
                <label for="visitTimeDisplay" class="form-label">Waktu Kunjungan</label>
                <input type="text" id="visitTimeDisplay" class="form-control" value="Memuat waktu..." readonly>
            </div>

            <button type="submit" class="btn btn-galaxy w-100">
                <i class="bi bi-check2-circle me-1"></i> Simpan Data Kunjungan
            </button>
        </form>
    </section>

    <?php if ($isPetugasLogin): ?>
    <section class="panel-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom border-secondary border-opacity-25">
            <div>
                <h2 class="h5 fw-bold mb-0">Daftar Kunjungan Hari Ini</h2>
                <div class="small" style="color: var(--text-muted);">Rekap kehadiran sesi ini</div>
            </div>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge text-bg-secondary">Total: <strong id="countTotal">0</strong></span>
                <span class="badge text-bg-primary">Anggota: <strong id="countAnggota">0</strong></span>
                <span class="badge text-bg-warning">Non-Anggota: <strong id="countNonAnggota">0</strong></span>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-sm-8">
                <input type="text" id="searchVisitor" class="form-control" placeholder="Cari nama, ID anggota, atau instansi..." oninput="renderVisitorList()">
            </div>
            <div class="col-sm-4">
                <select id="filterVisitorType" class="form-select" onchange="renderVisitorList()">
                    <option value="ALL">Semua Kategori</option>
                    <option value="Anggota">Anggota</option>
                    <option value="Non-Anggota">Non-Anggota</option>
                </select>
            </div>
        </div>

        <div id="visitorListContainer" class="d-flex flex-column gap-2"></div>
        <div id="emptyListState" class="text-center py-4 small" style="color: var(--text-muted);">
            Belum ada data kunjungan tercatat hari ini.
        </div>
    </section>
    <?php endif; ?>
</main>

<script>
var rawAnggota = <?= json_encode($anggotaList, JSON_UNESCAPED_UNICODE) ?>;
var isPetugasLogin = <?= json_encode($isPetugasLogin) ?>;
var isAnggotaLogin = <?= json_encode($isAnggotaLogin) ?>;
var memberDatabase = {};
var visitRecords = [];
var activeVisitorMode = "anggota";

for (var i = 0; i < rawAnggota.length; i++) {
    var agt = rawAnggota[i];
    var parts = [];
    if (agt.alamat) parts.push(agt.alamat);
    if (agt.email) parts.push(agt.email);
    memberDatabase[agt.id] = {
        id: agt.id,
        name: agt.nama,
        unit: parts.length > 0 ? parts.join(" • ") : "Anggota Terdaftar"
    };
}

function updateLiveDateTime() {
    var now = new Date();
    var months = [
        "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];
    var hours = String(now.getHours()).padStart(2, "0");
    var minutes = String(now.getMinutes()).padStart(2, "0");
    var formatted = now.getDate() + " " + months[now.getMonth()] + " " + now.getFullYear() + " • " + hours + ":" + minutes + " WIB";
    var el = document.getElementById("visitTimeDisplay");
    if (el) el.value = formatted;
}

function switchVisitorType(mode) {
    if (isAnggotaLogin) {
        activeVisitorMode = "anggota";
        return;
    }
    activeVisitorMode = mode;
    var tabAnggota = document.getElementById("tabAnggota");
    var tabNonAnggota = document.getElementById("tabNonAnggota");
    var secAnggota = document.getElementById("sectionAnggota");
    var secNonAnggota = document.getElementById("sectionNonAnggota");

    if (!tabAnggota || !tabNonAnggota || !secAnggota || !secNonAnggota) return;

    if (mode === "anggota") {
        tabAnggota.className = "btn btn-primary fw-semibold py-2";
        tabNonAnggota.className = "btn btn-outline-secondary text-light fw-semibold py-2";
        secAnggota.classList.remove("d-none");
        secNonAnggota.classList.add("d-none");
    } else {
        tabNonAnggota.className = "btn btn-primary fw-semibold py-2";
        tabAnggota.className = "btn btn-outline-secondary text-light fw-semibold py-2";
        secNonAnggota.classList.remove("d-none");
        secAnggota.classList.add("d-none");
    }
}

function handleMemberSelect() {
    var val = document.getElementById("memberSelect").value;
    var nameInput = document.getElementById("memberAutoName");
    var unitInput = document.getElementById("memberAutoUnit");
    var member = memberDatabase[val];

    if (member) {
        nameInput.value = member.name;
        unitInput.value = member.unit;
    } else {
        nameInput.value = "";
        unitInput.value = "";
    }
}

function showPesan(teks, tipe) {
    var box = document.getElementById("pesanBox");
    box.className = "alert small mb-3 alert-" + (tipe === "error" ? "danger" : "success");
    box.textContent = teks;
    box.classList.remove("d-none");
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

function handleFormSubmit(event) {
    event.preventDefault();

    var purpose = document.getElementById("visitPurpose").value;
    var now = new Date();
    var timeInStr = String(now.getHours()).padStart(2, "0") + ":" + String(now.getMinutes()).padStart(2, "0") + " WIB";
    var newRecord = null;

    if (isAnggotaLogin || activeVisitorMode === "anggota") {
        var memberId = document.getElementById("memberSelect").value;
        var member = memberDatabase[memberId];
        if (!member) {
            showPesan("Silakan pilih ID & Nama Anggota terlebih dahulu.", "error");
            return;
        }
        newRecord = {
            id: Date.now(),
            name: member.name,
            type: "Anggota",
            detail: "ID #" + member.id + " • " + member.unit,
            purpose: purpose,
            timeIn: timeInStr,
            status: "Berkunjung",
            timeOut: ""
        };
    } else {
        var guestNameEl = document.getElementById("guestName");
        var guestInstEl = document.getElementById("guestInstitution");
        var guestIdEl = document.getElementById("guestIdentity");
        var guestName = guestNameEl ? guestNameEl.value.trim() : "";
        var guestInst = guestInstEl ? guestInstEl.value.trim() : "";
        var guestId = guestIdEl ? guestIdEl.value.trim() : "";

        if (!guestName || !guestInst) {
            showPesan("Harap isi Nama Lengkap dan Instansi / Asal Sekolah / Umum.", "error");
            return;
        }

        newRecord = {
            id: Date.now(),
            name: guestName,
            type: "Non-Anggota",
            detail: guestInst + (guestId ? " • ID/HP: " + guestId : ""),
            purpose: purpose,
            timeIn: timeInStr,
            status: "Berkunjung",
            timeOut: ""
        };
    }

    visitRecords.unshift(newRecord);
    updateCounters();
    renderVisitorList();

    document.getElementById("memberSelect").value = "";
    handleMemberSelect();
    if (document.getElementById("guestName")) document.getElementById("guestName").value = "";
    if (document.getElementById("guestInstitution")) document.getElementById("guestInstitution").value = "";
    if (document.getElementById("guestIdentity")) document.getElementById("guestIdentity").value = "";
    document.getElementById("visitPurpose").selectedIndex = 0;

    showPesan("Kunjungan " + newRecord.name + " berhasil dicatat.", "success");
}

function markCheckout(recordId) {
    var now = new Date();
    var outStr = String(now.getHours()).padStart(2, "0") + ":" + String(now.getMinutes()).padStart(2, "0") + " WIB";
    for (var i = 0; i < visitRecords.length; i++) {
        if (visitRecords[i].id === recordId && visitRecords[i].status === "Berkunjung") {
            visitRecords[i].status = "Selesai";
            visitRecords[i].timeOut = outStr;
            break;
        }
    }
    renderVisitorList();
}

function updateCounters() {
    if (!isPetugasLogin) return;
    var jmlAnggota = 0;
    var jmlNon = 0;
    for (var i = 0; i < visitRecords.length; i++) {
        if (visitRecords[i].type === "Anggota") jmlAnggota++;
        else jmlNon++;
    }
    document.getElementById("countTotal").textContent = visitRecords.length;
    document.getElementById("countAnggota").textContent = jmlAnggota;
    document.getElementById("countNonAnggota").textContent = jmlNon;
}

function renderVisitorList() {
    if (!isPetugasLogin) return;
    var container = document.getElementById("visitorListContainer");
    var emptyState = document.getElementById("emptyListState");
    var query = document.getElementById("searchVisitor").value.toLowerCase().trim();
    var filterType = document.getElementById("filterVisitorType").value;

    var html = "";
    for (var i = 0; i < visitRecords.length; i++) {
        var item = visitRecords[i];
        var matchType = (filterType === "ALL" || item.type === filterType);
        var matchQuery = (!query ||
            item.name.toLowerCase().indexOf(query) !== -1 ||
            item.detail.toLowerCase().indexOf(query) !== -1 ||
            item.purpose.toLowerCase().indexOf(query) !== -1);

        if (!matchType || !matchQuery) continue;

        var badgeClass = item.type === "Anggota" ? "text-bg-primary" : "text-bg-warning";
        var aksiHtml = item.status === "Berkunjung"
            ? '<button type="button" class="btn btn-sm btn-outline-danger" onclick="markCheckout(' + item.id + ')">Keluar</button>'
            : '<span class="badge text-bg-secondary">Selesai • ' + escapeHtml(item.timeOut) + '</span>';

        html += '<div class="visitor-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">' +
            '<div>' +
                '<div class="fw-bold">' + escapeHtml(item.name) + ' <span class="badge ' + badgeClass + '">' + escapeHtml(item.type) + '</span> <span class="small" style="color: var(--text-muted);">• Masuk ' + escapeHtml(item.timeIn) + '</span></div>' +
                '<div class="small" style="color: var(--text-muted);">' + escapeHtml(item.detail) + '</div>' +
                '<div class="small text-info">Keperluan: ' + escapeHtml(item.purpose) + '</div>' +
            '</div>' +
            '<div>' + aksiHtml + '</div>' +
        '</div>';
    }

    container.innerHTML = html;
    emptyState.style.display = html === "" ? "block" : "none";
}

window.onload = function() {
    updateLiveDateTime();
    setInterval(updateLiveDateTime, 30000);
    renderVisitorList();
};
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>