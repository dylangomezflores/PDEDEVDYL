<?php
session_start();
require_once 'conexion.php';


if (!isset($_SESSION['usuario_info'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol']) || $_SESSION['usuario_info']['rol'] != "1") {
    header('Location: inicio.php');
    exit;
}

$mensaje = '';
$id = '';

// Eliminar anuncio si se envió el formulario de eliminar
if (isset($_POST['eliminar']) && isset($_POST['id_eliminar'])) {
    $id = trim($_POST['id_eliminar']);
    if ($id !== '') {
        $sql = "EXEC SP_ANUNCIOS @BANDERA = :bandera, @P_ID = :id";
        $bandera = 3;
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':bandera', $bandera, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        if ($result && isset($result['MSG']) && $result['MSG'] === 'OK') {
            $mensaje = 'Anuncio eliminado correctamente.';
        } else {
            $mensaje = 'Ha ocurrido un error al eliminar.';
        }
    } else {
        $mensaje = 'Debes ingresar un ID para eliminar.';
    }
}

// Guardar anuncio si se envió el formulario de guardar
if (isset($_POST['guardar'])) {
    $id = trim($_POST['id'] ?? '');
    $b64 = '';
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $img_data = file_get_contents($_FILES['imagen']['tmp_name']);
        $b64 = base64_encode($img_data);
    }
    if ($id !== '' && $b64 !== '') {
        $sql = "EXEC SP_ANUNCIOS @BANDERA = :bandera, @P_ID = :id, @P_B64 = :b64";
        $bandera = 2;
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':bandera', $bandera, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':b64', $b64, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        if ($result && isset($result['MSG']) && $result['MSG'] === 'OK') {
            $mensaje = 'Anuncio actualizado correctamente.';
        } else {
            $mensaje = 'Ha ocurrido un error.';
        }
    } else {
        $mensaje = 'Debes ingresar un ID y seleccionar una imagen.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Anuncios</title>
    <style>
        body { background: #111; color: #fff; font-family: sans-serif; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100vh; }
        form { background: #222; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 32px rgba(0,0,0,0.2); display: flex; align-items: center; gap: 1rem; }
        input, button { margin: 0.5rem 0; padding: 0.5rem; border-radius: 5px; border: none; }
        input[type="number"] { width: 80px; }
        .mensaje { margin-top: 1rem; color: #0f0; }
    </style>
</head>
<body>
    <h2>Editar/Agregar Anuncio</h2>
    <form method="POST" enctype="multipart/form-data">
        <div>
            <label>ID del anuncio:</label><br>
            <input type="number" name="id" required value="<?= htmlspecialchars($id) ?>">
        </div>
        <div>
            <label>Imagen (PNG/JPG):</label><br>
            <input type="file" name="imagen" accept="image/*" required>
        </div>
        <div>
            <button type="submit" name="guardar" value="1">Guardar</button>
        </div>
    </form>
    <form method="POST" style="margin-top:1rem;">
        <div>
            <label>ID del anuncio a eliminar:</label><br>
            <input type="number" name="id_eliminar" required>
        </div>
        <div>
            <button type="submit" name="eliminar" value="1" style="background: #c00; color: #fff;">Eliminar</button>
        </div>
    </form>

    <?php if ($mensaje): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>
</body>
</html>
