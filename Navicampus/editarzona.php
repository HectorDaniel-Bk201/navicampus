<?php
require_once "verificar_sesion.php";
require_once "conexionBD.php";

$id_zona = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id_zona <= 0) {
    die("ID de zona no válido.");
}

$mensaje = "";
$tipo_mensaje = "";

/* =========================
   CARGAR ZONA
========================= */
$sqlZona = "SELECT 
                id_zona,
                nombre,
                edificio,
                imagen_zona,
                descripcion,
                estado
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
   BALIZAS DISPONIBLES
========================= */
$sqlBalizas = "SELECT 
                   id_baliza,
                   nombre,
                   id_dispositivo
               FROM balizas
               ORDER BY nombre ASC";

$stmtBalizas = $conexion->prepare($sqlBalizas);
$stmtBalizas->execute();
$balizas = $stmtBalizas->fetchAll();

/* =========================
   PINS ACTUALES DE LA ZONA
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
   GUARDAR DATOS DE LA ZONA
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "guardar_zona") {
    $nombre = trim($_POST["nombre"] ?? "");
    $edificio = trim($_POST["edificio"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $estado = trim($_POST["estado"] ?? "");

    if ($nombre === "" || $edificio === "" || $estado === "") {
        $mensaje = "Completa los campos obligatorios de la zona.";
        $tipo_mensaje = "error";
    } else {
        try {
            $nombreImagen = $zona["imagen_zona"];

            if (isset($_FILES["imagen_zona"]) && $_FILES["imagen_zona"]["error"] === 0) {
                $carpetaDestino = "img/zonas/";

                if (!is_dir($carpetaDestino)) {
                    mkdir($carpetaDestino, 0777, true);
                }

                $extension = strtolower(pathinfo($_FILES["imagen_zona"]["name"], PATHINFO_EXTENSION));
                $extPermitidas = ["jpg", "jpeg", "png", "webp"];

                if (!in_array($extension, $extPermitidas)) {
                    throw new Exception("Formato de imagen no permitido. Usa jpg, jpeg, png o webp.");
                }

                $nombreImagenNueva = "zona_" . $id_zona . "_" . time() . "_" . rand(1000, 9999) . "." . $extension;
                $rutaDestino = $carpetaDestino . $nombreImagenNueva;

                if (!move_uploaded_file($_FILES["imagen_zona"]["tmp_name"], $rutaDestino)) {
                    throw new Exception("No se pudo subir la nueva imagen.");
                }

                if (!empty($zona["imagen_zona"])) {
                    $rutaAnterior = $carpetaDestino . $zona["imagen_zona"];
                    if (file_exists($rutaAnterior)) {
                        @unlink($rutaAnterior);
                    }
                }

                $nombreImagen = $nombreImagenNueva;
            }

            $sqlUpdate = "UPDATE zonas
                          SET nombre = :nombre,
                              edificio = :edificio,
                              imagen_zona = :imagen_zona,
                              descripcion = :descripcion,
                              estado = :estado
                          WHERE id_zona = :id_zona";

            $stmtUpdate = $conexion->prepare($sqlUpdate);
            $stmtUpdate->bindParam(":nombre", $nombre, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":edificio", $edificio, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":imagen_zona", $nombreImagen, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":estado", $estado, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtUpdate->execute();

            $id_admin = $_SESSION["id_administrador"] ?? null;

            $sqlEvento = "INSERT INTO eventos
                          (fecha_evento, hora_evento, tipo_evento, descripcion, id_zona_relacionada, origen, generado_por, fecha_hora_registro)
                          VALUES
                          (CURDATE(), CURTIME(), 'Zona editada', :descripcion, :id_zona, 'Administrador', :generado_por, NOW())";

            $stmtEvento = $conexion->prepare($sqlEvento);
            $descripcionEvento = "Se actualizaron los datos de la zona $nombre.";
            $stmtEvento->bindParam(":descripcion", $descripcionEvento, PDO::PARAM_STR);
            $stmtEvento->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
            $stmtEvento->execute();

            $mensaje = "Zona actualizada correctamente.";
            $tipo_mensaje = "success";

            $stmtZona->execute();
            $zona = $stmtZona->fetch();
        } catch (Exception $e) {
            $mensaje = "Error al actualizar la zona: " . $e->getMessage();
            $tipo_mensaje = "error";
        } catch (PDOException $e) {
            $mensaje = "Error de base de datos: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

/* =========================
   GUARDAR / MOVER PIN
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "guardar_pin") {
    $id_baliza = (int)($_POST["id_baliza"] ?? 0);
    $posicion_x = (float)($_POST["posicion_x"] ?? 0);
    $posicion_y = (float)($_POST["posicion_y"] ?? 0);

    if ($id_baliza <= 0 || $posicion_x <= 0 || $posicion_y <= 0) {
        $mensaje = "Selecciona una baliza y una posición válida en la imagen.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sqlExistePin = "SELECT id_asignacion
                             FROM balizas_zona
                             WHERE id_zona = :id_zona
                               AND id_baliza = :id_baliza
                             LIMIT 1";

            $stmtExistePin = $conexion->prepare($sqlExistePin);
            $stmtExistePin->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtExistePin->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
            $stmtExistePin->execute();
            $pinExistente = $stmtExistePin->fetch();

            if ($pinExistente) {
                $sqlUpdatePin = "UPDATE balizas_zona
                                 SET posicion_x = :posicion_x,
                                     posicion_y = :posicion_y,
                                     radio_senal = 15,
                                     intensidad_referencia = -60,
                                     activo = 1
                                 WHERE id_asignacion = :id_asignacion";

                $stmtUpdatePin = $conexion->prepare($sqlUpdatePin);
                $stmtUpdatePin->bindParam(":posicion_x", $posicion_x);
                $stmtUpdatePin->bindParam(":posicion_y", $posicion_y);
                $stmtUpdatePin->bindParam(":id_asignacion", $pinExistente["id_asignacion"], PDO::PARAM_INT);
                $stmtUpdatePin->execute();
            } else {
                $sqlInsertPin = "INSERT INTO balizas_zona
                                 (id_baliza, id_zona, posicion_x, posicion_y, radio_senal, intensidad_referencia, activo)
                                 VALUES
                                 (:id_baliza, :id_zona, :posicion_x, :posicion_y, 15, -60, 1)";

                $stmtInsertPin = $conexion->prepare($sqlInsertPin);
                $stmtInsertPin->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
                $stmtInsertPin->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
                $stmtInsertPin->bindParam(":posicion_x", $posicion_x);
                $stmtInsertPin->bindParam(":posicion_y", $posicion_y);
                $stmtInsertPin->execute();
            }

            $sqlUpdateBalizaZona = "UPDATE balizas
                                    SET zona_actual = :id_zona
                                    WHERE id_baliza = :id_baliza";
            $stmtUpdateBalizaZona = $conexion->prepare($sqlUpdateBalizaZona);
            $stmtUpdateBalizaZona->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtUpdateBalizaZona->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
            $stmtUpdateBalizaZona->execute();

            $id_admin = $_SESSION["id_administrador"] ?? null;

            $sqlNombreBaliza = "SELECT nombre FROM balizas WHERE id_baliza = :id_baliza LIMIT 1";
            $stmtNombreBaliza = $conexion->prepare($sqlNombreBaliza);
            $stmtNombreBaliza->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
            $stmtNombreBaliza->execute();
            $nombreBaliza = $stmtNombreBaliza->fetchColumn();

            $sqlEvento = "INSERT INTO eventos
                          (fecha_evento, hora_evento, tipo_evento, descripcion, id_baliza_relacionada, id_zona_relacionada, origen, generado_por, fecha_hora_registro)
                          VALUES
                          (CURDATE(), CURTIME(), 'Baliza asignada a zona', :descripcion, :id_baliza, :id_zona, 'Administrador', :generado_por, NOW())";

            $stmtEvento = $conexion->prepare($sqlEvento);
            $descripcionEvento = "La baliza $nombreBaliza fue ubicada/actualizada dentro de la zona " . $zona["nombre"] . ".";
            $stmtEvento->bindParam(":descripcion", $descripcionEvento, PDO::PARAM_STR);
            $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
            $stmtEvento->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtEvento->bindParam(":generado_por", $id_admin, PDO::PARAM_INT);
            $stmtEvento->execute();

            $mensaje = "Pin de baliza guardado correctamente.";
            $tipo_mensaje = "success";
        } catch (PDOException $e) {
            $mensaje = "Error al guardar el pin: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }

    $stmtPins->execute();
    $pins = $stmtPins->fetchAll();
}

/* =========================
   ELIMINAR PIN
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar_pin") {
    $id_asignacion = (int)($_POST["id_asignacion"] ?? 0);

    if ($id_asignacion > 0) {
        try {
            $sqlDesactivar = "UPDATE balizas_zona
                              SET activo = 0
                              WHERE id_asignacion = :id_asignacion
                                AND id_zona = :id_zona";

            $stmtDesactivar = $conexion->prepare($sqlDesactivar);
            $stmtDesactivar->bindParam(":id_asignacion", $id_asignacion, PDO::PARAM_INT);
            $stmtDesactivar->bindParam(":id_zona", $id_zona, PDO::PARAM_INT);
            $stmtDesactivar->execute();

            $mensaje = "Pin eliminado correctamente.";
            $tipo_mensaje = "success";
        } catch (PDOException $e) {
            $mensaje = "Error al eliminar el pin: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }

    $stmtPins->execute();
    $pins = $stmtPins->fetchAll();
}

$imagenZona = !empty($zona["imagen_zona"]) ? "img/zonas/" . $zona["imagen_zona"] : "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Editar zona</title>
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
            width:min(1400px, 94%);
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

        .grid-principal{
            display:grid;
            grid-template-columns: 420px 1fr;
            gap:24px;
            margin-bottom:24px;
        }

        .card{
            border:1px solid var(--borde);
            background:rgba(9, 22, 85, 0.78);
            backdrop-filter:blur(12px);
            border-radius:22px;
            padding:28px;
            box-shadow:var(--sombra);
        }

        .card h2{
            margin-bottom:8px;
            font-size:26px;
        }

        .card p{
            color:var(--texto-sec);
            margin-bottom:24px;
        }

        .grid{
            display:grid;
            grid-template-columns:1fr;
            gap:18px;
        }

        .campo{
            display:flex;
            flex-direction:column;
            gap:8px;
        }

        .campo label{
            font-size:13px;
            color:var(--texto-sec);
        }

        .campo input,
        .campo textarea,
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

        .campo textarea{
            min-height:110px;
            resize:vertical;
        }

        .acciones{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            margin-top:18px;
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

        .btn-danger{
            background:linear-gradient(135deg, rgba(255,77,109,.85), rgba(255,77,109,.65));
        }

        .mapa-box{
            position:relative;
            width:100%;
            min-height:520px;
            border-radius:18px;
            overflow:hidden;
            border:1px solid rgba(255,255,255,.10);
            background:rgba(255,255,255,.04);
            cursor:crosshair;
        }

        .mapa-box img{
            width:100%;
            display:block;
        }

        .sin-imagen{
            min-height:520px;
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

        .pin-preview{
            background:#00d4ff;
            box-shadow:0 0 18px rgba(0,212,255,.55);
        }

        .panel-pin{
            margin-top:18px;
            padding:18px;
            border-radius:16px;
            background:rgba(255,255,255,.05);
            border:1px solid rgba(255,255,255,.08);
        }

        .panel-pin h3{
            margin-bottom:12px;
            font-size:18px;
        }

        .nota{
            margin-top:6px;
            font-size:12px;
            color:var(--texto-sec);
            line-height:1.5;
        }

        .tabla-wrap{
            width:100%;
            overflow-x:auto;
            margin-top:18px;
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
            padding:12px 14px;
            font-size:13px;
            color:#dfe6ff;
            font-weight:700;
        }

        tbody td{
            padding:12px 14px;
            font-size:13px;
            color:#ffffff;
            border-top:1px solid rgba(255,255,255,.05);
        }

        @media (max-width: 1100px){
            .grid-principal{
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
        <div class="titulo">
            <h1>NAVICAMPUS</h1>
            <p>Módulo de edición de zonas</p>
        </div>

        <nav class="menu">
            <a href="inicio.php">Inicio</a>
            <a href="zonas.php">Zonas</a>
            <a href="verzona.php?id=<?php echo $zona["id_zona"]; ?>">Ver zona</a>
            <a href="logout.php" class="salir">Salir</a>
        </nav>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <div class="grid-principal">
        <div class="card">
            <h2>Editar zona</h2>
            <p>Actualiza los datos de la zona y cambia su imagen si es necesario.</p>

            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="guardar_zona">

                <div class="grid">
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($zona["nombre"]); ?>" required>
                    </div>

                    <div class="campo">
                        <label for="edificio">Edificio</label>
                        <input type="text" id="edificio" name="edificio" value="<?php echo htmlspecialchars($zona["edificio"]); ?>" required>
                    </div>

                    <div class="campo">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado" required>
                            <option value="Activa" <?php echo ($zona["estado"] === "Activa") ? "selected" : ""; ?>>Activa</option>
                            <option value="Inactiva" <?php echo ($zona["estado"] === "Inactiva") ? "selected" : ""; ?>>Inactiva</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="imagen_zona">Cambiar imagen</label>
                        <input type="file" id="imagen_zona" name="imagen_zona" accept="image/*">
                    </div>

                    <div class="campo">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion"><?php echo htmlspecialchars($zona["descripcion"]); ?></textarea>
                    </div>
                </div>

                <div class="acciones">
                    <button type="submit" class="btn btn-principal">Guardar zona</button>
                    <a href="verzona.php?id=<?php echo $zona["id_zona"]; ?>" class="btn btn-secundario">Cancelar</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Ubicación de balizas</h2>
            <p>Selecciona una baliza y haz clic sobre la imagen para colocar o mover su pin.</p>

            <div id="mapaBox" class="mapa-box">
                <?php if ($imagenZona !== ""): ?>
                    <img id="imagenMapa" src="<?php echo htmlspecialchars($imagenZona); ?>" alt="Imagen zona">
                    <?php foreach ($pins as $pin): ?>
                        <div class="pin" style="left: <?php echo (float)$pin["posicion_x"]; ?>%; top: <?php echo (float)$pin["posicion_y"]; ?>%;"></div>
                        <div class="pin-label" style="left: <?php echo (float)$pin["posicion_x"]; ?>%; top: <?php echo (float)$pin["posicion_y"]; ?>%;">
                            <?php echo htmlspecialchars($pin["nombre_baliza"]); ?>
                        </div>
                    <?php endforeach; ?>
                    <div id="previewPin" class="pin pin-preview" style="display:none;"></div>
                <?php else: ?>
                    <div class="sin-imagen">
                        Debes cargar una imagen de la zona para ubicar balizas con pines.
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel-pin">
                <h3>Agregar / mover pin</h3>

                <form method="POST" action="">
                    <input type="hidden" name="accion" value="guardar_pin">
                    <input type="hidden" name="posicion_x" id="posicion_x">
                    <input type="hidden" name="posicion_y" id="posicion_y">

                    <div class="campo">
                        <label for="id_baliza">Baliza</label>
                        <select id="id_baliza" name="id_baliza" required>
                            <option value="">Selecciona una baliza</option>
                            <?php foreach ($balizas as $balizaItem): ?>
                                <option value="<?php echo $balizaItem["id_baliza"]; ?>">
                                    <?php echo htmlspecialchars($balizaItem["nombre"] . " (" . $balizaItem["id_dispositivo"] . ")"); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label>Posición seleccionada</label>
                        <input type="text" id="textoPosicion" value="Sin seleccionar" readonly>
                        <div class="nota">Haz clic sobre la imagen para tomar la posición del pin.</div>
                    </div>

                    <div class="acciones">
                        <button type="submit" class="btn btn-principal">Guardar pin</button>
                    </div>
                </form>
            </div>

            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Baliza</th>
                            <th>X</th>
                            <th>Y</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pins) > 0): ?>
                            <?php foreach ($pins as $pin): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($pin["nombre_baliza"]); ?></td>
                                    <td><?php echo (float)$pin["posicion_x"]; ?>%</td>
                                    <td><?php echo (float)$pin["posicion_y"]; ?>%</td>
                                    <td>
                                        <form method="POST" action="" onsubmit="return confirm('¿Eliminar este pin de la zona?');">
                                            <input type="hidden" name="accion" value="eliminar_pin">
                                            <input type="hidden" name="id_asignacion" value="<?php echo $pin["id_asignacion"]; ?>">
                                            <button type="submit" class="btn btn-danger">Eliminar pin</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No hay pines registrados en esta zona.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const mapaBox = document.getElementById('mapaBox');
const previewPin = document.getElementById('previewPin');
const inputX = document.getElementById('posicion_x');
const inputY = document.getElementById('posicion_y');
const textoPosicion = document.getElementById('textoPosicion');

if (mapaBox && previewPin) {
    mapaBox.addEventListener('click', function(e) {
        const rect = mapaBox.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;

        const xFinal = Math.max(0, Math.min(100, x)).toFixed(2);
        const yFinal = Math.max(0, Math.min(100, y)).toFixed(2);

        inputX.value = xFinal;
        inputY.value = yFinal;
        textoPosicion.value = `X: ${xFinal}% | Y: ${yFinal}%`;

        previewPin.style.display = 'block';
        previewPin.style.left = xFinal + '%';
        previewPin.style.top = yFinal + '%';
    });
}
</script>
</body>
</html>