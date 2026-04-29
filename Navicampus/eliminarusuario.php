<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_usuario = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_usuario <= 0) {
    die("ID de usuario no válido.");
}

$mensaje = "";
$tipo_mensaje = "";

/* ==========================================
   FOTO DEFAULT DESDE BASE DE DATOS
========================================== */
$sqlConfig = "SELECT valor 
              FROM configuracion_sistema 
              WHERE clave = 'foto_default_usuario' 
              LIMIT 1";

$stmtConfig = $conexion->prepare($sqlConfig);
$stmtConfig->execute();
$fotoDefault = $stmtConfig->fetchColumn();

if (!$fotoDefault) {
    $fotoDefault = "img/usuarios/default.png";
}

/* ==========================================
   CARGAR USUARIO
========================================== */
$sqlUsuario = "SELECT 
                    id_usuario,
                    nombre,
                    id_dispositivo,
                    correo,
                    foto,
                    estado,
                    situacion
               FROM usuarios
               WHERE id_usuario = :id_usuario
               LIMIT 1";

$stmtUsuario = $conexion->prepare($sqlUsuario);
$stmtUsuario->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
$stmtUsuario->execute();
$usuario = $stmtUsuario->fetch();

if (!$usuario) {
    die("Usuario no encontrado.");
}

/* ==========================================
   FOTO A MOSTRAR
========================================== */
if (!empty($usuario["foto"])) {
    $fotoVista = "img/usuarios/" . $usuario["foto"];
} else {
    $fotoVista = $fotoDefault;
}

/* ==========================================
   ELIMINAR USUARIO
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $nombreUsuario = $usuario["nombre"];
        $fotoUsuario = $usuario["foto"];
        $id_admin = $_SESSION["id_administrador"] ?? null;

        $conexion->beginTransaction();

        $sqlEvento = "INSERT INTO eventos
                      (fecha_evento, hora_evento, tipo_evento, descripcion, id_usuario_relacionado, origen, generado_por, fecha_hora_registro)
                      VALUES
                      (CURDATE(), CURTIME(), :tipo_evento, :descripcion, :id_usuario_relacionado, :origen, :generado_por, NOW())";

        $stmtEvento = $conexion->prepare($sqlEvento);
        $tipo_evento = "Usuario eliminado";
        $descripcion = "El usuario $nombreUsuario fue eliminado del sistema.";
        $origen = "Administrador";

        $stmtEvento->bindParam(":tipo_evento", $tipo_evento, PDO::PARAM_STR);
        $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
        $stmtEvento->bindParam(":id_usuario_relacionado", $id_usuario, PDO::PARAM_INT);
        $stmtEvento->bindParam(":origen", $origen, PDO::PARAM_STR);
        $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
        $stmtEvento->execute();

        $sqlEliminar = "DELETE FROM usuarios WHERE id_usuario = :id_usuario";
        $stmtEliminar = $conexion->prepare($sqlEliminar);
        $stmtEliminar->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        $stmtEliminar->execute();

        $conexion->commit();

        if (!empty($fotoUsuario)) {
            $rutaFoto = "img/usuarios/" . $fotoUsuario;
            if (file_exists($rutaFoto)) {
                @unlink($rutaFoto);
            }
        }

        header("Location: usuarios.php?msg=" . urlencode("Usuario eliminado correctamente."));
        exit();

    } catch (PDOException $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensaje = "Error al eliminar el usuario: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Eliminar usuario</title>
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
            --rojo:#ff4d6d;
            --rojo-2:#ff6b81;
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
            width:min(1000px, 92%);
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
            padding:28px;
            box-shadow:var(--sombra);
        }

        .grid-principal{
            display:grid;
            grid-template-columns:280px 1fr;
            gap:24px;
        }

        .foto-box{
            text-align:center;
        }

        .foto-box img{
            width:180px;
            height:180px;
            object-fit:cover;
            border-radius:22px;
            border:2px solid rgba(255,255,255,.12);
            margin-bottom:16px;
            background:rgba(255,255,255,.04);
        }

        .foto-box h2{
            font-size:22px;
            margin-bottom:6px;
        }

        .foto-box p{
            color:var(--texto-sec);
            font-size:14px;
            word-break:break-word;
        }

        .panel h2{
            font-size:28px;
            margin-bottom:10px;
        }

        .panel p{
            color:var(--texto-sec);
            margin-bottom:18px;
            line-height:1.6;
        }

        .alerta{
            padding:16px 18px;
            border-radius:14px;
            background:rgba(255,77,109,.14);
            color:#ffb2bf;
            border:1px solid rgba(255,77,109,.25);
            margin-bottom:20px;
        }

        .info{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:16px;
            margin-bottom:22px;
        }

        .dato{
            background:rgba(255,255,255,.05);
            border:1px solid rgba(255,255,255,.08);
            border-radius:16px;
            padding:16px;
        }

        .dato span{
            display:block;
            color:var(--texto-sec);
            font-size:12px;
            margin-bottom:6px;
            text-transform:uppercase;
        }

        .dato strong{
            font-size:16px;
            line-height:1.4;
            word-break:break-word;
        }

        .mensaje{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:12px;
            font-size:14px;
            background:rgba(255,77,109,.14);
            color:#ffb2bf;
            border:1px solid rgba(255,77,109,.25);
        }

        .acciones{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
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

        .btn-danger{
            background:linear-gradient(135deg, var(--rojo), var(--rojo-2));
        }

        .btn-secundario{
            background:rgba(255,255,255,.08);
            border:1px solid rgba(255,255,255,.12);
        }

        @media (max-width: 850px){
            .grid-principal{
                grid-template-columns:1fr;
            }

            .info{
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
                <p>Confirmación de eliminación de usuario</p>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="usuarios.php">Usuarios</a>
                <a href="verusuario.php?id=<?php echo $usuario["id_usuario"]; ?>">Ver usuario</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="card">
            <div class="grid-principal">
                <div class="foto-box">
                    <img src="<?php echo htmlspecialchars($fotoVista); ?>" alt="Foto usuario">
                    <h2><?php echo htmlspecialchars($usuario["nombre"]); ?></h2>
                    <p><?php echo htmlspecialchars($usuario["correo"]); ?></p>
                </div>

                <div class="panel">
                    <h2>Eliminar usuario</h2>
                    <p>Esta acción eliminará el registro del usuario del sistema.</p>

                    <div class="alerta">
                        ¿Seguro que deseas eliminar este usuario? Esta acción no se puede deshacer.
                    </div>

                    <?php if ($mensaje !== ""): ?>
                        <div class="mensaje">
                            <?php echo htmlspecialchars($mensaje); ?>
                        </div>
                    <?php endif; ?>

                    <div class="info">
                        <div class="dato">
                            <span>ID</span>
                            <strong><?php echo (int)$usuario["id_usuario"]; ?></strong>
                        </div>

                        <div class="dato">
                            <span>Nombre</span>
                            <strong><?php echo htmlspecialchars($usuario["nombre"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>ID dispositivo</span>
                            <strong><?php echo htmlspecialchars($usuario["id_dispositivo"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>Estado</span>
                            <strong><?php echo htmlspecialchars($usuario["estado"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>Situación</span>
                            <strong><?php echo htmlspecialchars($usuario["situacion"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>Correo</span>
                            <strong><?php echo htmlspecialchars($usuario["correo"]); ?></strong>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <div class="acciones">
                            <button type="submit" class="btn btn-danger">Sí, eliminar usuario</button>
                            <a href="verusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-secundario">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>