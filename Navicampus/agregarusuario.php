<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$mensaje = "";
$tipo_mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $id_dispositivo = trim($_POST["id_dispositivo"] ?? "");
    $tipo_usuario = trim($_POST["tipo_usuario"] ?? "");
    $correo = trim($_POST["correo"] ?? "");

    if ($nombre === "" || $id_dispositivo === "" || $tipo_usuario === "" || $correo === "") {
        $mensaje = "Todos los campos son obligatorios.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sqlVerificar = "SELECT COUNT(*) FROM usuarios 
                             WHERE correo = :correo OR id_dispositivo = :id_dispositivo";
            $stmtVerificar = $conexion->prepare($sqlVerificar);
            $stmtVerificar->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmtVerificar->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
            $stmtVerificar->execute();

            if ($stmtVerificar->fetchColumn() > 0) {
                $mensaje = "Ya existe un usuario con ese correo o ID de dispositivo.";
                $tipo_mensaje = "error";
            } else {
                $sqlInsertar = "INSERT INTO usuarios 
                                (nombre, id_dispositivo, tipo_usuario, correo, estado, situacion, fecha_registro)
                                VALUES
                                (:nombre, :id_dispositivo, :tipo_usuario, :correo, 'Activo', 'Sin actividad', NOW())";

                $stmtInsertar = $conexion->prepare($sqlInsertar);
                $stmtInsertar->bindParam(":nombre", $nombre, PDO::PARAM_STR);
                $stmtInsertar->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
                $stmtInsertar->bindParam(":tipo_usuario", $tipo_usuario, PDO::PARAM_STR);
                $stmtInsertar->bindParam(":correo", $correo, PDO::PARAM_STR);
                $stmtInsertar->execute();

                $id_usuario_nuevo = $conexion->lastInsertId();
                $id_admin = $_SESSION["id_administrador"] ?? null;

                $sqlEvento = "INSERT INTO eventos
                              (fecha_evento, hora_evento, tipo_evento, descripcion, id_usuario_relacionado, origen, generado_por, fecha_hora_registro)
                              VALUES
                              (CURDATE(), CURTIME(), :tipo_evento, :descripcion, :id_usuario_relacionado, :origen, :generado_por, NOW())";

                $stmtEvento = $conexion->prepare($sqlEvento);
                $tipo_evento = "Usuario agregado";
                $descripcion = "Se registró el usuario $nombre en el sistema.";
                $origen = "Administrador";

                $stmtEvento->bindParam(":tipo_evento", $tipo_evento, PDO::PARAM_STR);
                $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
                $stmtEvento->bindParam(":id_usuario_relacionado", $id_usuario_nuevo, PDO::PARAM_INT);
                $stmtEvento->bindParam(":origen", $origen, PDO::PARAM_STR);
                $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
                $stmtEvento->execute();

                $mensaje = "Usuario agregado correctamente.";
                $tipo_mensaje = "success";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al guardar el usuario: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Agregar usuario</title>
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
            --azul-5:#00d4ff;
            --texto:#ffffff;
            --texto-sec:#b9c8ff;
            --borde:rgba(78, 155, 255, 0.30);
            --sombra:0 10px 35px rgba(0,0,0,.30);
            --verde:#17d87a;
            --rojo:#ff4d6d;
        }

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:"Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        body{
            min-height:100vh;
            color:var(--texto);
            background:
                radial-gradient(circle at top left, rgba(18,66,255,.35), transparent 28%),
                radial-gradient(circle at right center, rgba(0,212,255,.18), transparent 25%),
                linear-gradient(135deg, #060b2f 0%, #07135f 35%, #0834a3 70%, #0598df 100%);
            padding:30px 0;
        }

        .contenedor{
            width:min(900px, 92%);
            margin:0 auto;
        }

        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:20px;
            padding:18px 24px;
            border:1px solid var(--borde);
            background:rgba(255,255,255,.05);
            backdrop-filter:blur(12px);
            border-radius:20px;
            box-shadow:var(--sombra);
            margin-bottom:24px;
        }

        .titulo h1{
            font-size:28px;
            font-weight:800;
        }

        .titulo p{
            color:var(--texto-sec);
            font-size:13px;
            margin-top:3px;
        }

        .menu{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
        }

        .menu a{
            text-decoration:none;
            color:#fff;
            padding:12px 18px;
            border-radius:12px;
            font-size:14px;
            font-weight:600;
            border:1px solid rgba(255,255,255,.10);
            background:linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
        }

        .menu a.salir{
            background:linear-gradient(135deg, rgba(255,77,109,.25), rgba(255,77,109,.12));
            border-color:rgba(255,77,109,.30);
        }

        .card{
            border:1px solid var(--borde);
            background:rgba(9, 22, 85, 0.78);
            backdrop-filter:blur(12px);
            border-radius:22px;
            padding:30px;
            box-shadow:var(--sombra);
        }

        .card h2{
            margin-bottom:8px;
            font-size:28px;
        }

        .card p{
            color:var(--texto-sec);
            margin-bottom:24px;
        }

        .mensaje{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:12px;
            font-size:14px;
        }

        .mensaje.success{
            background:rgba(23,216,122,.14);
            color:#b7ffd8;
            border:1px solid rgba(23,216,122,.25);
        }

        .mensaje.error{
            background:rgba(255,77,109,.14);
            color:#ffb2bf;
            border:1px solid rgba(255,77,109,.25);
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:18px;
        }

        .campo{
            display:flex;
            flex-direction:column;
            gap:8px;
            margin-bottom:18px;
        }

        .campo label{
            font-size:13px;
            color:var(--texto-sec);
        }

        .campo input,
        .campo select{
            width:100%;
            padding:13px 14px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,.12);
            outline:none;
            background:rgba(255,255,255,.07);
            color:#fff;
            font-size:14px;
        }

        .campo input::placeholder{
            color:#cdd8ff;
        }

        .acciones{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            margin-top:10px;
        }

        .btn{
            text-decoration:none;
            padding:13px 18px;
            border-radius:12px;
            border:none;
            cursor:pointer;
            color:#fff;
            font-weight:700;
            font-size:14px;
        }

        .btn-principal{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

        .btn-secundario{
            background:rgba(255,255,255,.08);
            border:1px solid rgba(255,255,255,.12);
        }

        @media (max-width: 700px){
            .grid{
                grid-template-columns:1fr;
            }

            .topbar{
                flex-direction:column;
                align-items:flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="contenedor">
        <div class="topbar">
            <div class="titulo">
                <h1>NAVICAMPUS</h1>
                <p>Módulo de alta de usuarios</p>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="usuarios.php">Usuarios</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="card">
            <h2>Agregar usuario</h2>
            <p>Registro real de usuarios en la base de datos del sistema.</p>

            <?php if ($mensaje !== ""): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="grid">
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" placeholder="Nombre completo" required>
                    </div>

                    <div class="campo">
                        <label for="id_dispositivo">ID dispositivo</label>
                        <input type="text" id="id_dispositivo" name="id_dispositivo" placeholder="ESP32-001" required>
                    </div>

 

                    <div class="campo">
                        <label for="tipo_usuario">Tipo de usuario</label>
                        <select id="tipo_usuario" name="tipo_usuario" required>
                            <option value="">Selecciona una opción</option>
                            <option value="Alumno">Alumno</option>
                            <option value="Docente">Docente</option>
                            <option value="Administrativo">Administrativo</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="correo">Correo</label>
                        <input type="email" id="correo" name="correo" placeholder="correo@navicampus.com" required>
                    </div>
                </div>

                <div class="acciones">
                    <button type="submit" class="btn btn-principal">Guardar usuario</button>
                    <a href="usuarios.php" class="btn btn-secundario">Volver</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>