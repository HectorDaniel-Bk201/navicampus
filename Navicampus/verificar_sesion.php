<?php
session_start();

if (!isset($_SESSION["id_administrador"])) {
    header("Location: login.php?error=" . urlencode("Debes iniciar sesión."));
    exit();
}
?>