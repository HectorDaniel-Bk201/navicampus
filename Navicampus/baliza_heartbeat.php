<?php
header('Content-Type: application/json; charset=utf-8');

require_once "conexionBD.php";

$id_dispositivo   = trim($_POST["id_dispositivo"] ?? "");
$nivel_senal      = trim($_POST["nivel_senal"] ?? "");
$ip_baliza        = trim($_POST["ip_baliza"] ?? "");
$version_firmware = trim($_POST["version_firmware"] ?? "");

if ($id_dispositivo === "") {
    echo json_encode([
        "ok" => false,
        "mensaje" => "ID de dispositivo vacío"
    ]);
    exit();
}

try {
    $sqlBaliza = "SELECT id_baliza, nombre, estado, zona_actual
                  FROM balizas
                  WHERE id_dispositivo = :id_dispositivo
                  LIMIT 1";

    $stmtBaliza = $conexion->prepare($sqlBaliza);
    $stmtBaliza->bindParam(":id_dispositivo", $id_dispositivo, PDO::PARAM_STR);
    $stmtBaliza->execute();
    $baliza = $stmtBaliza->fetch();

    if (!$baliza) {
        echo json_encode([
            "ok" => false,
            "mensaje" => "Baliza no registrada en el sistema"
        ]);
        exit();
    }

    $conexion->beginTransaction();

    $estadoAnterior = $baliza["estado"];
    $id_baliza = (int)$baliza["id_baliza"];
    $nombre_baliza = $baliza["nombre"];
    $id_zona = $baliza["zona_actual"] !== null ? (int)$baliza["zona_actual"] : null;

    $sqlUpdate = "UPDATE balizas
                  SET estado = 'En línea',
                      ultima_conexion = NOW(),
                      ip_baliza = :ip_baliza,
                      nivel_senal = :nivel_senal,
                      version_firmware = :version_firmware
                  WHERE id_baliza = :id_baliza";

    $stmtUpdate = $conexion->prepare($sqlUpdate);
    $stmtUpdate->bindParam(":ip_baliza", $ip_baliza, PDO::PARAM_STR);
    $stmtUpdate->bindParam(":nivel_senal", $nivel_senal, PDO::PARAM_STR);
    $stmtUpdate->bindParam(":version_firmware", $version_firmware, PDO::PARAM_STR);
    $stmtUpdate->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);
    $stmtUpdate->execute();

    if ($estadoAnterior === "Fuera de línea" || $estadoAnterior === "Mantenimiento") {
        $sqlEvento = "INSERT INTO eventos
                      (
                        fecha_evento,
                        hora_evento,
                        tipo_evento,
                        descripcion,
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
                        'Conexión restablecida',
                        :descripcion,
                        :id_baliza,
                        :id_zona,
                        'Baliza ESP32',
                        NULL,
                        NOW()
                      )";

        $stmtEvento = $conexion->prepare($sqlEvento);
        $descripcion = "La baliza $nombre_baliza restableció su conexión correctamente.";
        $stmtEvento->bindParam(":descripcion", $descripcion, PDO::PARAM_STR);
        $stmtEvento->bindParam(":id_baliza", $id_baliza, PDO::PARAM_INT);

        if ($id_zona === null) {
            $stmtEvento->bindValue(":id_zona", null, PDO::PARAM_NULL);
        } else {
            $stmtEvento->bindValue(":id_zona", $id_zona, PDO::PARAM_INT);
        }

        $stmtEvento->execute();
    }

    $conexion->commit();

    echo json_encode([
        "ok" => true,
        "mensaje" => "Heartbeat recibido correctamente",
        "baliza" => [
            "id_baliza" => $id_baliza,
            "nombre" => $nombre_baliza,
            "estado_anterior" => $estadoAnterior,
            "estado_actual" => "En línea"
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