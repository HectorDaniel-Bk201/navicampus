<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_baliza = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_baliza <= 0) {
    die("ID de baliza no válido.");
}

$mensaje = "";
$tipo_mensaje = "";

/* =========================
   CARGAR BALIZA
========================= */
$sqlBaliza = "SELECT 
                  b.id_baliza,
                  b.nombre,
                  b.id_dispositivo,
                  b.bssid_wifi,
                  b.estado,
                  b.edificio,
                  z.nombre AS nombre_zona
              FROM balizas b
              LEFT JOIN zonas z ON b.zona_actual = z.id_zona
              WHERE b.id_baliza = :id_baliza
              LIMIT 1";

$stmtBaliza = $conexion->prepare($sqlBaliza);
$stmtBaliza->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
$stmtBaliza->execute();
$baliza = $stmtBaliza->fetch();

if (!$baliza) {
    die("Baliza no encontrada.");
}

/* =========================
   ELIMINAR BALIZA
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $nombreBaliza = $baliza["nombre"];
        $idDispositivo = $baliza["id_dispositivo"];
        $idAdmin = $_SESSION["id_administrador"] ?? null;

        $conexion->beginTransaction();

        $sqlEvento = "INSERT INTO eventos
                      (
                        fecha_evento,
                        hora_evento,
                        tipo_evento,
                        descripcion,
                        id_baliza_relacionada,
                        id_zona_relacionada,
                        origen,
                        generado_por,
                        fecha_hora_registro
                      )
                      VALUES
                      (
                        CURDATE(),
                        CURTIME(),
                        'Baliza eliminada',
                        :descripcion,
                        :id_baliza,
                        NULL,
                        'Administrador',
                        :generado_por,
                        NOW()
                      )";

        $stmtEvento = $conexion->prepare($sqlEvento);
        $descripcion = "La baliza $nombreBaliza con ID $idDispositivo fue eliminada del sistema.";
        $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
        $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
        $stmtEvento->bindParam(":generado_por", $idAdmin, PDO::PARAM_INT);
        $stmtEvento->execute();

        $sqlEliminar = "DELETE FROM balizas WHERE id_baliza = :id_baliza";
        $stmtEliminar = $conexion->prepare($sqlEliminar);
        $stmtEliminar->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
        $stmtEliminar->execute();

        $conexion->commit();

        header("Location: balizas.php?msg=" . urlencode("Baliza eliminada correctamente."));
        exit();

    } catch (PDOException $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensaje = "Error al eliminar la baliza: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Eliminar baliza</title>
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

        .baliza-box{
            text-align:center;
        }

        .baliza-icono{
            width:180px;
            height:180px;
            margin:0 auto 16px;
            border-radius:24px;
            border:2px solid rgba(255,255,255,.12);
            background:linear-gradient(135deg, rgba(0,212,255,.16), rgba(15,56,201,.22));
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:64px;
            font-weight:800;
        }

        .baliza-box h2{
            font-size:22px;
            margin-bottom:6px;
        }

        .baliza-box p{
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
                <p>Confirmación de eliminación de baliza</p>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="balizas.php">Balizas</a>
                <a href="verbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>">Ver baliza</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="card">
            <div class="grid-principal">
                <div class="baliza-box">
                    <div class="baliza-icono">B</div>
                    <h2><?php echo htmlspecialchars($baliza["nombre"]); ?></h2>
                    <p><?php echo htmlspecialchars($baliza["id_dispositivo"]); ?></p>
                </div>

                <div class="panel">
                    <h2>Eliminar baliza</h2>
                    <p>Esta acción eliminará el registro de la baliza del sistema.</p>

                    <div class="alerta">
                        ¿Seguro que deseas eliminar esta baliza? Esta acción no se puede deshacer.
                    </div>

                    <?php if ($mensaje !== ""): ?>
                        <div class="mensaje">
                            <?php echo htmlspecialchars($mensaje); ?>
                        </div>
                    <?php endif; ?>

                    <div class="info">
                        <div class="dato">
                            <span>ID</span>
                            <strong><?php echo (int)$baliza["id_baliza"]; ?></strong>
                        </div>

                        <div class="dato">
                            <span>Nombre</span>
                            <strong><?php echo htmlspecialchars($baliza["nombre"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>ID dispositivo</span>
                            <strong><?php echo htmlspecialchars($baliza["id_dispositivo"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>BSSID WiFi</span>
                            <strong><?php echo htmlspecialchars($baliza["bssid_wifi"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>Estado</span>
                            <strong><?php echo htmlspecialchars($baliza["estado"]); ?></strong>
                        </div>

                        <div class="dato">
                            <span>Zona</span>
                            <strong><?php echo !empty($baliza["nombre_zona"]) ? htmlspecialchars($baliza["nombre_zona"]) : "Sin zona"; ?></strong>
                        </div>

                        <div class="dato">
                            <span>Edificio</span>
                            <strong><?php echo htmlspecialchars($baliza["edificio"]); ?></strong>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <div class="acciones">
                            <button type="submit" class="btn btn-danger">Sí, eliminar baliza</button>
                            <a href="verbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn btn-secundario">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>