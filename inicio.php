<?php
// inicio.php
session_start(); // Iniciar o reanudar la sesión

// Verificar si el usuario está logueado y tiene la información necesaria
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['nombre'])) {
    // Si no está logueado, redirigir a la página de login
    header('Location: login.php');
    exit;
}

// Obtener el nombre del usuario de la sesión de forma segura
$nombre_usuario = htmlspecialchars($_SESSION['usuario_info']['nombre']);
$rol_usuario = htmlspecialchars($_SESSION['usuario_info']['rol']);

// Lógica para cerrar sesión
if (isset($_GET['logout'])) {
    session_unset();    // Eliminar todas las variables de sesión
    session_destroy();  // Destruir la sesión
    header('Location: login.php'); // Redirigir a login
    exit;
}

$permisos = $_SESSION['permisos'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizarrón de Emociones - Inicio</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FFC0CB, #FFDAB9); /* Mismo fondo que login */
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

        .welcome-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 30px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            text-align: center;
            width: 100%;
            max-width: 600px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .welcome-container::before {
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

        .welcome-container h1 {
            font-family: 'Fredoka One', cursive;
            color: #FF69B4;
            font-size: 2.8rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .welcome-container p {
            font-size: 1.3rem;
            margin-bottom: 25px;
            color: #666;
        }

        .welcome-emoji {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .action-buttons-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 20px;
            width: 100%;
            max-width: 800px;
            margin-bottom: 30px;
        }
        .action-buttons-container:only-child, .action-buttons-container:has(> :only-child) {
            justify-content: center;
        }
        @media (max-width: 768px) {
            .action-buttons-container {
                flex-direction: column;
                align-items: center;
            }
        }

        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background-color: white;
            color: #333;
            padding: 20px;
            text-decoration: none;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .action-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: translateX(-100%);
            transition: 0.5s;
        }

        .action-button:hover::before {
            transform: translateX(100%);
        }

        .action-button:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .action-button:active {
            transform: translateY(0);
        }

        .btn-usuarios { 
            background: linear-gradient(135deg, #FFB6C1, #FFC0CB);
            color: #fff;
        }
        .btn-deudores { 
            background: linear-gradient(135deg, #FF69B4, #FFB6C1);
            color: #fff;
        }
        .btn-config { 
            background: linear-gradient(135deg, #FFC0CB, #FFB6C1);
            color: #fff;
        }
        .btn-enviar { 
            background: linear-gradient(135deg, #FFB6C1, #FF69B4);
            color: #fff;
        }
        .btn-reportes { 
            background: linear-gradient(135deg, #FF69B4, #FFB6C1);
            color: #fff;
        }

        .button-icon {
            font-size: 1.5rem;
        }

        .logout-button-container {
            width: 100%;
            max-width: 600px;
            text-align: center;
        }

        .logout-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: rgba(255, 255, 255, 0.9);
            color: #FF69B4;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid #FF69B4;
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .logout-button:hover {
            background-color: #FF69B4;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .logout-button:active {
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .action-buttons-container {
                flex-direction: column;
                align-items: center;
            }
            .welcome-container {
                padding: 20px;
            }
            .welcome-container h1 {
                font-size: 2.2rem;
            }
            .welcome-container p {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <span class="welcome-emoji">😊</span>
        <h1>¡Bienvenido al Pizarrón de Emociones!</h1>
        <p>Hola, <strong><?= $nombre_usuario ?></strong>. ¿Cómo te sientes hoy?</p>
    </div>

    <div class="action-buttons-container">


        <?php if (in_array('EditarUsuarios', $permisos)):  ?>
            <button type="button" class="action-button btn-usuarios" onclick="location.href='usuarios.php'">
                <span class="button-icon">👥</span>
                Editar Usuarios
            </button>
        <?php endif; ?>
        
        <?php if (in_array('ReportesEmociones', $permisos)):  ?>
            <button type="button" class="action-button btn-reportes" onclick="location.href='reportes.php'">
                <span class="button-icon">📈</span>
                Reportes de Emociones
            </button>
        <?php endif; ?>

        <?php if (in_array('ConfigurarColores', $permisos)):  ?>
            <button type="button" class="action-button btn-config" onclick="location.href='configuracion.php'">
                <span class="button-icon">⚙️</span>
                Configuración de colores
            </button>
        <?php endif; ?>


        <button type="button" class="action-button btn-deudores" onclick="location.href='emocion.php'">
            <span class="button-icon">📊</span>
            Pizarrón de emociones
        </button>
    </div>

    <div class="logout-button-container" style="margin-top: 10px;">
        <a href="inicio.php?logout=true" class="logout-button">
            <span class="button-icon">🚪</span>
            Cerrar Sesión
        </a>

        <?php if (in_array('EnviarCorreos', $permisos)):  ?>
            <a href="enviarcorreos.php" class="logout-button" style="margin-left: 16px;">
                <span class="button-icon">📧</span>
                Enviar correos de incumplidos
            </a>
        <?php endif; ?>


    </div>
</body>
</html>
