<?php
session_start();

//Linea que llama a la funcion para verificar permisos
 require_once 'funciones.php';
 
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}

//Se llama a la funcion para dar permisos y se le pregunta si el usuario tiene el permiso
verificarPermiso('AgregarClientes');

require_once 'actividades_sp.php';
$id = $_GET['id'] ?? null;
$cliente = [
    'Nombre' => '',
    'Habilitado' => 1
];
if ($id) {
    $res = ejecutar_sp_actividades(['V_BANDERA' => '3', 'ClienteID' => $id]);
    if ($res && count($res) > 0) {
        $cliente = $res[0];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $habilitado = isset($_POST['habilitado']) ? 1 : 0;
    $modificadoPor = $_SESSION['usuario_info']['usuario'];
    if ($id) {
        ejecutar_sp_actividades([
            'V_BANDERA' => '2',
            'ClienteID' => $id,
            'NombreCliente' => $nombre,
            'Habilitado' => $habilitado,
            'ModificadoPor' => $modificadoPor
        ]);
    } else {
        ejecutar_sp_actividades([
            'V_BANDERA' => '1',
            'NombreCliente' => $nombre,
            'ModificadoPor' => $modificadoPor
        ]);
    }
    header('Location: clientes.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $id ? 'Editar' : 'Nuevo' ?> Cliente</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:500px;">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🏢</span> <?= $id ? 'Editar' : 'Nuevo' ?> Cliente</h1>
        <form method="post" style="display:flex; flex-direction:column; gap:18px;">
            <label>Nombre:
                <input name="nombre" required value="<?= htmlspecialchars($cliente['Nombre']) ?>" class="pixel-select">
            </label>
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="habilitado" <?= $cliente['Habilitado'] ? 'checked' : '' ?> style="width:18px;height:18px;"> Habilitado
            </label>
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff; margin-top:10px;">
                <?= $id ? 'Guardar cambios' : 'Agregar' ?>
            </button>
        </form>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="clientes.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>
