<?php
session_start();
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: ../inicio.php');
    exit;
}
require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
verificarPermiso('ConfigPuntos');

$gastos = ejecutar_sp_movimientos(['v_bandera' => 14]);
$ingresos = ejecutar_sp_movimientos(['v_bandera' => 15]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración de Tipos de Movimiento</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">⚙️</span> Configuración de Tipos de Movimiento</h1>
        <h2 style="margin-top:32px;">Premios (Gastos)</h2>
        <table class="pixel-table">
            <thead>
                <tr>
                    <th>Nombre</th><th>Puntos</th><th>Stock</th><th>Habilitado</th><th>Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($gastos as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['puntos']) ?></td>
                    <td><?= htmlspecialchars($row['cantidad_disponible']) ?></td>
                    <td><?= $row['habilitado'] ? 'Sí' : 'No' ?></td>
                    <td>
                        <a class="pixel-select" style="background:#415a77;color:#fff;" href="puntos_config_edit.php?id=<?= urlencode($row['id']) ?>&tipo=gasto">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="puntos_config_edit.php?tipo=gasto" class="pixel-select" style="background:#52f25d;color:#222; margin-bottom:24px;">Agregar nuevo premio</a>
        <h2 style="margin-top:40px;">Ingresos</h2>
        <table class="pixel-table">
            <thead>
                <tr>
                    <th>Nombre</th><th>Puntos</th><th>Habilitado</th><th>Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($ingresos as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['puntos']) ?></td>
                    <td><?= $row['habilitado'] ? 'Sí' : 'No' ?></td>
                    <td>
                        <a class="pixel-select" style="background:#415a77;color:#fff;" href="puntos_config_edit.php?id=<?= urlencode($row['id']) ?>&tipo=ingreso">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="puntos_config_edit.php?tipo=ingreso" class="pixel-select" style="background:#52f25d;color:#222;">Agregar nuevo ingreso</a>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="puntos.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>