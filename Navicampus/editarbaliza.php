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
   ZONAS PARA SELECT
========================= */
$sqlZonas = "SELECT id_zona, nombre
             FROM zonas
             WHERE estado = 'Activa'
             ORDER BY nombre ASC";
$stmtZonas = $conexion->prepare($sqlZonas);
$stmtZonas->execute();
$zonas = $stmtZonas->fetchAll();

/* =========================
   CARGAR BALIZA
========================= */
$sqlBaliza = "SELECT 
                  id_baliza,
                  nombre,
                  id_dispositivo,
                  bssid_wifi,
                  estado,
                  zona_actual,
                  edificio
              FROM balizas
              WHERE id_baliza = :id_baliza
              LIMIT 1";

$stmtBaliza = $conexion->prepare($sqlBaliza);
$stmtBaliza->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
$stmtBaliza->execute();
$baliza = $stmtBaliza->fetch();

if (!$baliza) {
    die("Baliza no encontrada.");
}

/* =========================
   GUARDAR CAMBIOS
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $id_dispositivo = trim($_POST["id_dispositivo"] ?? "");
    $bssid_wifi = strtoupper(trim($_POST["bssid_wifi"] ?? ""));
    $edificio = trim($_POST["edificio"] ?? "");
    $estado = trim($_POST["estado"] ?? "");
    $zona_actual = !empty($_POST["zona_actual"]) ? (int)$_POST["zona_actual"] : null;

    if ($nombre === "" || $id_dispositivo === "" || $bssid_wifi === "" || $edificio === "" || $estado === "") {
        $mensaje = "Todos los campos obligatorios deben completarse.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sqlDuplicado = "SELECT COUNT(*) 
                             FROM balizas
                             WHERE (id_dispositivo = :id_dispositivo OR bssid_wifi = :bssid_wifi)
                               AND id_baliza <> :id_baliza";

            $stmtDuplicado = $conexion->prepare($sqlDuplicado);
            $stmtDuplicado->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
            $stmtDuplicado->bindParam(":bssid_wifi", $bssid_wifi, PDO::PARAM_STR);
            $stmtDuplicado->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
            $stmtDuplicado->execute();

            if ($stmtDuplicado->fetchColumn() > 0) {
                $mensaje = "Ya existe otra baliza con ese ID de dispositivo o con ese BSSID.";
                $tipo_mensaje = "error";
            } else {
                $sqlUpdate = "UPDATE balizas
                              SET nombre = :nombre,
                                  id_dispositivo = :id_dispositivo,
                                  bssid_wifi = :bssid_wifi,
                                  estado = :estado,
                                  zona_actual = :zona_actual,
                                  edificio = :edificio
                              WHERE id_baliza = :id_baliza";

                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $stmtUpdate->bindParam(":nombre", $nombre, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":bssid_wifi", $bssid_wifi, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":estado", $estado, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":edificio", $edificio, PDO::PARAM_STR);
                $stmtUpdate->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

                if ($zona_actual === null) {
                    $stmtUpdate->bindValue(":zona_actual", null, PDO::PARAM_NULL);
                } else {
                    $stmtUpdate->bindValue(":zona_actual", $zona_actual, PDO::PARAM_INT);
                }

                $stmtUpdate->execute();

                $id_admin = $_SESSION["id_administrador"] ?? null;

                $sqlEvento = "INSERT INTO eventos
                              (fecha_evento, hora_evento, tipo_evento, descripcion, id_baliza_relacionada, id_zona_relacionada, origen, generado_por, fecha_hora_registro)
                              VALUES
                              (CURDATE(), CURTIME(), 'Baliza editada', :descripcion, :id_baliza, :id_zona, 'Administrador', :generado_por, NOW())";

                $stmtEvento = $conexion->prepare($sqlEvento);
                $descripcion = "Se actualizaron los datos de la baliza $nombre.";

                $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
                $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

                if ($zona_actual === null) {
                    $stmtEvento->bindValue(":id_zona", null, PDO::PARAM_NULL);
                } else {
                    $stmtEvento->bindValue(":id_zona", $zona_actual, PDO::PARAM_INT);
                }

                $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
                $stmtEvento->execute();

                $mensaje = "Baliza actualizada correctamente.";
                $tipo_mensaje = "success";

                $stmtBaliza->execute();
                $baliza = $stmtBaliza->fetch();
            }
        } catch (PDOException $e) {
            $mensaje = "Error al actualizar la baliza: " . $e->getMessage();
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
    <title>NAVICAMPUS | Editar baliza</title>
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
            --azul-5:#00d4ff;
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

        @media (max-width: 700px){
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
                <p>Módulo de edición de balizas</p>
            </div>

            <nav class="menu">
                <a href="inicio.php">Inicio</a>
                <a href="balizas.php">Balizas</a>
                <a href="verbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>">Ver baliza</a>
                <a href="logout.php" class="salir">Salir</a>
            </nav>
        </div>

        <div class="card">
            <h2>Editar baliza</h2>
            <p>Actualiza los datos reales de la baliza en la base de datos.</p>

            <?php if ($mensaje !== ""): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="grid">
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($baliza["nombre"]); ?>" required>
                    </div>

                    <div class="campo">
                        <label for="id_dispositivo">ID dispositivo</label>
                        <input type="text" id="id_dispositivo" name="id_dispositivo" value="<?php echo htmlspecialchars($baliza["id_dispositivo"]); ?>" required>
                    </div>

                    <div class="campo">
                        <label for="bssid_wifi">BSSID / MAC WiFi</label>
                        <input type="text" id="bssid_wifi" name="bssid_wifi" value="<?php echo htmlspecialchars($baliza["bssid_wifi"]); ?>" required>
                        <div class="nota">Se usa para identificar a la baliza real aunque todas compartan el mismo SSID.</div>
                    </div>

                    <div class="campo">
                        <label for="edificio">Edificio</label>
                        <input type="text" id="edificio" name="edificio" value="<?php echo htmlspecialchars($baliza["edificio"]); ?>" required>
                    </div>

                    <div class="campo">
                        <label for="zona_actual">Zona</label>
                        <select id="zona_actual" name="zona_actual">
                            <option value="">Sin asignar</option>
                            <?php foreach($zonas as $zona): ?>
                                <option value="<?php echo $zona["id_zona"]; ?>" <?php echo ((int)$baliza["zona_actual"] === (int)$zona["id_zona"]) ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($zona["nombre"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado" required>
                            <option value="En línea" <?php echo ($baliza["estado"] === "En línea") ? "selected" : ""; ?>>En línea</option>
                            <option value="Fuera de línea" <?php echo ($baliza["estado"] === "Fuera de línea") ? "selected" : ""; ?>>Fuera de línea</option>
                            <option value="Mantenimiento" <?php echo ($baliza["estado"] === "Mantenimiento") ? "selected" : ""; ?>>Mantenimiento</option>
                        </select>
                    </div>
                </div>

                <div class="acciones">
                    <button type="submit" class="btn btn-principal">Guardar cambios</button>
                    <a href="verbaliza.php?id=<?php echo $baliza["id_baliza"]; ?>" class="btn btn-secundario">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>