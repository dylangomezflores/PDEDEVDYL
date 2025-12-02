<?php
require_once 'conexion.php';

// --- Función para enviar respuestas JSON ---
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data);
    exit;
}

// --- Obtener datos del POST ---
// Decodificar el cuerpo de la solicitud si es JSON, de lo contrario usar $_POST
$input_data = [];
if (strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false) {
    $json_input = file_get_contents('php://input');
    $input_data = json_decode($json_input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        json_response(['error' => 'JSON inválido en la solicitud.'], 400);
    }
} else {
    // Si no es JSON, asumimos form-data (aunque el frontend envía JSON)
    // Esto es más un fallback, el frontend está configurado para enviar JSON
    $input_data = $_POST;
}


$usuario_req = isset($input_data['usuario']) ? trim($input_data['usuario']) : null;
$token_req = isset($input_data['token']) ? trim($input_data['token']) : null;
$accion_req = isset($input_data['accion']) ? trim($input_data['accion']) : null;

// --- Validación inicial de parámetros obligatorios ---
if (empty($usuario_req) || empty($token_req)) {
    json_response(['error' => 'Parámetros "usuario" y "token" son obligatorios.'], 401);
}

// --- Validación del Token ---
try {
    // Usar EXEC y parámetros nombrados para SQL Server
    $sql_token = "EXEC SP_VALIDAR_USUARIO @BANDERA = :bandera, @P_USUARIO = :usuario, @P_CONTRASENA = :token";
    $bandera_token = 2;
    $stmt_token = $pdo->prepare($sql_token);
    $stmt_token->bindParam(':bandera', $bandera_token, PDO::PARAM_INT);
    $stmt_token->bindParam(':usuario', $usuario_req, PDO::PARAM_STR);
    $stmt_token->bindParam(':token', $token_req, PDO::PARAM_STR);
    $stmt_token->execute();
    $token_result = $stmt_token->fetch(PDO::FETCH_ASSOC);
    $stmt_token->closeCursor();

    if (!$token_result || !isset($token_result['RESULTADO']) || $token_result['RESULTADO'] !== 'OK') {
        json_response(['error' => 'Token inválido por tiempo o doble sesión. Por favor, inicie sesión nuevamente.'], 401);
    }
} catch (PDOException $e) {
    json_response(['error' => 'Error al validar el token: ' . $e->getMessage()], 500);
}

// --- Manejo de Acciones ---
if (empty($accion_req)) {
    json_response(['error' => 'Parámetro "accion" es obligatorio.'], 400);
}

try {
    switch ($accion_req) {
        case 'get_emotion_groups': // Corresponde a opcion_param = 1
            $stmt = $pdo->prepare("EXEC sp_obtener_datos_pizarron @opcion_param = 1, @fecha_param = NULL, @id_usuario_param = NULL, @nombre_emocion_param = NULL, @posicion_x_param = NULL, @posicion_y_param = NULL");
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            // Reestructurar para el frontend
            $structured_emotions = [];
            foreach ($results as $row) {
                $nombre_grupo = $row['nombre_grupo'];
                if (!isset($structured_emotions[$nombre_grupo])) {
                    $structured_emotions[$nombre_grupo] = [
                        'colorClass' => $row['clase_css_grupo'],
                        'emociones' => []
                    ];
                }
                $structured_emotions[$nombre_grupo]['emociones'][] = $row['nombre_emocion'];
            }
            json_response($structured_emotions);
            break;

        case 'get_stars_for_date': // Corresponde a opcion_param = 2
            $fecha_ddmmyyyy = isset($input_data['fecha']) ? trim($input_data['fecha']) : null;
            if (empty($fecha_ddmmyyyy)) {
                json_response(['error' => 'Parámetro "fecha" (dd/mm/yyyy) es obligatorio para esta acción.'], 400);
            }

            // Convertir fecha dd/mm/yyyy a YYYY-MM-DD para la BD
            $date_parts = explode('/', $fecha_ddmmyyyy);
            if (count($date_parts) === 3 && checkdate($date_parts[1], $date_parts[0], $date_parts[2])) {
                $fecha_yyyymmdd = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
            } else {
                json_response(['error' => 'Formato de "fecha" inválido. Usar dd/mm/yyyy.'], 400);
            }
            
            $stmt = $pdo->prepare("EXEC sp_obtener_datos_pizarron @opcion_param = 2, @fecha_param = :fecha, @id_usuario_param = NULL, @nombre_emocion_param = NULL, @posicion_x_param = NULL, @posicion_y_param = NULL");
            $stmt->bindParam(':fecha', $fecha_yyyymmdd, PDO::PARAM_STR);
            $stmt->execute();
            $estrellas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            json_response($estrellas);
            break;

        case 'save_emotion': // Corresponde a opcion_param = 3
            $nombre_emocion = isset($input_data['nombre_emocion']) ? trim($input_data['nombre_emocion']) : null;
            $posicion_x = isset($input_data['posicion_x']) ? (float)$input_data['posicion_x'] : null;
            $posicion_y = isset($input_data['posicion_y']) ? (float)$input_data['posicion_y'] : null;
            $comentario = isset($input_data['comentario']) ? trim($input_data['comentario']) : null;

            if (empty($nombre_emocion) || !is_numeric($posicion_x) || !is_numeric($posicion_y)) {
                json_response(['error' => 'Parámetros "nombre_emocion", "posicion_x", "posicion_y" son obligatorios y deben ser válidos.'], 400);
            }

            $stmt = $pdo->prepare("EXEC sp_obtener_datos_pizarron @opcion_param = 3, @fecha_param = NULL, @id_usuario_param = :id_usuario, @nombre_emocion_param = :nombre_emocion, @posicion_x_param = :pos_x, @posicion_y_param = :pos_y, @comentario = :comentario");
            $stmt->bindParam(':id_usuario', $usuario_req, PDO::PARAM_STR);
            $stmt->bindParam(':nombre_emocion', $nombre_emocion, PDO::PARAM_STR);
            $stmt->bindParam(':pos_x', $posicion_x, PDO::PARAM_STR); // Usar STR para float
            $stmt->bindParam(':pos_y', $posicion_y, PDO::PARAM_STR); // Usar STR para float
            $stmt->bindParam(':comentario', $comentario, PDO::PARAM_STR);
            $stmt->execute();
            $save_result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            
            if ($save_result && isset($save_result['Mensaje_Resultado']) && strpos($save_result['Mensaje_Resultado'], 'Error') === false) {
                 json_response(['success' => true, 'message' => $save_result['Mensaje_Resultado']]);
            } else {
                 json_response(['success' => false, 'message' => $save_result['Mensaje_Resultado'] ?? 'Error desconocido al guardar la emoción.'], 400); // O 500 si es error de BD
            }
            break;

        case 'get_users': // Corresponde a bandera 3
            $sql_usuarios = "EXEC SP_VALIDAR_USUARIO @BANDERA = 3, @P_USUARIO = '', @P_CONTRASENA = ''";
            $stmt = $pdo->prepare($sql_usuarios);
            $stmt->execute();
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            $usuarios_simplificados = array_map(function($row) {
                $nombre = $row['NOMBRE'];

                return [
                    'usuario' => $row['USUARIO'],
                    'nombre' => $nombre
                ];
            }, $usuarios);

            json_response($usuarios_simplificados);
            break;    

        case 'get_css_class': // Corresponde a opcion_param = 4
            $stmt = $pdo->prepare("EXEC sp_obtener_datos_pizarron @opcion_param = 4, @fecha_param = NULL, @id_usuario_param = NULL, @nombre_emocion_param = NULL, @posicion_x_param = NULL, @posicion_y_param = NULL");
            $stmt->execute();
            $clases_css = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            json_response($clases_css);
            break;

        default:
            json_response(['error' => 'Acción no válida o no especificada.'], 400);
            break;
    }
} catch (PDOException $e) {
    // Capturar errores específicos de la ejecución de SPs o consultas
    json_response(['error' => 'Error en la operación de base de datos: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    // Capturar otros errores generales
    json_response(['error' => 'Error inesperado en el servidor: ' . $e->getMessage()], 500);
}

?>
