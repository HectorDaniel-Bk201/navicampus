<?php
header('Content-Type: application/json; charset=utf-8');

require_once "conexionBD.php";

$id_dispositivo_usuario = trim($_POST["id_dispositivo_usuario"] ?? "");
$bssid_baliza           = strtoupper(trim($_POST["bssid_baliza"] ?? ""));
$situacion              = trim($_POST["situacion"] ?? "");
$tiempo_en_baliza       = isset($_POST["tiempo_en_baliza"]) && $_POST["tiempo_en_baliza"] !== "" ? (int)$_POST["tiempo_en_baliza"] : 0;
$repeticiones           = isset($_POST["repeticiones"]) && $_POST["repeticiones"] !== "" ? (int)$_POST["repeticiones"] : 0;
$tipo_alarma            = trim($_POST["tipo_alarma"] ?? "");
$descripcion_alarma     = trim($_POST["descripcion_alarma"] ?? "");

if ($id_dispositivo_usuario === "" || $bssid_baliza === "") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Faltan id_dispositivo_usuario o bssid_baliza"
    ]);
    exit();
}

$permitidas = ["Navegando", "Alerta SOS", "Sin conexión", "Fuera de la escuela"];

if ($situacion === "" || !in_array($situacion, $permitidas, true)) {
    echo json_encode([
        "ok" => false,
        "mensaje" => "Situación no válida"
    ]);
    exit();
}

try {
    /* =========================
       BUSCAR USUARIO
    ========================= */
    $sqlUsuario = "SELECT id_usuario, nombre, estado, situacion
                   FROM usuarios
                   WHERE id_dispositivo = :id_dispositivo_usuario
                   LIMIT 1";

    $stmtUsuario = $conexion->prepare($sqlUsuario);
    $stmtUsuario->bindParam(":id_dispositivo_usuario", $id_dispositivo_usuario, PDO::PARAM_STR);
    $stmtUsuario->execute();
    $usuario = $stmtUsuario->fetch();

    if (!$usuario) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Usuario no registrado con ese ID de dispositivo"
        ]);
        exit();
    }

    /* =========================
       BUSCAR BALIZA POR BSSID
    ========================= */
    $sqlBaliza = "SELECT id_baliza, nombre, zona_actual, bssid_wifi
                  FROM balizas
                  WHERE UPPER(bssid_wifi) = :bssid_baliza
                  LIMIT 1";

    $stmtBaliza = $conexion->prepare($sqlBaliza);
    $stmtBaliza->bindParam(":bssid_baliza", $bssid_baliza, PDO::PARAM_STR);
    $stmtBaliza->execute();
    $baliza = $stmtBaliza->fetch();

    if (!$baliza) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Baliza no registrada con ese BSSID"
        ]);
        exit();
    }

    $conexion->beginTransaction();

    $id_usuario = (int)$usuario["id_usuario"];
    $nombre_usuario = $usuario["nombre"];
    $situacion_anterior = $usuario["situacion"];

    $id_baliza = (int)$baliza["id_baliza"];
    $nombre_baliza = $baliza["nombre"];
    $id_zona = $baliza["zona_actual"] !== null ? (int)$baliza["zona_actual"] : null;

    $estado_usuario = "Activo";
    if ($situacion === "Fuera de la escuela") {
        $estado_usuario = "Inactivo";
    }

    /* =========================
       ACTUALIZAR USUARIO
    ========================= */
    $sqlUpdateUsuario = "UPDATE usuarios
                         SET estado = :estado,
                             situacion = :situacion,
                             ultimo_acceso = NOW(),
                             tiempo_en_baliza = :tiempo_en_baliza,
                             repeticiones = repeticiones + :repeticiones
                         WHERE id_usuario = :id_usuario";

    $stmtUpdateUsuario = $conexion->prepare($sqlUpdateUsuario);
    $stmtUpdateUsuario->bindParam(":estado", $estado_usuario, PDO::PARAM_STR);
    $stmtUpdateUsuario->bindParam(":situacion", $situacion, PDO::PARAM_STR);
    $stmtUpdateUsuario->bindParam(":tiempo_en_baliza", $tiempo_en_baliza, PDO::PARAM_INT);
    $stmtUpdateUsuario->bindParam(":repeticiones", $repeticiones, PDO::PARAM_INT);
    $stmtUpdateUsuario->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
    $stmtUpdateUsuario->execute();

    /* =========================
       REGISTRAR ACTIVIDAD
    ========================= */
    $sqlActividad = "INSERT INTO actividad_usuarios
                     (
                        id_usuario,
                        id_baliza,
                        id_zona,
                        fecha,
                        hora,
                        estado_usuario,
                        situacion,
                        tiempo_en_baliza,
                        repeticiones,
                        tipo_alarma,
                        descripcion_alarma
                     )
                     VALUES
                     (
                        :id_usuario,
                        :id_baliza,
                        :id_zona,
                        CURDATE(),
                        CURTIME(),
                        :estado_usuario,
                        :situacion,
                        :tiempo_en_baliza,
                        :repeticiones,
                        :tipo_alarma,
                        :descripcion_alarma
                     )";

    $stmtActividad = $conexion->prepare($sqlActividad);
    $stmtActividad->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
    $stmtActividad->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

    if ($id_zona === null) {
        $stmtActividad->bindValue(":id_zona", null, PDO::PARAM_NULL);
    } else {
        $stmtActividad->bindValue(":id_zona", $id_zona, PDO::PARAM_INT);
    }

    $stmtActividad->bindParam(":estado_usuario", $estado_usuario, PDO::PARAM_STR);
    $stmtActividad->bindParam(":situacion", $situacion, PDO::PARAM_STR);
    $stmtActividad->bindParam(":tiempo_en_baliza", $tiempo_en_baliza, PDO::PARAM_INT);
    $stmtActividad->bindParam(":repeticiones", $repeticiones, PDO::PARAM_INT);

    if ($tipo_alarma === "") {
        $stmtActividad->bindValue(":tipo_alarma", null, PDO::PARAM_NULL);
    } else {
        $stmtActividad->bindParam(":tipo_alarma", $tipo_alarma, PDO::PARAM_STR);
    }

    if ($descripcion_alarma === "") {
        $stmtActividad->bindValue(":descripcion_alarma", null, PDO::PARAM_NULL);
    } else {
        $stmtActividad->bindParam(":descripcion_alarma", $descripcion_alarma, PDO::PARAM_STR);
    }

    $stmtActividad->execute();

    /* =========================
       SOS SOLO SI CAMBIÓ A SOS
    ========================= */
    if ($situacion === "Alerta SOS" && $situacion_anterior !== "Alerta SOS") {
        $sqlSOS = "INSERT INTO alertas_sos
                   (
                        id_usuario,
                        id_baliza,
                        id_zona,
                        fecha_hora_activacion,
                        descripcion,
                        estado
                   )
                   VALUES
                   (
                        :id_usuario,
                        :id_baliza,
                        :id_zona,
                        NOW(),
                        :descripcion,
                        'Activa'
                   )";

        $stmtSOS = $conexion->prepare($sqlSOS);
        $stmtSOS->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        $stmtSOS->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

        if ($id_zona === null) {
            $stmtSOS->bindValue(":id_zona", null, PDO::PARAM_NULL);
        } else {
            $stmtSOS->bindValue(":id_zona", $id_zona, PDO::PARAM_INT);
        }

        $descripcionSOS = "SOS activado por el usuario $nombre_usuario conectado a la baliza $nombre_baliza.";
        $stmtSOS->bindParam(":descripcion", $descripcionSOS, PDO::PARAM_STR);
        $stmtSOS->execute();

        $sqlContadorSOS = "UPDATE usuarios
                           SET sos = sos + 1
                           WHERE id_usuario = :id_usuario";

        $stmtContadorSOS = $conexion->prepare($sqlContadorSOS);
        $stmtContadorSOS->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
        $stmtContadorSOS->execute();
    }

    /* =========================
       EVENTO
    ========================= */
    $sqlEvento = "INSERT INTO eventos
                  (
                    fecha_evento,
                    hora_evento,
                    tipo_evento,
                    descripcion,
                    id_usuario_relacionado,
                    id_baliza_relacionada,
                    id_zona_relacionada,
                    origen,
                    generado_por,
                    fecha_hora_registro
                  )
                  VALUES
                  (
                    CURDATE(),
                    CURTIME(),
                    :tipo_evento,
                    :descripcion,
                    :id_usuario,
                    :id_baliza,
                    :id_zona,
                    'ESP32 móvil',
                    NULL,
                    NOW()
                  )";

    $stmtEvento = $conexion->prepare($sqlEvento);

    $tipo_evento = ($situacion === "Alerta SOS") ? "Alerta SOS" : "Actividad de usuario";
    $descripcionEvento = "El usuario $nombre_usuario reportó situación $situacion desde la baliza $nombre_baliza.";

    $stmtEvento->bindParam(":tipo_evento", $tipo_evento, PDO::PARAM_STR);
    $stmtEvento->bindParam(":descripcion", $descripcionEvento, PDO::PARAM_STR);
    $stmtEvento->bindParam(":id_usuario", $id_usuario, PDO::PARAM_INT);
    $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

    if ($id_zona === null) {
        $stmtEvento->bindValue(":id_zona", null, PDO::PARAM_NULL);
    } else {
        $stmtEvento->bindValue(":id_zona", $id_zona, PDO::PARAM_INT);
    }

    $stmtEvento->execute();

    $conexion->commit();

    echo json_encode([
        "ok" => true,
        "mensaje" => "Heartbeat de usuario recibido correctamente",
        "usuario" => [
            "id_usuario" => $id_usuario,
            "nombre" => $nombre_usuario,
            "id_dispositivo_usuario" => $id_dispositivo_usuario,
            "bssid_baliza" => $bssid_baliza,
            "situacion" => $situacion,
            "baliza" => $nombre_baliza
        ]
    ]);
    exit();

} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    echo json_encode([
        "ok" => false,
        "mensaje" => "Error de base de datos",
        "error" => $e->getMessage()
    ]);
    exit();
}
?>