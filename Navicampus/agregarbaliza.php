<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$mensaje = "";
$tipo_mensaje = "";

/* =========================
   ZONAS PARA SELECT
========================= */
$sqlZonas = "SELECT id_zona, nombre 
             FROM zonas 
             WHERE estado = 'Activa' 
             ORDER BY nombre ASC";

$stmtZonas = $conexion->prepare($sqlZonas);
$stmtZonas->execute();
$zonas = $stmtZonas->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $id_dispositivo = trim($_POST["id_dispositivo"] ?? "");
    $bssid_wifi = strtoupper(trim($_POST["bssid_wifi"] ?? ""));
    $edificio = trim($_POST["edificio"] ?? "");
    $zona_actual = !empty($_POST["zona_actual"]) ? (int)$_POST["zona_actual"] : null;

    if ($nombre === "" || $id_dispositivo === "" || $bssid_wifi === "" || $edificio === "") {
        $mensaje = "Completa los campos obligatorios.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sqlVerificar = "SELECT COUNT(*) 
                             FROM balizas 
                             WHERE id_dispositivo = :id_dispositivo
                                OR bssid_wifi = :bssid_wifi";

            $stmtVerificar = $conexion->prepare($sqlVerificar);
            $stmtVerificar->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
            $stmtVerificar->bindParam(":bssid_wifi", $bssid_wifi, PDO::PARAM_STR);
            $stmtVerificar->execute();

            if ($stmtVerificar->fetchColumn() > 0) {
                $mensaje = "Ya existe una baliza con ese ID de dispositivo o con ese BSSID.";
                $tipo_mensaje = "error";
            } else {
                $sqlInsert = "INSERT INTO balizas
                              (nombre, id_dispositivo, bssid_wifi, estado, zona_actual, edificio, ultima_conexion, fecha_registro)
                              VALUES
                              (:nombre, :id_dispositivo, :bssid_wifi, 'Fuera de línea', :zona_actual, :edificio, NULL, NOW())";

                $stmtInsert = $conexion->prepare($sqlInsert);
                $stmtInsert->bindParam(":nombre", $nombre, PDO::PARAM_STR);
                $stmtInsert->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
                $stmtInsert->bindParam(":bssid_wifi", $bssid_wifi, PDO::PARAM_STR);

                if ($zona_actual === null) {
                    $stmtInsert->bindValue(":zona_actual", null, PDO::PARAM_NULL);
                } else {
                    $stmtInsert->bindValue(":zona_actual", $zona_actual, PDO::PARAM_INT);
                }

                $stmtInsert->bindParam(":edificio", $edificio, PDO::PARAM_STR);
                $stmtInsert->execute();

                $id_baliza = $conexion->lastInsertId();
                $id_admin = $_SESSION["id_administrador"] ?? null;

                $sqlEvento = "INSERT INTO eventos
                              (fecha_evento, hora_evento, tipo_evento, descripcion, id_baliza_relacionada, id_zona_relacionada, origen, generado_por, fecha_hora_registro)
                              VALUES
                              (CURDATE(), CURTIME(), 'Baliza agregada', :descripcion, :id_baliza, :id_zona, 'Administrador', :generado_por, NOW())";

                $stmtEvento = $conexion->prepare($sqlEvento);
                $descripcion = "Se registró la baliza $nombre con ID $id_dispositivo y BSSID $bssid_wifi.";

                $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
                $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

                if ($zona_actual === null) {
                    $stmtEvento->bindValue(":id_zona", null, PDO::PARAM_NULL);
                } else {
                    $stmtEvento->bindValue(":id_zona", $zona_actual, PDO::PARAM_INT);
                }

                $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
                $stmtEvento->execute();

                $mensaje = "Baliza agregada correctamente.";
                $tipo_mensaje = "success";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al guardar la baliza: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Agregar baliza</title>
    <style>
        :root{
            --azul-4:#0aa7ff;
            --azul-3:#0f38c9;
            --texto:#ffffff;
            --texto-sec:#b9c8ff;
            --borde:rgba(78, 155, 255, 0.30);
            --sombra:0 10px 35px rgba(0,0,0,.30);
            --verde:#17d87a;
            --rojo:#ff4d6d;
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
            width:min(950px,92%);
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
            padding:30px;
            box-shadow:var(--sombra);
        }

        .card h2{
            margin-bottom:8px;
            font-size:28px;
        }

        .card p{
            color:var(--texto-sec);
            margin-bottom:24px;
        }

        .mensaje{
            margin-bottom:18px;
            padding:14px 16px;
            border-radius:12px;
            font-size:14px;
        }

        .mensaje.success{
            background:rgba(23,216,122,.14);
            color:#b7ffd8;
            border:1px solid rgba(23,216,122,.25);
        }

        .mensaje.error{
            background:rgba(255,77,109,.14);
            color:#ffb2bf;
            border:1px solid rgba(255,77,109,.25);
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:18px;
        }

        .campo{
            display:flex;
            flex-direction:column;
            gap:8px;
            margin-bottom:18px;
        }

        .campo label{
            font-size:13px;
            color:var(--texto-sec);
        }

        .campo input,
        .campo select{
            width:100%;
            padding:13px 14px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,.12);
            outline:none;
            background:rgba(255,255,255,.07);
            color:#fff;
            font-size:14px;
        }

        .campo-completo{
            grid-column:1 / -1;
        }

        .acciones{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            margin-top:10px;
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

        .btn-principal{
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

        .btn-secundario{
            background:rgba(255,255,255,.08);
            border:1px solid rgba(255,255,255,.12);
        }

        .nota{
            margin-top:6px;
            font-size:12px;
            color:var(--texto-sec);
            line-height:1.5;
        }

        @media (max-width:700px){
            .grid{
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
            <p>Módulo de alta de balizas</p>
        </div>

        <nav class="menu">
            <a href="inicio.php">Inicio</a>
            <a href="balizas.php">Balizas</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <div class="card">
        <h2>Agregar baliza</h2>
        <p>Registro real de balizas en la base de datos del sistema.</p>

        <?php if ($mensaje !== ""): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="grid">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" placeholder="BLZ-Cancha-01" required>
                </div>

                <div class="campo">
                    <label for="id_dispositivo">ID dispositivo</label>
                    <input type="text" id="id_dispositivo" name="id_dispositivo" placeholder="BAL-001" required>
                </div>

                <div class="campo">
                    <label for="bssid_wifi">BSSID / MAC WiFi</label>
                    <input type="text" id="bssid_wifi" name="bssid_wifi" placeholder="AA:BB:CC:11:22:33" required>
                    <div class="nota">
                        Este valor identificará a la baliza real aunque todas usen el mismo SSID.
                    </div>
                </div>

                <div class="campo">
                    <label for="edificio">Edificio</label>
                    <input type="text" id="edificio" name="edificio" placeholder="Área Deportiva" required>
                </div>

                <div class="campo campo-completo">
                    <label for="zona_actual">Zona</label>
                    <select id="zona_actual" name="zona_actual">
                        <option value="">Sin asignar</option>
                        <?php foreach($zonas as $zona): ?>
                            <option value="<?php echo $zona["id_zona"]; ?>">
                                <?php echo htmlspecialchars($zona["nombre"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="acciones">
                <button type="submit" class="btn btn-principal">Guardar baliza</button>
                <a href="balizas.php" class="btn btn-secundario">Volver</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>