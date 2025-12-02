<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../inicio.php');
    exit;
}
require_once 'puntos_sp.php';
$usuario = $_SESSION['usuario_info']['usuario'];
$msg = '';
// Obtener saldo actual del usuario
$saldo = ejecutar_sp_movimientos([
    'v_bandera' => 2,
    'usuario' => $usuario
]);
$saldo_actual = $saldo[0]['saldo'] ?? 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_movimiento'], $_POST['puntos'])) {
    $id_mov = intval($_POST['id_movimiento']);
    $puntos = intval($_POST['puntos']);
    $res = ejecutar_sp_movimientos([
        'v_bandera' => 10,
        'usuario' => $usuario,
        'id_movimiento' => $id_mov,
        'tipo' => 'gasto',
        'puntos' => $puntos,
        'realizado_por' => $usuario
    ]);
    if (isset($res[0]['MSG'])) {
        $msg = $res[0]['MSG'];
    } else {
        $msg = "Premio canjeado correctamente.";
    }
    // Redirigir para recargar saldo y evitar doble envío
    header('Location: puntos_canjear.php?msg=' . urlencode($msg));
    exit;
}
$premios = ejecutar_sp_movimientos(['v_bandera' => 4]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Canjear Premios</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'OK'): ?>
        <div id="felicidades-anim" class="felicidades-anim">
            <div class="felicidades-text">¡Felicidades!</div>
            <div class="confetti"></div>
        </div>
        <script>
        // Animación simple de confeti
        for(let i=0;i<40;i++){
            let c=document.createElement('div');
            c.className='confetti-piece';
            c.style.left=Math.random()*100+'vw';
            c.style.backgroundColor=['#f9d857','#52f25d','#d63d2e','#fffbe7','#415a77'][Math.floor(Math.random()*5)];
            c.style.animationDuration=(1+Math.random()*2)+'s';
            document.querySelector('.confetti').appendChild(c);
        }
        setTimeout(()=>{
            document.getElementById('felicidades-anim').style.display='none';
        }, 3000);
        </script>
    <?php endif; ?>
    <div class="container tilt-card">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🎁</span> Canjear premios</h1>
        <div class="saldo tilt-card">Tus puntos actuales: <strong><?= htmlspecialchars($saldo_actual) ?></strong></div>
        <?php 
        if (isset($_GET['msg'])): ?><div class="msg" style="color:#f9d857; text-align:center; margin-bottom:16px;"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
        <?php if ($msg): ?><div class="msg" style="color:#f9d857; text-align:center; margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <div class="premios-grid" style="margin-bottom:20px;">
            <?php $col = 0; foreach ($premios as $row): ?>
                <?php if ($col % 3 == 0): ?>
                    <div class="premios-row" style="display:flex; gap:18px; margin-bottom:24px;">
                <?php endif; ?>
                <div class="premio-card tilt-card" style="flex:1; background:rgba(10,15,25,0.7); border-radius:12px; box-shadow:0 2px 10px #0003; padding:18px; text-align:center; display:flex; flex-direction:column; align-items:center; min-width:0; border:2px solid #fff;">
                    <?php if (!empty($row['imagen'])): ?>
                        <img src="data:image/*;base64,<?= htmlspecialchars($row['imagen']) ?>" alt="Premio" style="max-width:100px; max-height:100px; border-radius:8px; margin-bottom:10px; object-fit:cover; box-shadow:0 2px 8px #0006;">
                    <?php else: ?>
                        <div style="width:100px; height:100px; background:#eee; border-radius:8px; margin-bottom:10px; display:flex; align-items:center; justify-content:center; color:#bbb; font-size:2rem;">?</div>
                    <?php endif; ?>
                    <div style="font-weight:600; color:#f9d857; margin-bottom:6px; font-size:1.1rem; text-shadow:1px 1px #d63d2e;"><?= htmlspecialchars($row['nombre']) ?></div>
                    <div style="margin-bottom:4px; color:#fff;">Puntos: <strong><?= htmlspecialchars($row['puntos']) ?></strong></div>
                    <div style="margin-bottom:10px; color:#fff;">Stock: <strong><?= htmlspecialchars($row['cantidad_disponible']) ?></strong></div>
                    <form method="post" style="margin-top:auto;">
                        <input type="hidden" name="id_movimiento" value="<?= htmlspecialchars($row['id']) ?>">
                        <input type="hidden" name="puntos" value="<?= htmlspecialchars($row['puntos']) ?>">
                        <button type="submit" class="pixel-select" style="background:#415a77;color:#fff; padding:8px 18px; font-size:1rem; border-radius:6px; margin-top:8px;"<?= ($saldo_actual < $row['puntos'] || $row['cantidad_disponible'] <= 0) ? ' disabled' : '' ?>>Canjear</button>
                    </form>
                </div>
                <?php $col++; if ($col % 3 == 0): ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($col % 3 != 0): ?></div><?php endif; ?>
        </div>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="puntos.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>
