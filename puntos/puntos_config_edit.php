<?php
session_start();
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: ../inicio.php');
    exit;
}

require_once 'puntos_sp.php';
require_once '../desarrollo/funciones.php';
require_once '../conexion.php';
verificarPermiso('ConfigPuntosEdit');

$premios = ejecutar_sp_movimientos(['v_bandera' => 4]);

//  echo '<pre>'; print_r($premios); echo '</pre>';

$msg = '';
$es_edicion = isset($_GET['id']);
$tipo = $_GET['tipo'] ?? '';
$id = $_GET['id'] ?? null;
$usuario = $_SESSION['usuario_info']['usuario'];
$datos = [
    'nombre' => '',
    'tipo' => $tipo,
    'puntos' => '',
    'cantidad_disponible' => '',
    'habilitado' => 1
];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM tipos_movimiento WHERE id = ?");
$stmt->execute([$id]);
$existeMov = $stmt->fetchColumn();


if ($tipo !== 'ingreso' && $tipo !== 'gasto') {
    header('Location: puntos_config.php');
    exit;
}
if ($es_edicion & !$existeMov ) {
    header('Location: puntos_config.php');
    exit;
}


if ($es_edicion && $id) {
    // Buscar datos actuales
    $bandera = $tipo === 'gasto' ? 14 : 15;
    $lista = ejecutar_sp_movimientos(['v_bandera' => $bandera]);
    foreach ($lista as $row) {
        if ($row['id'] == $id) {
            $datos = [
                'nombre' => $row['nombre'],
                'tipo' => $row['tipo'],
                'puntos' => $row['puntos'],
                'cantidad_disponible' => $row['cantidad_disponible'],
                'habilitado' => $row['habilitado']
            ];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    $puntos = intval($_POST['puntos'] ?? 0);
    $cantidad = isset($_POST['cantidad_disponible']) && $_POST['cantidad_disponible'] !== '' ? intval($_POST['cantidad_disponible']) : null;
    $habilitado = isset($_POST['habilitado']) ? 1 : 0;
    $id = $_POST['id'] ?? null;
    $v_imagen = $_POST['v_imagen'] ?? null;

    if ($id) {
        // Editar
        ejecutar_sp_movimientos([
            'v_bandera' => 7,
            'id_movimiento' => $id,
            'nombre' => $nombre,
            'tipo' => $tipo,
            'puntos' => $puntos,
            'cantidad_disponible' => $cantidad,
            'habilitado' => $habilitado,
            'realizado_por' => $usuario,
            'v_imagen' => $v_imagen
        ]);
        $msg = "Tipo de movimiento actualizado.";
    } else {
        // Agregar
        ejecutar_sp_movimientos([
            'v_bandera' => 6,
            'nombre' => $nombre,
            'tipo' => $tipo,
            'puntos' => $puntos,
            'cantidad_disponible' => $cantidad,
            'habilitado' => $habilitado,
            'realizado_por' => $usuario,
            'v_imagen' => $v_imagen
        ]);
        $msg = "Tipo de movimiento agregado.";
    }
    // Redirigir a la lista después de guardar
    header('Location: puntos_config.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $es_edicion ? 'Editar' : 'Agregar' ?> <?= $tipo === 'gasto' ? 'Premio' : 'Ingreso' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:520px;">
        <h1 style="margin-bottom:28px;"><span class="icon emoji-3d" style="font-size:2rem;">✏️</span> <?= $es_edicion ? 'Editar' : 'Agregar' ?> <?= $tipo === 'gasto' ? 'Premio' : 'Ingreso' ?></h1>
        <?php if ($msg): ?><div class="msg" style="color:#f9d857; text-align:center; margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="movForm" style="display:flex; flex-direction:column; gap:18px;">
            <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
            <?php if ($es_edicion): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
            <?php endif; ?>
            <label>Nombre:
                <input name="nombre" required value="<?= htmlspecialchars($datos['nombre']) ?>" class="pixel-select">
            </label>
            <label>Puntos:
                <input name="puntos" type="number" id="puntos" required value="<?= htmlspecialchars($datos['puntos']) ?>" class="pixel-select">
            </label>
            <?php if ($tipo === 'gasto'): ?>
                <label>Stock:
                    <input name="cantidad_disponible" type="number" value="<?= htmlspecialchars($datos['cantidad_disponible']) ?>" class="pixel-select">
                </label>
                <label>Imagen (máx 500KB):
                    <input type="file" name="imagen" id="imagen" accept="image/*" class="pixel-select">
                </label>
                    <div id="preview-container">
                        <!-- Imagen previa de la BD (si existe) -->
                        <?php if (!empty($row['imagen'])): ?>
                            <img id="preview-db" 
                                src="data:image/*;base64,<?= htmlspecialchars($row['imagen']) ?>" 
                                alt="Imagen guardada" 
                                style="max-width:100px; max-height:100px; border-radius:8px; margin-bottom:10px; object-fit:cover; box-shadow:0 2px 8px #0006;">
                        <?php endif ?>

                        <!-- Imagen seleccionada en input (oculta al inicio) -->
                        <img id="preview" 
                            src="" 
                            alt="Vista previa" 
                            style="max-width: 200px; display: none; margin-top:10px;">
                    </div>
            <?php endif; ?>
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="habilitado" <?= $datos['habilitado'] ? 'checked' : '' ?> style="width:18px;height:18px;"> Habilitado
            </label>
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff; margin-top:10px;">
                <?= $es_edicion ? 'Guardar cambios' : 'Agregar' ?>
            </button>
        </form>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="puntos_config.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
<script>
document.getElementById('movForm').addEventListener('submit', function(e) {
    var imgInput = document.getElementById('imagen');
    if (imgInput && imgInput.files.length > 0) {
        var file = imgInput.files[0];
        if (!file.type.startsWith('image/')) {
            alert('El archivo debe ser una imagen.');
            e.preventDefault();
            return false;
        }
        if (file.size > 500 * 1024) {
            alert('La imagen debe ser menor a 500KB.');
            e.preventDefault();
            return false;
        }
        var reader = new FileReader();
        reader.onload = function(ev) {
            var b64 = ev.target.result.split(',')[1];
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'v_imagen';
            hidden.value = b64;
            document.getElementById('movForm').appendChild(hidden);
            document.getElementById('movForm').submit();
        };
        reader.readAsDataURL(file);
        e.preventDefault();
        return false;
    }
});
</script>
<script>
document.getElementById("puntos").addEventListener("input", function () {
    this.value = this.value.replace(/[^0-9]/g, ""); // elimina todo lo que no sea número
});
</script>

<script>
    const input = document.getElementById('imagen');
    const preview = document.getElementById('preview');
    const previewDB = document.getElementById('preview-db'); // la que viene de la BD

    input.addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
            // Validar tamaño (máx 500KB)
            if (file.size > 500 * 1024) {
                alert("El archivo excede el tamaño máximo de 500KB.");
                this.value = ""; // resetear input
                preview.style.display = "none";
                if (previewDB) previewDB.style.display = "block"; // volver a mostrar la guardada
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = "block";
                if (previewDB) previewDB.style.display = "none"; // ocultar la de la BD
            };
            reader.readAsDataURL(file);
        } else {
            preview.style.display = "none";
            if (previewDB) previewDB.style.display = "block"; // volver a mostrar la de la BD si se deselecciona
        }
    });
</script>
</body>
</html>
