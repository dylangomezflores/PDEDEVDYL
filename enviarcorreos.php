<?php
session_start();

require_once 'conexion.php';
require_once 'enviar_correo.php'; // Incluir la función de envío directo
require_once 'desarrollo/funciones.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_info'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

//Se llama a la funcion para dar permisos y se le pregunta si el usuario tiene el permiso
verificarPermiso2('EnviarCorreos');

// Definir la constante si no existe
if (!defined('NOMBRE_REMITENTE_CORREO')) {
    define('NOMBRE_REMITENTE_CORREO', 'Pizarrón de emociones');
}


// --- Obtener usuarios activos y su info ---
$usuarios = [];
try {
    $stmt = $pdo->prepare("EXEC SP_GESTIONAR_USUARIOS @P_BANDERA = 1, @P_USUARIO_ACTUAL = NULL, @P_CONTRASENA_NUEVA = NULL, @P_NOMBRE_NUEVO = NULL, @P_ROL_NUEVO = NULL, @P_ESTATUS_NUEVO = NULL, @P_EMAIL_NUEVO = NULL, @P_DIAS_TRABAJA_NUEVO = NULL");
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $e) {
    die('
    Error al obtener usuarios: ' . $e->getMessage());
}

// Definir la zona horaria antes de usar DateTime
date_default_timezone_set('America/Mexico_City');

// --- Determinar día de ayer y día de la semana ---
$ayer = new DateTime();
$ayer->modify('-1 day');
if ($ayer->format('N') == 7) { // Si es domingo, restar 2 días
    $ayer->modify('-2 days');
}
$ayer_str = $ayer->format('Y-m-d');
$dia_semana_ayer = (int)$ayer->format('N'); // 1=Lunes, 7=Domingo

// --- Obtener registros de emociones del día de ayer ---
$usuarios_con_emocion = [];
try {
    $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 9, @p_fecha_inicio = :ayer, @p_fecha_fin = NULL, @p_usuario = NULL, @p_emociones = NULL");
    $stmt->bindValue(':ayer', $ayer_str);
    $stmt->execute();
    $usuarios_con_emocion = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    $stmt->closeCursor();
   
} catch (PDOException $e) {
    die('Error al obtener registros de emociones: ' . $e->getMessage());
}

// --- Filtrar usuarios que debían registrar emoción y no lo hicieron ---
$incumplidos = [];
$usuarios_no_enviar = isset($_POST['usuarios_no_enviar']) ? $_POST['usuarios_no_enviar'] : [];
$usuarios_no_enviar_str = '';
if (!empty($usuarios_no_enviar)) {
    $usuarios_no_enviar_str = implode(',', array_map('trim', $usuarios_no_enviar));
}
// --- Obtener usuarios incumplidos directamente del SP --- BORRAR?
try {
    $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 10, @p_fecha_inicio = :ayer, @p_fecha_fin = NULL, @p_usuario = NULL, @p_emociones = NULL, @p_no_enviar = :no_enviar");
    $stmt->bindValue(':ayer', $ayer_str);
    $stmt->bindValue(':no_enviar', $usuarios_no_enviar_str);
    $stmt->execute();
    $incumplidos_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    // Filtrar según los que SÍ están en usuarios_no_enviar (debe ser lo contrario)
    foreach ($incumplidos_all as $usuario) {
        if (in_array($usuario['EMAIL'], $usuarios_no_enviar)) {
            continue; // Saltar los que tienen el check activo (No enviar)
        }
        $incumplidos[] = $usuario;
    }
} catch (PDOException $e) {
    die('Error al obtener usuarios incumplidos: ' . $e->getMessage());
}

// --- Enviar correo a cada incumplido ---
$correos_enviados = 0;
$htmls_individuales = [];
$enviar_individual = isset($_POST['enviar_individual']);
if ($enviar_individual) {
    foreach ($incumplidos as $usuario) {
        $asunto = "Recordatorio: No registraste tu emoción el día de ayer";
        $html = '<div style="font-family: Poppins, Arial, sans-serif; background: #fff0f6; padding: 30px;">
            <div style="max-width: 500px; margin: auto; background: #fff; border-radius: 18px; box-shadow: 0 8px 32px rgba(255,105,180,0.10); padding: 28px;">
                <h2 style="color: #FF69B4; font-family: Fredoka One, cursive; margin-bottom: 18px;">¡Hola ' . htmlspecialchars($usuario['NOMBRE']) . '!</h2>' .
                '<p style="font-size: 1.1rem; color: #555;">Detectamos que no registraste tu emoción el día <strong>' . $ayer->format('d/m/Y') . '</strong>.<br>Por favor, recuerda hacerlo cada día laboral para mantener tu registro al día.</p>' .
                '<div style="margin-top: 30px; color: #aaa; font-size: 13px;">Este es un correo automático enviado por el sistema Pizarrón de emociones.</div>' .
            '</div></div>';
        $ok = enviarCorreoDirecto(NOMBRE_REMITENTE_CORREO, $asunto, $usuario['EMAIL'], $html);
        if ($ok) 
        $correos_enviados++;
        $htmls_individuales[] = $html;
    }
}
// --- Enviar resumen solo si se presiona el botón ---
$resumen_enviado = false;
$correo_resumen = '';
if (isset($_POST['enviar_resumen'])) {
    $correo_resumen = isset($_POST['correo_resumen']) ? trim($_POST['correo_resumen']) : '';
    if (filter_var($correo_resumen, FILTER_VALIDATE_EMAIL)) {
        $asunto = "Resumen de usuarios que no registraron emoción el día $ayer_str";
        $html = '<div style="font-family: Poppins, Arial, sans-serif; background: #fff0f6; padding: 30px;">
            <div style="max-width: 600px; margin: auto; background: #fff; border-radius: 18px; box-shadow: 0 8px 32px rgba(255,105,180,0.10); padding: 28px;">
                <h2 style="color: #FF69B4; font-family: Fredoka One, cursive; margin-bottom: 18px;">Usuarios que no registraron emoción el ' . $ayer->format('d/m/Y') . '</h2>';
        if (count($incumplidos) > 0) {
            $html .= '<table style="width:100%; border-collapse:collapse; margin-top:20px;">
                <thead>
                    <tr style="background:#ffe4ec; color:#FF69B4;">
                        <th style="padding:10px; border-bottom:1px solid #ffd1e6; text-align:left;">Nombre</th>
                        <th style="padding:10px; border-bottom:1px solid #ffd1e6; text-align:left;">Correo</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($incumplidos as $usuario) {
                $html .= '<tr>'
                    . '<td style="padding:8px; border-bottom:1px solid #fff0f6;">' . htmlspecialchars($usuario['NOMBRE']) . '</td>'
                    . '<td style="padding:8px; border-bottom:1px solid #fff0f6;">' . htmlspecialchars($usuario['EMAIL']) . '</td>'
                    . '</tr>';
            }
            $html .= '</tbody></table>';
        } else {
            $html .= '<p style="color:#555;">Todos los usuarios registraron su emoción correctamente.</p>';
        }
        $html .= '<div style="margin-top:30px; color:#aaa; font-size:13px;">Este es un correo automático enviado por el sistema Pizarrón de emociones.</div>';
        $html .= '</div></div>';
        $resumen_enviado = enviarCorreoDirecto(NOMBRE_REMITENTE_CORREO, $asunto, $correo_resumen, $html);
    }
}

// Debug: Mostrar el contenido de $_POST para ver si llegan los checks
// if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   //  echo '<pre style="background:#fffbe7;color:#b36b2c;padding:10px 18px;border-radius:10px;margin:10px 0 20px 0;font-weight:600;">$_POST: ' . print_r($_POST, true) . '</pre>';
// }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envío de Correos de Incumplimiento</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FFC0CB, #FFDAB9);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
            color: #4A4A4A;
        }
        .main-container {
            background-color: rgba(255, 255, 255, 0.97);
            padding: 32px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            text-align: center;
            width: 100%;
            max-width: 700px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        .main-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #FF69B4, #FFB6C1, #FFC0CB, #FFB6C1, #FF69B4);
            animation: gradientMove 3s linear infinite;
        }
        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            100% { background-position: 100% 50%; }
        }
        h1 {
            font-family: 'Fredoka One', cursive;
            color: #FF69B4;
            font-size: 2.2rem;
            margin-bottom: 18px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.08);
        }
        h2 {
            color: #FF69B4;
            font-family: 'Fredoka One', cursive;
            margin-top: 30px;
            margin-bottom: 12px;
        }
        .form-section {
            margin-bottom: 28px;
        }
        .styled-form {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 16px;
            margin-bottom: 10px;
        }
        .styled-form input[type="email"] {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid #ffd1e6;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            min-width: 220px;
        }
        .styled-form button {
            background: linear-gradient(135deg,#FF69B4,#FFB6C1);
            color: #fff;
            padding: 12px 28px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-family: 'Poppins',sans-serif;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: all 0.2s;
        }
        .styled-form button:hover {
            background: linear-gradient(135deg,#FFB6C1,#FF69B4);
            transform: translateY(-2px);
        }
        .styled-form .info {
            margin-left: 16px;
            color: #888;
        }
        .success-msg {
            color: #4caf50;
            font-weight: 600;
            margin-left: 16px;
        }
        ul.incumplidos-list {
            list-style: none;
            padding: 0;
            margin: 0 auto 20px auto;
            max-width: 400px;
        }
        ul.incumplidos-list li {
            background: #ffe4ec;
            margin-bottom: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            color: #FF69B4;
            font-weight: 500;
            font-size: 1.05rem;
            box-shadow: 0 2px 8px rgba(255,105,180,0.04);
        }
        @media (max-width: 768px) {
            .main-container {
                padding: 18px 6px;
            }
            h1 {
                font-size: 1.4rem;
            }
            h2 {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <h1>Correos enviados a usuarios incumplidos</h1>
        <div class="form-section">
            <form method="POST" class="styled-form">
                <input type="email" name="correo_resumen" placeholder="Correo para resumen" required>
                <button type="submit" name="enviar_resumen">Enviar resumen</button>
                <?php if ($resumen_enviado): ?>
                    <span class="success-msg">Resumen enviado correctamente a <?= htmlspecialchars($correo_resumen) ?></span>
                <?php endif; ?>
            </form>
        </div>
        <div class="form-section">
            <h2>Lista de incumplidos:</h2>
            <form method="POST" class="styled-form" id="form-usuarios-incumplidos" onsubmit="return confirmarEnvioCorreos();">
                <ul class="incumplidos-list">
                    <?php foreach ($incumplidos as $usuario): ?>
                        <li>
                            <label style="display:flex;align-items:center;gap:8px;">
                                <input type="checkbox" name="usuarios_no_enviar[]" value="<?= htmlspecialchars($usuario['EMAIL']) ?>">
                                No enviar
                                <span><?= htmlspecialchars($usuario['NOMBRE']) ?> (<?= htmlspecialchars($usuario['EMAIL']) ?>)</span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <button type="submit" name="enviar_individual">Enviar correos individuales</button>
                <span class="info">Total enviados: <?= $correos_enviados ?></span>
            </form>
        </div>
    </div>
    <div style="width:100%;max-width:700px;text-align:center;margin-top:10px;">
        <a href="inicio.php" class="logout-button" style="display:inline-flex;align-items:center;gap:8px;background-color:rgba(255,255,255,0.9);color:#FF69B4;padding:12px 25px;text-decoration:none;border-radius:10px;font-size:1rem;font-weight:600;transition:all 0.3s ease;border:2px solid #FF69B4;cursor:pointer;box-shadow:0 4px 8px rgba(0,0,0,0.1);margin-top:10px;">
            <span style="font-size:1.3rem;">⬅️</span> Volver al inicio
        </a>
    </div>
    <script>
function confirmarEnvioCorreos() {
    return confirm('Estás a punto de enviar los correos individuales a los usuarios incumplidos. ¿Deseas continuar? (No es necesario dar clic más de una vez)');
}
</script>
</body>
</html>
