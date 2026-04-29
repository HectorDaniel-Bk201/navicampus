<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_baliza = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_baliza <= 0) {
    die("ID de baliza no válido.");
}

/* =========================
   ACTUALIZAR BALIZAS SIN REPORTE
========================= */
$sqlActualizarBalizas = "UPDATE balizas
                         SET estado = 'Fuera de línea'
                         WHERE ultima_conexion IS NOT NULL
                           AND TIMESTAMPDIFF(SECOND, ultima_conexion, NOW()) > 20";
$stmtActualizarBalizas = $conexion->prepare($sqlActualizarBalizas);
$stmtActualizarBalizas->execute();

/* =========================
   DATOS DE LA BALIZA
========================= */
$sqlBaliza = "SELECT 
                  b.id_baliza,
                  b.nombre,
                  b.id_dispositivo,
                  b.bssid_wifi,
                  b.estado,
                  b.edificio,
                  b.ultima_conexion,
                  b.fecha_registro,
                  z.id_zona,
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
   TOTAL DE ACTIVIDADES EN ESA BALIZA
========================= */
$sqlActividad = "SELECT COUNT(*) 
                 FROM actividad_usuarios
                 WHERE id_baliza = :id_baliza";
$stmtActividad = $conexion->prepare($sqlActividad);
$stmtActividad->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
$stmtActividad->execute();
$total_actividad = (int)$stmtActividad->fetchColumn();

/* =========================
   TOTAL DE SOS EN ESA BALIZA
========================= */
$sqlSOS = "SELECT COUNT(*)
           FROM alertas_sos
           WHERE id_baliza = :id_baliza";
$stmtSOS = $conexion->prepare($sqlSOS);
$stmtSOS->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
$stmtSOS->execute();
$total_sos = (int)$stmtSOS->fetchColumn();

/* =========================
   ULTIMOS EVENTOS DE LA BALIZA
========================= */
$sqlEventos = "SELECT 
                   fecha_evento,
                   hora_evento,
                   tipo_evento,
                   descripcion,
                   origen
               FROM eventos
               WHERE id_baliza_relacionada = :id_baliza
               ORDER BY fecha_hora_registro DESC
               LIMIT 10";

$stmtEventos = $conexion->prepare($sqlEventos);
$stmtEventos->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
$stmtEventos->execute();
$eventos = $stmtEventos->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Ver baliza</title>
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
            --azul-5:#00d4ff;
            --fondo-card:rgba(9, 22, 85, 0.70);
            --fondo-card-2:rgba(13, 32, 120, 0.75);
            --borde:rgba(78, 155, 255, 0.30);
            --texto:#ffffff;
            --texto-sec:#b9c8ff;
            --verde:#17d87a;
            --rojo:#ff4d6d;
            --amarillo:#ffc857;
            --gris:#8ea3d8;
            --sombra:0 10px 35px rgba(0,0,0,.30);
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
            background-attachment: fixed;
        }

        .contenedor{
            width:min(1450px, 94%);
            margin:0 auto;
            padding:22px 0 40px;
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

        .marca{
            display:flex;
            align-items:center;
            gap:14px;
        }

        .logo{
            width:50px;
            height:50px;
            border-radius:14px;
            background:linear-gradient(135deg, var(--azul-5), var(--azul-3));
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:800;
            color:#fff;
            box-shadow:0 0 18px rgba(0,212,255,.35);
        }

        .titulo h1{
            font-size:28px;
            letter-spacing:1px;
            font-weight:800;
        }

        .titulo p{
            color:var(--texto-sec);
            font-size:13px;
            margin-top:3px;
        }

        .menu{
            display:flex;
            flex-wrap:wrap;
            gap:12px;
            justify-content:flex-end;
        }

        .menu a{
            text-decoration:none;
            color:#fff;
            padding:12px 20px;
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

        .acciones{
            display:flex;
            gap:12px;
            margin-bottom:24px;
            flex-wrap:wrap;
        }

        .btn{
            text-decoration:none;
            padding:12px 18px;
            border-radius:12px;
            color:#fff;
            font-weight:600;
            font-size:14px;
            border:1px solid rgba(255,255,255,.12);
            background:linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
        }

        .btn-principal{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

        .grid-principal{
            display:grid;
            grid-template-columns:320px 1fr;
            gap:24px;
            margin-bottom:24px;
        }

        .card{
            border-radius:20px;
            border:1px solid var(--borde);
            background:var(--fondo-card);
            backdrop-filter:blur(12px);
            box-shadow:var(--sombra);
            padding:24px;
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
            font-size:24px;
            margin-bottom:6px;
        }

        .baliza-box p{
            color:var(--texto-sec);
            font-size:14px;
            word-break:break-word;
        }

        .estado-chip{
            display:inline-flex;
            padding:8px 14px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            margin-top:14px;
        }

        .estado-linea{
            background:rgba(23,216,122,.16);
            color:#8affc3;
            border:1px solid rgba(23,216,122,.25);
        }

        .estado-fuera{
            background:rgba(255,77,109,.14);
            color:#ff9fb1;
            border:1px solid rgba(255,77,109,.25);
        }

        .estado-mantenimiento{
            background:rgba(255,200,87,.14);
            color:#ffd77f;
            border:1px solid rgba(255,200,87,.20);
        }

        .detalle-grid{
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:16px;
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
            letter-spacing:.5px;
        }

        .dato strong{
            font-size:16px;
            line-height:1.4;
            word-break:break-word;
        }

        .resumen{
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:18px;
            margin-bottom:24px;
        }

        .card-resumen{
            border-radius:18px;
            border:1px solid var(--borde);
            background:var(--fondo-card);
            box-shadow:var(--sombra);
            padding:22px 24px;
        }

        .card-resumen h5{
            font-size:13px;
            color:var(--texto-sec);
            margin-bottom:10px;
            text-transform:uppercase;
        }

        .card-resumen .valor{
            font-size:34px;
            font-weight:800;
        }

        .tabla-card{
            border-radius:20px;
            border:1px solid var(--borde);
            background:var(--fondo-card-2);
            box-shadow:var(--sombra);
            overflow:hidden;
            margin-bottom:24px;
        }

        .tabla-head{
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:18px 22px;
            border-bottom:1px solid rgba(255,255,255,.08);
            background:linear-gradient(135deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
        }

        .tabla-head h3{
            font-size:18px;
        }

        .tabla-wrap{
            width:100%;
            overflow-x:auto;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        thead{
            background:rgba(255,255,255,.06);
        }

        thead th{
            text-align:left;
            padding:16px 18px;
            font-size:14px;
            color:#dfe6ff;
            font-weight:700;
        }

        tbody td{
            padding:15px 18px;
            font-size:14px;
            color:#ffffff;
            border-top:1px solid rgba(255,255,255,.05);
        }

        tbody tr:hover{
            background:rgba(255,255,255,.05);
        }

        .sin-datos{
            color:var(--texto-sec);
        }

        @media (max-width: 1100px){
            .grid-principal{
                grid-template-columns:1fr;
            }

            .resumen{
                grid-template-columns:1fr;
            }

            .detalle-grid{
                grid-template-columns:1fr;
            }
        }

        @media (max-width: 700px){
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
            <div class="marca">
                <div class="logo">NC</div>
                <div class="titulo">
                    <h1>NAVICAMPUS</h1>
                    <p>Detalle de baliza</p>
                </div>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="balizas.php">Balizas</a>
                <a href="reportes.php">Reporte</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="acciones">
            <a href="balizas.php" class="btn">Volver</a>
            <a href="editarbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn btn-principal">Editar baliza</a>
        </div>

        <div class="grid-principal">
            <div class="card baliza-box">
                <div class="baliza-icono">B</div>
                <h2><?php echo htmlspecialchars($baliza["nombre"]); ?></h2>
                <p><?php echo htmlspecialchars($baliza["id_dispositivo"]); ?></p>

                <?php if ($baliza["estado"] === "En línea"): ?>
                    <div class="estado-chip estado-linea">En línea</div>
                <?php elseif ($baliza["estado"] === "Fuera de línea"): ?>
                    <div class="estado-chip estado-fuera">Fuera de línea</div>
                <?php else: ?>
                    <div class="estado-chip estado-mantenimiento"><?php echo htmlspecialchars($baliza["estado"]); ?></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="detalle-grid">
                    <div class="dato">
                        <span>ID</span>
                        <strong><?php echo (int)$baliza["id_baliza"]; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Nombre</span>
                        <strong><?php echo htmlspecialchars($baliza["nombre"]); ?></strong>
                    </div>

                    <div class="dato">
                        <span>ID de dispositivo</span>
                        <strong><?php echo htmlspecialchars($baliza["id_dispositivo"]); ?></strong>
                    </div>

                    <div class="dato">
                        <span>BSSID WiFi</span>
                        <strong><?php echo !empty($baliza["bssid_wifi"]) ? htmlspecialchars($baliza["bssid_wifi"]) : "-"; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Zona actual</span>
                        <strong><?php echo !empty($baliza["nombre_zona"]) ? htmlspecialchars($baliza["nombre_zona"]) : "Sin zona"; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Edificio</span>
                        <strong><?php echo !empty($baliza["edificio"]) ? htmlspecialchars($baliza["edificio"]) : "-"; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Última conexión</span>
                        <strong><?php echo !empty($baliza["ultima_conexion"]) ? htmlspecialchars($baliza["ultima_conexion"]) : "-"; ?></strong>
                    </div>

                    <div class="dato">
                        <span>Fecha de registro</span>
                        <strong><?php echo !empty($baliza["fecha_registro"]) ? htmlspecialchars($baliza["fecha_registro"]) : "-"; ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <section class="resumen">
            <div class="card-resumen">
                <h5>Total de actividades</h5>
                <div class="valor"><?php echo $total_actividad; ?></div>
            </div>

            <div class="card-resumen">
                <h5>Total SOS</h5>
                <div class="valor"><?php echo $total_sos; ?></div>
            </div>

            <div class="card-resumen">
                <h5>Estado actual</h5>
                <div class="valor" style="font-size:22px;"><?php echo htmlspecialchars($baliza["estado"]); ?></div>
            </div>
        </section>

        <section class="tabla-card">
            <div class="tabla-head">
                <h3>Últimos eventos de la baliza</h3>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Tipo de evento</th>
                            <th>Descripción</th>
                            <th>Origen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($eventos) > 0): ?>
                            <?php foreach ($eventos as $evento): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($evento["fecha_evento"]); ?></td>
                                    <td><?php echo htmlspecialchars($evento["hora_evento"]); ?></td>
                                    <td><?php echo htmlspecialchars($evento["tipo_evento"]); ?></td>
                                    <td><?php echo htmlspecialchars($evento["descripcion"]); ?></td>
                                    <td><?php echo htmlspecialchars($evento["origen"]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="sin-datos">No hay eventos registrados para esta baliza.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</body>
</html>