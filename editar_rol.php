<?php
// usuarios.php
session_start();
require_once 'conexion.php'; // Incluir el archivo de conexión a la BD
require_once 'desarrollo/funciones.php';

// Para la validacion del ID del rol
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['idRol']) || !ctype_digit($_POST['idRol']) || (int)$_POST['idRol'] <= 0) {
        header("Location: gestionar_roles.php");
        exit;
    }
    $idRol = (int)$_POST['idRol'];

    // Verificar si el rol existe en la base de datos
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM roles WHERE idRol = ?");
    $stmt->execute([$idRol]);
    $existeRol = $stmt->fetchColumn();

    //  echo "Rol actual: $existeRol";

    if (!$existeRol) {
        // Si no existe, redirige
        header("Location: gestionar_roles.php");
        exit;
    }
} else {
    if (!isset($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] <= 0) {
        header("Location: gestionar_roles.php");
        exit;
    }
    $idRol = (int)$_GET['id'];
    // Verificar si el rol existe en la base de datos
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM roles WHERE idRol = ?");
    $stmt->execute([$idRol]);
    $existeRol = $stmt->fetchColumn();

     //echo "Rol actual: $existeRol";

    if (!$existeRol) {
        // Si no existe, redirige
        header("Location: gestionar_roles.php");
        exit;
    }
}
// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['nombre'])) {
    // Si no está logueado, redirigir a la página de login
    header('Location: login.php');
    exit;
}
// Validar que el usuario tenga rol 1 (Administrador)
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

verificarPermiso2('AsignarPermisos');

$nombre_usuario_sesion = htmlspecialchars($_SESSION['usuario_info']['nombre']);
// Convertir a mayúsculas el usuario actual para evitar problemas de coincidencia
$login_usuario_actual_sesion = strtoupper($_SESSION['usuario_info']['usuario']); 

$mensaje_flash = null; // Inicializar como null

if (isset($_SESSION['flash_message'])) {
    $mensaje_flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']); // Limpiar el mensaje para que no se muestre de nuevo
}

//Logica para la edicion de roles
$idRol = isset($_GET['id']) ? intval($_GET['id']) : null;

// echo "Rol actual: $idRol";

//Para extraer el nombre del rol que estamos editando
$sql_nombre = "SELECT nombreRol FROM roles WHERE idRol = :idRol";
$stmt_nombre = $pdo->prepare($sql_nombre);
$stmt_nombre->execute([':idRol' => $idRol]);
$nombre_rol = $stmt_nombre->fetchColumn();

//Para extraer que perimsos estan asignados al rol
$sql_permisos = "EXEC SP_GESTIONAR_PERMISOS_ROL @BANDERA = 1, @IDROL = :idRol";
$stmt_permisos = $pdo->prepare($sql_permisos);
$stmt_permisos->execute([':idRol' => $idRol]);
$permisos = $stmt_permisos->fetchAll(PDO::FETCH_ASSOC);

// echo '<pre>'; print_r($nombre_rol); echo '</pre>';
//  echo '<pre>'; print_r($permisos); echo '</pre>';


//Para procesar el envio del formulario de edición de rol
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['accion'] === 'editar_rol_completo') {
    
    $idRol = $_POST['idRol'];
    $nuevoNombre = $_POST['nuevo_rol'];
    $permisosSeleccionados = isset($_POST['permisos']) ? $_POST['permisos'] : [];

    // 1. Actualizar el nombre del rol
    $stmtNombre = $pdo->prepare("EXEC SP_GESTIONAR_ROLES @BANDERA = 3, @IDROL = ?, @NOMBREROL = ?");
    $stmtNombre->execute([$idRol, $nuevoNombre]);

    if (!empty($permisosSeleccionados)) {
        // Convertimos a cadena separada por comas
        $listaPermisos = implode(',', $permisosSeleccionados);

        // Ejecutamos el SP para eliminar e insertar
        $stmtPermisos = $pdo->prepare("EXEC SP_GESTIONAR_PERMISOS_ROL @BANDERA = 2, @IDROL = ?, @PERMISOS_IDS = ?");
        $stmtPermisos->execute([$idRol, $listaPermisos]);
    } else {
        // No hay permisos seleccionados, solo eliminamos los actuales
        $stmtPermisos = $pdo->prepare("DELETE FROM rol_permiso WHERE idRol = ?");
        $stmtPermisos->execute([$idRol]);
    }

    // Mensaje de éxito
    $_SESSION['mensaje'] = '<div class="flash-message success">✅ Rol y permisos actualizados correctamente.</div>';
    header("Location: gestionar_roles.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif; background-color: #f4f7f6; color: #333;
            margin: 0; padding: 20px;
        }
        .container {
            max-width: 1000px; margin: 20px auto; padding: 20px;
            background-color: #fff; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee;
        }
        .header h1 {
            font-family: 'Fredoka One', cursive; color: #2ECC71;
            font-size: 2.5rem; margin: 0;
        }
        .btn {
            padding: 10px 15px; border-radius: 8px; text-decoration: none;
            font-weight: 600; cursor: pointer; border: none; transition: background-color 0.3s ease;
            display: inline-block; text-align: center;
        }
        .btn-sm { padding: 6px 10px; font-size: 0.9rem; }
        .btn-primary { background-color: #3498DB; color: white; }
        .btn-primary:hover { background-color: #2980B9; }
        .btn-success { background-color: #2ECC71; color: white; }
        .btn-success:hover { background-color: #27AE60; }
        .btn-warning { background-color: #f39c12; color: white; }
        .btn-warning:hover { background-color: #e67e22; }
        .btn-danger { background-color: #e74c3c; color: white; } /* Para Inactivar */
        .btn-danger:hover { background-color: #c0392b; }
        .btn-secondary { background-color: #bdc3c7; color: #2c3e50; } /* Para Activar */
        .btn-secondary:hover { background-color: #95a5a6; }
        .btn-disabled {
            background-color: #ccc;
            color: #666;
            cursor: not-allowed;
            pointer-events: none; /* Evita clics en elementos 'a' */
        }


        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; font-weight: 600; }
        tr:hover { background-color: #f9f9f9; }
        .actions-cell form, .actions-cell a, .actions-cell span { display: inline-block; margin-right: 5px; margin-bottom: 5px; }
        
        .badge { padding: 5px 10px; border-radius: 15px; font-size: 0.8em; font-weight: 600; }
        .badge-success { background-color: #2ECC71; color: white; } /* Activo */
        .badge-danger { background-color: #E74C3C; color: white; } /* Inactivo */
        
        .flash-message {
            padding: 15px; margin-bottom: 20px; border-radius: 8px; font-size: 1rem;
        }
        .flash-message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .flash-message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .no-data { text-align: center; padding: 20px; font-size: 1.2em; color: #777; }
        .nav-links { margin-bottom: 20px; }
        .nav-links a { margin-right: 15px; text-decoration: none; color: #3498DB; font-weight: 600; }
        .nav-links a:hover { text-decoration: underline; }
        .role-admin { color: #c0392b; font-weight: bold; }
        .role-desarrollador { color: #e67e22; }
        .role-user { color: #2980b9; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Editar Rol</h1>
            <a href="gestionar_roles.php" class="btn btn-primary">⬅️ Volver</a>
        </div>
        <!-- //Parte para editar el nombre del rol -->
        <form method="POST" action="editar_rol.php?idRol=<?= urlencode($idRol) ?>" style="margin-bottom: 20px;">

            <!-- Campo para editar el nombre del rol -->
            <div style="margin-bottom: 20px;">
                <label for="nuevo_rol">Editar nombre del rol:</label>
                <input type="text" id="nuevo_rol" name="nuevo_rol" placeholder="Nombre del rol"
                    value="<?= htmlspecialchars($nombre_rol) ?>" required
                    style="padding: 8px; width: 35rem; border-radius: 4px; border: 1px solid #000;">
            </div>

            <!-- Lista de permisos -->
            <h3>Permisos del Rol</h3>
            <?php foreach ($permisos as $permiso): ?>
                <div style="margin-bottom: 8px;">
                    <label>
                        <input type="checkbox"
                            name="permisos[]"
                            value="<?= htmlspecialchars($permiso['idPermiso']) ?>"
                            <?= $permiso['asignado'] == 1 ? 'checked' : '' ?>>
                        <?= htmlspecialchars($permiso['nombrePermiso']) ?>
                    </label>
                </div>
            <?php endforeach; ?>

            <!-- Campos ocultos -->
            <input type="hidden" name="accion" value="editar_rol_completo">
            <input type="hidden" name="idRol" value="<?= htmlspecialchars($idRol) ?>">
            

            <!-- Botón único -->
            <button type="submit" class="btn btn-success">💾 Guardar Cambios</button>
        </form>

    </div>
</body>
</html>