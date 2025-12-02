<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';
require_once '../conexion.php';
require_once 'funciones.php';
$clientes = ejecutar_sp_actividades(['V_BANDERA' => '3']);

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

//Para validar lo el ID
// Para la validacion del ID del cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['ClienteID']) || !ctype_digit($_POST['ClienteID']) || (int)$_POST['ClienteID'] <= 0) {
        header("Location: clientes.php");
        exit;
    }
    $ClienteID = (int)$_POST['ClienteID'];

    // Verificar si el rol existe en la base de datos
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Clientes WHERE ClienteID = ?");
    $stmt->execute([$ClienteID]);
    $existeCliente = $stmt->fetchColumn();

    if (!$existeCliente) {
        // Si no existe, redirige
        header("Location: clientes.php");
        exit;
    }
} else {
    if (!isset($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] <= 0) {
        header("Location: clientes.php");
        exit;
    }
    $ClienteID = (int)$_GET['id'];
    // Verificar si el rol existe en la base de datos
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Clientes WHERE ClienteID = ?");
    $stmt->execute([$ClienteID]);
    $existeCliente = $stmt->fetchColumn();

    if (!$existeCliente) {
        // Si no existe, redirige
        header("Location: clientes.php");
        exit;
    }
}

 $ClienteID = isset($_GET['id']) ? (int) $_GET['id'] : 0;

//Para extraer el nombre del cliente que estamos editando
$sql_nombre = "SELECT Nombre FROM clientes WHERE ClienteID = :idCliente";
$stmt_nombre = $pdo->prepare($sql_nombre);
$stmt_nombre->execute([':idCliente' => $ClienteID]);
$nombre_cliente = $stmt_nombre->fetchColumn();

try {
    // Preparar SP
    $stmt = $pdo->prepare("EXEC SP_GESTIONAR_HALLAZGOS @bandera = 3, @ClienteID = :clienteID");
    $stmt->bindParam(':clienteID', $ClienteID, PDO::PARAM_INT);
    $stmt->execute();
    $hallazgos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al consultar hallazgos: " . $e->getMessage();
    exit;
}

//Procesar el formulario de nuevo hallazgo

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['descripcion'])) {
    // Suponiendo que tienes estos valores disponibles
    $ClienteID = (int) $ClienteID; // ya lo tienes cargado previamente
    $descripcion = trim($_POST['descripcion']);
    $estatus = isset($_POST['resDev']) ? (int) $_POST['resDev'] : 0;
    $fecha = !empty($_POST['nuevo_dteini']) ? $_POST['nuevo_dteini'] : date('Y-m-d');

    if ($ClienteID > 0 && $descripcion !== '') {
        try {
            $stmt = $pdo->prepare("EXEC SP_GESTIONAR_HALLAZGOS 
                @bandera = 1,
                @ClienteID = :clienteID,
                @descripcion = :descripcion,
                @estatus = :estatus,
                @fecha = :fecha
            ");

            $stmt->bindParam(':clienteID', $ClienteID, PDO::PARAM_INT);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->bindParam(':estatus', $estatus, PDO::PARAM_INT);
            $stmt->bindParam(':fecha', $fecha, PDO::PARAM_STR);

            $stmt->execute();

            // Redirigir para evitar reenvío del formulario al recargar
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        } catch (PDOException $e) {
            echo "Error al insertar hallazgo: " . $e->getMessage();
        }
    } else {
        echo "<p style='color:red;'>Debe completar todos los campos requeridos.</p>";
    }
}

//Procesar el checkbox de estatus
if ($_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['idHallazgo']) && ctype_digit($_POST['idHallazgo'])
    && isset($_POST['ClienteID']) && ctype_digit($_POST['ClienteID'])) {
    
    $idHallazgo = (int) $_POST['idHallazgo'];
    $ClienteID  = (int) $_POST['ClienteID'];

    if ($idHallazgo > 0 && $ClienteID > 0) {
        try {
            $stmt = $pdo->prepare("
                EXEC SP_GESTIONAR_HALLAZGOS 
                    @bandera = 2, 
                    @idHallazgo = :id, 
                    @estatus = :estatus
            ");

            $estatus = 1;
            $stmt->bindParam(':id', $idHallazgo, PDO::PARAM_INT);
            $stmt->bindParam(':estatus', $estatus, PDO::PARAM_INT);
            $stmt->execute();

            $_SESSION['mensaje'] = '<div style="background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding:00px; border-radius: 10px; margin-bottom:5px">✅ Hallazgo completado!</div>';
            header("Location: hallazgos.php?id={$ClienteID}");
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensaje'] = '<div class="flash-message error">❌ Error al actualizar</div>';
            header("Location: hallazgos.php?id={$ClienteID}");
            exit;
        }
    } else {
        // Si algo viene mal, redirigimos a clientes
        $_SESSION['mensaje'] = '<div class="flash-message error">❌ Datos inválidos</div>';
        header("Location: clientes.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Hallazgos</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
    <style>.opciones-main{display:flex;gap:18px;justify-content:center;margin-bottom:24px;}</style>
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" >
        <h1><span class="icon emoji-3d" style="font-size:2rem;">📝</span> Hallazgos para el cliente: <?php echo $nombre_cliente;?> </h1>

        <?php if (in_array('RegistrarHallazgos', $_SESSION['permisos'])):  ?>
            <div style="text-align:center;margin-bottom:24px;">
                <button type="button" class="pixel-select" style="background:#415a77;color:#fff;" onclick="mostrarFormulario()">Nuevo hallazgo</button>
            </div>
        <?php endif; ?>

            <?php 
        //Para el mensaje de estado del guardado de datos
            if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['mensaje'] ?>
                </div>
                <?php
                unset($_SESSION['mensaje']);
            endif;
            ?>

        <form method="post" >
            <div id="formulario-hallazgo" style="display:none;">
                <div style="display:flex;gap:18px;justify-content:center;margin-bottom:24px;">
                    <label>Estatus:
                        <select name="resDev" class="pixel-select" required>
                            <option value="">Selecciona...</option>
                            <option value="1">Completo</option>
                            <option value="0">Pendiente</option>
                        </select>
                    </label>
                    <label>Fecha:
                        <input type="date" name="nuevo_dteini" class="pixel-select" value="<?= date('Y-m-d') ?>">
                    </label>
                </div>

                <div style="display:flex;justify-content:center;margin-bottom:24px;">
                    <label style="width:70%;">Hallazgo: </label>
                </div>

                <div style="display:flex;justify-content:center;margin-bottom:24px;">
                    <textarea name="descripcion" class="pixel-select" style="width:70%;min-height:40px;resize:vertical;" placeholder="Agregar descripción..."></textarea>  
                </div>

                <input type="hidden" name="ClienteID" value="<?= $ClienteID ?>">

                <div style="display:flex;gap:18px;justify-content:center;margin-bottom:24px;">
                    <button type="submit" class="pixel-select" style="background:#52f25d;color:#222;">Registrar hallazgo</button>
                </div>
            </div>
        </form>

        <table class="pixel-table historial-table">
            <thead>
                <tr>
                    <th>Hallazgo encontrado</th>
                    <th>Estatus</th>
                    <th>Fecha</th>
                    <th>Completar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($hallazgos)): ?>
                    <tr>
                        <td colspan="4">No hay hallazgos para este cliente.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($hallazgos as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars($h['descripcion']) ?></td>
                            <td><?= $h['estatus'] ? 'Completo' : 'Pendiente' ?></td>
                            <td><?= date('d/m/Y', strtotime($h['fecha'])) ?></td>
                            <td>
                                <form method="post" action="hallazgos.php" style="display:inline;">
                                    <input type="hidden" name="idHallazgo" value="<?= $h['idHallazgo'] ?>">
                                    <input type="hidden" name="ClienteID" value="<?= $ClienteID ?>">
                                    <button type="submit" class="pixel-select" <?= $h['estatus'] ? 'disabled' : '' ?>>
                                        ✅ Completar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="clientes.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>

    <script>
        function mostrarFormulario() {
            document.getElementById('formulario-hallazgo').style.display = 'block';
        }
    </script> 
</body>
</html>
