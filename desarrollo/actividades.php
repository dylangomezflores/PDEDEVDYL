<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';
require_once 'funciones.php';

$usuario = $_SESSION['usuario_info']['usuario'];
$rol = $_SESSION['usuario_info']['rol'] ?? '0';
// Estado de vista: principal, filtros o nueva
$vista = $_POST['vista'] ?? 'principal';
verificarPermiso('VerActividad');

// Filtros
$usuario_sel = isset($_POST['usuario']) ? $_POST['usuario'] : '';
$cliente_sel = $_POST['cliente'] ?? '';
$tipo_sel = $_POST['tipo'] ?? '';
$id_mc_sel = $_POST['id_mc'] ?? '';
$fecha_ini = $_POST['fecha_ini'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$proximos = isset($_POST['proximos']) ? 1 : 0;
// Listas para selects
$usuarios = ejecutar_sp_actividades(['V_BANDERA' => '11']);
$clientes = ejecutar_sp_actividades(['V_BANDERA' => '3']);
// Consultar actividades siempre para mostrar la tabla
$param_actividades = [
    'V_BANDERA' => '7',
    'ClienteID' => $cliente_sel ?: null,
    'TipoActividad' => $tipo_sel ?: null,
    'ID_MC' => $id_mc_sel ?: null,
    'FechaInicioIni' => $fecha_ini ?: null,
    'FechaInicioFin' => $fecha_fin ?: null,
    'ProximosVencimientos' => $proximos
];

$param_actividades['Usuario'] = ($usuario_sel === '') ? null : $usuario_sel;
$actividades = ejecutar_sp_actividades($param_actividades);

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}
$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Actividades</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
    <style>
    
        .opciones-main{display:flex;gap:18px;justify-content:center;margin-bottom:24px;}
        .pixel-table th {
            font-size: 0.85em;
            padding: 6px 8px;
            white-space: normal;
            word-break: break-word; /* Rompe palabras largas */
            max-width: 140px; /* Limita el ancho de cada encabezado */
            text-align: center;
            vertical-align: middle;
        }
        .pixel-table td {
            font-size: 0.90em;
            padding: 6px 8px;
            /* white-space: normal;      /* Permite saltos de línea 
            word-break: break-word;   Rompe palabras largas */
            max-width: 140px;         /* Limita el ancho igual que los th */
            text-align: center;
            vertical-align: middle;
            
        }
        .historial-table {
            min-width: 1200px;
        }
        .pixel-select2 {
        min-width: 60px;
        border-radius: 8px;
        max-width: 100px;
        font-size: 0.95em;
        padding: 6px 8px;
        white-space: normal;      /* Permite saltos de línea */
        word-break: break-word;   /* Rompe palabras largas */
        text-align: center;
        display: inline-block;
        box-sizing: border-box;
        }

    </style>
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">📝</span> Actividades</h1>
        <div class="opciones-main">
            <?php if (in_array('VerActividad', $permisos)):  ?>
                <?php if (in_array('RegistrarActividad', $permisos)):  ?>
                    <form method="get" action="actividades_nuevo.php" style="display:inline;">
                        <button type="submit" class="pixel-select" style="background:#52f25d;color:#222;">Nueva actividad</button>
                    </form>
                <?php endif; ?>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="vista" value="filtros">
                    <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Filtros</button>
                </form>
            <?php endif; ?>
        </div>
        <?php if ($vista === 'filtros'): ?>
            <form method="post" style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:18px; align-items:end;">
                <input type="hidden" name="vista" value="filtros">
                <label>Desarrollador:
                    <select name="usuario" class="pixel-select">
                        <option value="">Todos</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?= htmlspecialchars($u['USUARIO']) ?>"<?= $usuario_sel == $u['USUARIO'] ? ' selected' : '' ?>><?= htmlspecialchars($u['NOMBRE']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Cliente:
                    <select name="cliente" class="pixel-select">
                        <option value="">Todos</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= htmlspecialchars($c['ClienteID']) ?>"<?= $cliente_sel == $c['ClienteID'] ? ' selected' : '' ?>><?= htmlspecialchars($c['Nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Tipo:
                    <select name="tipo" class="pixel-select">
                        <option value="">Todos</option>
                        <option value="ticket"<?= $tipo_sel == 'ticket' ? ' selected' : '' ?>>Ticket</option>
                        <option value="requerimiento"<?= $tipo_sel == 'requerimiento' ? ' selected' : '' ?>>Requerimiento</option>
                        <option value="otro"<?= $tipo_sel == 'otro' ? ' selected' : '' ?>>Otro</option>
                    </select>
                </label>
                <label>ID interno (ID_MC):
                    <input type="text" name="id_mc" class="pixel-select" value="<?= htmlspecialchars($id_mc_sel) ?>" placeholder="ID interno">
                </label>
                <label>Fecha inicio:
                    <input type="date" name="fecha_ini" class="pixel-select" value="<?= htmlspecialchars($fecha_ini) ?>">
                </label>
                <label>Fecha fin:
                    <input type="date" name="fecha_fin" class="pixel-select" value="<?= htmlspecialchars($fecha_fin) ?>">
                </label>
                <label style="display:flex;align-items:center;gap:4px;">
                    <input type="checkbox" name="proximos" value="1"<?= $proximos ? ' checked' : '' ?>> Próximos vencimientos
                </label>
                <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Filtrar</button>
                <a href="actividades.php" class="pixel-select" style="background:#f9d857;color:#222;display:inline-block;text-align:center;line-height:normal;">Volver</a>
            </form>
            <form method="post" action="actividades_csv.php" style="margin-bottom:18px;">
                <input type="hidden" name="usuario" value="<?= htmlspecialchars($usuario_sel) ?>">
                <input type="hidden" name="cliente" value="<?= htmlspecialchars($cliente_sel) ?>">
                <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo_sel) ?>">
                <input type="hidden" name="id_mc" value="<?= htmlspecialchars($id_mc_sel) ?>">
                <input type="hidden" name="fecha_ini" value="<?= htmlspecialchars($fecha_ini) ?>">
                <input type="hidden" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin) ?>">
                <input type="hidden" name="proximos" value="<?= $proximos ?>">
                <button type="submit" class="pixel-select" style="background:#52a7f2;color:#fff;">Descargar CSV</button>
            </form>
        <?php endif; ?>
        <div style="overflow-x:auto;">
            <table class="pixel-table historial-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ID_MC</th> 
                        <?php if (in_array('VerActividadDEV', $permisos)):  ?>
                            <th>Dev</th>
                        <?php endif; ?>
                        <?php if (in_array('VerActividadQA', $permisos)):  ?>
                            <th>Tester</th>
                        <?php endif; ?>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Nombre de actividad</th>
                        <th>Fecha inicio</th>
                        <th>Vencimiento</th>
                        <th>Estatus</th>
                        <?php if (in_array('VerActividadDEV', $permisos)):  ?>
                            <th>% Calculado</th>
                            <th>% Real</th>
                            <th>Cumple %</th>
                        <?php endif; ?>
                        <?php if (in_array('VerActividadQA', $permisos)):  ?>
                            <th>% Calculado QA</th>
                            <th>% Real QA</th>
                            <th>Cumple % QA</th>
                        <?php endif; ?>
                        <th>Área</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($actividades as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['ActividadID'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($a['ID_MC'] ?? 'N/A') ?></td>
                        <?php if (in_array('VerActividadDEV', $_SESSION['permisos'])):  ?>
                            <td><?= htmlspecialchars($a['Desarrollador'] ?? 'N/A') ?></td>
                        <?php endif; ?>
                        <?php if (in_array('VerActividadQA', $_SESSION['permisos'])):  ?>
                            <td><?= htmlspecialchars($a['responQA'] ?? 'N/A') ?></td>
                        <?php endif; ?> 
                        
                        <td><?= htmlspecialchars($a['NombreCliente'] ?? 'N/A') ?></td>
                        <td style="font-size:0.84em"><?= htmlspecialchars($a['TipoActividad'] ?? 'N/A') ?></td>
                        <td style="overflow-x: auto; white-space: nowrap;"><?= htmlspecialchars($a['Descripcion'] ?? 'N/A') ?></td>
                        <td><?php
                            $fecha = $a['DteIni'] ?? '';
                            if ($fecha && strtotime($fecha)) {
                                $dt = new DateTime($fecha);
                                echo $dt->format('d/m/Y');
                            } else {
                                echo 'N/A';
                            }
                        ?></td>
                        <td><?php
                            $fecha = $a['DteVencimiento'] ?? '';
                            if ($fecha && strtotime($fecha)) {
                                $dt = new DateTime($fecha);
                                echo $dt->format('d/m/Y');
                            } else {
                                echo 'N/A';
                            }
                        ?></td>
                        <td><?= htmlspecialchars($a['Estatus'] ?? 'N/A') ?></td>
                        <?php if (in_array('VerActividadDEV', $permisos)):  ?>
                            <td><?= isset($a['PorcentajeDinamico']) && $a['PorcentajeDinamico'] !== '' && $a['PorcentajeDinamico'] !== null ? htmlspecialchars($a['PorcentajeDinamico']) . ' %' : 'N/A' ?></td>
                            <td><?= isset($a['PorcentajeReal']) && $a['PorcentajeReal'] !== '' && $a['PorcentajeReal'] !== null ? htmlspecialchars($a['PorcentajeReal']) . ' %' : 'N/A' ?></td>
                            <td><?= htmlspecialchars($a['Cumple'] ?? 'N/A') ?></td>
                        <?php endif; ?>

                        <?php if (in_array('VerActividadQA', $permisos)):  ?>
                            <td><?= isset($a['PorcentajeDinamicoQA']) && $a['PorcentajeDinamicoQA'] !== '' && $a['PorcentajeDinamicoQA'] !== null ? htmlspecialchars($a['PorcentajeDinamicoQA']) . ' %' : 'N/A' ?></td>
                            <td><?= isset($a['PorcentajeRealQA']) && $a['PorcentajeRealQA'] !== '' && $a['PorcentajeRealQA'] !== null ? htmlspecialchars($a['PorcentajeRealQA']) . ' %' : 'N/A' ?></td>
                            <td><?= htmlspecialchars($a['CumpleQA'] ?? 'N/A') ?></td>
                        <?php endif; ?> 
                        
                        <td><?= htmlspecialchars($a['NombreArea'] ?? 'N/A')?></td>
                        <td><a class="pixel-select2" style="background:#415a77;color:#fff;" href="actividades_mostrar.php?id=<?= urlencode($a['ActividadID']) ?>">Ver</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="index.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>
