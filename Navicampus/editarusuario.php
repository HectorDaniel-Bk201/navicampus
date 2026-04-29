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
   CARGAR DATOS DEL USUARIO
========================================== */
$sqlUsuario = "SELECT 
                    id_usuario,
                    nombre,
                    id_dispositivo,
                    tipo_usuario,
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
   GUARDAR CAMBIOS
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $id_dispositivo = trim($_POST["id_dispositivo"] ?? "");
    $tipo_usuario = trim($_POST["tipo_usuario"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $estado = trim($_POST["estado"] ?? "");

    if (
        $nombre === "" ||
        $id_dispositivo === "" ||
        $tipo_usuario === "" ||
        $correo === "" ||
        $estado === ""
    ) {
        $mensaje = "Todos los campos obligatorios deben completarse.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sqlDuplicado = "SELECT COUNT(*) 
                             FROM usuarios
                             WHERE (correo = :correo OR id_dispositivo = :id_dispositivo)
                               AND id_usuario <> :id_usuario";

            $stmtDuplicado = $conexion->prepare($sqlDuplicado);
            $stmtDuplicado->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmtDuplicado->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
            $stmtDuplicado->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
            $stmtDuplicado->execute();

            if ($stmtDuplicado->fetchColumn() > 0) {
                $mensaje = "Ya existe otro usuario con ese correo o ID de dispositivo.";
                $tipo_mensaje = "error";
            } else {
                $fotoFinal = $usuario["foto"];

                if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === 0) {
                    $carpetaDestino = "img/usuarios/";

                    if (!is_dir($carpetaDestino)) {
                        mkdir($carpetaDestino, 0777, true);
                    }

                    $extension = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
                    $extPermitidas = ["jpg", "jpeg", "png", "webp"];

                    if (!in_array($extension, $extPermitidas)) {
                        throw new Exception("Formato de imagen no permitido. Usa jpg, jpeg, png o webp.");
                    }

                    $nombreFoto = "usuario_" . $id_usuario . "_" . time() . "_" . rand(1000, 9999) . "." . $extension;
                    $rutaDestino = $carpetaDestino . $nombreFoto;

                    if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaDestino)) {
                        throw new Exception("No se pudo subir la imagen.");
                    }

                    if (!empty($usuario["foto"])) {
                        $rutaFotoAnterior = $carpetaDestino . $usuario["foto"];
                        if (file_exists($rutaFotoAnterior)) {
                            @unlink($rutaFotoAnterior);
                        }
                    }

                    $fotoFinal = $nombreFoto;
                }

                $sqlUpdate = "UPDATE usuarios
                              SET nombre = :nombre,
                                  id_dispositivo = :id_dispositivo,
                                  tipo_usuario = :tipo_usuario,
                                  correo = :correo,
                                  foto = :foto,
                                  estado = :estado
                              WHERE id_usuario = :id_usuario";

                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $stmtUpdate->bindParam(":nombre", $nombre, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":tipo_usuario", $tipo_usuario, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":correo", $correo, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":foto", $fotoFinal, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":estado", $estado, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
                $stmtUpdate->execute();

                $id_admin = $_SESSION["id_administrador"] ?? null;

                $sqlEvento = "INSERT INTO eventos
                              (fecha_evento, hora_evento, tipo_evento, descripcion, id_usuario_relacionado, origen, generado_por, fecha_hora_registro)
                              VALUES
                              (CURDATE(), CURTIME(), :tipo_evento, :descripcion, :id_usuario_relacionado, :origen, :generado_por, NOW())";

                $stmtEvento = $conexion->prepare($sqlEvento);
                $tipo_evento = "Usuario editado";
                $descripcion = "Se actualizaron los datos del usuario $nombre.";
                $origen = "Administrador";

                $stmtEvento->bindParam(":tipo_evento", $tipo_evento, PDO::PARAM_STR);
                $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
                $stmtEvento->bindParam(":id_usuario_relacionado", $id_usuario, PDO::PARAM_INT);
                $stmtEvento->bindParam(":origen", $origen, PDO::PARAM_STR);
                $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
                $stmtEvento->execute();

                $mensaje = "Usuario actualizado correctamente.";
                $tipo_mensaje = "success";

                $stmtUsuario->execute();
                $usuario = $stmtUsuario->fetch();
            }
        } catch (Exception $e) {
            $mensaje = "Error al actualizar el usuario: " . $e->getMessage();
            $tipo_mensaje = "error";
        } catch (PDOException $e) {
            $mensaje = "Error de base de datos: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

/* ==========================================
   FOTO A MOSTRAR
========================================== */
if (!empty($usuario["foto"])) {
    $fotoVista = "img/usuarios/" . $usuario["foto"];
} else {
    $fotoVista = $fotoDefault;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Editar usuario</title>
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
            width:min(1100px, 92%);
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

        .grid-principal{
            display:grid;
            grid-template-columns:300px 1fr;
            gap:24px;
        }

        .card{
            border:1px solid var(--borde);
            background:rgba(9, 22, 85, 0.78);
            backdrop-filter:blur(12px);
            border-radius:22px;
            padding:28px;
            box-shadow:var(--sombra);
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

        .campo input[readonly]{
            background:rgba(255,255,255,.04);
            color:#d6e0ff;
        }

        .campo-completo{
            grid-column:1 / -1;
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

        @media (max-width: 900px){
            .grid-principal{
                grid-template-columns:1fr;
            }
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
                <p>Módulo de edición de usuarios</p>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="usuarios.php">Usuarios</a>
                <a href="verusuario.php?id=<?php echo $usuario["id_usuario"]; ?>">Ver usuario</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="grid-principal">
            <div class="card foto-box">
                <img src="<?php echo htmlspecialchars($fotoVista); ?>" alt="Foto usuario">
                <h2><?php echo htmlspecialchars($usuario["nombre"]); ?></h2>
                <p><?php echo htmlspecialchars($usuario["correo"]); ?></p>
            </div>

            <div class="card">
                <h2>Editar usuario</h2>
                <p>Actualiza los datos reales del usuario en la base de datos.</p>

                <?php if ($mensaje !== ""): ?>
                    <div class="mensaje <?php echo $tipo_mensaje; ?>">
                        <?php echo htmlspecialchars($mensaje); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="grid">
                        <div class="campo">
                            <label for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($usuario["nombre"]); ?>" required>
                        </div>

                        <div class="campo">
                            <label for="id_dispositivo">ID dispositivo</label>
                            <input type="text" id="id_dispositivo" name="id_dispositivo" value="<?php echo htmlspecialchars($usuario["id_dispositivo"]); ?>" required>
                        </div>

                        <div class="campo">
                            <label for="tipo_usuario">Tipo de usuario</label>
                            <select id="tipo_usuario" name="tipo_usuario" required>
                                <option value="Alumno" <?php echo ($usuario["tipo_usuario"] === "Alumno") ? "selected" : ""; ?>>Alumno</option>
                                <option value="Docente" <?php echo ($usuario["tipo_usuario"] === "Docente") ? "selected" : ""; ?>>Docente</option>
                                <option value="Administrativo" <?php echo ($usuario["tipo_usuario"] === "Administrativo") ? "selected" : ""; ?>>Administrativo</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label for="correo">Correo</label>
                            <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($usuario["correo"]); ?>" required>
                        </div>

                        <div class="campo">
                            <label for="estado">Estado</label>
                            <select id="estado" name="estado" required>
                                <option value="Activo" <?php echo ($usuario["estado"] === "Activo") ? "selected" : ""; ?>>Activo</option>
                                <option value="Inactivo" <?php echo ($usuario["estado"] === "Inactivo") ? "selected" : ""; ?>>Inactivo</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label>Situación actual</label>
                            <input type="text" value="<?php echo htmlspecialchars($usuario["situacion"]); ?>" readonly>
                        </div>

                        <div class="campo campo-completo">
                            <label for="foto">Cambiar foto</label>
                            <input type="file" id="foto" name="foto" accept="image/*">
                        </div>
                    </div>

                    <div class="acciones">
                        <button type="submit" class="btn btn-principal">Guardar cambios</button>
                        <a href="verusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-secundario">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>