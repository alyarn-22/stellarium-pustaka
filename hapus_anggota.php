<?php
require_once "cek_login.php";
require_once "koneksi.php";

if (strtolower(trim((string) ($_SESSION["role"] ?? ""))) === "anggota") {
    header("Location: data.php?tabel=buku");
    exit;
}

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    if ($id <= 0) {
        die("ID anggota tidak valid.");
    }

    $query = "DELETE FROM anggota WHERE id_anggota = ?";
    $stmt = mysqli_prepare($conn, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                echo "<script>
                    alert('Data anggota berhasil dihapus!');
                    window.location.href = 'data_anggota.php';
                </script>";
            } else {
                echo "<script>
                    alert('ID anggota tidak ditemukan!');
                    window.location.href = 'data_anggota.php';
                </script>";
            }
        } else {
            echo "<script>
                alert('Gagal menghapus anggota. Data mungkin masih digunakan pada tabel peminjaman atau pengembalian.');
                window.location.href = 'data_anggota.php';
            </script>";
        }

        mysqli_stmt_close($stmt);
    } else {
        echo "<script>
            alert('Gagal menyiapkan proses penghapusan data.');
            window.location.href = 'data_anggota.php';
        </script>";
    }
} else {
    header("Location: data_anggota.php");
    exit();
}

mysqli_close($conn);
?>