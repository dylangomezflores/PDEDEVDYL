<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
verificarPermiso('HistorialPuntos');

$usuario_actual = $_SESSION['usuario_info']['usuario'];
$rol = $_SESSION['usuario_info']['rol'] ?? '0';

// Obtener lista de usuarios
$usuarios = ejecutar_sp_movimientos(['v_bandera' => 1]);

// Determinar usuario a mostrar
$usuario = $_POST['usuario'] ?? $usuario_actual;
$historial = ejecutar_sp_movimientos([
    'v_bandera' => 3,
    'usuario' => $usuario
]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Puntos</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">📜</span> Historial de movimientos</h1>
        <form method="post" class="user-select" style="margin-bottom:18px;">
            <label for="usuario">Ver historial de:</label>
            <select name="usuario" id="usuario" class="pixel-select">
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= htmlspecialchars($u['usuario']) ?>"<?= $usuario == $u['usuario'] ? ' selected' : '' ?>>
                        <?= htmlspecialchars($u['usuario']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Ver</button>
        </form>
        <table class="pixel-table historial-table">
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Tipo</th>
                    <th>Movimiento</th>
                    <th>Puntos</th>
                    <th>Cambio por</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($historial as $row): ?>
                <tr>
                    <td><?php
                        // Mostrar fecha como dd/mm/aa hh:mm
                        $fecha = strtotime($row['fecha']);
                        echo date('d/m/y H:i', $fecha);
                    ?></td>
                    <td><?= htmlspecialchars($row['tipo']) ?></td>
                    <td><?= htmlspecialchars($row['nombre_movimiento']) ?></td>
                    <td>
                        <?php
                        // Si es gasto, anteponer "-"
                        $puntos = (strtolower($row['tipo']) === 'gasto' || strtolower($row['tipo']) === 'egreso') ? '-' : '';
                        $puntos .= htmlspecialchars($row['puntos']);
                        echo $puntos;
                        ?>
                    </td>
                    <td><?= htmlspecialchars($row['realizado_por']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="puntos.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>
