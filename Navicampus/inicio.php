<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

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
   ACTUALIZAR USUARIOS SIN REPORTE
========================= */
$sqlActualizarUsuarios = "UPDATE usuarios
                          SET estado = 'Inactivo',
                              situacion = 'Fuera de la escuela'
                          WHERE ultimo_acceso IS NOT NULL
                            AND TIMESTAMPDIFF(SECOND, ultimo_acceso, NOW()) > 20";
$stmtActualizarUsuarios = $conexion->prepare($sqlActualizarUsuarios);
$stmtActualizarUsuarios->execute();

/* =========================
   CONTADORES PRINCIPALES
========================= */
$sqlUsuariosLinea = "SELECT COUNT(*) 
                     FROM usuarios
                     WHERE estado = 'Activo'";
$stmtUsuariosLinea = $conexion->prepare($sqlUsuariosLinea);
$stmtUsuariosLinea->execute();
$usuarios_en_linea = (int)$stmtUsuariosLinea->fetchColumn();

$sqlAlertasSOS = "SELECT COUNT(*) 
                  FROM alertas_sos
                  WHERE estado = 'Activa'";
$stmtAlertasSOS = $conexion->prepare($sqlAlertasSOS);
$stmtAlertasSOS->execute();
$alertas_sos = (int)$stmtAlertasSOS->fetchColumn();

$sqlBalizasLinea = "SELECT COUNT(*) 
                    FROM balizas
                    WHERE estado = 'En línea'";
$stmtBalizasLinea = $conexion->prepare($sqlBalizasLinea);
$stmtBalizasLinea->execute();
$balizas_en_linea = (int)$stmtBalizasLinea->fetchColumn();

/* =========================
   ULTIMAS ACTIVIDADES
========================= */
$sqlActividades = "SELECT 
                        au.id_actividad,
                        au.fecha,
                        au.hora,
                        u.nombre AS nombre_usuario,
                        b.nombre AS nombre_baliza
                   FROM actividad_usuarios au
                   INNER JOIN usuarios u ON au.id_usuario = u.id_usuario
                   LEFT JOIN balizas b ON au.id_baliza = b.id_baliza
                   ORDER BY au.id_actividad DESC
                   LIMIT 10";

$stmtActividades = $conexion->prepare($sqlActividades);
$stmtActividades->execute();
$ultimas_actividades = $stmtActividades->fetchAll();

/* =========================
   USUARIOS ACTIVOS + ULTIMA BALIZA
========================= */
$sqlUsuariosActivos = "SELECT
                           u.id_usuario,
                           u.nombre,
                           u.situacion,
                           ult.nombre_baliza
                       FROM usuarios u
                       LEFT JOIN (
                           SELECT
                               au1.id_usuario,
                               b.nombre AS nombre_baliza
                           FROM actividad_usuarios au1
                           INNER JOIN (
                               SELECT id_usuario, MAX(id_actividad) AS max_id
                               FROM actividad_usuarios
                               GROUP BY id_usuario
                           ) ult_act ON au1.id_usuario = ult_act.id_usuario
                                     AND au1.id_actividad = ult_act.max_id
                           LEFT JOIN balizas b ON au1.id_baliza = b.id_baliza
                       ) ult ON u.id_usuario = ult.id_usuario
                       WHERE u.estado = 'Activo'
                       ORDER BY u.nombre ASC";

$stmtUsuariosActivos = $conexion->prepare($sqlUsuariosActivos);
$stmtUsuariosActivos->execute();
$usuarios_activos = $stmtUsuariosActivos->fetchAll();

$mensaje = "";
if (isset($_GET["msg"]) && $_GET["msg"] !== "") {
    $mensaje = trim($_GET["msg"]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Inicio</title>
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
            transition:.25s ease;
        }

        .menu a:hover{
            transform:translateY(-2px);
            border-color:rgba(0,212,255,.55);
            box-shadow:0 8px 20px rgba(0,0,0,.20);
            background:linear-gradient(135deg, rgba(0,212,255,.18), rgba(16,65,255,.20));
        }

        .menu a.activo{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
            border-color:rgba(255,255,255,.18);
            box-shadow:0 0 16px rgba(0,212,255,.25);
        }

        .menu a.salir{
            background:linear-gradient(135deg, rgba(255,77,109,.25), rgba(255,77,109,.12));
            border-color:rgba(255,77,109,.30);
        }

        .mensaje{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:12px;
            font-size:14px;
            background:rgba(23,216,122,.14);
            color:#b7ffd8;
            border:1px solid rgba(23,216,122,.25);
        }

        .resumen{
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:18px;
            margin-bottom:26px;
        }

        .card{
            border-radius:18px;
            border:1px solid var(--borde);
            background:var(--fondo-card);
            backdrop-filter:blur(12px);
            box-shadow:var(--sombra);
            padding:22px 24px;
        }

        .card h5{
            font-size:14px;
            color:var(--texto-sec);
            margin-bottom:12px;
            text-transform:uppercase;
            letter-spacing:.8px;
        }

        .card .valor{
            font-size:36px;
            font-weight:800;
            margin-bottom:8px;
        }

        .card .detalle{
            font-size:13px;
            color:#d6e0ff;
        }

        .usuarios-card .valor{ color:var(--verde); }
        .sos-card .valor{ color:var(--rojo); }
        .balizas-card .valor{ color:var(--azul-5); }

        .bloque-tabla{
            border-radius:20px;
            border:1px solid var(--borde);
            background:var(--fondo-card-2);
            backdrop-filter:blur(10px);
            box-shadow:var(--sombra);
            overflow:hidden;
            margin-bottom:24px;
        }

        .bloque-header{
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:18px 22px;
            border-bottom:1px solid rgba(255,255,255,.08);
            background:linear-gradient(135deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
        }

        .bloque-header h3{
            font-size:18px;
            font-weight:700;
        }

        .bloque-header span{
            font-size:13px;
            color:var(--texto-sec);
        }

        .tabla-wrap{
            width:100%;
            overflow-x:auto;
        }

        table{
            width:100%;
            border-collapse:collapse;
            min-width:850px;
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
            border-bottom:1px solid rgba(255,255,255,.08);
        }

        tbody td{
            padding:15px 18px;
            font-size:14px;
            color:#ffffff;
            border-bottom:1px solid rgba(255,255,255,.05);
        }

        tbody tr:hover{
            background:rgba(255,255,255,.05);
        }

        .tag{
            display:inline-flex;
            align-items:center;
            padding:7px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
        }

        .situacion-nav{
            background:rgba(10,167,255,.16);
            color:#9ddfff;
            border:1px solid rgba(10,167,255,.25);
        }

        .situacion-sos{
            background:rgba(255,77,109,.14);
            color:#ff9fb1;
            border:1px solid rgba(255,77,109,.25);
        }

        .situacion-sin{
            background:rgba(142,163,216,.14);
            color:#d5defd;
            border:1px solid rgba(142,163,216,.20);
        }

        .pie{
            text-align:center;
            color:var(--texto-sec);
            font-size:13px;
            padding-top:8px;
        }

        @media (max-width: 1000px){
            .topbar{
                flex-direction:column;
                align-items:flex-start;
            }

            .menu{
                justify-content:flex-start;
            }

            .resumen{
                grid-template-columns:1fr;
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
                    <p>Sistema de monitoreo y navegación inteligente</p>
                </div>
            </div>

            <nav class="menu">
                <a href="inicio.php" class="activo">Inicio</a>
                <a href="usuarios.php">Usuarios</a>
                <a href="balizas.php">Balizas</a>
                <a href="zonas.php">Zona</a>
                <a href="reportes.php">Reporte</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="mensaje">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <section class="resumen">
            <div class="card usuarios-card">
                <h5>Usuarios en línea</h5>
                <div class="valor"><?php echo $usuarios_en_linea; ?></div>
                <div class="detalle">Usuarios con actividad reciente</div>
            </div>

            <div class="card sos-card">
                <h5>Alertas SOS</h5>
                <div class="valor"><?php echo $alertas_sos; ?></div>
                <div class="detalle">Alertas SOS activas actualmente</div>
            </div>

            <div class="card balizas-card">
                <h5>Balizas en línea</h5>
                <div class="valor"><?php echo $balizas_en_linea; ?></div>
                <div class="detalle">Balizas con heartbeat reciente</div>
            </div>
        </section>

        <section class="bloque-tabla">
            <div class="bloque-header">
                <h3>Últimas actividades</h3>
                <span>Actividad reciente del sistema</span>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Usuario</th>
                            <th>Baliza</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($ultimas_actividades) > 0): ?>
                            <?php foreach($ultimas_actividades as $actividad): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($actividad["fecha"]); ?></td>
                                    <td><?php echo htmlspecialchars($actividad["hora"]); ?></td>
                                    <td><?php echo htmlspecialchars($actividad["nombre_usuario"]); ?></td>
                                    <td><?php echo !empty($actividad["nombre_baliza"]) ? htmlspecialchars($actividad["nombre_baliza"]) : "-"; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No hay actividades registradas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bloque-tabla">
            <div class="bloque-header">
                <h3>Usuarios activos</h3>
                <span>Usuarios conectados actualmente</span>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Baliza actual</th>
                            <th>Situación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usuarios_activos) > 0): ?>
                            <?php foreach($usuarios_activos as $usuario): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($usuario["nombre"]); ?></td>
                                    <td><?php echo !empty($usuario["nombre_baliza"]) ? htmlspecialchars($usuario["nombre_baliza"]) : "-"; ?></td>
                                    <td>
                                        <?php if($usuario["situacion"] === "Navegando"): ?>
                                            <span class="tag situacion-nav"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php elseif($usuario["situacion"] === "Alerta SOS"): ?>
                                            <span class="tag situacion-sos"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php else: ?>
                                            <span class="tag situacion-sin"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">No hay usuarios activos actualmente.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pie">
            NAVICAMPUS | Panel principal
        </div>
    </div>
</body>
</html>