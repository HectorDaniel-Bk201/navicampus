<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_zona = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_zona <= 0) {
    die("ID de zona no válido.");
}

/* =========================
   DATOS DE LA ZONA
========================= */
$sqlZona = "SELECT 
                id_zona,
                nombre,
                edificio,
                imagen_zona,
                descripcion,
                estado,
                fecha_registro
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
   BALIZAS UBICADAS EN LA ZONA
========================= */
$sqlPins = "SELECT
                bz.id_asignacion,
                bz.id_baliza,
                bz.posicion_x,
                bz.posicion_y,
                bz.radio_senal,
                bz.intensidad_referencia,
                b.nombre AS nombre_baliza,
                b.id_dispositivo
            FROM balizas_zona bz
            INNER JOIN balizas b ON bz.id_baliza = b.id_baliza
            WHERE bz.id_zona = :id_zona
              AND bz.activo = 1
            ORDER BY b.nombre ASC";

$stmtPins = $conexion->prepare($sqlPins);
$stmtPins->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
$stmtPins->execute();
$pins = $stmtPins->fetchAll();

/* =========================
   CONTADORES
========================= */
$total_balizas = count($pins);

$sqlEventosZona = "SELECT 
                       fecha_evento,
                       hora_evento,
                       tipo_evento,
                       descripcion,
                       origen
                   FROM eventos
                   WHERE id_zona_relacionada = :id_zona
                   ORDER BY fecha_hora_registro DESC
                   LIMIT 10";

$stmtEventosZona = $conexion->prepare($sqlEventosZona);
$stmtEventosZona->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
$stmtEventosZona->execute();
$eventos = $stmtEventosZona->fetchAll();

$imagenZona = !empty($zona["imagen_zona"]) ? "img/zonas/" . $zona["imagen_zona"] : "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Ver zona</title>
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
            grid-template-columns: 1fr 360px;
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

        .mapa-box{
            position:relative;
            width:100%;
            min-height:420px;
            border-radius:18px;
            overflow:hidden;
            border:1px solid rgba(255,255,255,.10);
            background:rgba(255,255,255,.04);
        }

        .mapa-box img{
            width:100%;
            display:block;
        }

        .sin-imagen{
            min-height:420px;
            display:flex;
            align-items:center;
            justify-content:center;
            color:var(--texto-sec);
            font-size:15px;
            text-align:center;
            padding:30px;
        }

        .pin{
            position:absolute;
            transform:translate(-50%, -100%);
            width:22px;
            height:22px;
            border-radius:50%;
            background:#ff4d6d;
            border:3px solid #fff;
            box-shadow:0 0 18px rgba(255,77,109,.45);
            cursor:pointer;
        }

        .pin::after{
            content:"";
            position:absolute;
            left:50%;
            top:100%;
            transform:translateX(-50%);
            width:2px;
            height:16px;
            background:#fff;
            opacity:.8;
        }

        .pin-label{
            position:absolute;
            transform:translate(-50%, -135%);
            background:rgba(7,19,95,.92);
            color:#fff;
            font-size:12px;
            padding:6px 10px;
            border-radius:10px;
            border:1px solid rgba(255,255,255,.12);
            white-space:nowrap;
            pointer-events:none;
        }

        .detalle-grid{
            display:grid;
            grid-template-columns:1fr;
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
            grid-template-columns:repeat(2, 1fr);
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
        }

        @media (max-width: 700px){
            .resumen{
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
        <div class="marca">
            <div class="logo">NC</div>
            <div class="titulo">
                <h1>NAVICAMPUS</h1>
                <p>Detalle de zona</p>
            </div>
        </div>

        <nav class="menu">
            <a href="inicio.php">Inicio</a>
            <a href="zonas.php">Zonas</a>
            <a href="reportes.php">Reporte</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <div class="acciones">
        <a href="zonas.php" class="btn">Volver</a>
        <a href="editarzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn btn-principal">Editar zona</a>
    </div>

    <div class="grid-principal">
        <div class="card">
            <div class="mapa-box">
                <?php if ($imagenZona !== ""): ?>
                    <img src="<?php echo htmlspecialchars($imagenZona); ?>" alt="Imagen de zona">
                    <?php foreach ($pins as $pin): ?>
                        <div class="pin" style="left: <?php echo (float)$pin["posicion_x"]; ?>%; top: <?php echo (float)$pin["posicion_y"]; ?>%;" title="<?php echo htmlspecialchars($pin["nombre_baliza"]); ?>"></div>
                        <div class="pin-label" style="left: <?php echo (float)$pin["posicion_x"]; ?>%; top: <?php echo (float)$pin["posicion_y"]; ?>%;">
                            <?php echo htmlspecialchars($pin["nombre_baliza"]); ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="sin-imagen">
                        Esta zona aún no tiene imagen cargada.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="detalle-grid">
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
                    <span>Descripción</span>
                    <strong><?php echo !empty($zona["descripcion"]) ? htmlspecialchars($zona["descripcion"]) : "-"; ?></strong>
                </div>

                <div class="dato">
                    <span>Fecha de registro</span>
                    <strong><?php echo !empty($zona["fecha_registro"]) ? htmlspecialchars($zona["fecha_registro"]) : "-"; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <section class="resumen">
        <div class="card-resumen">
            <h5>Total balizas ubicadas</h5>
            <div class="valor"><?php echo $total_balizas; ?></div>
        </div>

        <div class="card-resumen">
            <h5>Zona activa</h5>
            <div class="valor" style="font-size:22px;"><?php echo htmlspecialchars($zona["estado"]); ?></div>
        </div>
    </section>

    <section class="tabla-card">
        <div class="tabla-head">
            <h3>Balizas ubicadas en la zona</h3>
        </div>

        <div class="tabla-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Baliza</th>
                        <th>ID dispositivo</th>
                        <th>Posición X</th>
                        <th>Posición Y</th>
                        <th>Radio señal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pins) > 0): ?>
                        <?php foreach ($pins as $pin): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pin["nombre_baliza"]); ?></td>
                                <td><?php echo htmlspecialchars($pin["id_dispositivo"]); ?></td>
                                <td><?php echo (float)$pin["posicion_x"]; ?>%</td>
                                <td><?php echo (float)$pin["posicion_y"]; ?>%</td>
                                <td><?php echo (float)$pin["radio_senal"]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="sin-datos">No hay balizas ubicadas en esta zona.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="tabla-card">
        <div class="tabla-head">
            <h3>Últimos eventos de la zona</h3>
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
                            <td colspan="5" class="sin-datos">No hay eventos registrados para esta zona.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
</body>
</html>