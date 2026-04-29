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
   CONSULTA DE BALIZAS
========================= */
$sql = "SELECT 
            b.id_baliza,
            b.nombre,
            b.id_dispositivo,
            b.bssid_wifi,
            z.nombre AS nombre_zona,
            b.estado,
            b.ultima_conexion
        FROM balizas b
        LEFT JOIN zonas z ON b.zona_actual = z.id_zona
        ORDER BY b.id_baliza DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$balizas = $stmt->fetchAll();

/* =========================
   CONTADORES
========================= */
$total_balizas = count($balizas);
$balizas_linea = 0;
$balizas_fuera = 0;
$balizas_mantenimiento = 0;

foreach ($balizas as $baliza) {
    if ($baliza["estado"] === "En línea") {
        $balizas_linea++;
    } elseif ($baliza["estado"] === "Fuera de línea") {
        $balizas_fuera++;
    } elseif ($baliza["estado"] === "Mantenimiento") {
        $balizas_mantenimiento++;
    }
}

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
    <title>NAVICAMPUS | Balizas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
            grid-template-columns:repeat(4, 1fr);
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

        .total .valor{ color:var(--azul-5); }
        .linea .valor{ color:var(--verde); }
        .fuera .valor{ color:var(--rojo); }
        .mantenimiento .valor{ color:var(--amarillo); }

        .acciones{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:15px;
            flex-wrap:wrap;
            margin-bottom:20px;
        }

        .btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            text-decoration:none;
            padding:12px 18px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,.12);
            color:#fff;
            font-weight:600;
            font-size:14px;
            transition:.25s ease;
            background:linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
        }

        .btn:hover{
            transform:translateY(-2px);
            border-color:rgba(0,212,255,.55);
            background:linear-gradient(135deg, rgba(0,212,255,.18), rgba(16,65,255,.20));
        }

        .btn-principal{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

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
            min-width:1200px;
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
            vertical-align:top;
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

        .acciones-tabla{
            display:flex;
            gap:8px;
            flex-wrap:wrap;
        }

        .btn-mini{
            width:38px;
            height:38px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:10px;
            font-size:14px;
            text-decoration:none;
            color:#fff;
            border:1px solid rgba(255,255,255,.10);
            background:rgba(255,255,255,.06);
            transition:.25s ease;
            padding:0;
        }

        .btn-mini:hover{
            transform:translateY(-1px);
            border-color:rgba(0,212,255,.55);
            background:rgba(0,212,255,.12);
        }

        .pie{
            text-align:center;
            color:var(--texto-sec);
            font-size:13px;
            padding-top:8px;
        }

        @media (max-width: 1200px){
            .resumen{
                grid-template-columns:repeat(2, 1fr);
            }
        }

        @media (max-width: 1000px){
            .topbar{
                flex-direction:column;
                align-items:flex-start;
            }

            .menu{
                justify-content:flex-start;
            }
        }

        @media (max-width: 700px){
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
                <a href="inicio.php">Inicio</a>
                <a href="usuarios.php">Usuarios</a>
                <a href="balizas.php" class="activo">Balizas</a>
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
            <div class="card total">
                <h5>Total balizas</h5>
                <div class="valor"><?php echo $total_balizas; ?></div>
                <div class="detalle">Total general de balizas registradas</div>
            </div>

            <div class="card linea">
                <h5>Balizas en línea</h5>
                <div class="valor"><?php echo $balizas_linea; ?></div>
                <div class="detalle">Balizas con heartbeat reciente</div>
            </div>

            <div class="card fuera">
                <h5>Fuera de línea</h5>
                <div class="valor"><?php echo $balizas_fuera; ?></div>
                <div class="detalle">Balizas sin reporte reciente</div>
            </div>

            <div class="card mantenimiento">
                <h5>Mantenimiento</h5>
                <div class="valor"><?php echo $balizas_mantenimiento; ?></div>
                <div class="detalle">Balizas marcadas en mantenimiento</div>
            </div>
        </section>

        <section class="acciones">
            <a href="agregarbaliza.php" class="btn btn-principal">Agregar baliza</a>
        </section>

        <section class="bloque-tabla">
            <div class="bloque-header">
                <h3>Listado de balizas</h3>
                <span>Consulta real del sistema</span>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>ID dispositivo</th>
                            <th>BSSID WiFi</th>
                            <th>Zona</th>
                            <th>Estado</th>
                            <th>Última conexión</th>
                            <th>Opciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($balizas) > 0): ?>
                            <?php foreach($balizas as $baliza): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($baliza["nombre"]); ?></td>
                                    <td><?php echo htmlspecialchars($baliza["id_dispositivo"]); ?></td>
                                    <td><?php echo !empty($baliza["bssid_wifi"]) ? htmlspecialchars($baliza["bssid_wifi"]) : "-"; ?></td>
                                    <td><?php echo $baliza["nombre_zona"] ? htmlspecialchars($baliza["nombre_zona"]) : "-"; ?></td>
                                    <td>
                                        <?php if($baliza["estado"] === "En línea"): ?>
                                            <span class="tag estado-linea"><?php echo htmlspecialchars($baliza["estado"]); ?></span>
                                        <?php elseif($baliza["estado"] === "Fuera de línea"): ?>
                                            <span class="tag estado-fuera"><?php echo htmlspecialchars($baliza["estado"]); ?></span>
                                        <?php else: ?>
                                            <span class="tag estado-mantenimiento"><?php echo htmlspecialchars($baliza["estado"]); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $baliza["ultima_conexion"] ? htmlspecialchars($baliza["ultima_conexion"]) : "-"; ?></td>
                                    <td>
                                        <div class="acciones-tabla">
                                            <a href="verbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn-mini" title="Ver">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="editarbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn-mini" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <a href="eliminarbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn-mini" title="Eliminar">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">No hay balizas registradas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pie">
            NAVICAMPUS | Módulo de balizas
        </div>
    </div>
</body>
</html>