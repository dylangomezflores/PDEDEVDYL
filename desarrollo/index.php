<?php
session_start();

//linea para ver un arreglo de datos
// echo '<pre>'; print_r($_SESSION); echo '</pre>';

//Linea que llama a la funcion para verificar permisos
require_once 'funciones.php';

require_once 'actividades_sp.php';
$usuario = $_SESSION['usuario_info']['usuario'] ?? '';
$rol = $_SESSION['usuario_info']['rol'] ?? '0';
$key = $_GET['key'] ?? '';
// Bandera 8: resumen por usuario
$usuarios = ejecutar_sp_actividades(['V_BANDERA' => '8']);

// Nueva tabla para bandera 12
$avance = ejecutar_sp_actividades(['V_BANDERA' => '12']);

if (!is_array($avance)) $avance = [];

if (
    (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol']) )
    && $key !== 'Testuwu'
) {
    header('Location: ../login.php');
    exit;
}
//Se llama a la funcion para dar permisos y se le pregunta si el usuario tiene el permiso
verificarPermiso('TableroDesarrollo');

$view = $_GET['view'] ?? 'avance';
if ($key === 'Testuwu') {
    // Redirección automática cada 30s alternando vista y manteniendo key
    $nextView = $view === 'avance' ? 'estatus' : 'avance';
    $url = $_SERVER['PHP_SELF'] . '?key=Testuwu&view=' . $nextView;
    echo '<meta http-equiv="refresh" content="30;url=' . htmlspecialchars($url) . '">';
}

$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Actividades</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
    <?php if ($key === 'Testuwu'): ?>
    <style>
        body, .container.tilt-card {
            background: #fff !important;
            color: #222 !important;
        }
        .pixel-table, .pixel-table th, .pixel-table td, .historial-table {
            background: #fff !important;
            color: #222 !important;
            border-color: #bbb !important;
        }
        .stars { display: none !important; }
    </style>
    <?php endif; ?>
    <style>
    .fade {
        opacity: 0;
        transition: opacity 0.7s;
        pointer-events: none;
        position: absolute;
        width: 100%;
    }
    .fade.show {
        opacity: 1;
        pointer-events: auto;
        position: static;
    }
    </style>
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card">
    <?php if ($key !== 'Testuwu'): ?>
        <h1><span class="icon emoji-3d" style="font-size:2rem;">📋</span> <b>Panel de Actividades</b></h1>
        <div class="nav tilt-card" style="margin-bottom:24px;">
            <?php if (in_array('VerClientes', $permisos)):  ?>
            <a href="clientes.php"><span class="emoji-3d">🏢</span> <b>Clientes</b></a>
            <?php endif; ?>
            <a href="actividades.php"><span class="emoji-3d">📝</span> <b>Actividades</b></a>
        </div>
    <?php endif; ?>
    <div style="margin-bottom:16px;">
        <form method="get" style="display:inline;">
            <?php if($key) { ?><input type="hidden" name="key" value="<?= htmlspecialchars($key) ?>"><?php } ?>
            <label for="selector-tabla" style="font-weight:bold;">Ver:</label>
            <select id="selector-tabla" name="view" class="pixel-select" onchange="this.form.submit();" <?php if($key==='Testuwu') echo 'style=\"font-weight:bold;\"'; ?>>
                <option value="avance"<?= $view==='avance'?' selected':''; ?>>Avance de actividades en desarrollo</option>
                <option value="estatus"<?= $view==='estatus'?' selected':''; ?>>Estatus desarrolladores</option>
            </select>
        </form>
    </div>
    <h2 id="titulo-tabla" style="margin-top:10px;font-weight:bold;<?php if($key==='Testuwu') echo 'color:#222;'; ?>">
        <?= $view==='avance' ? 'Avance de actividades en desarrollo' : 'Estatus desarrolladores' ?>
    </h2>
    <div id="tabla-avance" style="<?= $view==='avance'?'':'display:none;' ?>">
    <table class="pixel-table historial-table">
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Requerimiento</th>
                <th>Desarrollador</th>
                <th>Estatus de avance</th>
                <th style="text-align:center">Estatus</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($avance as $fila): ?>
            <tr>
                <td><?= htmlspecialchars($fila['Cliente'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($fila['Requerimiento'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($fila['Desarrollador'] ?? 'N/A') ?></td>
                
                <td>
                    <?php
                    $avanceColor = '';
                    $estatusAvance = $fila['EstatusAvance'] ?? '';
                    switch (strtolower(trim($estatusAvance))) {
                        case 'retraso crítico':
                            $avanceColor = 'background:#e63946;color:#fff;font-weight:bold;';
                            break;
                        case 'retraso':
                            $avanceColor = 'background:#ffb703;color:#222;font-weight:bold;';
                            break;
                        case 'en tiempo':
                            $avanceColor = 'background:#52b788;color:#222;font-weight:bold;';
                            break;
                        case 'en riesgo':
                            $avanceColor = 'background:#ffe066;color:#222;font-weight:bold;';
                            break;
                        default:
                            $avanceColor = '';
                    }
                    ?>
                    <span style="padding:2px 10px;border-radius:6px;<?= $avanceColor ?>">
                        <?= htmlspecialchars($estatusAvance ?: 'N/A') ?>
                    </span>
                </td>
                <td style="text-align:center;">
                    <?php
                    $estatus = strtolower(trim($fila['Estatus'] ?? ''));
                    $emoji = '';
                    $texto='';
                    switch ($estatus) {
                        case 'desarrollo':
                            $emoji = '✅'; // Todo ok
                            $texto='Desarrollo';
                            break;
                        case 'regresado':
                            $emoji = '🔄';
                            $texto='Regresado';
                            break;
                        case 'retrasado':
                            $emoji = '⏰';
                            $texto='Retrasado';
                            break;
                        case 'cerrado':
                            $emoji = '✅';
                            $texto='Cerrado';
                            break;
                        case 'con cliente':
                            $emoji = '📤';
                            $texto='Con cliente';
                            break;
                        case 'en qa':
                            $emoji = '🔍';
                            $texto='En QA';
                            break;
                        case 'en proyectos':
                            $emoji = '📄';
                            $texto='En proyectos';
                            break;
                        case 'no en area':
                            $emoji = '🚫';
                            $texto='Cerrado/No en área';
                            break;
                        default:
                            $emoji = '❓';
                            $texto='Desconocido';
                    }
                    echo '<span style="font-size:2.5em;line-height:1;">' . $emoji . '</span><p style="color:white">' .$texto. '</p>';
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div id="tabla-estatus" style="<?= $view==='estatus'?'':'display:none;' ?>">
    <table class="pixel-table historial-table">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Total actividades</th>
                <th>Próximo vencimiento</th>
                <th>Actividades actuales</th>
                <th>Cliente</th>
                <th>Estatus Vencimientos</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['USUARIO'] ?? 'N/A') ?> - <?= htmlspecialchars($u['NOMBRE'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($u['TotalActividadesEnArea'] ?? 'N/A') ?></td>
                <td><?php
                    $fecha = $u['ProximoVencimiento'] ?? '';
                    if ($fecha && strtotime($fecha)) {
                        $dt = new DateTime($fecha);
                        echo $dt->format('d/m/Y');
                    } else {
                        echo 'N/A';
                    }
                ?></td>
                <td><?= htmlspecialchars($u['ActividadesConcatenadas'] ?? 'N/A') ?></td>
                <td>
                    <?php
                        $cliente = 'N/A';
                        foreach ($avance as $a) {
                            if ($a['Desarrollador'] == $u['NOMBRE']) {
                                $cliente = $a['Cliente'];
                                break;
                            }
                        }
                        echo htmlspecialchars($cliente);
                    ?>
                   
                </td>
                <td>
                    <?php
                    $estatus = $u['EstatusVencimientos'] ?? '';
                    if (strtoupper(trim($estatus)) === 'OK') {
                        echo '<span title="OK" style="font-size:1.3em;">✅</span>';
                    } elseif ($estatus !== '' && $estatus !== null && strtoupper(trim($estatus)) !== 'N/A') {
                        echo '<span title="' . htmlspecialchars($estatus) . '" style="font-size:1.3em;">❌</span>';
                    } else {
                        echo 'N/A';
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if ($key !== 'Testuwu'): ?>
    <div class="nav tilt-card" style="margin-top:30px;">
        <a href="../inicio.php"><span class="emoji-3d">↩️</span> <b>Volver</b></a>
    </div>
    <?php endif; ?>
    </div>
</body>
</html>