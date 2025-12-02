<?php
// login.php
session_start(); // Iniciar la sesión al principio de todo

// Si el usuario ya está logueado, redirigir a inicio.php
if (isset($_SESSION['usuario_info'])) {
    header('Location: inicio.php');
    exit;
}

$error_message = ''; // Variable para almacenar mensajes de error

// Procesar el formulario cuando se envía por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once 'conexion.php'; // Incluir el archivo de conexión a la BD

    $usuario = $_POST['usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    // Validar que los campos no estén vacíos
    if (empty($usuario) || empty($contrasena)) {
        $error_message = "Por favor, ingrese su usuario y contraseña.";
    } else {
        try {
            // Preparar la llamada al procedimiento almacenado para SQL Server
            // Usamos EXEC y parámetros nombrados
            $sql = "EXEC SP_VALIDAR_USUARIO @BANDERA = :bandera, @P_USUARIO = :usuario, @P_CONTRASENA = :contrasena";
            $stmt = $pdo->prepare($sql);
            $bandera = 1; // Login
            $stmt->bindParam(':bandera', $bandera, PDO::PARAM_INT);
            $stmt->bindParam(':usuario', $usuario, PDO::PARAM_STR);
            $stmt->bindParam(':contrasena', $contrasena, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC); 

            if ($result && isset($result['RESULTADO']) && $result['RESULTADO'] !== 'ERROR') {
                // Guardar la información de usuario en sesión
                $_SESSION['usuario_info'] = [
                    'usuario' => $usuario,
                    'nombre' => $result['RESULTADO'],
                    'token' => $result['TOKEN'] ?? null,
                    'rol' => $result['ROL'] ?? null,
                ];

                // ✅ Avanzar al segundo resultset: permisos
                if ($stmt->nextRowset()) {
                    $permisos = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    $_SESSION['permisos'] = $permisos ?: [];

                } else {
                    $_SESSION['permisos'] = [];
                    // error_log("Fallo nextRowset(): No se encontró el segundo resultset.");
                }

                // Redirigir al inicio
                header('Location: inicio.php');
                exit;
            } else {
                $error_message = "Usuario o contraseña incorrectos.";
                // error_log("Fallo login: Resultado=" . json_encode($result));
            }

            $stmt->closeCursor();
        } catch (PDOException $e) {
            $error_message = "Error de conexión o consulta. Por favor, intente más tarde.";
            error_log("PDOException en login.php: " . $e->getMessage());
        }
    }
}

// Configuración para la animación de emociones
$num_emotions = 25; // Cantidad de emociones para la animación
$emotion_emojis = ['😊', '😌', '😄', '😍', '🥰', '😎', '🤗', '😇', '😋', '😉']; // Array de emojis de emociones
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizarrón de Emociones - Iniciar Sesión</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FFC0CB, #FFDAB9);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow: hidden;
            position: relative;
            color: #333;
        }

        .emotions-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .emotion-animation {
            position: absolute;
            font-size: 2rem;
            animation: fall linear infinite;
            opacity: 0;
            user-select: none;
            text-shadow: 0 0 5px rgba(0,0,0,0.1);
        }

        @keyframes fall {
            0% {
                transform: translateY(-15vh) rotate(0deg);
                opacity: 0.7;
            }
            90% {
                opacity: 0.5;
            }
            100% {
                transform: translateY(115vh) rotate(360deg);
                opacity: 0;
            }
        }

        .login-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            text-align: center;
            width: 100%;
            max-width: 400px;
            z-index: 1;
            border: 1px solid rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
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

        .login-container h1 {
            font-family: 'Fredoka One', cursive;
            color: #FF69B4;
            font-size: 2.5rem;
            margin-bottom: 0px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        
        .login-container .emotion-emoji-title {
            font-size: 4rem;
            display: block;
            margin-bottom: 20px;
            line-height: 1;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .login-container label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 600;
            text-align: left;
        }

        .login-container input[type="text"],
        .login-container input[type="password"] {
            width: calc(100% - 24px);
            padding: 12px;
            margin-bottom: 20px;
            border: 2px solid #FFB6C1;
            border-radius: 10px;
            box-sizing: border-box;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .login-container input[type="text"]:focus,
        .login-container input[type="password"]:focus {
            border-color: #FF69B4;
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 105, 180, 0.2);
        }

        .login-container button {
            background: linear-gradient(135deg, #FF69B4, #FFB6C1);
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .login-container button::before {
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

        .login-container button:hover::before {
            transform: translateX(100%);
        }

        .login-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .login-container button:active {
            transform: translateY(0);
        }

        .error-message {
            color: #FF69B4;
            background-color: #FFF5F7;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid #FFB6C1;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .login-container {
                padding: 20px;
                margin: 20px;
            }
            .login-container h1 {
                font-size: 2rem;
            }
            .login-container .emotion-emoji-title {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <div class="emotions-background">
        <?php for ($i = 0; $i < $num_emotions; $i++): ?>
            <div class="emotion-animation" style="
                left: <?= rand(-10, 110) ?>vw;
                font-size: <?= rand(20, 50) / 10 ?>rem;
                animation-duration: <?= rand(7, 18) ?>s;
                animation-delay: <?= rand(0, 150) / 10 ?>s;
            ">
                <?= $emotion_emojis[array_rand($emotion_emojis)] ?>
            </div>
        <?php endfor; ?>
    </div>

    <div class="login-container">
        <h1>Pizarrón de Emociones</h1>
        <span class="emotion-emoji-title">😊</span>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <form action="login.php" method="POST" novalidate>
            <div>
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" required value="<?= isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : '' ?>">
            </div>
            <div>
                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required>
            </div>
            <button type="submit">Ingresar</button>
        </form>
    </div>
</body>
</html>