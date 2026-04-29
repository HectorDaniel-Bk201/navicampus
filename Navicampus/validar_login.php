<?php
session_start();
require_once "conexionBD.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}

$correo = trim($_POST["correo"] ?? "");
$contrasena = trim($_POST["contrasena"] ?? "");

if ($correo === "" || $contrasena === "") {
    header("Location: login.php?error=" . urlencode("Completa todos los campos."));
    exit();
}

$sql = "SELECT id_administrador, nombre, correo, contrasena, rol, estado
        FROM administradores
        WHERE correo = :correo
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
$stmt->execute();

$admin = $stmt->fetch();

if (!$admin) {
    header("Location: login.php?error=" . urlencode("Correo o contraseña incorrectos."));
    exit();
}

if ($admin["estado"] !== "Activo") {
    header("Location: login.php?error=" . urlencode("El usuario no está activo."));
    exit();
}

if (!password_verify($contrasena, $admin["contrasena"])) {
    header("Location: login.php?error=" . urlencode("Correo o contraseña incorrectos."));
    exit();
}

$_SESSION["id_administrador"] = $admin["id_administrador"];
$_SESSION["nombre_administrador"] = $admin["nombre"];
$_SESSION["correo_administrador"] = $admin["correo"];
$_SESSION["rol_administrador"] = $admin["rol"];

header("Location: inicio.php");
exit();
?>