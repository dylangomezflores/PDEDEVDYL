<?php
session_start();

if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;

// Validar que el id exista en la tabla ActividadesUsuario
require_once '../conexion.php';

//Para validar que no se metan IDs inexistentes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM ActividadesUsuario WHERE ActividadID = ?");
$stmt->execute([$id]);
$existeActividad = $stmt->fetchColumn();

if ($id <= 0 || !$existeActividad) {
    header("Location: actividades.php");
    exit;
}
require_once 'actividades_sp.php';

$actividad = ejecutar_sp_actividades(['V_BANDERA' => '7', 'ActividadID' => $id]);

if (isset($_SESSION['regreso_exito'])) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: '¡Regreso registrado!',
                text: 'Actividad enviada al área de desarrollo',
                timer: 2000,
                showConfirmButton: false
            });
        });
    </script>";
    unset($_SESSION['regreso_exito']);
}

$regresos = ejecutar_sp_actividades(['V_BANDERA' => '15','ActividadID' => $_GET['id'] ?? null]);
$totRegresos = 0;
$totRegresosT = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_todo'])) {
    $campos = [
        'V_BANDERA' => '16',
        'ActividadID' => $id,
        'Descripcion' => $_POST['nuevo_regreso']=== '' ? null : ($_POST['nuevo_regreso']),
        'DteIni' => date('Y-m-d H:i:s'),
        'Usuario' => $_SESSION['usuario_info']['usuario'] //Puede cambiarse a nombre si se quiere el nombre completo
    ];

    $campos2 = [
        'V_BANDERA' => '17',
        'ActividadID' => $id,
        'UsuarioModifico' => $_SESSION['usuario_info']['usuario'] ?? null
    ];

    ejecutar_sp_actividades($campos);
    ejecutar_sp_actividades($campos2);

    $_SESSION['regreso_exito'] = true;
    header("Location: regresos.php?id={$id}");
    exit;
}
$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title> Regresos</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:500px;">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🏢</span>  Regresos</h1>
        <form method="post" style="display:flex; flex-direction:column; gap:18px;">
            <label>Número de regresos:
                <?php foreach ($regresos as $r): ?>
                    <?php $totRegresos=$totRegresos+1; ?>
                <?php endforeach; ?>
                 <p style="color: #88DDFF"><?php echo $totRegresos?></p>
            </label>

        <?php if (in_array('RegresarActividad', $permisos)):  ?>
            <?php if (!empty($actividad[0]['DteEntregado'])): ?>
                <label>Motivo de regreso:</label>
                <div style="width:100%;margin-top:8px;margin-bottom:8px;">
                    <textarea id="nuevo_regreso" name="nuevo_regreso" class="pixel-select" style="width:90%;min-height:100px;resize:vertical;display:block;"></textarea>
                </div>
                <button type="submit" name=guardar_todo id="btn-agregar" class="pixel-select" style="background:#415a77;color:#fff; margin-top:10px;" disabled>
                    <?=  'Agregar nuevo regreso' ?>
                </button>
            <?php else: ?>
                <p style="color: #88DDFF">La actividad se encuentra en otra area, no se puede regresar.</p>
            <?php endif; ?>
        <?php endif; ?>
            <table class="pixel-table historial-table">
                <thead>
                    <tr>
                    <th>Numero de regreso</th>
                    <th>Motivo</th>
                    <th>Usuario QA</th>
                    <th>Fecha</th>
                </thead>
            <tbody>
            <?php if (empty($regresos)): ?>
                <tr>
                    <td colspan="4">No hay regresos para esta actividad.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($regresos as $r): ?>
                    <tr>
                        <?php $totRegresosT=$totRegresosT+1; ?>
                        <td><?= htmlspecialchars( $totRegresosT)?></td>
                        <td><?= htmlspecialchars( $r['motivo'])?></td>
                        <td><?= htmlspecialchars( $r['usuarioQA'])?></td>
                        <td>
                            <?php
                            if (!empty($r['fecha'])) {
                                echo date('d/m/Y', strtotime($r['fecha']));
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </td>
                    </tr> 
                </tbody>
                <?php endforeach; ?>
            <?php endif; ?>
            </table>
        </form>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="actividades_mostrar.php?id=<?= urlencode($id)?>"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const textarea = document.getElementById('nuevo_regreso');
            const boton = document.getElementById('btn-agregar');
            textarea.addEventListener('input', function() {
                boton.disabled = textarea.value.trim() === '';
            });
        });
    </script>
</body>
</html>