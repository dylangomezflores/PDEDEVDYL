<?php
// editarusuarios.php
session_start();
require_once 'conexion.php'; // Incluir el archivo de conexión a la BD

//Se extrae la abla rol paara el select
$roles_disponibles = [];

try {
    $sql = "EXEC SP_GESTIONAR_ROLES @BANDERA = 1"; // Bandera 1 = obtener roles
    $stmt = $pdo->query($sql);
    $roles_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener roles: " . $e->getMessage());
}





// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_info'])) {
    header('Location: login.php');
    exit;
}

// Redirigir a inicio.php si el usuario no tiene rol 1
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

$nombre_usuario_sesion = htmlspecialchars($_SESSION['usuario_info']['nombre']);
$mensaje_formulario = ''; // Para mensajes dentro del formulario
$datos_usuario_form = null; // Para almacenar datos del usuario si se está editando
$modo_edicion = false;
$usuario_login_editar = '';

// Mapa de días de la semana
$dias_semana_map = [
    1 => 'Lunes',
    2 => 'Martes',
    3 => 'Miércoles',
    4 => 'Jueves',
    5 => 'Viernes',
    6 => 'Sábado',
    7 => 'Domingo',
];

// --- Determinar si es modo edición o creación ---
if (isset($_GET['usuario']) && !empty($_GET['usuario'])) {
    $usuario_login_editar = trim($_GET['usuario']);
    $modo_edicion = true;
    try {
        $stmt = $pdo->prepare("EXEC SP_GESTIONAR_USUARIOS @P_BANDERA = 2, @P_USUARIO_ACTUAL = :usuario_actual, @P_CONTRASENA_NUEVA = NULL, @P_NOMBRE_NUEVO = NULL, @P_ROL_NUEVO = NULL, @P_ESTATUS_NUEVO = NULL, @P_EMAIL_NUEVO = NULL, @P_DIAS_TRABAJA_NUEVO = NULL");
        $stmt->bindParam(':usuario_actual', $usuario_login_editar, PDO::PARAM_STR);
        $stmt->execute();
        $datos_usuario_form = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!$datos_usuario_form || (isset($datos_usuario_form['RESULTADO']) && $datos_usuario_form['RESULTADO'] == 'ERROR')) {
            $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => $datos_usuario_form['MENSAJE'] ?? 'Usuario no encontrado o error al cargarlo.'];
            header('Location: usuarios.php');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Error en SP_GESTIONAR_USUARIOS (obtener para editar): " . $e->getMessage());
        $_SESSION['flash_message'] = ['tipo' => 'error', 'texto' => 'Error de BD al cargar el usuario para editar.'];
        header('Location: usuarios.php');
        exit;
    }
}

// --- Procesar el formulario (Guardar/Actualizar) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion_usuario'])) {
    $usuario_form = trim($_POST['usuario_login'] ?? '');
    $nombre_form = trim($_POST['nombre_completo'] ?? '');
    $contrasena_form = $_POST['contrasena'] ?? '';
    $confirmar_contrasena_form = $_POST['confirmar_contrasena'] ?? '';
    $rol_form = filter_input(INPUT_POST, 'rol', FILTER_VALIDATE_INT);
    $estatus_form = filter_input(INPUT_POST, 'estatus', FILTER_VALIDATE_INT);
    $email_form = trim($_POST['email'] ?? '');
    
    // Procesar días de trabajo desde checkboxes
    $dias_trabaja_array_form = $_POST['dias_trabaja_array'] ?? [];
    $dias_validos_seleccionados = [];
    foreach ($dias_trabaja_array_form as $dia_seleccionado) {
        if (array_key_exists((int)$dia_seleccionado, $dias_semana_map)) {
            $dias_validos_seleccionados[] = (int)$dia_seleccionado;
        }
    }
    sort($dias_validos_seleccionados); // Guardar en orden numérico (ej: 1,2,5)
    $dias_trabaja_form = implode(',', $dias_validos_seleccionados);


    $usuario_a_procesar = $modo_edicion ? $usuario_login_editar : $usuario_form;

    // Validaciones del lado del servidor
    if (empty($usuario_a_procesar)) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'El login del usuario no puede estar vacío.'];
    } elseif (empty($nombre_form)) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'El nombre completo es obligatorio.'];
    } elseif (empty($email_form)) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'El email es obligatorio.'];
    } elseif (!filter_var($email_form, FILTER_VALIDATE_EMAIL)) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'El formato del email no es válido.'];
    } elseif (strlen($dias_trabaja_form) > 50) { // Validar longitud de la cadena resultante
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'La selección de días de trabajo es demasiado larga (máx 50 caracteres).'];
    } elseif ($rol_form === false || $rol_form === null) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'Debe seleccionar un rol válido.'];
    } elseif ($estatus_form === null || !in_array($estatus_form, [0,1])) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'Debe seleccionar un estatus válido (Activo/Inactivo).'];
    } elseif (!$modo_edicion && empty($contrasena_form)) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'La contraseña es obligatoria para nuevos usuarios.'];
    } elseif (!empty($contrasena_form) && $contrasena_form !== $confirmar_contrasena_form) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'Las contraseñas no coinciden.'];
    } elseif (!empty($contrasena_form) && strlen($contrasena_form) < 6) {
        $mensaje_formulario = ['tipo' => 'error', 'texto' => 'La contraseña debe tener al menos 6 caracteres.'];
    }
     else {
        $param_contrasena_sp = ''; 
        if (!empty($contrasena_form)) {
            $param_contrasena_sp = password_hash($contrasena_form, PASSWORD_DEFAULT);
        } elseif (!$modo_edicion && empty($contrasena_form)) {
             $mensaje_formulario = ['tipo' => 'error', 'texto' => 'La contraseña es obligatoria para nuevos usuarios (Error interno).'];
        }

        if (!$mensaje_formulario) { 
            try {
                $bandera_sp = $modo_edicion ? 4 : 3;
                $stmt_usuario_accion = $pdo->prepare("EXEC SP_GESTIONAR_USUARIOS @P_BANDERA = :bandera, @P_USUARIO_ACTUAL = :usuario_actual, @P_CONTRASENA_NUEVA = :contrasena_nueva, @P_NOMBRE_NUEVO = :nombre_nuevo, @P_ROL_NUEVO = :rol_nuevo, @P_ESTATUS_NUEVO = :estatus_nuevo, @P_EMAIL_NUEVO = :email_nuevo, @P_DIAS_TRABAJA_NUEVO = :dias_trabaja_nuevo");
                $stmt_usuario_accion->bindParam(':bandera', $bandera_sp, PDO::PARAM_INT);
                $stmt_usuario_accion->bindParam(':usuario_actual', $usuario_a_procesar, PDO::PARAM_STR);
                $stmt_usuario_accion->bindParam(':contrasena_nueva', $contrasena_form, PDO::PARAM_STR);
                $stmt_usuario_accion->bindParam(':nombre_nuevo', $nombre_form, PDO::PARAM_STR);
                $stmt_usuario_accion->bindParam(':rol_nuevo', $rol_form, PDO::PARAM_INT);
                $stmt_usuario_accion->bindParam(':estatus_nuevo', $estatus_form, PDO::PARAM_INT);
                $stmt_usuario_accion->bindParam(':email_nuevo', $email_form, PDO::PARAM_STR);
                $stmt_usuario_accion->bindParam(':dias_trabaja_nuevo', $dias_trabaja_form, PDO::PARAM_STR);
                $stmt_usuario_accion->execute();
                $res_usuario_accion = $stmt_usuario_accion->fetch(PDO::FETCH_ASSOC);
                $stmt_usuario_accion->closeCursor();

                if ($res_usuario_accion && $res_usuario_accion['RESULTADO'] == 'OK') {
                    $_SESSION['flash_message'] = ['tipo' => 'success', 'texto' => $res_usuario_accion['MENSAJE']];
                    header('Location: usuarios.php');
                    exit;
                } else {
                    $mensaje_formulario = ['tipo' => 'error', 'texto' => $res_usuario_accion['MENSAJE'] ?? 'Error al guardar el usuario.'];
                }

            } catch (PDOException $e) {
                error_log("Error en SP_GESTIONAR_USUARIOS (guardar/actualizar): " . $e->getMessage());
                if (strpos($e->getMessage(), 'Duplicate entry') !== false && strpos($e->getMessage(), 'PRIMARY') !== false && !$modo_edicion) {
                     $mensaje_formulario = ['tipo' => 'error', 'texto' => "Error: El login de usuario '".$usuario_a_procesar."' ya existe."];
                } else {
                    $mensaje_formulario = ['tipo' => 'error', 'texto' => 'Error de BD al guardar el usuario. Consulte con el administrador.'];
                }
            }
        }
    }
}

// --- Preparar datos para el formulario ---
$form_usuario_login = $datos_usuario_form['USUARIO'] ?? ($_POST['usuario_login'] ?? '');
$form_nombre = $datos_usuario_form['NOMBRE'] ?? ($_POST['nombre_completo'] ?? '');
$form_rol = $datos_usuario_form['ROL'] ?? ($_POST['rol'] ?? '');
$form_estatus = $datos_usuario_form['ESTATUS'] ?? ($_POST['estatus'] ?? '1');
$form_email = $datos_usuario_form['EMAIL'] ?? ($_POST['email'] ?? '');

// Para pre-rellenar los checkboxes o mantener la selección tras un error de POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dias_trabaja_array'])) {
    $form_dias_trabaja_seleccionados_array = $_POST['dias_trabaja_array'];
    $form_dias_trabaja = implode(',', $form_dias_trabaja_seleccionados_array); // Mantener para lógica si es necesario
} else {
    $form_dias_trabaja = $datos_usuario_form['DIAS_TRABAJA'] ?? '';
}



?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modo_edicion ? 'Editar Usuario' : 'Registrar Nuevo Usuario' ?> - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 20px auto; padding: 30px; background-color: #fff; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-family: 'Fredoka One', cursive; color: #3498DB; font-size: 2.2rem; margin: 0; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #555; }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group select {
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;
            box-sizing: border-box; font-size: 1rem;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #3498DB; box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2); outline: none;
        }
        .form-group input[disabled] { background-color: #eee; cursor: not-allowed; }
        
        .checkbox-group { padding: 10px; border: 1px solid #ddd; border-radius: 8px; background-color: #fdfdfd; }
        .checkbox-group label.checkbox-inline {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 5px; /* Espacio si se van a nueva línea */
            font-weight: normal; 
            cursor: pointer;
        }
        .checkbox-group input[type="checkbox"] {
            margin-right: 5px;
            vertical-align: middle;
        }

        .btn-submit {
            background-color: #2ECC71; color: white; padding: 12px 20px; border: none;
            border-radius: 8px; cursor: pointer; font-size: 1.1rem; font-weight: 600;
            width: 100%; transition: background-color 0.3s ease;
        }
        .btn-submit:hover { background-color: #27AE60; }
        
        .mensaje-formulario { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-size: 1rem; }
        .mensaje-formulario.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .mensaje-formulario.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .nav-links { margin-bottom: 20px; }
        .nav-links a { margin-right: 15px; text-decoration: none; color: #3498DB; font-weight: 600; }
        .nav-links a:hover { text-decoration: underline; }
        .field-hint { font-size: 0.85rem; color: #777; margin-top: 5px; }
        .required-star { color: red; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav-links">
            <a href="usuarios.php">👤 Volver a Usuarios</a>
            <a href="inicio.php" style="float:right;">🏠 Volver al Inicio</a>
        </div>
        <div class="header">
            <h1><?= $modo_edicion ? '✏️ Editar Usuario' : '➕ Registrar Nuevo Usuario' ?></h1>
        </div>

        <?php if ($mensaje_formulario): ?>
            <div class="mensaje-formulario <?= htmlspecialchars($mensaje_formulario['tipo']) ?>">
                <?= htmlspecialchars($mensaje_formulario['texto']) ?>
            </div>
        <?php endif; ?>

        <form id="formUsuario" action="editarusuarios.php<?= $modo_edicion ? '?usuario='.urlencode($usuario_login_editar) : '' ?>" method="POST">
            <input type="hidden" name="accion_usuario" value="guardar">

            <div class="form-group">
                <label for="usuario_login">Usuario (Login): <span class="required-star">*</span></label>
                <input type="text" name="usuario_login" id="usuario_login" value="<?= htmlspecialchars($form_usuario_login) ?>" 
                       <?= $modo_edicion ? 'disabled' : '' ?> required maxlength="50">
                <?php if ($modo_edicion): ?>
                    <input type="hidden" name="usuario_login" value="<?= htmlspecialchars($form_usuario_login) ?>">
                <?php endif; ?>
                 <div class="field-hint">No se podrá cambiar una vez creado. Máximo 50 caracteres.</div>
            </div>

            <div class="form-group">
                <label for="nombre_completo">Nombre Completo: <span class="required-star">*</span></label>
                <input type="text" name="nombre_completo" id="nombre_completo" value="<?= htmlspecialchars($form_nombre) ?>" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="email">Email: <span class="required-star">*</span></label>
                <input type="email" name="email" id="email" value="<?= htmlspecialchars($form_email) ?>" required maxlength="100">
                <div class="field-hint">Máximo 100 caracteres.</div>
            </div>

            <div class="form-group">
                <label>Días que Trabaja:</label>
                <div class="checkbox-group">
                    <?php
                    // $form_dias_trabaja contiene la cadena "1,3,5" o los valores de $_POST['dias_trabaja_array'] ya implosionados
                    $dias_seleccionados_array = [];
                    if (!empty($form_dias_trabaja)) {
                         $dias_seleccionados_array = explode(',', $form_dias_trabaja);
                    }
                    
                    foreach ($dias_semana_map as $valor_dia => $nombre_dia) {
                        // Comprobar si el valor del día actual está en el array de días seleccionados
                        $checked_attr = in_array((string)$valor_dia, $dias_seleccionados_array, true) ? 'checked' : '';
                        echo '<label class="checkbox-inline">';
                        echo '<input type="checkbox" name="dias_trabaja_array[]" value="' . $valor_dia . '" ' . $checked_attr . '> ' . htmlspecialchars($nombre_dia);
                        echo '</label> ';
                    }
                    ?>
                </div>
                <div class="field-hint">Seleccione los días que el usuario trabaja. Puede dejarse vacío si no aplica.</div>
            </div>


            <div class="form-group">
                <label for="contrasena">Contraseña: <?= !$modo_edicion ? '<span class="required-star">*</span>' : '' ?></label>
                <input type="password" name="contrasena" id="contrasena" <?= !$modo_edicion ? 'required' : '' ?> minlength="6">
                <div class="field-hint">
                    <?= $modo_edicion ? 'Dejar en blanco para no cambiar la contraseña actual. ' : '' ?>
                    Mínimo 6 caracteres.
                </div>
            </div>

            <div class="form-group">
                <label for="confirmar_contrasena">Confirmar Contraseña: <?= !$modo_edicion ? '<span class="required-star">*</span>' : '' ?></label>
                <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" <?= !$modo_edicion ? 'required' : '' ?>>
            </div>

            <div class="form-group">
                <label for="rol">Rol: <span class="required-star">*</span></label>


                    <select name="rol" id="rol" required>
                        <option value="">-- Seleccione un Rol --</option>
                        <?php foreach ($roles_disponibles as $rol): ?>
                            <option value="<?= $rol['idRol'] ?>" <?= ($form_rol == $rol['idRol']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rol['nombreRol']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

            </div>

            <div class="form-group">
                <label for="estatus">Estatus: <span class="required-star">*</span></label>
                <select name="estatus" id="estatus" required>
                    <option value="1" <?= ($form_estatus == 1) ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= ($form_estatus == 0 && $form_estatus !== '' && !is_null($form_estatus)) ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>

            <button type="submit" class="btn-submit"><?= $modo_edicion ? '💾 Actualizar Usuario' : '✅ Guardar Usuario' ?></button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const formUsuario = document.getElementById('formUsuario');
            const usuarioLoginInput = document.getElementById('usuario_login');
            const nombreInput = document.getElementById('nombre_completo');
            const emailInput = document.getElementById('email');
            // const diasTrabajaInput = document.getElementById('dias_trabaja'); // Ya no existe como input text
            const contrasenaInput = document.getElementById('contrasena');
            const confirmarContrasenaInput = document.getElementById('confirmar_contrasena');
            const rolSelect = document.getElementById('rol');
            const estatusSelect = document.getElementById('estatus');
            const modoEdicion = <?= $modo_edicion ? 'true' : 'false' ?>;

            if (formUsuario) {
                formUsuario.addEventListener('submit', function(event) {
                    let isValid = true;
                    let errorMessages = [];
                    
                    const inputsToClearBorder = [
                        usuarioLoginInput, nombreInput, emailInput, 
                        contrasenaInput, confirmarContrasenaInput, rolSelect, estatusSelect
                        // No necesitamos agregar el 'checkbox-group' aquí directamente para borde,
                        // pero podrías añadir una clase de error al div 'checkbox-group' si fuera necesario.
                    ];
                    inputsToClearBorder.forEach(el => {
                        if(el) el.style.borderColor = '#ddd';
                    });
                    // Podrías resetear el borde del checkbox-group si lo marcas con error
                    const checkboxGroupDiv = document.querySelector('.checkbox-group');
                    if (checkboxGroupDiv) checkboxGroupDiv.style.borderColor = '#ddd';


                    // Validar Usuario (Login)
                    if (!modoEdicion && usuarioLoginInput.value.trim() === '') {
                        isValid = false;
                        errorMessages.push('El login del usuario es obligatorio.');
                        usuarioLoginInput.style.borderColor = 'red';
                    } else if (!modoEdicion && usuarioLoginInput.value.trim().length > 50) {
                        isValid = false;
                        errorMessages.push('El login del usuario no debe exceder los 50 caracteres.');
                        usuarioLoginInput.style.borderColor = 'red';
                    } else if (!modoEdicion && !/^[a-zA-Z0-9_.-]+$/.test(usuarioLoginInput.value.trim())) {
                        isValid = false;
                        errorMessages.push('El login del usuario solo puede contener letras, números, puntos, guiones y guiones bajos.');
                        usuarioLoginInput.style.borderColor = 'red';
                    }

                    // Validar Nombre Completo
                    if (nombreInput.value.trim() === '') {
                        isValid = false;
                        errorMessages.push('El nombre completo es obligatorio.');
                        nombreInput.style.borderColor = 'red';
                    } else if (nombreInput.value.trim().length > 100) {
                         isValid = false;
                        errorMessages.push('El nombre completo no debe exceder los 100 caracteres.');
                        nombreInput.style.borderColor = 'red';
                    }

                    // Validar Email
                    if (emailInput.value.trim() === '') {
                        isValid = false;
                        errorMessages.push('El email es obligatorio.');
                        emailInput.style.borderColor = 'red';
                    } else {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(emailInput.value.trim())) {
                            isValid = false;
                            errorMessages.push('El formato del email no es válido.');
                            emailInput.style.borderColor = 'red';
                        } else if (emailInput.value.trim().length > 100) {
                            isValid = false;
                            errorMessages.push('El email no debe exceder los 100 caracteres.');
                            emailInput.style.borderColor = 'red';
                        }
                    }
                    
                    // Validar Días que Trabaja (longitud de la cadena combinada)
                    // Esta validación ahora es más sobre el resultado que se enviará al backend.
                    // El backend ya la tiene, pero se puede mantener aquí como una comprobación adicional
                    // si se construye la cadena en JS antes de enviar (no es el caso actualmente, PHP lo hace).
                    // Si se quiere validar que la cadena generada no exceda los 50 chars en JS:
                    let diasTrabajaSeleccionados = [];
                    document.querySelectorAll('input[name="dias_trabaja_array[]"]:checked').forEach(checkbox => {
                        diasTrabajaSeleccionados.push(checkbox.value);
                    });
                    const diasTrabajaStringJS = diasTrabajaSeleccionados.join(',');
                    if (diasTrabajaStringJS.length > 50) {
                        isValid = false;
                        errorMessages.push('La selección de días de trabajo es demasiado larga (máx 50 caracteres).');
                        if (checkboxGroupDiv) checkboxGroupDiv.style.borderColor = 'red';
                    }


                    // Validar Contraseña
                    if (!modoEdicion && contrasenaInput.value === '') {
                        isValid = false;
                        errorMessages.push('La contraseña es obligatoria para nuevos usuarios.');
                        contrasenaInput.style.borderColor = 'red';
                    }
                    if (contrasenaInput.value !== '') { 
                        if (contrasenaInput.value.length < 6) {
                            isValid = false;
                            errorMessages.push('La contraseña debe tener al menos 6 caracteres.');
                            contrasenaInput.style.borderColor = 'red';
                        }
                        if (contrasenaInput.value !== confirmarContrasenaInput.value) {
                            isValid = false;
                            errorMessages.push('Las contraseñas no coinciden.');
                            confirmarContrasenaInput.style.borderColor = 'red';
                            contrasenaInput.style.borderColor = 'red';
                        }
                    } else if (!modoEdicion && confirmarContrasenaInput.value !== '') { 
                        isValid = false;
                        errorMessages.push('Debe ingresar la contraseña y confirmarla.');
                        contrasenaInput.style.borderColor = 'red';
                        confirmarContrasenaInput.style.borderColor = 'red';
                    } else if (modoEdicion && contrasenaInput.value === '' && confirmarContrasenaInput.value !== '') { 
                        isValid = false;
                        errorMessages.push('Si no desea cambiar la contraseña, deje ambos campos de contraseña vacíos.');
                        confirmarContrasenaInput.style.borderColor = 'red';
                    }


                    // Validar Rol
                    if (rolSelect.value === '') {
                        isValid = false;
                        errorMessages.push('Debe seleccionar un rol.');
                        rolSelect.style.borderColor = 'red';
                    }

                    // Validar Estatus
                    if (estatusSelect.value === '' || !['0', '1'].includes(estatusSelect.value)) {
                        isValid = false;
                        errorMessages.push('Debe seleccionar un estatus válido.');
                        estatusSelect.style.borderColor = 'red';
                    }

                    if (!isValid) {
                        event.preventDefault(); 
                        let errorDiv = document.querySelector('.mensaje-formulario.error-js');
                        if (!errorDiv) {
                            errorDiv = document.createElement('div');
                            errorDiv.className = 'mensaje-formulario error error-js'; 
                            formUsuario.parentNode.insertBefore(errorDiv, formUsuario);
                        }
                        const uniqueErrorMessages = [...new Set(errorMessages)];
                        errorDiv.innerHTML = '<strong>Por favor, corrija los siguientes errores:</strong><ul><li>' + uniqueErrorMessages.join('</li><li>') + '</li></ul>';
                        errorDiv.style.display = 'block';
                        window.scrollTo(0, errorDiv.offsetTop - 20); // Scroll hacia el mensaje de error
                    } else {
                        let errorDiv = document.querySelector('.mensaje-formulario.error-js');
                        if (errorDiv) errorDiv.style.display = 'none'; 
                    }
                });
            }
        });
    </script>
</body>
</html>