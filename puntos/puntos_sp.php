<?php
require_once '../conexion.php';

function ejecutar_sp_movimientos($params) {
    global $pdo;
    // Limitar valores INT a su máximo permitido
    if (isset($params['id_movimiento']) && $params['id_movimiento'] !== null && $params['id_movimiento'] > 2147483647) {
        $params['id_movimiento'] = 0;
    }
    if (isset($params['puntos']) && $params['puntos'] !== null && $params['puntos'] > 2147483647) {
        $params['puntos'] = 0;
    }
    if (isset($params['cantidad_disponible']) && $params['cantidad_disponible'] !== null && $params['cantidad_disponible'] > 2147483647) {
        $params['cantidad_disponible'] = 0;
    }

    $sql = "EXEC sp_movimientos 
        @v_bandera = :v_bandera,
        @usuario = :usuario,
        @id_movimiento = :id_movimiento,
        @nombre = :nombre,
        @tipo = :tipo,
        @puntos = :puntos,
        @cantidad_disponible = :cantidad_disponible,
        @habilitado = :habilitado,
        @realizado_por = :realizado_por,
        @fecha_inicio = :fecha_inicio,
        @fecha_fin = :fecha_fin,
        @v_imagen = :v_imagen";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':v_bandera' => $params['v_bandera'] ?? null,
        ':usuario' => $params['usuario'] ?? null,
        ':id_movimiento' => $params['id_movimiento'] ?? null,
        ':nombre' => $params['nombre'] ?? null,
        ':tipo' => $params['tipo'] ?? null,
        ':puntos' => $params['puntos'] ?? null,
        ':cantidad_disponible' => $params['cantidad_disponible'] ?? null,
        ':habilitado' => $params['habilitado'] ?? null,
        ':realizado_por' => $params['realizado_por'] ?? null,
        ':fecha_inicio' => $params['fecha_inicio'] ?? null,
        ':fecha_fin' => $params['fecha_fin'] ?? null,
        ':v_imagen' => $params['v_imagen'] ?? null
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
