<?php
session_start();
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['nombre'])) {
    header('Location: ../inicio.php');
    exit;
}


require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
verificarPermiso('AdministrarPuntos');

$usuario_actual = $_SESSION['usuario_info']['usuario'];
$msg = '';

// Obtener lista de usuarios y sus saldos
$usuarios = ejecutar_sp_movimientos(['v_bandera' => 1]);
$user_saldos = [];
foreach ($usuarios as $u) {
    $user_saldos[$u['usuario']] = $u['saldo'] ?? 0;
}

// Selección de tipo (ingreso/gasto)
$tipo = $_POST['tipo'] ?? '';
$tipos_movimiento = [];
if ($tipo === 'ingreso') {
    $tipos_movimiento = ejecutar_sp_movimientos(['v_bandera' => 5]);
} elseif ($tipo === 'gasto') {
    $tipos_movimiento = ejecutar_sp_movimientos(['v_bandera' => 4]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario_aplicar'], $_POST['tipo'], $_POST['id_movimiento'], $_POST['puntos'])) {
    $usuario_aplicar = $_POST['usuario_aplicar'];
    $tipo_mov = $_POST['tipo'];
    $id_movimiento = intval($_POST['id_movimiento']);
    $puntos = intval($_POST['puntos']);
    $res = ejecutar_sp_movimientos([
        'v_bandera' => 8,
        'usuario' => $usuario_aplicar,
        'tipo' => $tipo_mov,
        'id_movimiento' => $id_movimiento,
        'puntos' => $puntos,
        'realizado_por' => $usuario_actual
    ]);
    $msg = 'Movimiento registrado correctamente.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administración de Puntos</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
    <script>
    function submitTipo() {
        document.getElementById('tipoForm').submit();
    }
    function actualizarPuntos() {
        var select = document.getElementById('id_movimiento');
        var puntos = select.options[select.selectedIndex]?.getAttribute('data-puntos') || '';
        document.getElementById('puntos').value = puntos;
    }
    </script>
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:600px;">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🛠️</span> Administración de Puntos</h1>
        <?php if ($msg): ?><div class="msg" style="color:#f9d857; text-align:center; margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <form id="tipoForm" method="post" action="" style="margin-bottom:24px;">
            <label for="tipo" style="font-weight:600;">Tipo de movimiento</label>
            <select name="tipo" id="tipo" class="pixel-select" onchange="submitTipo()" required>
                <option value="">Selecciona...</option>
                <option value="ingreso"<?= $tipo === 'ingreso' ? ' selected' : '' ?>>Ingreso</option>
                <option value="gasto"<?= $tipo === 'gasto' ? ' selected' : '' ?>>Gasto</option>
            </select>
        </form>
        <?php if ($tipo && count($tipos_movimiento) > 0): ?>
        <form method="post" action="" style="display:flex; flex-direction:column; gap:18px;">
            <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
            <label for="usuario_aplicar" style="font-weight:600;">Usuario a aplicar</label>
            <select name="usuario_aplicar" id="usuario_aplicar" class="pixel-select" required>
                <option value="">Selecciona usuario...</option>
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= htmlspecialchars($u['usuario']) ?>">
                        <?= htmlspecialchars($u['usuario']) ?> (<?= htmlspecialchars($u['saldo'] ?? 0) ?> puntos)
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="id_movimiento" style="font-weight:600;">Tipo de <?= $tipo ?></label>
            <select name="id_movimiento" id="id_movimiento" class="pixel-select" onchange="actualizarPuntos()" required>
                <option value="">Selecciona...</option>
                <?php foreach ($tipos_movimiento as $mov): ?>
                    <option value="<?= htmlspecialchars($mov['id']) ?>" data-puntos="<?= htmlspecialchars($mov['puntos']) ?>">
                        <?= htmlspecialchars($mov['nombre']) ?> (<?= htmlspecialchars($mov['puntos']) ?> puntos)
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="puntos" style="font-weight:600;">Puntos a aplicar</label>
            <input type="number" name="puntos" id="puntos" min="1" required class="pixel-select">
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Registrar movimiento</button>
        </form>
        <script>if(document.getElementById('id_movimiento')){actualizarPuntos();}</script>
        <?php endif; ?>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="puntos.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>

<script>
document.getElementById("puntos").addEventListener("input", function () {
    this.value = this.value.replace(/[^0-9]/g, ""); // elimina todo lo que no sea número
});
</script>
