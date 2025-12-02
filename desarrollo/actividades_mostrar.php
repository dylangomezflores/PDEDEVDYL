<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
// Obtener datos de la actividad
$actividad = ejecutar_sp_actividades(['V_BANDERA' => '7', 'ActividadID' => $id]);
$actividad = $actividad[0] ?? null;
// Validar que el id exista en la tabla ActividadesUsuario
require_once '../conexion.php';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ActividadesUsuario WHERE ActividadID = ?");
$stmt->execute([$id]);
$existeActividad = $stmt->fetchColumn();

if ($id <= 0 || !$existeActividad) {
    header("Location: actividades.php");
    exit;
}

if (!$id) {
    header('Location: actividades.php');
    exit;
}
// Verificar que el usuario tenga permisos para ver esta actividad
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

// Obtener datos de la tabla de historial de actividad
$actividad_hist = ejecutar_sp_actividades(['V_BANDERA' => '18', 'ActividadID' => $id]);

// Obtener datos de la actividad
$actividad = ejecutar_sp_actividades(['V_BANDERA' => '7', 'ActividadID' => $id]);
$actividad = $actividad[0] ?? null;

function fecha_dmy($fecha) {
    if (!$fecha || $fecha === '0000-00-00' || $fecha === '0000-00-00 00:00:00') return 'N/A';
    $ts = strtotime($fecha);
    if (!$ts) return 'N/A';
    return date('d/m/Y', $ts);
}
function fecha_dmy_hm($fecha) {
    if (!$fecha || $fecha === '0000-00-00' || $fecha === '0000-00-00 00:00:00') return 'N/A';
    $ts = strtotime($fecha);
    if (!$ts) return 'N/A';
    return date('d/m/Y H:i', $ts);
}

$proyectos = ejecutar_sp_actividades(['V_BANDERA' => '13']);
$QA = ejecutar_sp_actividades(['V_BANDERA' => '14']);
$clientes = ejecutar_sp_actividades(['V_BANDERA' => '3']);
$usuarios = ejecutar_sp_actividades(['V_BANDERA' => '11']);
//echo '<pre>'; print_r($actividad); echo '</pre>';

// Acciones POST: editar ID_MC, entregar, cerrar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_todo'])) {
    $id = $_GET['id'] ?? $id;
    $campos = [
        'V_BANDERA' => '5',
        'ActividadID' => $id,
        'responProy' => $_POST['nuevo_proyectos'] ?? $proyectos['Usuario'] ?? null,
        'Usuario' => $_POST['nuevo_usuario'] ?? $actividad['Usuario'] ?? null,
        'responQA' => $_POST['nuevo_QA'] ?? $QA['Usuario'] ?? null,
        'TipoActividad' => $_POST['nuevo_tipo'] ?? $actividad['TipoActividad'],
        'Descripcion' =>$_POST['nuevo_nombre'] ?? $actividad['Descripcion'] ?? null,
        'pruebas'=>$_POST['pruebas'] ?? null,
        'PorcentajeReal' => isset($_POST['nuevo_porcentajereal']) ? $_POST['nuevo_porcentajereal'] : ($actividad['PorcentajeReal'] ?? null),
        'PorcentajeRealQA' => isset($_POST['nuevo_porcentajerealQA']) ? $_POST['nuevo_porcentajerealQA'] : ($actividad['PorcentajeRealQA'] ?? null),
        'DteIni' => ((isset($_POST['nuevo_dteini']) && $_POST['nuevo_dteini'] === '')? null: ($_POST['nuevo_dteini'] ?? $actividad['DteIni'])),
        'DteVencimiento' => ((isset($_POST['nuevo_dtevenc']) && $_POST['nuevo_dtevenc'] === '')? null: ($_POST['nuevo_dtevenc'] ?? $actividad['DteVencimiento'])),
        'DteIniQA' => ((isset($_POST['nuevo_dteiniQA']) && $_POST['nuevo_dteiniQA'] === '')? null: ($_POST['nuevo_dteiniQA'] ?? $actividad['DteIniQA'])),
        'DteFinQA' =>  ((isset($_POST['nuevo_dtevencQA']) && $_POST['nuevo_dtevencQA'] === '')? null: ($_POST['nuevo_dtevencQA'] ?? $actividad['DteFinQA'])),
        'DteCliente' => ((isset($_POST['nuevo_dtecliente']) && $_POST['nuevo_dtecliente'] === '')? null: ($_POST['nuevo_dtecliente'] ?? $actividad['DteCliente'])),
        'EnArea' => isset($_POST['nuevo_enarea']) ? (int)$_POST['nuevo_enarea'] : $actividad['EnArea'],
        'ID_MC' => $_POST['nuevo_id_mc'] ?? $actividad['ID_MC'],
        'ClienteID' => $_POST['nuevo_cliente'] ?? $actividad['ClienteID'],
        'UsuarioModifico' => $_SESSION['usuario_info']['usuario'] ?? null
    ];
    
    
    // Si se marcó entregado
    if (isset($_POST['check_entregado']) && empty($actividad['DteEntregado'])) {
        date_default_timezone_set('America/Mexico_City');
        $campos['DteEntregado'] = date('Y-m-d H:i:s');
        // Al marcar entregado, mover a área de QA automáticamente
        $campos['EnArea'] = 3; // QA
    }
    // Si se marcó cierre
    if (isset($_POST['check_cierre']) && empty($actividad['DteCierre'])) {
        date_default_timezone_set('America/Mexico_City');
        $campos['DteCierre'] = date('Y-m-d H:i:s');
        $campos['EnArea'] = 1;
    }
    ejecutar_sp_actividades($campos);
    echo "<html><head><meta charset='utf-8'><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body>";
    echo "<script>Swal.fire({icon:'success',title:'¡Guardado!',showConfirmButton:false,timer:1200}).then(()=>{window.location.href='actividades_mostrar.php?id=" . urlencode($id) . "';});</script>";
    echo "</body></html>";
    exit;
}
// Obtener comentarios
$comentarios = ejecutar_sp_actividades(['V_BANDERA' => '10', 'ActividadID' => $id]);
// Agregar comentario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comentario'])) {
    $comentario = trim($_POST['comentario']);
    $usuario_comentario = $_SESSION['usuario_info']['usuario'];
    if ($comentario) {
        ejecutar_sp_actividades([
            'V_BANDERA' => '9',
            'ActividadID' => $id,
            'Comentario' => $comentario,
            'UsuarioComentario' => $usuario_comentario
        ]);
    }
    header('Location: actividades_mostrar.php?id=' . urlencode($id));
    exit;
}

$rol = $_SESSION['usuario_info']['rol'] ?? '0';
$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle de Actividad</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:800px;">
        <div style="display:flex;align-items:center;justify-content:center;gap:18px;margin-bottom:18px;">
            <h1 style="margin:0;"><span class="icon emoji-3d" style="font-size:2rem;">🔍</span> Detalle de Actividad</h1>
            <div class="nav tilt-card" style="margin:0;">
                <a href="actividades.php"><span class="emoji-3d">↩️</span> Volver</a>
            </div>
        </div>
        <?php if ($actividad): ?>
            <form method="post" style="display:contents;" onsubmit="return validarFechas();">
            <script>
            function validarFechas() {
                const ini = document.querySelector('[name=nuevo_dteini]').value;
                const venc = document.querySelector('[name=nuevo_dtevenc]').value;
                const cliente = document.querySelector('[name=nuevo_dtecliente]').value;
                const ini2 = document.querySelector('[name=nuevo_dteiniQA]').value;
                const venc2 = document.querySelector('[name=nuevo_dtevencQA]').value;
                // Si todas las fechas están vacías, no validamos orden
                if (!ini && !venc && !cliente) return true;
                // Si hay fecha inicio y vencimiento, vencimiento >= inicio para DEV
                if (ini && venc && venc < ini) {
                    alert('La fecha de vencimiento no puede ser anterior a la fecha de inicio. (DEV)');
                    return false;
                }
                // Si hay fecha inicio y vencimiento, vencimiento >= inicio para QA
                if (ini2 && venc2 && venc2 < ini2) {
                    alert('La fecha de vencimiento no puede ser anterior a la fecha de inicio. (QA)');
                    return false;
                }
                // Si hay fecha inicio y cliente, cliente >= inicio para DEV
                if (ini && cliente && cliente < ini) {
                    alert('La fecha de envío a cliente no puede ser anterior a la fecha de inicio. (DEV)');
                    return false;
                }
                // Si hay fecha inicio y cliente, cliente >= inicio para QA
                if (ini2 && cliente && cliente < ini2) {
                    alert('La fecha de envío a cliente no puede ser anterior a la fecha de inicio. (QA)');
                    return false;
                }
                
                // Si hay fecha vencimiento y cliente, cliente <= vencimiento DEV
                if (venc && cliente && cliente < venc) {
                    alert('La fecha de envío a cliente debe ser igual o posterior a la fecha de vencimiento. (DEV)');
                    return false;
                }

                // Si hay fecha vencimiento y cliente, cliente <= vencimiento QA
                if (venc2 && cliente && cliente < venc2) {
                    alert('La fecha de envío a cliente debe ser igual o posterior a la fecha de vencimiento. (QA)');
                    return false;
                }
                if (ini2 && venc && ini2 < venc) {
                    alert('La fecha de inicio de QA debe ser igual o posterior a la fecha de vencimiento de desarrollo.');
                    return false;
                }
                return true;
            }
            </script>
            <table class="pixel-table historial-table" style="margin-bottom:24px;">
                    <tr><th>ID</th><td><?= htmlspecialchars($actividad['ActividadID']) ?></td></tr>
                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>ID interno (ID_MC)</th>
                        <td>
                            <input type="text" name="nuevo_id_mc" class="pixel-select" maxlength="200" value="<?= htmlspecialchars($actividad['ID_MC'] ?? '') ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>ID interno (ID_MC)</th><td><?= htmlspecialchars($actividad['ID_MC'] ?? '') ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Proyectos responsable</th>
                        <td>
                            <select name="nuevo_proyectos" class="pixel-select" required>
                                <?php
                                foreach ($proyectos as $p): ?>
                                    <option value="<?= htmlspecialchars($p['USUARIO']) ?>"<?= ($p['USUARIO'] == $actividad['Usuario']) ? ' selected' : '' ?>><?= htmlspecialchars($p['NOMBRE']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Proyectos responsable</th><td>       
                            <?php
                            $nombreProy = '';
                            foreach ($proyectos as $p) {
                                if ($p['USUARIO'] == $actividad['responProy']) {
                                    $nombreProy = $p['NOMBRE'];
                                    break;
                                }else{
                                    $nombreProy="Sin asignar";
                                }
                            }
                            echo htmlspecialchars($nombreProy);
                            ?>
                        </td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadDEV', $permisos)):  ?>
                    <tr><th>Dev responsable</th>
                        <td>
                            <select name="nuevo_usuario" class="pixel-select" required>
                                <?php
                                
                                foreach ($usuarios as $u): ?>
                                    <option value="<?= htmlspecialchars($u['USUARIO']) ?>"<?= ($u['USUARIO'] == $actividad['Usuario']) ? ' selected' : '' ?>><?= htmlspecialchars($u['NOMBRE']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Dev responsable</th><td>                        
                        <?php
                            $nombreDEV = '';
                            foreach ($usuarios as $u) {
                                if ($u['USUARIO'] == $actividad['Usuario']) {
                                    $nombreDEV = $u['NOMBRE'];
                                    break;
                                }else{
                                    $nombreDEV="Sin asignar";
                                }
                            }
                            echo htmlspecialchars($nombreDEV);
                            ?>
                        </td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadQA', $permisos)):  ?>
                    <tr><th>QA responsable</th>
                        <td>
                            <select name="nuevo_QA" class="pixel-select" required>
                                <?php
                                
                                foreach ($QA as $q): ?>
                                    <option value="<?= htmlspecialchars($q['USUARIO']) ?>"<?= ($q['USUARIO'] == $actividad['Usuario']) ? ' selected' : '' ?>><?= htmlspecialchars($q['NOMBRE']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>QA responsable</th><td>
                            <?php
                            $nombreQA = '';
                            foreach ($QA as $q) {
                                if ($q['USUARIO'] == $actividad['responQA']) {
                                    $nombreQA = $q['NOMBRE'];
                                    break;
                                }else{
                                    $nombreQA="Sin asignar";
                                }
                            }
                            echo htmlspecialchars($nombreQA);
                            ?>
                        </td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Cliente</th>
                        <td>
                            <select name="nuevo_cliente" class="pixel-select" required>
                                <option value="">Selecciona...</option>
                                <?php
                                
                                foreach ($clientes as $c): ?>
                                    <option value="<?= htmlspecialchars($c['ClienteID']) ?>"<?= ($c['ClienteID'] == $actividad['ClienteID']) ? ' selected' : '' ?>><?= htmlspecialchars($c['Nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Cliente</th><td><?= htmlspecialchars($actividad['NombreCliente']) ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Tipo</th>
                        <td>
                            <select name="nuevo_tipo" class="pixel-select" style="min-width:200px;">
                                <option value="ticket"<?= $actividad['TipoActividad']==='ticket'?' selected':''; ?>>Ticket</option>
                                <option value="requerimiento"<?= $actividad['TipoActividad']==='requerimiento'?' selected':''; ?>>Requerimiento</option>
                                <option value="otro"<?= $actividad['TipoActividad']==='otro'?' selected':''; ?>>Otro</option>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Tipo</th><td><?= htmlspecialchars($actividad['TipoActividad'] ?? '') ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Nombre actividad</th>
                        <td>
                            <input type="text" name="nuevo_nombre" class="pixel-select" maxlength="255" value="<?= htmlspecialchars($actividad['Descripcion']) ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Nombre actividad</th><td><?= htmlspecialchars($actividad['Descripcion'] ?? '') ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadQA', $permisos)):  ?>
                    <tr><th>Grado de pruebas</th>
                        <td>
                            <select name="pruebas" class="pixel-select" required>
                                <option value="Smoke test" <?= ($actividad['pruebas'] == 'Smoke test' ? 'selected' : '') ?>>Smoke test</option>
                                <option value="Happy Path" <?= ($actividad['pruebas'] == 'Happy Path' ? 'selected' : '') ?>>Happy Path</option>
                                <option value="Negativas" <?= ($actividad['pruebas'] == 'Negativas' ? 'selected' : '') ?>>Negativas</option>
                                <option value="Regresion" <?= ($actividad['pruebas'] == 'Regresion' ? 'selected' : '') ?>>Regresión</option>
                                <option value="UX/UI" <?= ($actividad['pruebas'] == 'UX/UI' ? 'selected' : '') ?>>UX/UI</option>
                            </select>
                        </td>

                    </tr>
                <?php else: ?>
                    <tr><th>Grado de pruebas</th><td><?= htmlspecialchars($actividad['pruebas'] ?? 'Pendiente') ?>
                <?php endif; ?>

                    <tr><th>Estatus</th><td><?= htmlspecialchars($actividad['Estatus'] ?? 'N/A') ?></td></tr>
                    <tr><th>% Calculado DEV</th><td><?= htmlspecialchars($actividad['PorcentajeDinamico'] ?? 'N/A') ?></td></tr>

                <?php if (in_array('EditarActividadDEV', $permisos) && empty($actividad['DteEntregado'])):  ?>
                    <tr><th>% Real DEV</th>
                        <td>
                            <input type="number" name="nuevo_porcentajereal" class="pixel-select" min="0" max="100" step="1" value="<?= htmlspecialchars($actividad['PorcentajeReal'] ?? '') ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>% Real DEV</th><td><?= htmlspecialchars($actividad['PorcentajeReal'] ?? '') ?>
                <?php endif; ?>

                    <tr><th>Cumple</th><td><?= htmlspecialchars($actividad['Cumple'] ?? 'N/A') ?></td></tr>

                <!-- VALIDAR INICIO CONTRA FIN -->
                <?php if (in_array('EditarActividadDEV', $permisos)):  ?>
                    <tr><th>Estimación desarrollo inicio</th>
                        <td>
                            <input type="date" name="nuevo_dteini" class="pixel-select" value="<?= $actividad['DteIni'] ? date('Y-m-d', strtotime($actividad['DteIni'])) : '' ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Estimación desarrollo inicio</th><td><?= $actividad['DteIni'] ? date('Y-m-d', strtotime($actividad['DteIni'])) : 'Pendiente' ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadDEV', $permisos)):  ?>
                    <tr><th>Estimación desarrollo fin</th>
                        <td>
                            <input type="date" name="nuevo_dtevenc" class="pixel-select" value="<?= $actividad['DteVencimiento'] ? date('Y-m-d', strtotime($actividad['DteVencimiento'])) : '' ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Estimación desarrollo fin</th><td><?= $actividad['DteVencimiento'] ? date('Y-m-d', strtotime($actividad['DteVencimiento'])) : 'Pendiente' ?>
                <?php endif; ?>

                    <!-- Parte de QA -->
                    <tr><th>% Calculado QA</th><td><?= htmlspecialchars($actividad['PorcentajeDinamicoQA'] ?? 'N/A') ?></td></tr>
                <?php if (in_array('EditarActividadQA', $permisos)):  ?>
                    <tr><th>% Real QA</th>
                        <td>
                            <input type="number" name="nuevo_porcentajerealQA" class="pixel-select" min="0" max="100" step="1" value="<?= htmlspecialchars($actividad['PorcentajeRealQA'] ?? '') ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>% Real QA</th><td><?= htmlspecialchars($actividad['PorcentajeRealQA'] ?? '') ?></td>
                <?php endif; ?>

                    <tr><th>Cumple QA</th><td><?= htmlspecialchars($actividad['CumpleQA'] ?? 'N/A') ?></td></tr>

                <?php if (in_array('EditarActividadQA', $permisos)):  ?>
                    <tr><th>Estimación QA inicio</th>
                        <td>
                            <input type="date" name="nuevo_dteiniQA" class="pixel-select" value="<?= $actividad['DteIniQA'] ? date('Y-m-d', strtotime($actividad['DteIniQA'])) : '' ?>">
                        </td>
                    </tr>
                <?php else: ?>

                    <tr><th>Estimación QA inicio</th><td><?=$actividad['DteIniQA'] ? date('Y-m-d', strtotime($actividad['DteIniQA'])) : 'Pendiente' ?></td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadQA', $permisos)):  ?>
                    <tr><th>Estimación QA fin</th>
                        <td>
                            <input type="date" name="nuevo_dtevencQA" class="pixel-select" value="<?= $actividad['DteFinQA'] ? date('Y-m-d', strtotime($actividad['DteFinQA'])) : '' ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Estimación QA fin</th><td><?= $actividad['DteFinQA'] ? date('Y-m-d', strtotime($actividad['DteFinQA'])) : 'Pendiente' ?></td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadDEV', $permisos)):  ?>
                    <tr><th>Entregado a QA</th><td>
                        <label style="display:flex;align-items:center;gap:8px;">
                            <input type="checkbox" name="check_entregado" value="1" <?= !empty($actividad['DteEntregado']) ? 'checked disabled' : '' ?> onclick="if(!this.checked)return false;return confirm('¿Marcar como entregado?');">
                            <span><?= !empty($actividad['DteEntregado']) ? 'Entregado' : 'Marcar como entregado' ?></span>
                            <?php if (!empty($actividad['DteEntregado'])): ?>
                                <span style="margin-left:8px;">(<?= fecha_dmy($actividad['DteEntregado']) ?>)</span>
                            <?php endif; ?>
                        </label>
                    </td></tr>
                <?php else: ?>
                    <?php if (!empty($actividad[0]['DteEntregado'])): ?>
                        <tr><th>Entregado a QA</th><td>Entregado</td>
                    <?php else: ?>
                        <tr><th>Entregado a QA</th><td>Pendiente</td>
                    <?php endif; ?>
                <?php endif; ?>

                    <tr><th>Regresos</th><td>
                        <label style="display:flex;align-items:center;gap:8px;">
                            <a class="pixel-select" href="regresos.php?id=<?= urlencode($actividad['ActividadID']) ?>">Visualizar regresos</a>
                        </label>
                    </td></tr>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Fecha cliente</th>
                        <td>
                            <input type="date" name="nuevo_dtecliente" class="pixel-select" value="<?= $actividad['DteCliente'] ? date('Y-m-d', strtotime($actividad['DteCliente'])) : '' ?>">
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>Fecha cliente</th><td><?=$actividad['DteCliente'] ? date('Y-m-d', strtotime($actividad['DteCliente'])) : 'Pendiente' ?></td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos) || in_array('EditarActividadDEV', $permisos) || in_array('EditarActividadQA', $permisos)):  ?>    
                    <!-- PENDIENTE EN AREA -->
                    <tr><th>En área</th>
                        <td>
                            <select name="nuevo_enarea" class="pixel-select" onchange="return confirm('Por favor agregue el motivo de cambio de area en la seccion de comentarios');">
                                <option value="1"<?= ($actividad['EnArea'] == 1 ? ' selected' : '')?>>Cerrada/Sin asignar</option>
                                <option value="2"<?= ($actividad['EnArea'] == 2 ? ' selected' : '') ?>>Desarrollo</option>
                                <option value="3"<?= ($actividad['EnArea'] == 3 ? ' selected' : '') ?>>QA</option>
                                <option value="4"<?= ($actividad['EnArea'] == 4 ? ' selected' : '') ?>>Proyectos</option>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><th>En área</th><td><?= htmlspecialchars($actividad['NombreArea'] ?? '') ?>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos)):  ?>
                    <tr><th>Fecha cierre</th><td>
                        <label style="display:flex;align-items:center;gap:8px;">
                            <input type="checkbox" name="check_cierre" value="1" <?= !empty($actividad['DteCierre']) ? 'checked disabled' : '' ?> onclick="if(!this.checked)return false;return confirm('¿Marcar como cerrada?');">
                            <span><?= !empty($actividad['DteCierre']) ? 'Cerrada' : 'Marcar como cerrada' ?></span>
                            <?php if (!empty($actividad['DteCierre'])): ?>
                                <span style="margin-left:8px;">(<?= fecha_dmy($actividad['DteCierre']) ?>)</span>
                            <?php endif; ?>
                        </label>
                    </td></tr>
                </table>
                <?php else: ?>
                    <tr><th>Fecha cierre</th><td><?= $actividad['DteCierre'] ? date('Y-m-d', strtotime($actividad['DteCierre'])) : 'Pendiente' ?></td>
                <?php endif; ?>

                <?php if (in_array('EditarActividadPROY', $permisos) || in_array('EditarActividadDEV', $permisos) || in_array('EditarActividadQA', $permisos)):  ?>
                    <div style="text-align:center;">
                        <button type="submit" name="guardar_todo" class="pixel-select" style="background:linear-gradient(90deg,#415a77,#1b263b);color:#fff;padding:10px 36px;margin-bottom:24px;border-radius:8px;font-size:1.1rem;font-weight:bold;box-shadow:0 2px 8px #0003;transition:transform .1s;letter-spacing:1px;cursor:pointer;outline:none;border:none;">
                            💾 Guardar cambios
                        </button>
                    </div>
                <?php endif; ?>
                </form>            
            <?php endif; ?>
        </table>
        
        <h2 style="margin-top:30px;">Comentarios</h2>
        <form method="post" style="margin-bottom:18px;display:flex;gap:8px;align-items:end;">
            <textarea name="comentario" class="pixel-select" style="width:100%;min-height:40px;resize:vertical;" placeholder="Agregar comentario..."></textarea>
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff;">Agregar</button>
        </form>
        <table class="pixel-table historial-table">
            <thead><tr><th>Comentario</th><th>Usuario</th><th>Fecha</th></tr></thead>
            <tbody>
            <?php foreach ($comentarios as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['Comentario']) ?></td>
                    <td><?= htmlspecialchars($c['Usuario']) ?></td>
                    <td><?= fecha_dmy_hm($c['FechaComentario'] ?? null) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h2 style="margin-top:30px;">Historial de actividad</h2>
        <table class="pixel-table historial-table">
            <thead><tr><th>ID cambio</th><th>Campo modificado</th><th>Valor anterior</th><th>Nuevo valor</th><th>Modificado por:</th><th>Fecha del cambio</th></tr></thead>
            <tbody>
                <?php if (!$actividad_hist) {
                    $actividad_hist = [];
                }
                if (empty($actividad_hist)) {
                    echo '<tr><td colspan="6" style="text-align:center;">No hay historial de cambios para esta actividad.</td></tr>';
                } else {
                    foreach ($actividad_hist as $hist): ?>
                    <?php
                    $areas = [
                        1 => "Análisis",
                        2 => "Desarrollo",
                        3 => "QA",
                        4 => "Producción"
                    ];

                    $campo = $hist['CampoModificado'];
                    $valorAnterior = $hist['ValorAnterior'];
                    $valorNuevo = $hist['ValorNuevo'];

                    if ($campo === "Área") {
                        $valorAnterior = $areas[$valorAnterior] ?? $valorAnterior;
                        $valorNuevo = $areas[$valorNuevo] ?? $valorNuevo;
                    }
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($hist['HistorialID']) ? $hist['HistorialID'] : 'N/A'?></td>
                            <td><?=$campo !== null ? htmlspecialchars($campo) : 'N/A' ?></td>
                            <td><?=$valorAnterior !== null ? htmlspecialchars($valorAnterior) : 'N/A' ?></td>
                            <td><?= $valorNuevo !== null ? htmlspecialchars($valorNuevo) : 'N/A' ?></td>
                            <td><?= htmlspecialchars($hist['UsuarioModifico'] ? $hist['UsuarioModifico'] : 'N/A') ?></td>
                            <td><?= fecha_dmy_hm($hist['FechaCambio'] ?? null) ?></td>
                        </tr>
                    <?php endforeach;
                } ?>
            </tbody>
        </table>
    </div>
</body>
</html>