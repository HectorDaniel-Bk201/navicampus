<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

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
   CONSULTA DE USUARIOS
========================= */
$sql = "SELECT 
            id_usuario,
            nombre,
            id_dispositivo,
            correo,
            tipo_usuario,
            estado,
            situacion,
            ultimo_acceso
        FROM usuarios
        ORDER BY id_usuario DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$usuarios = $stmt->fetchAll();

/* =========================
   CONTADORES
========================= */
$total_usuarios = count($usuarios);
$usuarios_activos = 0;
$usuarios_inactivos = 0;
$usuarios_sos = 0;

foreach ($usuarios as $usuario) {
    if ($usuario["estado"] === "Activo") {
        $usuarios_activos++;
    } else {
        $usuarios_inactivos++;
    }

    if ($usuario["situacion"] === "Alerta SOS") {
        $usuarios_sos++;
    }
}

/* =========================
   ALERTA SOS RECIENTE (10 SEGUNDOS)
========================= */
$sqlSosReciente = "SELECT 
                       s.id_sos,
                       s.fecha_hora_activacion,
                       s.descripcion,
                       s.estado,
                       u.nombre AS nombre_usuario,
                       b.nombre AS nombre_baliza
                   FROM alertas_sos s
                   INNER JOIN usuarios u ON s.id_usuario = u.id_usuario
                   LEFT JOIN balizas b ON s.id_baliza = b.id_baliza
                   WHERE TIMESTAMPDIFF(SECOND, s.fecha_hora_activacion, NOW()) <= 10
                   ORDER BY s.fecha_hora_activacion DESC
                   LIMIT 1";

$stmtSosReciente = $conexion->prepare($sqlSosReciente);
$stmtSosReciente->execute();
$alertaSosReciente = $stmtSosReciente->fetch();

$mensaje = "";
if (isset($_GET["msg"]) && $_GET["msg"] !== "") {
    $mensaje = trim($_GET["msg"]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="3">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Usuarios</title>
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

        .alerta-sos-global{
            margin-bottom:20px;
            padding:22px 26px;
            border-radius:18px;
            background:linear-gradient(135deg, rgba(255,77,109,.92), rgba(180,0,40,.92));
            border:2px solid rgba(255,255,255,.18);
            box-shadow:0 0 30px rgba(255,77,109,.45);
            animation: parpadeo 1s infinite alternate;
        }

        .alerta-sos-global h2{
            font-size:28px;
            margin-bottom:8px;
            font-weight:800;
        }

        .alerta-sos-global p{
            font-size:15px;
            line-height:1.6;
        }

        @keyframes parpadeo{
            from{ transform:scale(1); box-shadow:0 0 18px rgba(255,77,109,.35); }
            to{ transform:scale(1.01); box-shadow:0 0 35px rgba(255,77,109,.60); }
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
            position:relative;
            overflow:hidden;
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
        .activos .valor{ color:var(--verde); }
        .inactivos .valor{ color:var(--amarillo); }
        .sos-card .valor{ color:var(--rojo); }

        .acciones{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:15px;
            flex-wrap:wrap;
            margin-bottom:20px;
        }

        .acciones-izquierda{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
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
            min-width:1100px;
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

            .alerta-sos-global h2{
                font-size:22px;
            }
        }
    </style>
</head>
<body>
    <div class="contenedor">

        <?php if ($alertaSosReciente): ?>
            <div class="alerta-sos-global">
                <h2>⚠ ALERTA SOS ACTIVA</h2>
                <p><strong>Usuario:</strong> <?php echo htmlspecialchars($alertaSosReciente["nombre_usuario"]); ?></p>
                <p><strong>Baliza:</strong> <?php echo !empty($alertaSosReciente["nombre_baliza"]) ? htmlspecialchars($alertaSosReciente["nombre_baliza"]) : "Sin baliza"; ?></p>
                <p><strong>Descripción:</strong> <?php echo !empty($alertaSosReciente["descripcion"]) ? htmlspecialchars($alertaSosReciente["descripcion"]) : "Sin descripción"; ?></p>
                <p><strong>Hora:</strong> <?php echo htmlspecialchars($alertaSosReciente["fecha_hora_activacion"]); ?></p>
            </div>
        <?php endif; ?>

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
                <a href="usuarios.php" class="activo">Usuarios</a>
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
            <div class="card total">
                <h5>Total usuarios</h5>
                <div class="valor"><?php echo $total_usuarios; ?></div>
                <div class="detalle">Total general de registros de usuarios</div>
            </div>

            <div class="card activos">
                <h5>Usuarios activos</h5>
                <div class="valor"><?php echo $usuarios_activos; ?></div>
                <div class="detalle">Usuarios con reporte reciente</div>
            </div>

            <div class="card inactivos">
                <h5>Usuarios inactivos</h5>
                <div class="valor"><?php echo $usuarios_inactivos; ?></div>
                <div class="detalle">Usuarios sin reporte reciente</div>
            </div>

            <div class="card sos-card">
                <h5>Alertas SOS</h5>
                <div class="valor"><?php echo $usuarios_sos; ?></div>
                <div class="detalle">Usuarios con situación de alerta SOS</div>
            </div>
        </section>

        <section class="acciones">
            <div class="acciones-izquierda">
                <a href="agregarusuario.php" class="btn btn-principal">Agregar usuario</a>
            </div>
        </section>

        <section class="bloque-tabla">
            <div class="bloque-header">
                <h3>Listado de usuarios</h3>
                <span>Actualización automática cada 3 segundos</span>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>ID Dispositivo</th>
                            <th>Correo</th>
                            <th>Tipo de usuario</th>
                            <th>Estado</th>
                            <th>Situación</th>
                            <th>Último acceso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usuarios) > 0): ?>
                            <?php foreach($usuarios as $usuario): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($usuario["nombre"]); ?></td>
                                    <td><?php echo htmlspecialchars($usuario["id_dispositivo"]); ?></td>
                                    <td><?php echo htmlspecialchars($usuario["correo"]); ?></td>
                                    <td><?php echo htmlspecialchars($usuario["tipo_usuario"]); ?></td>
                                    <td>
                                        <?php if($usuario["estado"] === "Activo"): ?>
                                            <span class="tag estado-activo"><?php echo htmlspecialchars($usuario["estado"]); ?></span>
                                        <?php else: ?>
                                            <span class="tag estado-inactivo"><?php echo htmlspecialchars($usuario["estado"]); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($usuario["situacion"] === "Navegando"): ?>
                                            <span class="tag situacion-nav"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php elseif($usuario["situacion"] === "Alerta SOS"): ?>
                                            <span class="tag situacion-sos"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php else: ?>
                                            <span class="tag situacion-sin"><?php echo htmlspecialchars($usuario["situacion"]); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $usuario["ultimo_acceso"] ? htmlspecialchars($usuario["ultimo_acceso"]) : "-"; ?></td>
                                    <td>
                                        <div class="acciones-tabla">
                                            <a href="verusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn-mini" title="Ver">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="editarusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn-mini" title="Editar">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <a href="eliminarusuario.php?id=<?php echo $usuario["id_usuario"]; ?>" class="btn-mini" title="Eliminar">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No hay usuarios registrados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pie">
            NAVICAMPUS | Módulo de usuarios
        </div>
    </div>
</body>
</html>