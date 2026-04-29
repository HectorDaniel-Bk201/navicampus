<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

/* =========================
   CONSULTA DE EVENTOS
========================= */
$sql = "SELECT 
            e.id_evento,
            e.fecha_evento,
            e.hora_evento,
            e.tipo_evento,
            e.descripcion,
            u.nombre AS usuario_relacionado,
            b.nombre AS baliza_relacionada,
            z.nombre AS zona_relacionada,
            e.origen,
            a.nombre AS generado_por
        FROM eventos e
        LEFT JOIN usuarios u ON e.id_usuario_relacionado = u.id_usuario
        LEFT JOIN balizas b ON e.id_baliza_relacionada = b.id_baliza
        LEFT JOIN zonas z ON e.id_zona_relacionada = z.id_zona
        LEFT JOIN administradores a ON e.generado_por = a.id_administrador
        ORDER BY e.fecha_hora_registro DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$eventos = $stmt->fetchAll();

/* =========================
   CONTADORES
========================= */
$total_eventos = count($eventos);
$total_sos = 0;
$total_balizas = 0;
$total_admin = 0;

foreach ($eventos as $evento) {
    if ($evento["tipo_evento"] === "Alerta SOS") {
        $total_sos++;
    }

    if (
        $evento["tipo_evento"] === "Baliza sin conexión" ||
        $evento["tipo_evento"] === "Conexión restablecida" ||
        $evento["tipo_evento"] === "Baliza agregada" ||
        $evento["tipo_evento"] === "Baliza en mantenimiento" ||
        $evento["tipo_evento"] === "Baliza asignada a zona"
    ) {
        $total_balizas++;
    }

    if ($evento["origen"] === "Administrador") {
        $total_admin++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Reportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
            --azul-5:#00d4ff;
            --fondo:#07103a;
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

        .menu a.activo{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

        .menu a.salir{
            background:linear-gradient(135deg, rgba(255,77,109,.25), rgba(255,77,109,.12));
            border-color:rgba(255,77,109,.30);
        }

        .hero{
            display:grid;
            grid-template-columns: 1.25fr .85fr;
            gap:22px;
            margin-bottom:24px;
        }

        .hero-info{
            border-radius:22px;
            border:1px solid var(--borde);
            background:linear-gradient(135deg, rgba(6, 19, 95, .92), rgba(8, 52, 163, .70));
            padding:34px;
            box-shadow:var(--sombra);
            min-height:230px;
        }

        .hero-info h2{
            font-size:42px;
            font-weight:800;
            margin-bottom:10px;
        }

        .hero-info h3{
            font-size:28px;
            margin-bottom:12px;
        }

        .hero-info p{
            color:var(--texto-sec);
            line-height:1.6;
        }

        .hero-panel{
            border-radius:22px;
            border:1px solid var(--borde);
            background:rgba(255,255,255,.06);
            backdrop-filter:blur(12px);
            padding:28px;
            box-shadow:var(--sombra);
            display:flex;
            flex-direction:column;
            justify-content:center;
        }

        .hero-panel .numero{
            font-size:54px;
            font-weight:800;
            margin:8px 0 10px;
        }

        .hero-panel h4, .hero-panel p{
            color:var(--texto-sec);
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
            box-shadow:var(--sombra);
            padding:22px 24px;
        }

        .card h5{
            font-size:14px;
            color:var(--texto-sec);
            margin-bottom:12px;
            text-transform:uppercase;
        }

        .card .valor{
            font-size:36px;
            font-weight:800;
            margin-bottom:8px;
        }

        .total .valor{ color:var(--azul-5); }
        .sos-card .valor{ color:var(--rojo); }
        .baliza-card .valor{ color:var(--verde); }
        .admin-card .valor{ color:var(--amarillo); }

        .bloque-tabla{
            border-radius:20px;
            border:1px solid var(--borde);
            background:var(--fondo-card-2);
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
        }

        tbody td{
            padding:15px 18px;
            font-size:14px;
            color:#ffffff;
            border-top:1px solid rgba(255,255,255,.05);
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

        .evento-sos{
            background:rgba(255,77,109,.14);
            color:#ff9fb1;
            border:1px solid rgba(255,77,109,.25);
        }

        .evento-baliza{
            background:rgba(23,216,122,.16);
            color:#8affc3;
            border:1px solid rgba(23,216,122,.25);
        }

        .evento-admin{
            background:rgba(255,200,87,.14);
            color:#ffd77f;
            border:1px solid rgba(255,200,87,.20);
        }

        .evento-general{
            background:rgba(10,167,255,.16);
            color:#9ddfff;
            border:1px solid rgba(10,167,255,.25);
        }

        .pie{
            text-align:center;
            color:var(--texto-sec);
            font-size:13px;
            padding-top:8px;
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
                <a href="balizas.php">Balizas</a>
                <a href="zonas.php">Zona</a>
                <a href="reportes.php" class="activo">Reporte</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        

        <section class="resumen">
            <div class="card total">
                <h5>Total eventos</h5>
                <div class="valor"><?php echo $total_eventos; ?></div>
            </div>

            <div class="card sos-card">
                <h5>Alertas SOS</h5>
                <div class="valor"><?php echo $total_sos; ?></div>
            </div>

            <div class="card baliza-card">
                <h5>Eventos de baliza</h5>
                <div class="valor"><?php echo $total_balizas; ?></div>
            </div>

            <div class="card admin-card">
                <h5>Eventos admin</h5>
                <div class="valor"><?php echo $total_admin; ?></div>
            </div>
        </section>

        <section class="bloque-tabla">
            <div class="bloque-header">
                <h3>Historial general de eventos</h3>
                <span>Bitácora del sistema NAVICAMPUS</span>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Tipo de evento</th>
                            <th>Descripción</th>
                            <th>Usuario relacionado</th>
                            <th>Baliza</th>
                            <th>Zona</th>
                            <th>Origen</th>
                            <th>Generado por</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($eventos) > 0): ?>
                            <?php foreach($eventos as $evento): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($evento["fecha_evento"]); ?></td>
                                    <td><?php echo htmlspecialchars($evento["hora_evento"]); ?></td>
                                    <td>
                                        <?php
                                            if ($evento["tipo_evento"] === "Alerta SOS") {
                                                echo '<span class="tag evento-sos">'.htmlspecialchars($evento["tipo_evento"]).'</span>';
                                            } elseif (
                                                $evento["tipo_evento"] === "Baliza sin conexión" ||
                                                $evento["tipo_evento"] === "Conexión restablecida" ||
                                                $evento["tipo_evento"] === "Baliza agregada" ||
                                                $evento["tipo_evento"] === "Baliza en mantenimiento" ||
                                                $evento["tipo_evento"] === "Baliza asignada a zona"
                                            ) {
                                                echo '<span class="tag evento-baliza">'.htmlspecialchars($evento["tipo_evento"]).'</span>';
                                            } elseif ($evento["origen"] === "Administrador") {
                                                echo '<span class="tag evento-admin">'.htmlspecialchars($evento["tipo_evento"]).'</span>';
                                            } else {
                                                echo '<span class="tag evento-general">'.htmlspecialchars($evento["tipo_evento"]).'</span>';
                                            }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($evento["descripcion"]); ?></td>
                                    <td><?php echo $evento["usuario_relacionado"] ? htmlspecialchars($evento["usuario_relacionado"]) : "-"; ?></td>
                                    <td><?php echo $evento["baliza_relacionada"] ? htmlspecialchars($evento["baliza_relacionada"]) : "-"; ?></td>
                                    <td><?php echo $evento["zona_relacionada"] ? htmlspecialchars($evento["zona_relacionada"]) : "-"; ?></td>
                                    <td><?php echo htmlspecialchars($evento["origen"]); ?></td>
                                    <td><?php echo $evento["generado_por"] ? htmlspecialchars($evento["generado_por"]) : "-"; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9">No hay eventos registrados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pie">
            NAVICAMPUS | Módulo de reportes generales
        </div>
    </div>
</body>
</html>