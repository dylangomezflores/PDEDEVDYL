<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
verificarPermiso('VerPuntos');


$usuario = $_SESSION['usuario_info']['usuario'];
$rol = $_SESSION['usuario_info']['rol'] ?? "0";

// Saldo actual
$saldo = ejecutar_sp_movimientos([
    'v_bandera' => 2,
    'usuario' => $usuario
]);
$saldo_actual = $saldo[0]['saldo'] ?? 0;

// Top N (por default 3, pero puede ser 3, 10, 20, 30, 50, 100)
$cant = isset($_GET['cant']) ? intval($_GET['cant']) : 3;
if (!in_array($cant, [3, 10, 20, 30, 50, 100])) {
    $cant = 3;
}
$top = ejecutar_sp_movimientos(['v_bandera' => 11, 'cantidad_disponible' => $cant]);

$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Puntos - Pizarrón de Emociones</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>

    <div class="container">
        <h1><span class="icon emoji-3d" style="font-size:3rem;">🏆</span> Panel de puntos <span class="icon emoji-3d" style="font-size:3rem;">🏆</span></h1>

        <div class="saldo tilt-card">
            <span class="emoji-3d" style="font-size:2.5rem;vertical-align:middle;">💰</span>
            <br>
            Tus puntos: <strong><?= htmlspecialchars($saldo_actual) ?> pts</strong>
        </div>

        <div class="top tilt-card">
            <div class="top-header">
                <h2 style="font-size:2rem;margin:0;">Top</h2>
                <span class="emoji-3d" style="font-size:2.2rem;">👑</span>
                <form method="get" style="display:inline;">
                    <select name="cant" onchange="this.form.submit()" class="pixel-select">
                        <?php foreach ([3, 10, 20, 30, 50, 100] as $n) : ?>
                            <option value="<?= $n ?>" <?= $cant == $n ? ' selected' : '' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <h2 style="font-size:2rem;margin:0;">Usuarios</h2>
                <span class="emoji-3d" style="font-size:2.2rem;">🧑‍🚀</span>
            </div>
            <table class="pixel-table">
                <thead>
                    <tr>
                        <th>Puesto</th>
                        <th>Usuario</th>
                        <th>Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $pos = 1; foreach ($top as $row) : ?>
                        <tr class="<?php if ($pos == 1) echo 'top-1'; elseif ($pos == 2) echo 'top-2'; elseif ($pos == 3) echo 'top-3'; ?>">
                            <td style="text-align:center; font-size:1.5rem;">
                                <?php if ($pos == 1): ?>
                                    <span class="emoji-3d" title="1er lugar">🥇⭐</span>
                                <?php elseif ($pos == 2): ?>
                                    <span class="emoji-3d" title="2do lugar">🥈⭐</span>
                                <?php elseif ($pos == 3): ?>
                                    <span class="emoji-3d" title="3er lugar">🥉⭐</span>
                                <?php else: ?>
                                    <span style="color:#f9d857; font-size:1.1rem;">#<?= $pos ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="emoji-3d" style="font-size:1.3rem;">
                                <?php if ($pos == 1): ?>🌟<?php elseif ($pos == 2): ?>✨<?php elseif ($pos == 3): ?>🔸<?php endif; ?></span> <?= htmlspecialchars($row['usuario']) ?></td>
                            <td><span class="emoji-3d" style="font-size:1.3rem;">💎</span> <span class="glow-points"><?= htmlspecialchars($row['saldo']) ?></span></td>
                        </tr>
                    <?php $pos++; endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="nav tilt-card">
            <a href="puntos_historial.php"><span class="emoji-3d">📜</span> Historial</a>
            <a href="puntos_canjear.php"><span class="emoji-3d">🎁</span> Canjear</a>
            <?php if (in_array('ConfigPuntos', $permisos)) : ?>
                <a href="puntos_config.php"><span class="emoji-3d">⚙️</span> Configuración</a>
            <?php endif; ?>
            <?php if (in_array('AdministrarPuntos', $permisos)) : ?>
                <a href="administracion_puntos.php"><span class="emoji-3d">✨</span> Admin. Puntos</a>
            <?php endif; ?>
            <?php if (in_array('AdministrarPremios', $permisos)) : ?>
                <a href="administracion_premios.php"><span class="emoji-3d">💎</span> Admin. Premios</a>
            <?php endif; ?>
            <a href="../inicio.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>

    <script>
    // Efecto 3D tilt para las tarjetas principales
    document.querySelectorAll('.tilt-card').forEach(function(card) {
        card.addEventListener('mousemove', function(e) {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateX = ((y - centerY) / centerY) * 10;
            const rotateY = ((x - centerX) / centerX) * 10;
            card.style.transform = `rotateX(${-rotateX}deg) rotateY(${rotateY}deg) scale3d(1.03,1.03,1.03)`;
            card.style.boxShadow = '0 20px 40px rgba(0,0,0,0.3), 0 0 0 4px #f9d857';
        });
        card.addEventListener('mouseleave', function() {
            card.style.transform = 'rotateX(0deg) rotateY(0deg) scale3d(1,1,1)';
            card.style.boxShadow = '';
        });
    });
    </script>
</body>
</html>