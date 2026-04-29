<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_zona = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_zona <= 0) {
    die("ID de zona no válido.");
}

$mensaje = "";
$tipo_mensaje = "";

/* =========================
   CARGAR ZONA
========================= */
$sqlZona = "SELECT 
                id_zona,
                nombre,
                edificio,
                imagen_zona,
                descripcion,
                estado
            FROM zonas
            WHERE id_zona = :id_zona
            LIMIT 1";

$stmtZona = $conexion->prepare($sqlZona);
$stmtZona->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
$stmtZona->execute();
$zona = $stmtZona->fetch();

if (!$zona) {
    die("Zona no encontrada.");
}

/* =========================
   CONTAR BALIZAS ASOCIADAS
========================= */
$sqlBalizas = "SELECT COUNT(*) 
               FROM balizas_zona
               WHERE id_zona = :id_zona
                 AND activo = 1";

$stmtBalizas = $conexion->prepare($sqlBalizas);
$stmtBalizas->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
$stmtBalizas->execute();
$totalBalizas = (int)$stmtBalizas->fetchColumn();

$imagenZona = !empty($zona["imagen_zona"]) ? "img/zonas/" . $zona["imagen_zona"] : "";

/* =========================
   ELIMINAR ZONA
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $nombreZona = $zona["nombre"];
        $idAdmin = $_SESSION["id_administrador"] ?? null;

        $conexion->beginTransaction();

        /* Desactivar pines de balizas en esa zona */
        $sqlDesactivarPins = "UPDATE balizas_zona
                              SET activo = 0
                              WHERE id_zona = :id_zona";
        $stmtDesactivarPins = $conexion->prepare($sqlDesactivarPins);
        $stmtDesactivarPins->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
        $stmtDesactivarPins->execute();

        /* Quitar zona_actual a balizas que apuntaban a esta zona */
        $sqlLimpiarBalizas = "UPDATE balizas
                              SET zona_actual = NULL
                              WHERE zona_actual = :id_zona";
        $stmtLimpiarBalizas = $conexion->prepare($sqlLimpiarBalizas);
        $stmtLimpiarBalizas->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
        $stmtLimpiarBalizas->execute();

        /* Registrar evento */
        $sqlEvento = "INSERT INTO eventos
                      (
                        fecha_evento,
                        hora_evento,
                        tipo_evento,
                        descripcion,
                        id_zona_relacionada,
                        origen,
                        generado_por,
                        fecha_hora_registro
                      )
                      VALUES
                      (
                        CURDATE(),
                        CURTIME(),
                        'Zona eliminada',
                        :descripcion,
                        :id_zona,
                        'Administrador',
                        :generado_por,
                        NOW()
                      )";

        $stmtEvento = $conexion->prepare($sqlEvento);
        $descripcion = "La zona $nombreZona fue eliminada del sistema.";
        $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
        $stmtEvento->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
        $stmtEvento->bindParam(":generado_por", $idAdmin, PDO::PARAM_INT);
        $stmtEvento->execute();

        /* Eliminar zona */
        $sqlEliminar = "DELETE FROM zonas WHERE id_zona = :id_zona";
        $stmtEliminar = $conexion->prepare($sqlEliminar);
        $stmtEliminar->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
        $stmtEliminar->execute();

        $conexion->commit();

        /* Eliminar imagen física si existe */
        if (!empty($zona["imagen_zona"])) {
            $rutaImagen = "img/zonas/" . $zona["imagen_zona"];
            if (file_exists($rutaImagen)) {
                @unlink($rutaImagen);
            }
        }

        header("Location: zonas.php?msg=" . urlencode("Zona eliminada correctamente."));
        exit();

    } catch (PDOException $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensaje = "Error al eliminar la zona: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Eliminar zona</title>
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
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
            grid-template-columns:320px 1fr;
            gap:24px;
        }

        .zona-box{
            text-align:center;
        }

        .zona-preview{
            width:100%;
            max-width:260px;
            height:220px;
            margin:0 auto 16px;
            border-radius:20px;
            overflow:hidden;
            border:2px solid rgba(255,255,255,.12);
            background:rgba(255,255,255,.04);
            display:flex;
            align-items:center;
            justify-content:center;
        }

        .zona-preview img{
            width:100%;
            height:100%;
            object-fit:cover;
            display:block;
        }

        .zona-sin-imagen{
            color:var(--texto-sec);
            font-size:14px;
            padding:20px;
        }

        .zona-box h2{
            font-size:22px;
            margin-bottom:6px;
        }

        .zona-box p{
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

        @media (max-width: 900px){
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
            <p>Confirmación de eliminación de zona</p>
        </div>

        <nav class="menu">
            <a href="inicio.php">Inicio</a>
            <a href="zonas.php">Zonas</a>
            <a href="verzona.php?id=<?php echo $zona["id_zona"]; ?>">Ver zona</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <div class="card">
        <div class="grid-principal">
            <div class="zona-box">
                <div class="zona-preview">
                    <?php if ($imagenZona !== ""): ?>
                        <img src="<?php echo htmlspecialchars($imagenZona); ?>" alt="Imagen zona">
                    <?php else: ?>
                        <div class="zona-sin-imagen">Sin imagen</div>
                    <?php endif; ?>
                </div>
                <h2><?php echo htmlspecialchars($zona["nombre"]); ?></h2>
                <p><?php echo htmlspecialchars($zona["edificio"]); ?></p>
            </div>

            <div class="panel">
                <h2>Eliminar zona</h2>
                <p>Esta acción eliminará el registro de la zona del sistema.</p>

                <div class="alerta">
                    ¿Seguro que deseas eliminar esta zona? También se desactivarán los pines de balizas asociados y la imagen cargada será eliminada del sistema.
                </div>

                <?php if ($mensaje !== ""): ?>
                    <div class="mensaje">
                        <?php echo htmlspecialchars($mensaje); ?>
                    </div>
                <?php endif; ?>

                <div class="info">
                    <div class="dato">
                        <span>ID</span>
                        <strong><?php echo (int)$zona["id_zona"]; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Nombre</span>
                        <strong><?php echo htmlspecialchars($zona["nombre"]); ?></strong>
                    </div>

                    <div class="dato">
                        <span>Edificio</span>
                        <strong><?php echo htmlspecialchars($zona["edificio"]); ?></strong>
                    </div>

                    <div class="dato">
                        <span>Estado</span>
                        <strong><?php echo htmlspecialchars($zona["estado"]); ?></strong>
                    </div>

                    <div class="dato">
                        <span>Balizas asociadas</span>
                        <strong><?php echo $totalBalizas; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Descripción</span>
                        <strong><?php echo !empty($zona["descripcion"]) ? htmlspecialchars($zona["descripcion"]) : "-"; ?></strong>
                    </div>
                </div>

                <form method="POST" action="">
                    <div class="acciones">
                        <button type="submit" class="btn btn-danger">Sí, eliminar zona</button>
                        <a href="verzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn btn-secundario">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>