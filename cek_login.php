<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idUser = $_SESSION["id_user"] ?? null;
if ($idUser === null || $idUser === "" || (int) $idUser <= 0) {
    header("Location: login.php?pesan=belum_login");
    exit;
}