<?php
// usuarios.php
session_start();
require_once 'conexion.php'; // Incluir el archivo de conexión a la BD

require_once 'desarrollo/funciones.php';

//Para la parte de extraer los roles y se presenten en la tabla
$roles_disponibles = [];
$roles_map = [];
try {
    $sql = "EXEC SP_GESTIONAR_ROLES @BANDERA = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($roles as $rol) {
            $roles_map[$rol['idRol']] = $rol['nombreRol'];
        }

} catch (PDOException $e) {
    error_log("Error obteniendo roles: " . $e->getMessage());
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

//Se llama a la funcion para dar permisos y se le pregunta si el usuario tiene el permiso
verificarPermiso2('EditarUsuarios');

$nombre_usuario_sesion = htmlspecialchars($_SESSION['usuario_info']['nombre']);
// Convertir a mayúsculas el usuario actual para evitar problemas de coincidencia
$login_usuario_actual_sesion = strtoupper($_SESSION['usuario_info']['usuario']); 

$mensaje_flash = null; // Inicializar como null

if (isset($_SESSION['flash_message'])) {
    $mensaje_flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']); // Limpiar el mensaje para que no se muestre de nuevo
}

// --- Lógica para cambiar estatus directamente desde el grid (usando Bandera 5 del SP) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'cambiar_estatus_usuario') {
    // Convertir a mayúsculas el usuario a cambiar para evitar problemas de coincidencia
    $usuario_a_cambiar = strtoupper(trim(filter_input(INPUT_POST, 'usuario_login_estatus', FILTER_UNSAFE_RAW)));
    $nuevo_estatus = filter_input(INPUT_POST, 'nuevo_estatus', FILTER_VALIDATE_INT);

    // Impedir cambiar el estatus del propio usuario
    if ($usuario_a_cambiar === $login_usuario_actual_sesion) {
        $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => 'No puede cambiar su propio estatus.'];
    } elseif ($usuario_a_cambiar && ($nuevo_estatus === 0 || $nuevo_estatus === 1)) {
        try {
            $stmt = $pdo->prepare("EXEC SP_GESTIONAR_USUARIOS @P_BANDERA = 5, @P_USUARIO_ACTUAL = :usuario_actual, @P_CONTRASENA_NUEVA = NULL, @P_NOMBRE_NUEVO = NULL, @P_ROL_NUEVO = NULL, @P_ESTATUS_NUEVO = :estatus_nuevo, @P_EMAIL_NUEVO = NULL, @P_DIAS_TRABAJA_NUEVO = NULL");
            $stmt->bindParam(':usuario_actual', $usuario_a_cambiar, PDO::PARAM_STR);
            $stmt->bindParam(':estatus_nuevo', $nuevo_estatus, PDO::PARAM_INT);
            $stmt->execute();
            $resultado_sp = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if ($resultado_sp && $resultado_sp['RESULTADO'] == 'OK') {
                $_SESSION['flash_message'] = ['tipo' => 'success', 'texto' => $resultado_sp['MENSAJE']];
            } else {
                $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => $resultado_sp['MENSAJE'] ?? 'Error al actualizar el estatus del usuario.'];
            }
        } catch (PDOException $e) {
            error_log("Error en SP_GESTIONAR_USUARIOS (cambiar estatus): " . $e->getMessage());
            $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => 'Error de base de datos al cambiar estatus del usuario.'];
        }
    } else {
        $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => 'Datos inválidos para cambiar el estatus.'];
    }
    header('Location: usuarios.php'); // Recargar la página para ver cambios
    exit;
}


// --- Obtener listado de usuarios ---
$usuarios_lista = [];
try {
    $stmt_usuarios = $pdo->prepare("EXEC SP_GESTIONAR_USUARIOS @P_BANDERA = 1, @P_USUARIO_ACTUAL = NULL, @P_CONTRASENA_NUEVA = NULL, @P_NOMBRE_NUEVO = NULL, @P_ROL_NUEVO = NULL, @P_ESTATUS_NUEVO = NULL, @P_EMAIL_NUEVO = NULL, @P_DIAS_TRABAJA_NUEVO = NULL");
    $stmt_usuarios->execute();
    $usuarios_lista = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
    $stmt_usuarios->closeCursor();
} catch (PDOException $e) {
    error_log("Error en SP_GESTIONAR_USUARIOS (obtener listado): " . $e->getMessage());
    // Asignar solo si $mensaje_flash es null (para no sobrescribir un mensaje de sesión)
    if ($mensaje_flash === null) {
        $mensaje_flash = ['tipo' => 'error', 'texto' => 'Error al cargar la lista de usuarios. Contacte al administrador.'];
    }
}

$permisos = $_SESSION['permisos'] ?? [];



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
        <div class="nav-links">
            <a href="inicio.php">🏠 Volver al Inicio</a>
        </div>
        <div class="header">
            <h1>Gestión de Usuarios</h1>
            <a href="editarusuarios.php" class="btn btn-primary">➕ Registrar Nuevo Usuario</a>
            <?php if (in_array('GestionarRoles', $permisos)):  ?>
                <a href="gestionar_roles.php" class="btn btn-primary">⚙️ Gestionar Roles</a>
            <?php endif; ?>
        </div>

        <?php if ($mensaje_flash && is_array($mensaje_flash) && !empty($mensaje_flash['texto'])): ?>
            <div class="flash-message <?= htmlspecialchars($mensaje_flash['tipo']) ?>">
                <?= htmlspecialchars($mensaje_flash['texto']) ?>
            </div>
        <?php endif; ?>


        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Usuario (Login)</th>
                        <th>Nombre Completo</th>
                        <th>Rol</th>
                        <th>Estatus</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usuarios_lista) > 0): ?>
                        <?php foreach ($usuarios_lista as $usuario_item): ?>
                            <tr>
                                <td><?= htmlspecialchars($usuario_item['USUARIO']) ?></td>
                                <td><?= htmlspecialchars($usuario_item['NOMBRE']) ?></td>
                                <td>
                                    <?php 
                                    //Mostrar los roles 
                                    
                                    $id_rol = $usuario_item['ROL'];
                                    $rol_texto = $id_rol;

                                    $rol_clase_css = '';
                                    if(isset($id_rol)) {
                                    if ($id_rol == "Administrador") $rol_clase_css = 'role-admin';
                                    elseif ($id_rol == "Desarrollador") $rol_clase_css = 'role-desarrollador';
                                    elseif ($id_rol == "Usuario") $rol_clase_css = 'role-user';
                                    }
                                    
                                    echo "<span class='$rol_clase_css'>" . htmlspecialchars($rol_texto) . "</span>";
                                    
                                    ?>
                                </td>
                                <td>
                                    <?php if ($usuario_item['ESTATUS'] == 1): ?>
                                        <span class="badge badge-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions-cell">
                                    <?php if ($usuario_item['USUARIO'] === $login_usuario_actual_sesion): ?>
                                        <span class="btn btn-warning btn-sm btn-disabled" title="No puede editar su propio usuario desde aquí.">✏️ Editar</span>
                                        <span class="btn btn-sm btn-disabled" title="No puede cambiar su propio estatus.">⛔ Desactivar</span>
                                        <?php else: ?>
                                        <a href="editarusuarios.php?usuario=<?= urlencode($usuario_item['USUARIO']) ?>" class="btn btn-warning btn-sm">✏️ Editar</a>
                                        <form action="usuarios.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="cambiar_estatus_usuario">
                                            <input type="hidden" name="usuario_login_estatus" value="<?= htmlspecialchars($usuario_item['USUARIO']) ?>">
                                            <?php if ($usuario_item['ESTATUS'] == 1): ?>
                                                <input type="hidden" name="nuevo_estatus" value="0">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Está seguro de inactivar a este usuario?');">⛔ Desactivar</button>
                                            <?php else: ?>
                                                <input type="hidden" name="nuevo_estatus" value="1">
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('¿Está seguro de activar a este usuario?');">✔️ Activar</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">No hay usuarios registrados por el momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>