<?php
session_start();
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['nombre'])) {
    header('Location: ../inicio.php');
    exit;
}
require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
verificarPermiso('AdministrarPremios');

$usuario_actual = $_SESSION['usuario_info']['usuario'];
$msg = '';

// Procesar acciones (activar/eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['id_movimiento'])) {
    $accion = $_POST['accion'];
    $id_movimiento = intval($_POST['id_movimiento']);
    $tipo_accion = $accion;
    $res = ejecutar_sp_movimientos([
        'v_bandera' => 17,
        'id_movimiento' => $id_movimiento,
        'tipo' => $tipo_accion
    ]);
    if ($accion === 'activar') {
        $msg = 'Premio activado correctamente.';
    } elseif ($accion === 'confirmar') {
        $msg = 'Premio confirmado correctamente.';
    } else {
        $msg = 'Premio eliminado correctamente.';
    }
}

// Obtener movimientos de premios (gastos)
$movimientos = ejecutar_sp_movimientos(['v_bandera' => 16]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administración de Premios</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:900px;">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">💎</span> Administración de Premios (Movimientos de Gastos)</h1>
        <?php if ($msg): ?><div class="msg" style="color:#f9d857; text-align:center; margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <table class="pixel-table historial-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Premio</th>
                    <th>Puntos</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($movimientos as $mov): ?>
                <tr>
                    <td><?= htmlspecialchars($mov['id']) ?></td>
                    <td><?= htmlspecialchars($mov['usuario']) ?></td>
                    <td><?= htmlspecialchars($mov['nombre_movimiento']) ?></td>
                    <td><?= htmlspecialchars($mov['puntos']) ?></td>
                    <td><?php
                        $fecha = strtotime($mov['fecha']);
                        echo date('d/m/y H:i', $fecha);
                    ?></td>
                    <td>
                        <?php if ($mov['activado'] == 2): ?>
                            <span class="realizado" style="color:#2196F3;">Confirmado</span>
                        <?php elseif ($mov['activado'] == 1): ?>
                            <span class="realizado" style="color:#52f25d;">Realizado</span>
                        <?php else: ?>
                            <span class="pendiente" style="color:#FF9800;">Pendiente</span>
                        <?php endif; ?>
                    </td>
                    <td class="acciones">
                        <?php if ($mov['activado'] == 0): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id_movimiento" value="<?= htmlspecialchars($mov['id']) ?>">
                                <input type="hidden" name="accion" value="activar">
                                <button type="submit" class="pixel-select" style="background:#52f25d;color:#222;">Activar</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id_movimiento" value="<?= htmlspecialchars($mov['id']) ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <button type="submit" class="pixel-select" style="background:#e57373;color:#fff;" onclick="return confirm('¿Seguro que deseas eliminar este movimiento?')">Eliminar</button>
                            </form>
                        <?php elseif ($mov['activado'] == 1): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id_movimiento" value="<?= htmlspecialchars($mov['id']) ?>">
                                <input type="hidden" name="accion" value="confirmar">
                                <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Confirmar</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id_movimiento" value="<?= htmlspecialchars($mov['id']) ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <button type="submit" class="pixel-select" style="background:#e57373;color:#fff;" onclick="return confirm('¿Seguro que deseas eliminar este movimiento?')">Eliminar</button>
                            </form>
                        <?php else: ?>
                            <span style="color:#aaa;">-</span>
                        <?php endif; ?>
                    </td>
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
