<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

/* =========================
   CONSULTA ZONAS
========================= */
$sql = "SELECT 
            z.id_zona,
            z.nombre,
            z.edificio,
            z.imagen_zona,
            COUNT(bz.id_asignacion) AS total_balizas
        FROM zonas z
        LEFT JOIN balizas_zona bz ON z.id_zona = bz.id_zona AND bz.activo = 1
        GROUP BY z.id_zona, z.nombre, z.edificio, z.imagen_zona
        ORDER BY z.id_zona DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$zonas = $stmt->fetchAll();

$total_zonas = count($zonas);
$total_balizas_zonas = 0;

foreach ($zonas as $zona) {
    $total_balizas_zonas += (int)$zona["total_balizas"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Zonas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root{
            --azul-4:#0aa7ff;--azul-3:#0f38c9;--azul-5:#00d4ff;
            --texto:#fff;--texto-sec:#b9c8ff;--borde:rgba(78,155,255,.30);
            --sombra:0 10px 35px rgba(0,0,0,.30);--fondo-card:rgba(9,22,85,.70);--fondo-card-2:rgba(13,32,120,.75);
            --verde:#17d87a;--amarillo:#ffc857;
        }
        *{margin:0;padding:0;box-sizing:border-box;font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif;}
        body{
            min-height:100vh;color:var(--texto);
            background:
                radial-gradient(circle at top left, rgba(18,66,255,.35), transparent 28%),
                radial-gradient(circle at right center, rgba(0,212,255,.18), transparent 25%),
                linear-gradient(135deg,#060b2f 0%,#07135f 35%,#0834a3 70%,#0598df 100%);
            background-attachment:fixed;
        }
        .contenedor{width:min(1450px,94%);margin:0 auto;padding:22px 0 40px;}
        .topbar{
            display:flex;justify-content:space-between;align-items:center;gap:20px;padding:18px 24px;
            border:1px solid var(--borde);background:rgba(255,255,255,.05);backdrop-filter:blur(12px);
            border-radius:20px;box-shadow:var(--sombra);margin-bottom:24px;
        }
        .marca{display:flex;align-items:center;gap:14px;}
        .logo{
            width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,var(--azul-5),var(--azul-3));
            display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;box-shadow:0 0 18px rgba(0,212,255,.35);
        }
        .titulo h1{font-size:28px;letter-spacing:1px;font-weight:800;}
        .titulo p{color:var(--texto-sec);font-size:13px;margin-top:3px;}
        .menu{display:flex;flex-wrap:wrap;gap:12px;justify-content:flex-end;}
        .menu a{
            text-decoration:none;color:#fff;padding:12px 20px;border-radius:12px;font-size:14px;font-weight:600;
            border:1px solid rgba(255,255,255,.10);background:linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
        }
        .menu a.activo{background:linear-gradient(135deg,var(--azul-4),var(--azul-3));}
        .menu a.salir{background:linear-gradient(135deg, rgba(255,77,109,.25), rgba(255,77,109,.12));border-color:rgba(255,77,109,.30);}
        .resumen{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:26px;}
        .card{
            border-radius:18px;border:1px solid var(--borde);background:var(--fondo-card);
            backdrop-filter:blur(12px);box-shadow:var(--sombra);padding:22px 24px;
        }
        .card h5{font-size:14px;color:var(--texto-sec);margin-bottom:12px;text-transform:uppercase;}
        .card .valor{font-size:36px;font-weight:800;}
        .total .valor{color:var(--azul-5);}
        .sitios .valor{color:var(--verde);}
        .pin-card .valor{color:var(--amarillo);}
        .acciones{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px;}
        .btn{
            display:inline-flex;align-items:center;justify-content:center;text-decoration:none;padding:12px 18px;border-radius:12px;
            border:1px solid rgba(255,255,255,.12);color:#fff;font-weight:600;font-size:14px;background:linear-gradient(135deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
        }
        .btn-principal{background:linear-gradient(135deg,var(--azul-4),var(--azul-3));}
        .bloque-tabla{
            border-radius:20px;border:1px solid var(--borde);background:var(--fondo-card-2);
            box-shadow:var(--sombra);overflow:hidden;
        }
        .bloque-header{
            display:flex;justify-content:space-between;align-items:center;padding:18px 22px;
            border-bottom:1px solid rgba(255,255,255,.08);background:linear-gradient(135deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
        }
        .bloque-header span{font-size:13px;color:var(--texto-sec);}
        .tabla-wrap{width:100%;overflow-x:hidden;}
        table{width:100%;border-collapse:collapse;}
        thead{background:rgba(255,255,255,.06);}
        thead th{text-align:left;padding:16px 18px;font-size:14px;color:#dfe6ff;font-weight:700;}
        tbody td{padding:15px 18px;font-size:14px;color:#fff;border-top:1px solid rgba(255,255,255,.05);}
        tbody tr:hover{background:rgba(255,255,255,.05);}
        .tag{
            display:inline-flex;align-items:center;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:700;
            background:rgba(10,167,255,.16);color:#9ddfff;border:1px solid rgba(10,167,255,.25);
        }
        .acciones-tabla{display:flex;gap:8px;flex-wrap:wrap;}
        .btn-mini{
            width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:10px;
            font-size:14px;text-decoration:none;color:#fff;border:1px solid rgba(255,255,255,.10);background:rgba(255,255,255,.06);
        }
        .pie{text-align:center;color:var(--texto-sec);font-size:13px;padding-top:12px;}
        @media (max-width: 1000px){
            .topbar{flex-direction:column;align-items:flex-start;}
            .resumen{grid-template-columns:1fr;}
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
            <a href="zonas.php" class="activo">Zona</a>
            <a href="reportes.php">Reporte</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <section class="resumen">
        <div class="card total">
            <h5>Total zonas</h5>
            <div class="valor"><?php echo $total_zonas; ?></div>
        </div>
        <div class="card sitios">
            <h5>Edificios / sitios</h5>
            <div class="valor"><?php echo $total_zonas; ?></div>
        </div>
        <div class="card pin-card">
            <h5>Total balizas</h5>
            <div class="valor"><?php echo $total_balizas_zonas; ?></div>
        </div>
    </section>

    <section class="acciones">
        <a href="agregarzona.php" class="btn btn-principal">Agregar zona</a>
    </section>

    <section class="bloque-tabla">
        <div class="bloque-header">
            <h3>Listado de zonas</h3>
            <span>Consulta real del sistema</span>
        </div>

        <div class="tabla-wrap">
            <table>
                <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Edificio</th>
                    <th>Balizas</th>
                    <th>Imagen</th>
                    <th>Opciones</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($zonas) > 0): ?>
                    <?php foreach($zonas as $zona): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($zona["nombre"]); ?></td>
                            <td><?php echo htmlspecialchars($zona["edificio"]); ?></td>
                            <td><span class="tag"><?php echo (int)$zona["total_balizas"]; ?> balizas</span></td>
                            <td><?php echo !empty($zona["imagen_zona"]) ? htmlspecialchars($zona["imagen_zona"]) : "Sin imagen"; ?></td>
                            <td>
                                <div class="acciones-tabla">
                                    <a href="verzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn-mini" title="Ver"><i class="fa-solid fa-eye"></i></a>
                                    <a href="editarzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn-mini" title="Editar"><i class="fa-solid fa-pen"></i></a>
                                    <a href="eliminarzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn-mini" title="Eliminar"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No hay zonas registradas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="pie">NAVICAMPUS | Módulo de zonas</div>
</div>
</body>
</html>