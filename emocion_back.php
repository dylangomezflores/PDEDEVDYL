<?php
session_start(); // Esencial para acceder a $_SESSION

// Verificar si el usuario ha iniciado sesión y tiene la información necesaria
if (!isset($_SESSION['usuario_info']) ||
    !isset($_SESSION['usuario_info']['nombre']) ||
    !isset($_SESSION['usuario_info']['token']) ||
    !isset($_SESSION['usuario_info']['usuario'])) {
        header('Location: login.php');
    exit;
}

// Obtener la información del usuario de la sesión
$nombre_usuario_php = $_SESSION['usuario_info']['nombre'];
$token_usuario_php = $_SESSION['usuario_info']['token'];
// Convertir a mayúsculas el usuario actual para evitar problemas de coincidencia
$usuario_actual_php = strtoupper($_SESSION['usuario_info']['usuario']);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizarrón de Emociones</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@400;700&family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #f8e1f4 0%, #e0f7fa 100%);
            position: relative;
            overflow-x: hidden;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        /* Efecto de burbujas/fondos suaves */
        body::before, body::after {
            content: '';
            position: fixed;
            z-index: 0;
            border-radius: 50%;
            opacity: 0.22;
            pointer-events: none;
            filter: blur(2px);
            transition: opacity 0.3s;
        }
        body::before {
            width: 340px; height: 340px;
            left: -120px; top: -80px;
            background: radial-gradient(circle, #ffe0e9 60%, transparent 100%);
        }
        body::after {
            width: 260px; height: 260px;
            right: -80px; bottom: -60px;
            background: radial-gradient(circle, #e0f7fa 60%, transparent 100%);
        }
        /* Serpentinas para el mensaje de gracias */
        .confetti {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            pointer-events: none;
            z-index: 10000;
        }
        .confetti-piece {
            position: absolute;
            width: 12px; height: 18px;
            border-radius: 4px;
            opacity: 0.85;
            will-change: transform;
            animation: confetti-fall 2.5s linear forwards;
        }
        @keyframes confetti-fall {
            0% { transform: translateY(-40px) rotateZ(0deg); }
            80% { opacity: 1; }
            100% { transform: translateY(100vh) rotateZ(360deg); opacity: 0.7; }
        }
        .gracias-overlay {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(255,255,255,0.7);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            font-family: 'Caveat', cursive;
            font-size: 3em;
            color: #8B4513;
            font-weight: bold;
            letter-spacing: 2px;
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .container {
            width: 100%;
            max-width: 1300px; 
        }

        h1 {
            text-align: center;
            color: #2c3e50; 
            margin-bottom: 20px;
            font-size: 2.5em; 
            font-family: 'Caveat', cursive;
            font-weight: 700;
        }

        .info-section {
            background-color: rgba(255, 255, 255, 0.8);
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .info-section p {
            margin: 8px 0;
            font-size: 1.1em;
        }

        #currentUserDisplay {
            font-weight: bold;
            color: #007bff;
        }

        .date-selector-container {
            margin-top: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .date-selector-container label {
            font-size: 1em;
            color: #444;
        }

        #dateSelector {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #bbb;
            font-size: 1em;
            background-color: #fff;
        }

        #statusMessage {
            color: #0056b3; 
            font-weight: 600; 
            min-height: 1.2em; 
            margin-top: 15px;
            font-size: 1.05em;
        }
        #loadingIndicator {
            text-align: center;
            padding: 15px;
            font-size: 1.2em;
            color: #333;
            margin-bottom:20px;
            font-family: 'Caveat', cursive;
        }

        #emotionBoard {
            background-color: #D2B48C; 
            background-image: radial-gradient(circle, rgba(0,0,0,0.05) 1px, transparent 1px);
            background-size: 5px 5px; 
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2), inset 0 0 15px rgba(0,0,0,0.1);
            display: flex;
            flex-wrap: wrap;
            gap: 20px; 
            justify-content: center;
            margin-bottom: 30px;
            border: 5px solid #8B4513; 
        }

        .emotion-group {
            background-color: #fff; 
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            flex-grow: 1;
            min-width: 250px; 
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .emotion-category {
            background-color: rgba(255, 255, 255, 0.7);
            padding: 15px;
            border-radius: 6px;
            min-height: 180px; 
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex; 
            flex-direction: column;
            align-items: center;
            position: relative; 
            overflow: visible; /* 🎯 ASEGURAR QUE NO SE CORTE */
        }

        .emotion-category.editable:hover {
            background-color: rgba(255, 255, 255, 0.9);
        }

        .emotion-category.disabled {
            cursor: not-allowed;
            background-color: rgba(230, 230, 230, 0.5); 
        }
        .emotion-category.disabled:hover {
            transform: none; 
        }

        .emotion-category h3 {
            margin-top: 0;
            margin-bottom: 15px; 
            font-size: 1.5em; 
            text-align: center;
            font-family: 'Caveat', cursive;
            font-weight: 700;
            color: #333; 
            pointer-events: none; /* Para que el click pase al contenedor */
        }
      
        .star {
            width: 80px; 
            height: 70px; /* Altura fija aproximada para cálculos de posicionamiento */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            /* padding: 5px; */ /* Quitado para un control más preciso del tamaño */
            position: absolute; 
            transition: transform 0.2s ease-out, left 0.1s linear, top 0.1s linear;
            cursor: default; 
        }
        .star:hover {
            transform: scale(1.1); 
        }

        .star i {
            font-size: 3em; 
            color: #FFD700; 
            text-shadow: 0 0 5px rgba(0,0,0,0.3);
        }

        .star span { 
            font-family: 'Caveat', cursive;
            font-size: 0.9em; 
            color: #444;
            margin-top: -12px; /* Ajuste para que quede sobre la estrella */
            background-color: rgba(255,255,255,0.7);
            padding: 1px 5px;
            border-radius: 3px;
            max-width: 75px; /* Un poco más ancho */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .star.current-user-star i {
            color: #FFA500; 
        }
         .star.current-user-star span {
            font-weight: 700;
            color: #000;
         }


        .action-buttons-container {
            display: flex;
            justify-content: center;
            gap: 20px; 
            margin: 30px auto;
        }

        .action-button {
            padding: 12px 30px;
            font-size: 1.1em;
            color: #fff;
            background-color: #5D4037; 
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s, box-shadow 0.3s, transform 0.2s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            font-family: 'Segoe UI', sans-serif;
            font-weight: 600;
        }

        .action-button:hover:not(:disabled) {
            background-color: #4E342E; 
            box-shadow: 0 6px 10px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .action-button:disabled {
            background-color: #A1887F; 
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        .result-container {
            text-align: center;
            margin-top: 20px;
            padding: 20px;
            background-color: rgba(255,255,255,0.8);
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
        }
        .result-container p strong {
            font-family: 'Caveat', cursive;
            font-size: 1.5em;
        }

        #jsonResult {
            white-space: pre-wrap;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: left;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.95em;
            border: 1px solid #dee2e6;
        }

        /* --- IA Chat Bubble Animation --- */
        .ia-animated-bubble {
            position: fixed;
            overflow: visible;
            background: linear-gradient(135deg, #9B59B6 60%, #6C47B6 100%);
            box-shadow: 0 4px 24px 0 rgba(155,89,182,0.25), 0 1.5px 8px 0 rgba(0,0,0,0.10);
            animation: ia-bubble-glow 2.5s infinite alternate;
        }
        @keyframes ia-bubble-glow {
            0% { box-shadow: 0 4px 24px 0 rgba(155,89,182,0.25), 0 1.5px 8px 0 rgba(0,0,0,0.10); filter: brightness(1); }
            100% { box-shadow: 0 0 48px 8px #b388ff66, 0 1.5px 8px 0 rgba(0,0,0,0.10); filter: brightness(1.15); }
        }
        .ia-bubble-waves {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
            pointer-events: none;
        }
        .ia-bubble-wave {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: radial-gradient(circle, #b388ff55 60%, transparent 100%);
            transform: translate(-50%, -50%) scale(1);
            opacity: 0.7;
            animation: ia-bubble-wave-pulse 2.2s infinite cubic-bezier(0.4,0,0.2,1);
        }
        .ia-bubble-wave:nth-child(2) {
            animation-delay: 0.7s;
            opacity: 0.5;
        }
        .ia-bubble-wave:nth-child(3) {
            animation-delay: 1.4s;
            opacity: 0.3;
        }
        @keyframes ia-bubble-wave-pulse {
            0% { transform: translate(-50%, -50%) scale(1); opacity: 0.7; }
            70% { opacity: 0.15; }
            100% { transform: translate(-50%, -50%) scale(2.2); opacity: 0; }
        }
        .ia-animated-bubble i {
            position: relative;
            z-index: 2;
            color: #fff;
            text-shadow: 0 2px 8px #b388ff99;
            transition: color 0.2s;
        }
        .ia-animated-bubble:hover {
            background: linear-gradient(135deg, #b388ff 60%, #7c4dff 100%);
            box-shadow: 0 0 64px 16px #b388ff99, 0 1.5px 8px 0 rgba(0,0,0,0.10);
        }
    </style>
</head>
<body>

    <!-- Burbuja flotante de chat con animación tipo IA -->
    <div id="chat-bubble" class="ia-animated-bubble" style="position:fixed;bottom:32px;right:32px;z-index:9999;cursor:pointer;background:#9B59B6;color:#fff;width:64px;height:64px;border-radius:50%;box-shadow:0 4px 16px rgba(0,0,0,0.18);display:flex;align-items:center;justify-content:center;font-size:2.2em;transition:box-shadow 0.2s;">
        <span class="ia-bubble-waves">
            <span class="ia-bubble-wave"></span>
            <span class="ia-bubble-wave"></span>
            <span class="ia-bubble-wave"></span>
        </span>
        <i class="fas fa-comments"></i>
    </div>
    <!-- Modal del chat -->
    <div id="chat-modal" style="display:none;position:fixed;z-index:10000;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.18);align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);max-width:600px;width:98vw;max-height:95vh;display:flex;flex-direction:column;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 18px 0 18px;">
                <span style="font-weight:600;color:#9B59B6;font-size:1.2em;">Cuentaselo a Mamá Tata IA -Beta-</span>
                <button id="close-chat-modal" style="background:none;border:none;font-size:1.5em;color:#9B59B6;cursor:pointer;">&times;</button>
            </div>
            <iframe id="chat-iframe" src="chat.html" style="border:none;width:100%;height:650px;border-radius:0 0 16px 16px;"></iframe>
        </div>
    </div>

    <div class="container">
        <h1>¿Cómo te sentiste hoy?</h1>

        <div class="info-section">
            <p>Usuario Actual: <span id="currentUserDisplay">Cargando...</span></p>
            <div class="date-selector-container">
                <label for="dateSelector">Selecciona el día:</label>
                <input type="date" id="dateSelector">
            </div>
            <p id="statusMessage"></p>
        </div>
        
        <div id="loadingIndicator" style="display: none;">Cargando datos...</div>

        <div id="emotionBoard" class="emotion-board">
            </div>

        <div class="action-buttons-container">
            <button id="saveButton" class="action-button" disabled>Guardar Emoción</button>
            <a href="inicio.php" class="action-button" style="background:#007bff;">Regresar a Inicio</a>
        </div>
    </div>

    <script>
        // --- DATOS DEL USUARIO  ---
        const usuarioActual = {
            usuario: "<?php echo strtoupper(htmlspecialchars($usuario_actual_php, ENT_QUOTES, 'UTF-8')); ?>",
            token: "<?php echo htmlspecialchars($token_usuario_php, ENT_QUOTES, 'UTF-8'); ?>",
            nombre: "<?php echo htmlspecialchars($nombre_usuario_php, ENT_QUOTES, 'UTF-8'); ?>"
        };
        const API_ENDPOINT = 'api.php';

        // --- DATOS DEL FRONTEND ---
        let frontendEmocionesPorGrupo = {};
        let frontendDatosUsuariosMap = {}; // Se llenará desde la API
        let frontendDatosEstrellasPorFecha = []; 
        let frontendClasesCSS = {};

        let selectedDate = ''; 
        let todayDate = '';     

        const emotionBoardElement = document.getElementById('emotionBoard');
        const currentUserDisplayElement = document.getElementById('currentUserDisplay');
        const dateSelectorElement = document.getElementById('dateSelector');
        const statusMessageElement = document.getElementById('statusMessage');
        const loadingIndicatorElement = document.getElementById('loadingIndicator');
        const saveButtonElement = document.getElementById('saveButton');


        // --- LLAMADAS A LA API ---
        async function callApi(action, data = {}) {
            const payload = {
                usuario: usuarioActual.usuario,
                token: usuarioActual.token,
                accion: action,
                ...data 
            };

            try {
                const response = await fetch(API_ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload)
                });

                const responseData = await response.json();

                if (!response.ok) {
                    throw new Error(responseData.error || `Error HTTP: ${response.status}`);
                }
                if (action === 'save_emotion') {
                    if (!responseData.success) {
                        throw new Error(responseData.message || 'Error al guardar la emoción.');
                    }
                }
                return responseData;
            } catch (error) {
                console.error(`Error en API (${action}):`, error.message);
                statusMessageElement.textContent = `Error: ${error.message}`;
                statusMessageElement.className = 'error';
                throw error; 
            }
        }
        
        async function fetchEmocionesAPI() {
            console.log(`API CALL: ${API_ENDPOINT}, Accion: get_emotion_groups`);
            // loadingIndicatorElement.style.display = 'block'; // Gestionado en inicializarApp
            // emotionBoardElement.style.display = 'none';
            // try { // El try-catch general está en inicializarApp
                const emociones = await callApi('get_emotion_groups');
                frontendEmocionesPorGrupo = emociones;
                return frontendEmocionesPorGrupo;
            // } finally {
                // No ocultamos loadingIndicator aquí
            // }
        }

        async function fetchUsuariosMapAPI() {
            console.log(`API CALL: ${API_ENDPOINT}, Accion: get_users`);
            const usersArray = await callApi('get_users'); 
            //console.log('Respuesta de get_users:', usersArray);
            // Normalizar las claves de frontendDatosUsuariosMap a mayúsculas al cargar los datos
            const usersMap = {};
            if (usersArray && Array.isArray(usersArray)) {
                usersArray.forEach(user => {
                    usersMap[user.usuario.toUpperCase()] = { nombre: user.nombre };
                });
            }
            frontendDatosUsuariosMap = usersMap;
            //console.log('Mapa de usuarios creado:', frontendDatosUsuariosMap);
            return frontendDatosUsuariosMap;
        }


        async function fetchEstrellasDelDiaAPI(fechaDDMMYYYY) {
            console.log(`API CALL: ${API_ENDPOINT}, Accion: get_stars_for_date, Dia: ${fechaDDMMYYYY}`);
            // loadingIndicatorElement.style.display = 'block'; // Gestionado en inicializarApp
            // emotionBoardElement.style.display = 'none';
            // try { // El try-catch general está en inicializarApp
                const estrellas = await callApi('get_stars_for_date', { fecha: fechaDDMMYYYY });
                console.log('Estrellas recibidas de la API:', estrellas);



                // frontendDatosEstrellasPorFecha = estrellas || []; 
                frontendDatosEstrellasPorFecha = (estrellas || []).map(e => ({
                ...e,
                relX: e.relX !== undefined ? parseFloat(e.relX)
                    : (e.rel_x !== undefined ? parseFloat(e.rel_x)
                    : (e.posicion_x !== undefined ? parseFloat(e.posicion_x) : undefined)),
                relY: e.relY !== undefined ? parseFloat(e.relY)
                    : (e.rel_y !== undefined ? parseFloat(e.rel_y)
                    : (e.posicion_y !== undefined ? parseFloat(e.posicion_y) : undefined))
                }));



                return frontendDatosEstrellasPorFecha;
            // } finally {
                // loadingIndicatorElement.style.display = 'none'; // Gestionado en inicializarApp
                // emotionBoardElement.style.display = 'flex';
            // }
        }

        // --- NUEVO: Obtener clases CSS desde la API ---
        async function fetchClasesCSSAPI() {
            console.log(`API CALL: ${API_ENDPOINT}, Accion: get_css_class`);
            const clases = await callApi('get_css_class');
            // Mapear por titulo (ejemplo: .group-verde)
            const clasesMap = {};
            if (clases && Array.isArray(clases)) {
                clases.forEach(c => {
                    clasesMap[c.titulo] = {
                        background: c.background,
                        border: c.border
                    };
                });
            }
            frontendClasesCSS = clasesMap;
            return frontendClasesCSS;
        }

        // --- FUNCIONES DE LA APLICACIÓN ---
        function formatDateToYYYYMMDD(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function formatDateToDDMMYYYY(dateStringYYYYMMDD) {
            const [year, month, day] = dateStringYYYYMMDD.split('-');
            return `${day}/${month}/${year}`;
        }

        async function inicializarApp() {
            loadingIndicatorElement.style.display = 'block';
            emotionBoardElement.style.display = 'none';
            statusMessageElement.textContent = '';

            currentUserDisplayElement.textContent = usuarioActual.nombre;
            
            todayDate = formatDateToYYYYMMDD(new Date());
            selectedDate = todayDate; 
            dateSelectorElement.value = selectedDate;

            try {
                // Cargar datos en paralelo para mejorar la percepción de velocidad
                await Promise.all([
                    fetchEmocionesAPI(),
                    fetchUsuariosMapAPI(),
                    fetchClasesCSSAPI() // NUEVO: cargar clases CSS dinámicas
                ]);
                // Las estrellas dependen de la fecha seleccionada, cargar después o junto si es para hoy
                await fetchEstrellasDelDiaAPI(formatDateToDDMMYYYY(selectedDate));
                
                renderizarPizarron();

            } catch (error) {
                // El error ya se muestra en statusMessage por callApi
                emotionBoardElement.innerHTML = '<p class="error" style="width:100%; text-align:center;">No se pudieron cargar los datos iniciales, por favor inicie sesión nuevamente.</p>';
                // Mostrar overlay tipo "¡Gracias!" pero con mensaje de sesión
                mostrarOverlaySesion();
                // Llamar a logout por AJAX y redirigir después de mostrar el mensaje
                fetch('logout.php', { method: 'POST', credentials: 'same-origin' })
                    .finally(() => {
                        setTimeout(() => {
                            window.location.href = 'login.php';
                        }, 2500);
                    });
            } finally {
                loadingIndicatorElement.style.display = 'none';
                emotionBoardElement.style.display = 'flex'; // Asegurar que el tablero (o su error) se muestre
            }

            dateSelectorElement.addEventListener('change', async (event) => {
                selectedDate = event.target.value;
                statusMessageElement.textContent = '';
                loadingIndicatorElement.style.display = 'block';
                emotionBoardElement.style.display = 'none';
                try {
                    await fetchEstrellasDelDiaAPI(formatDateToDDMMYYYY(selectedDate));
                    renderizarPizarron();
                } catch (error) {
                     renderizarPizarron(); 
                } finally {
                    loadingIndicatorElement.style.display = 'none';
                    emotionBoardElement.style.display = 'flex';
                }
            });

            saveButtonElement.addEventListener('click', handleGuardarClick);
        }

        function crearEstrellaElement(usuarioId, esUsuarioActual = false) {
            console.log('Creando estrella para usuario:', usuarioId);
            console.log('Datos del usuario en el mapa:', frontendDatosUsuariosMap[usuarioId]);
            
            const starDiv = document.createElement('div');
            starDiv.classList.add('star');
            if (esUsuarioActual) {
                starDiv.classList.add('current-user-star');
            }
            
            const icon = document.createElement('i');
            icon.className = 'fas fa-star';
            
            const nameSpan = document.createElement('span');
            // Ajustar para mostrar el nombre del usuario con su formato original en la interfaz visual
            const nombreUsuario = frontendDatosUsuariosMap[usuarioId.toUpperCase()]?.nombre || usuarioId;
            const nombreUsuarioComparacion = nombreUsuario.toUpperCase();
            console.log('Nombre asignado a la estrella:', nombreUsuario);
            
            nameSpan.textContent = "";
            
            starDiv.appendChild(icon);
            starDiv.appendChild(nameSpan);
            return starDiv;
        }

        function renderizarPizarron() {
            console.log('Iniciando renderizado del pizarrón');
            console.log('Estado actual de frontendDatosEstrellasPorFecha:', frontendDatosEstrellasPorFecha);
            console.log('Estado actual de frontendDatosUsuariosMap:', frontendDatosUsuariosMap);
            
            emotionBoardElement.innerHTML = '';
            const esHoy = selectedDate === todayDate;
            saveButtonElement.disabled = true; 

            const estrellasDelDiaArray = frontendDatosEstrellasPorFecha || []; 
            let currentUserStarForDay = estrellasDelDiaArray.find(s => s.id_usuario.toUpperCase() === usuarioActual.usuario.toUpperCase());
            console.log('Emoción actual del usuario:', currentUserStarForDay);

            if (currentUserStarForDay) {
                if (esHoy) {
                    statusMessageElement.textContent = `Hoy (${formatDateToDDMMYYYY(selectedDate)}) te sientes: ${currentUserStarForDay.nombre_emocion}. Puedes cambiarla y guardar.`;
                    statusMessageElement.className = '';
                    saveButtonElement.disabled = false; 
                } else {
                    statusMessageElement.textContent = `El ${formatDateToDDMMYYYY(selectedDate)} te sentiste: ${currentUserStarForDay.nombre_emocion}. (Solo lectura)`;
                    statusMessageElement.className = '';
                }
            } else {
                if (esHoy) {
                    statusMessageElement.textContent = `Aún no has registrado tu emoción para hoy (${formatDateToDDMMYYYY(selectedDate)}). ¡Selecciona una!`;
                     statusMessageElement.className = '';
                } else {
                    statusMessageElement.textContent = `No registraste emoción el ${formatDateToDDMMYYYY(selectedDate)}.`;
                    statusMessageElement.className = '';
                }
            }

            for (const grupoNombre in frontendEmocionesPorGrupo) {
                const grupoData = frontendEmocionesPorGrupo[grupoNombre];
                const groupDiv = document.createElement('div');
                // Obtener la clase CSS dinámica (ejemplo: .group-verde)
                const claseCss = grupoData.colorClass || 'group-default';
                const claseCssKey = claseCss.startsWith('.') ? claseCss : '.' + claseCss;
                // Aplicar estilos dinámicos si existen en frontendClasesCSS
                if (frontendClasesCSS[claseCssKey]) {
                    groupDiv.style.backgroundColor = frontendClasesCSS[claseCssKey].background;
                    groupDiv.style.borderLeft = `5px solid ${frontendClasesCSS[claseCssKey].border}`;
                }
                groupDiv.classList.add('emotion-group');
                groupDiv.style.transform = `rotate(${(Math.random() * 4) - 2}deg)`;

                grupoData.emociones.forEach(emocion => {
                    const categoryDiv = document.createElement('div');
                    categoryDiv.classList.add('emotion-category');
                    categoryDiv.dataset.emocion = emocion;

                    if (esHoy) {
                        categoryDiv.classList.add('editable');
                        categoryDiv.addEventListener('click', (event) => manejarClickEmocion(event, emocion));
                    } else {
                        categoryDiv.classList.add('disabled');
                    }
                    
                    const categoryTitle = document.createElement('h3');
                    categoryTitle.textContent = emocion;
                    categoryDiv.appendChild(categoryTitle);
                    
                    estrellasDelDiaArray.forEach(estrella => {
                        if (estrella.nombre_emocion && estrella.nombre_emocion.toUpperCase() === emocion.toUpperCase()) {
                            const esDelUsuarioActual = estrella.id_usuario === usuarioActual.usuario;
                            const starElement = crearEstrellaElement(estrella.id_usuario, esDelUsuarioActual);
                            
                            const starVisualWidth = 80;
                            const starVisualHeight = 70;
                            const containerWidth = categoryDiv.clientWidth;
                            const containerHeight = categoryDiv.clientHeight;


                            if (estrella.relX !== undefined && estrella.relY !== undefined) {
                                // Renderiza de forma responsiva
                                starElement.style.left = `${estrella.relX * 100}%`;
                                starElement.style.top = `${estrella.relY * 100}%`;
                                starElement.style.transform = 'translate(-50%, -50%)'; // Centrar la estrella
                                
                                console.log('⭐ Estrella con porcentajes:', { 
                                    leftPercent: `${estrella.relX * 100}%`, 
                                    topPercent: `${estrella.relY * 100}%`
                                });
                             } else { 
                                starElement.style.left = `${Math.random() * 50 + 5}px`; 
                                starElement.style.top = `${Math.random() * 50 + 45}px`;
                            }
                            categoryDiv.appendChild(starElement);
                        }
                    });
                    groupDiv.appendChild(categoryDiv);
                });
                emotionBoardElement.appendChild(groupDiv);
            }



        }

function manejarClickEmocion(event, emocionSeleccionada) {
    if (selectedDate !== todayDate) { 
        statusMessageElement.textContent = "Solo puedes registrar o cambiar tu emoción para el día de hoy.";
        statusMessageElement.className = 'error';
        return;
    }
    if (event.target !== event.currentTarget) {
        return;
    }

    const categoryDivElement = event.currentTarget;
    
    try {
        const rect = categoryDivElement.getBoundingClientRect();
        
        // Coordenadas del click
        const clickX = event.clientX - rect.left;
        const clickY = event.clientY - rect.top;
        
        // Convertir a relativas con límites seguros
        const relX = Math.max(0.05, Math.min(0.95, clickX / rect.width));
        const relY = Math.max(0.05, Math.min(0.95, clickY / rect.height));


        let estrellasDeHoy = frontendDatosEstrellasPorFecha || [];
        const indiceEstrellaUsuario = estrellasDeHoy.findIndex(s => s.id_usuario.toUpperCase() === usuarioActual.usuario.toUpperCase());

        if (indiceEstrellaUsuario > -1) {
            estrellasDeHoy[indiceEstrellaUsuario].nombre_emocion = emocionSeleccionada;
            estrellasDeHoy[indiceEstrellaUsuario].relX = relX;
            estrellasDeHoy[indiceEstrellaUsuario].relY = relY;
        } else {
            estrellasDeHoy.push({
                id_usuario: usuarioActual.usuario.toUpperCase(),
                nombre_emocion: emocionSeleccionada,
                relX: relX,
                relY: relY
            });
        }
        
        frontendDatosEstrellasPorFecha = [...estrellasDeHoy];
        saveButtonElement.disabled = false;
        renderizarPizarron();
        
    } catch (error) {
        console.error('Error en manejarClickEmocion:', error);
        statusMessageElement.textContent = 'Error al procesar el click. Inténtalo de nuevo.';
    }
}

        async function handleGuardarClick() {
            if (selectedDate !== todayDate) {
                statusMessageElement.textContent = "Solo puedes guardar tu emoción para el día de hoy.";
                statusMessageElement.className = 'error';
                console.error("Intento de guardado en un día no editable.");
                return;
            }

            const estrellasDeHoy = frontendDatosEstrellasPorFecha || []; 
            // Ajustar la lógica para verificar correctamente si ya existe una emoción registrada para el usuario actual
            const emocionUsuarioHoy = frontendDatosEstrellasPorFecha.find(s => s.id_usuario.toUpperCase() === usuarioActual.usuario.toUpperCase());

            if (emocionUsuarioHoy) {
                statusMessageElement.textContent = 'Guardando...';
                statusMessageElement.className = '';
                saveButtonElement.disabled = true;

                try {
                    const apiResult = await callApi('save_emotion', {
                        nombre_emocion: emocionUsuarioHoy.nombre_emocion.toUpperCase(),
                        posicion_x: emocionUsuarioHoy.relX,
                        posicion_y: emocionUsuarioHoy.relY
                    });

                    mostrarGraciasYSerpentinas();
                    // Redirigir después de 3 segundos
                    setTimeout(() => {
                        window.location.href = 'inicio.php';
                    }, 3000);

                } catch (error) {
                    saveButtonElement.disabled = false; 
                }
            } else {
                statusMessageElement.textContent = "Por favor, selecciona una emoción para hoy antes de guardar.";
                statusMessageElement.className = 'error';
            }
        }

        // --- Serpentinas y mensaje de gracias ---
        function mostrarGraciasYSerpentinas() {
            // Overlay de gracias
            const overlay = document.createElement('div');
            overlay.className = 'gracias-overlay';
            overlay.innerHTML = '¡Gracias!';
            document.body.appendChild(overlay);

            // Confetti
            const confetti = document.createElement('div');
            confetti.className = 'confetti';
            document.body.appendChild(confetti);
            const colores = ['#FFD700', '#FF69B4', '#4CAF50', '#00BCD4', '#FF9800', '#BA68C8', '#F8BBD0'];
            for (let i = 0; i < 32; i++) {
                const piece = document.createElement('div');
                piece.className = 'confetti-piece';
                piece.style.left = Math.random() * 100 + 'vw';
                piece.style.background = colores[Math.floor(Math.random()*colores.length)];
                piece.style.animationDelay = (Math.random()*0.7) + 's';
                confetti.appendChild(piece);
            }
            // Remover overlay y confetti después de 3s (coincide con el redirect)
            setTimeout(() => {
                overlay.remove();
                confetti.remove();
            }, 2900);
        }

        function mostrarOverlaySesion() {
            // Overlay de cierre de sesión
            const overlay = document.createElement('div');
            overlay.className = 'gracias-overlay';
            overlay.innerHTML = '¡Inicie sesión nuevamente!';
            document.body.appendChild(overlay);
            // Confetti opcional (puedes quitar si no lo quieres)
            const confetti = document.createElement('div');
            confetti.className = 'confetti';
            document.body.appendChild(confetti);
            const colores = ['#FFD700', '#FF69B4', '#4CAF50', '#00BCD4', '#FF9800', '#BA68C8', '#F8BBD0'];
            for (let i = 0; i < 24; i++) {
                const piece = document.createElement('div');
                piece.className = 'confetti-piece';
                piece.style.left = Math.random() * 100 + 'vw';
                piece.style.background = colores[Math.floor(Math.random()*colores.length)];
                piece.style.animationDelay = (Math.random()*0.7) + 's';
                confetti.appendChild(piece);
            }
            setTimeout(() => {
                overlay.remove();
                confetti.remove();
            }, 2400);
        }

        document.addEventListener('DOMContentLoaded', inicializarApp);

        // --- CHAT BURBUJA Y MODAL ---
        const chatBubble = document.getElementById('chat-bubble');
        const chatModal = document.getElementById('chat-modal');
        const closeChatModal = document.getElementById('close-chat-modal');
        const chatIframe = document.getElementById('chat-iframe');

        chatBubble.addEventListener('click', () => {
            chatModal.style.display = 'flex';
        });
        closeChatModal.addEventListener('click', () => {
            chatModal.style.display = 'none';
        });
        // Cerrar modal si se hace click fuera del contenido
        chatModal.addEventListener('click', (e) => {
            if (e.target === chatModal) chatModal.style.display = 'none';
        });

        // --- Comunicación con el iframe del chat ---
        window.addEventListener('message', function(event) {
            // Solo aceptar mensajes de nuestro propio dominio
            // if (event.origin !== window.location.origin) return;
            const data = event.data;
            if (data && data.tipo === 'seleccion_emocion' && data.id_emocion) {
                seleccionarEmocionDesdeChat(data.id_emocion);
                // chatModal.style.display = 'none'; // Ya no se cierra automáticamente
            }
        });

        // --- Función para seleccionar emoción desde el chat ---
        function seleccionarEmocionDesdeChat(idEmocion) {
            // Buscar la emoción en el pizarrón y simular click automático con coordenadas random
            // Suponiendo que cada burbuja/emoción tiene un atributo data-id-emocion o data-emocion
            const burbuja = document.querySelector('[data-id-emocion="' + idEmocion + '"]') || document.querySelector('[data-emocion="' + idEmocion + '"]');
            if (burbuja) {
                // Generar coordenadas random (0.1 a 0.9)
                const relX = Math.random() * 0.8 + 0.1;
                const relY = Math.random() * 0.8 + 0.1;
                // Simular el proceso de selección como en manejarClickEmocion
                try {
                    statusMessageElement.className = '';
                    // Simular click en la emoción
                    manejarClickEmocion({
                        target: burbuja,
                        currentTarget: burbuja,
                        clientX: burbuja.getBoundingClientRect().left + relX * burbuja.clientWidth,
                        clientY: burbuja.getBoundingClientRect().top + relY * burbuja.clientHeight,
                        preventDefault: () => {}
                    }, idEmocion);
                } catch (error) {
                    console.error('Error al seleccionar emoción desde chat:', error);
                }
            }
        }
    </script>
</body>
</html>