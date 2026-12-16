<?php
session_start();
require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$loginInput = trim((string) ($_POST["username"] ?? ""));
$password   = (string) ($_POST["password"] ?? "");

if ($loginInput === "" || $password === "") {
    header("Location: login.php?pesan=kosong");
    exit;
}

function cocokPassword($inputPassword, $storedPassword) {
    $stored = trim((string) ($storedPassword ?? ""));
    if ($stored === "") {
        return false;
    }

    if (password_verify($inputPassword, $stored) || password_verify(trim($inputPassword), $stored)) {
        return true;
    }

    if (preg_match('/^[a-f0-9]{64}$/i', $stored)) {
        $storedLower = strtolower($stored);
        return hash_equals($storedLower, hash("sha256", $inputPassword))
            || hash_equals($storedLower, hash("sha256", trim($inputPassword)));
    }

    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
        $storedLower = strtolower($stored);
        return hash_equals($storedLower, md5($inputPassword))
            || hash_equals($storedLower, md5(trim($inputPassword)));
    }

    return hash_equals($stored, $inputPassword) || hash_equals($stored, trim($inputPassword));
}

if ($conn instanceof mysqli) {
    // 1. Cek ke tabel users (Kabid Perpustakaan & Pustakawan)
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM `users` WHERE LOWER(TRIM(`username`)) = LOWER(TRIM(?)) LIMIT 1"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $loginInput);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $passDb = $row["password"] ?? $row["pass"] ?? $row["kata_sandi"] ?? "";
            if (cocokPassword($password, $passDb)) {
                $roleDb = strtolower(trim((string) ($row["role"] ?? "")));
                if ($roleDb === "anggota") {
                    mysqli_stmt_close($stmt);
                    header("Location: login.php?pesan=anggota_dilarang_login");
                    exit;
                }

                session_regenerate_id(true);
                $_SESSION["id_user"]   = (int) ($row["id_user"] ?? 0);
                $_SESSION["nama_user"] = $row["nama_user"] ?? ($row["username"] ?? "Pengguna");
                $_SESSION["role"]      = $row["role"] ?? "Pustakawan";

                mysqli_stmt_close($stmt);
                header("Location: index.php");
                exit;
            }
        }
        mysqli_stmt_close($stmt);
    }

    // 2. Cek ke tabel anggota (hak akses login anggota dinonaktifkan)
    $stmtAnggota = mysqli_prepare(
        $conn,
        "SELECT * FROM `anggota` WHERE LOWER(TRIM(`email`)) = LOWER(TRIM(?)) LIMIT 1"
    );
    if ($stmtAnggota) {
        mysqli_stmt_bind_param($stmtAnggota, "s", $loginInput);
        mysqli_stmt_execute($stmtAnggota);
        $resultAnggota = mysqli_stmt_get_result($stmtAnggota);

        if ($rowA = mysqli_fetch_assoc($resultAnggota)) {
            $passAnggota = $rowA["password"] ?? $rowA["pass"] ?? "";
            if (cocokPassword($password, $passAnggota)) {
                mysqli_stmt_close($stmtAnggota);
                header("Location: login.php?pesan=anggota_dilarang_login");
                exit;
            }
        }
        mysqli_stmt_close($stmtAnggota);
    }
}

header("Location: login.php?pesan=gagal");
exit;