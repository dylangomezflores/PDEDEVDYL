<?php
session_start();

 //Linea que llama a la funcion para verificar permisos
 require_once 'funciones.php';

if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';
$clientes = ejecutar_sp_actividades(['V_BANDERA' => '3']);

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol']) ) {
    header('Location: inicio.php');
    exit;
}

$permisos = $_SESSION['permisos'] ?? [];
//Se llama a la funcion para dar permisos y se le pregunta si el usuario tiene el permiso
verificarPermiso('VerClientes');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Clientes</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🏢</span> Clientes</h1>
        <?php if (in_array('AgregarClientes', $permisos)):  ?>
        <div class="nav tilt-card" style="margin-bottom:24px;">
            <a href="clientes_edit.php"><span class="emoji-3d">➕</span> Nuevo Cliente</a>
        </div>
        <?php endif; ?>
        <table class="pixel-table historial-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Habilitado</th>
                    <th>Modificado por</th>
                    <th>Fecha modificación</th>
                    <th>Acción</th>
                    <th>Hallazgos</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['ClienteID']) ?></td>
                    <td><?= htmlspecialchars($c['Nombre']) ?></td>
                    <td><?= $c['Habilitado'] ? 'Sí' : 'No' ?></td>
                    <td><?= htmlspecialchars($c['ModificadoPor']) ?></td>
                    <td><?php
                        $fecha = $c['DteModificación'] ?? '';
                        if ($fecha && strtotime($fecha)) {
                            $dt = new DateTime($fecha);
                            echo $dt->format('d/m/Y H:i');
                        } else {
                            echo 'N/A';
                        }
                    ?></td>
                    <td><a class="pixel-select" style="background:#415a77;color:#fff;" href="clientes_edit.php?id=<?= urlencode($c['ClienteID']) ?>">Editar</a></td>
                    <td><a class="pixel-select" style="background:#415a77;color:#fff;" href="hallazgos.php?id=<?= urlencode($c['ClienteID']) ?>">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="index.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>