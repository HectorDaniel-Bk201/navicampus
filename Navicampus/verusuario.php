<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_usuario = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_usuario <= 0) {
    die("ID de usuario no válido.");
}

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
   CARGAR USUARIO
========================= */
$sqlUsuario = "SELECT
                  u.id_usuario,
                  u.nombre,
                  u.id_dispositivo,
                  u.correo,
                  u.tipo_usuario,
                  u.estado,
                  u.situacion,
                  u.ultimo_acceso,
                  u.tiempo_en_baliza,
                  u.repeticiones,
                  u.sos,
                  u.foto
               FROM usuarios u
               WHERE u.id_usuario = :id_usuario
               LIMIT 1";

$stmtUsuario = $conexion->prepare($sqlUsuario);
$stmtUsuario->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
$stmtUsuario->execute();
$usuario = $stmtUsuario->fetch();

if (!$usuario) {
    die("Usuario no encontrado.");
}

/* =========================
   FOTO DE USUARIO
========================= */
$fotoUsuario = "img/usuarios/default.png";
if (!empty($usuario["foto"])) {
    $rutaFoto = "img/usuarios/" . $usuario["foto"];
    if (file_exists($rutaFoto)) {
        $fotoUsuario = $rutaFoto;
    }
}

/* =========================
   ULTIMA ACTIVIDAD DEL USUARIO
========================= */
$sqlUltimaActividad = "SELECT
                          au.id_actividad,
                          au.id_baliza,
                          au.id_zona,
                          au.fecha,
                          au.hora,
                          au.situacion,
                          au.tiempo_en_baliza,
                          b.nombre AS nombre_baliza,
                          b.id_dispositivo AS id_dispositivo_baliza,
                          z.nombre AS nombre_zona
                       FROM actividad_usuarios au
                       LEFT JOIN balizas b ON au.id_baliza = b.id_baliza
                       LEFT JOIN zonas z ON au.id_zona = z.id_zona
                       WHERE au.id_usuario = :id_usuario
                       ORDER BY au.id_actividad DESC
                       LIMIT 1";

$stmtUltimaActividad = $conexion->prepare($sqlUltimaActividad);
$stmtUltimaActividad->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
$stmtUltimaActividad->execute();
$ultimaActividad = $stmtUltimaActividad->fetch();

/* =========================
   CONTEO DE VECES POR BALIZA
========================= */
$sqlVecesBaliza = "SELECT
                      b.nombre AS nombre_baliza,
                      COUNT(*) AS total_visitas
                   FROM actividad_usuarios au
                   INNER JOIN balizas b ON au.id_baliza = b.id_baliza
                   WHERE au.id_usuario = :id_usuario
                   GROUP BY au.id_baliza, b.nombre
                   ORDER BY total_visitas DESC, b.nombre ASC";

$stmtVecesBaliza = $conexion->prepare($sqlVecesBaliza);
$stmtVecesBaliza->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
$stmtVecesBaliza->execute();
$vecesPorBaliza = $stmtVecesBaliza->fetchAll();

/* =========================
   TRAYECTOS / RECORRIDO DEL DIA
========================= */
$sqlTrayectosDia = "SELECT
                       au.fecha,
                       au.hora,
                       b.nombre AS nombre_baliza,
                       z.nombre AS nombre_zona,
                       au.situacion,
                       au.tiempo_en_baliza
                    FROM actividad_usuarios au
                    LEFT JOIN balizas b ON au.id_baliza = b.id_baliza
                    LEFT JOIN zonas z ON au.id_zona = z.id_zona
                    WHERE au.id_usuario = :id_usuario
                      AND au.fecha = CURDATE()
                    ORDER BY au.hora DESC, au.id_actividad DESC";

$stmtTrayectosDia = $conexion->prepare($sqlTrayectosDia);
$stmtTrayectosDia->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
$stmtTrayectosDia->execute();
$trayectosDia = $stmtTrayectosDia->fetchAll();

/* =========================
   VALORES RESUMEN
========================= */
$estadoActual = $usuario["estado"] ?? "Inactivo";
$situacionActual = $usuario["situacion"] ?? "Fuera de la escuela";
$balizaActual = $ultimaActividad["nombre_baliza"] ?? "Sin baliza";
$zonaActual = $ultimaActividad["nombre_zona"] ?? "Sin zona";

/* =========================
   MAPA DINAMICO SEGUN BALIZA/ZONA ACTUAL
   SOLO SI EL USUARIO ESTA CONECTADO
========================= */
$mapaZona = null;
$pinBaliza = null;
$mostrarMapa = false;
$usuarioX = null;
$usuarioY = null;

$puedeMostrarMapa = (
    $estadoActual === "Activo" &&
    ($situacionActual === "Navegando" || $situacionActual === "Alerta SOS")
);

if (
    $puedeMostrarMapa &&
    $ultimaActividad &&
    !empty($ultimaActividad["id_baliza"]) &&
    !empty($ultimaActividad["id_zona"])
) {
    $sqlMapa = "SELECT
                   z.id_zona,
                   z.nombre AS nombre_zona,
                   z.imagen_zona,
                   bz.posicion_x,
                   bz.posicion_y,
                   bz.radio_senal,
                   b.nombre AS nombre_baliza
                FROM balizas_zona bz
                INNER JOIN zonas z ON bz.id_zona = z.id_zona
                INNER JOIN balizas b ON bz.id_baliza = b.id_baliza
                WHERE bz.id_zona = :id_zona
                  AND bz.id_baliza = :id_baliza
                  AND bz.activo = 1
                LIMIT 1";

    $stmtMapa = $conexion->prepare($sqlMapa);
    $stmtMapa->bindParam(":id_zona", $ultimaActividad["id_zona"], PDO::PARAM_INT);
    $stmtMapa->bindParam(":id_baliza", $ultimaActividad["id_baliza"], PDO::PARAM_INT);
    $stmtMapa->execute();
    $mapaZona = $stmtMapa->fetch();

    if ($mapaZona && !empty($mapaZona["imagen_zona"])) {
        $rutaMapa = "img/zonas/" . $mapaZona["imagen_zona"];
        if (file_exists($rutaMapa)) {
            $mostrarMapa = true;
            $pinBaliza = $mapaZona;

            $usuarioX = min(97, ((float)$mapaZona["posicion_x"]) + 3);
            $usuarioY = max(3, ((float)$mapaZona["posicion_y"]) - 2);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Ver usuario</title>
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
            grid-template-columns:340px 1fr;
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

        .usuario-box{
            text-align:center;
        }

        .usuario-foto{
            width:200px;
            height:200px;
            margin:0 auto 16px;
            border-radius:24px;
            overflow:hidden;
            border:2px solid rgba(255,255,255,.12);
            background:linear-gradient(135deg, rgba(0,212,255,.16), rgba(15,56,201,.22));
        }

        .usuario-foto img{
            width:100%;
            height:100%;
            object-fit:cover;
            display:block;
        }

        .usuario-box h2{
            font-size:24px;
            margin-bottom:6px;
        }

        .usuario-box p{
            color:var(--texto-sec);
            font-size:14px;
            word-break:break-word;
        }

        .chip{
            display:inline-flex;
            padding:8px 14px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            margin-top:12px;
        }

        .estado-activo{
            background:rgba(23,216,122,.16);
            color:#8affc3;
            border:1px solid rgba(23,216,122,.25);
        }

        .estado-inactivo{
            background:rgba(255,200,87,.14);
            color:#ffd77f;
            border:1px solid rgba(255,200,87,.20);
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
            grid-template-columns:repeat(4, 1fr);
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
            font-size:30px;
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
            min-width:700px;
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

        .mapa-card{
            border-radius:20px;
            border:1px solid var(--borde);
            background:var(--fondo-card-2);
            box-shadow:var(--sombra);
            overflow:hidden;
        }

        .mapa-wrap{
            padding:22px;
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

        .sin-mapa{
            min-height:420px;
            display:flex;
            align-items:center;
            justify-content:center;
            text-align:center;
            color:var(--texto-sec);
            padding:30px;
            font-size:15px;
        }

        .pin-baliza{
            position:absolute;
            transform:translate(-50%, -100%);
            width:22px;
            height:22px;
            border-radius:50%;
            background:#ff4d6d;
            border:3px solid #fff;
            box-shadow:0 0 18px rgba(255,77,109,.45);
        }

        .pin-baliza::after{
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

        .label-baliza{
            position:absolute;
            transform:translate(-50%, -135%);
            background:rgba(7,19,95,.92);
            color:#fff;
            font-size:12px;
            padding:6px 10px;
            border-radius:10px;
            border:1px solid rgba(255,255,255,.12);
            white-space:nowrap;
        }

        .pin-usuario{
            position:absolute;
            transform:translate(-50%, -100%);
            width:26px;
            height:26px;
            border-radius:50%;
            background:#00d4ff;
            border:3px solid #fff;
            box-shadow:0 0 18px rgba(0,212,255,.50);
        }

        .pin-usuario::after{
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

        .label-usuario{
            position:absolute;
            transform:translate(-50%, -145%);
            background:rgba(0,212,255,.18);
            color:#fff;
            font-size:12px;
            padding:6px 10px;
            border-radius:10px;
            border:1px solid rgba(255,255,255,.18);
            white-space:nowrap;
        }

        @media (max-width: 1200px){
            .resumen{
                grid-template-columns:repeat(2, 1fr);
            }
        }

        @media (max-width: 1100px){
            .grid-principal{
                grid-template-columns:1fr;
            }

            .detalle-grid{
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
                <p>Detalle de usuario</p>
            </div>
        </div>

        <nav class="menu">
            <a href="inicio.php">Inicio</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="reportes.php">Reporte</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <div class="acciones">
        <a href="usuarios.php" class="btn">Volver</a>
        <a href="editarusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn btn-principal">Editar usuario</a>
    </div>

    <div class="grid-principal">
        <div class="card usuario-box">
            <div class="usuario-foto">
                <img src="<?php echo htmlspecialchars($fotoUsuario); ?>" alt="Foto usuario">
            </div>

            <h2><?php echo htmlspecialchars($usuario["nombre"]); ?></h2>
            <p><?php echo htmlspecialchars($usuario["id_dispositivo"]); ?></p>

            <?php if ($estadoActual === "Activo"): ?>
                <div class="chip estado-activo"><?php echo htmlspecialchars($estadoActual); ?></div>
            <?php else: ?>
                <div class="chip estado-inactivo"><?php echo htmlspecialchars($estadoActual); ?></div>
            <?php endif; ?>

            <br>

            <?php if ($situacionActual === "Navegando"): ?>
                <div class="chip situacion-nav"><?php echo htmlspecialchars($situacionActual); ?></div>
            <?php elseif ($situacionActual === "Alerta SOS"): ?>
                <div class="chip situacion-sos"><?php echo htmlspecialchars($situacionActual); ?></div>
            <?php else: ?>
                <div class="chip situacion-sin"><?php echo htmlspecialchars($situacionActual); ?></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="detalle-grid">
                <div class="dato">
                    <span>ID</span>
                    <strong><?php echo (int)$usuario["id_usuario"]; ?></strong>
                </div>

                <div class="dato">
                    <span>Nombre</span>
                    <strong><?php echo htmlspecialchars($usuario["nombre"]); ?></strong>
                </div>

                <div class="dato">
                    <span>ID de dispositivo</span>
                    <strong><?php echo htmlspecialchars($usuario["id_dispositivo"]); ?></strong>
                </div>

                <div class="dato">
                    <span>Correo</span>
                    <strong><?php echo !empty($usuario["correo"]) ? htmlspecialchars($usuario["correo"]) : "-"; ?></strong>
                </div>

                <div class="dato">
                    <span>Tipo de usuario</span>
                    <strong><?php echo !empty($usuario["tipo_usuario"]) ? htmlspecialchars($usuario["tipo_usuario"]) : "-"; ?></strong>
                </div>

                <div class="dato">
                    <span>Estado actual</span>
                    <strong><?php echo htmlspecialchars($estadoActual); ?></strong>
                </div>

                <div class="dato">
                    <span>Situación actual</span>
                    <strong><?php echo htmlspecialchars($situacionActual); ?></strong>
                </div>

                <div class="dato">
                    <span>Baliza actual</span>
                    <strong><?php echo htmlspecialchars($balizaActual); ?></strong>
                </div>

                <div class="dato">
                    <span>Zona actual</span>
                    <strong><?php echo htmlspecialchars($zonaActual); ?></strong>
                </div>

                <div class="dato">
                    <span>Último acceso</span>
                    <strong><?php echo !empty($usuario["ultimo_acceso"]) ? htmlspecialchars($usuario["ultimo_acceso"]) : "-"; ?></strong>
                </div>

                <div class="dato">
                    <span>Tiempo en baliza</span>
                    <strong><?php echo (int)$usuario["tiempo_en_baliza"]; ?></strong>
                </div>

                <div class="dato">
                    <span>Repeticiones de mensaje</span>
                    <strong><?php echo (int)$usuario["repeticiones"]; ?></strong>
                </div>

                <div class="dato">
                    <span>Cantidad de SOS</span>
                    <strong><?php echo (int)$usuario["sos"]; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <section class="resumen">
        <div class="card-resumen">
            <h5>Baliza actual</h5>
            <div class="valor" style="font-size:22px;"><?php echo htmlspecialchars($balizaActual); ?></div>
        </div>

        <div class="card-resumen">
            <h5>Zona actual</h5>
            <div class="valor" style="font-size:22px;"><?php echo htmlspecialchars($zonaActual); ?></div>
        </div>

        <div class="card-resumen">
            <h5>Repeticiones</h5>
            <div class="valor"><?php echo (int)$usuario["repeticiones"]; ?></div>
        </div>

        <div class="card-resumen">
            <h5>SOS</h5>
            <div class="valor"><?php echo (int)$usuario["sos"]; ?></div>
        </div>
    </section>

    <section class="tabla-card">
        <div class="tabla-head">
            <h3>Veces que ha estado en cada baliza</h3>
        </div>

        <div class="tabla-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Baliza</th>
                        <th>Total de visitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vecesPorBaliza) > 0): ?>
                        <?php foreach ($vecesPorBaliza as $fila): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($fila["nombre_baliza"]); ?></td>
                                <td><?php echo (int)$fila["total_visitas"]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2">No hay registros de balizas para este usuario.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="tabla-card">
        <div class="tabla-head">
            <h3>Trayectos del día</h3>
        </div>

        <div class="tabla-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Baliza</th>
                        <th>Zona</th>
                        <th>Situación</th>
                        <th>Tiempo en baliza</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($trayectosDia) > 0): ?>
                        <?php foreach ($trayectosDia as $trayecto): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($trayecto["fecha"]); ?></td>
                                <td><?php echo htmlspecialchars($trayecto["hora"]); ?></td>
                                <td><?php echo !empty($trayecto["nombre_baliza"]) ? htmlspecialchars($trayecto["nombre_baliza"]) : "-"; ?></td>
                                <td><?php echo !empty($trayecto["nombre_zona"]) ? htmlspecialchars($trayecto["nombre_zona"]) : "-"; ?></td>
                                <td><?php echo !empty($trayecto["situacion"]) ? htmlspecialchars($trayecto["situacion"]) : "-"; ?></td>
                                <td><?php echo (int)$trayecto["tiempo_en_baliza"]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No hay trayectos registrados hoy.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="mapa-card">
        <div class="tabla-head">
            <h3>Ubicación actual del usuario en zona</h3>
            <span>Mapa dinámico según la baliza donde se encuentra</span>
        </div>

        <div class="mapa-wrap">
            <div class="mapa-box">
                <?php if ($mostrarMapa): ?>
                    <img src="<?php echo htmlspecialchars("img/zonas/" . $mapaZona["imagen_zona"]); ?>" alt="Mapa de zona">

                    <div class="pin-baliza" style="left: <?php echo (float)$pinBaliza["posicion_x"]; ?>%; top: <?php echo (float)$pinBaliza["posicion_y"]; ?>%;"></div>
                    <div class="label-baliza" style="left: <?php echo (float)$pinBaliza["posicion_x"]; ?>%; top: <?php echo (float)$pinBaliza["posicion_y"]; ?>%;">
                        <?php echo htmlspecialchars($pinBaliza["nombre_baliza"]); ?>
                    </div>

                    <div class="pin-usuario" style="left: <?php echo (float)$usuarioX; ?>%; top: <?php echo (float)$usuarioY; ?>%;"></div>
                    <div class="label-usuario" style="left: <?php echo (float)$usuarioX; ?>%; top: <?php echo (float)$usuarioY; ?>%;">
                        <?php echo htmlspecialchars($usuario["nombre"]); ?>
                    </div>
                <?php else: ?>
                    <div class="sin-mapa">
                        <?php if (!$puedeMostrarMapa): ?>
                            El usuario no se encuentra conectado actualmente, por lo que no se muestra ubicación en mapa.
                        <?php else: ?>
                            No se puede mostrar el mapa dinámico del usuario porque no hay una zona con imagen y pin asociado a la baliza actual.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
</body>
</html>