<?php
// configuracion.php
session_start();
require_once 'conexion.php'; // Incluir el archivo de conexión a la BD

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

verificarPermiso2('ConfigurarColores');

$nombre_usuario = htmlspecialchars($_SESSION['usuario_info']['nombre']);
$mensaje_flash = '';
if (isset($_SESSION['flash_message_config'])) {
    $mensaje_flash = $_SESSION['flash_message_config'];
    unset($_SESSION['flash_message_config']);
}

$catalogo_seleccionado_key = $_GET['catalogo'] ?? 'grupos_emociones';

$catalogos_disponibles = [
    'grupos_emociones' => 'Grupos de Emociones',
    'emociones' => 'Emociones',
    'clases_css' => 'Clases CSS'
];

$items_catalogo = [];
$columnas_catalogo = [];
$campos_formulario_agregar = [];
$permite_agregar = true;
$permite_activar_desactivar = false; // Ya no aplica

// --- LÓGICA PARA PROCESAR ACCIONES (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'] ?? '';
    $catalogo_target_post = $_POST['catalogo_target'] ?? $catalogo_seleccionado_key;

    try {
        if ($accion === 'agregar_item' && isset($catalogos_disponibles[$catalogo_target_post])) {
            // Parámetros comunes
            $nombre_grupo = trim($_POST['nombre_grupo'] ?? '');
            $clase_css_grupo = trim($_POST['clase_css_grupo'] ?? '');
            $nombre_emocion = trim($_POST['nombre_emocion'] ?? '');
            $fk_id_grupo_emocion = $_POST['fk_id_grupo_emocion'] ?? null;
            $titulo = trim($_POST['titulo'] ?? '');
            $background = trim($_POST['background'] ?? '');
            $border = trim($_POST['border'] ?? '');

            $sp_call_str = "EXEC SP_GESTIONAR_EMOCIONES_CONFIG @P_BANDERA = :bandera, @P_CATALOGO_NOMBRE = :catalogo_nombre, @P_ID_GRUPO_EMOCION = :p_id_grupo_emocion, @P_NOMBRE_GRUPO = :p_nombre_grupo, @P_CLASE_CSS_GRUPO = :p_clase_css_grupo, @P_ID_EMOCION = :p_id_emocion, @P_NOMBRE_EMOCION = :p_nombre_emocion, @P_FK_ID_GRUPO_EMOCION = :p_fk_id_grupo_emocion, @P_ID_CLASE_CSS = :p_id_clase_css, @P_TITULO = :p_titulo, @P_BACKGROUND = :p_background, @P_BORDER = :p_border, @P_ACTIVO = :p_activo";

            $bind_params = [
                ':bandera' => 2,
                ':catalogo_nombre' => strtoupper($catalogo_target_post),
                ':p_id_grupo_emocion' => null,
                ':p_nombre_grupo' => null,
                ':p_clase_css_grupo' => null,
                ':p_id_emocion' => null,
                ':p_nombre_emocion' => null,
                ':p_fk_id_grupo_emocion' => null,
                ':p_id_clase_css' => null,
                ':p_titulo' => null,
                ':p_background' => null,
                ':p_border' => null,
                ':p_activo' => null // No se usa
            ];

            $valid_insert = false;
            if ($catalogo_target_post === 'grupos_emociones') {
                if (!empty($nombre_grupo)) {
                    $bind_params[':p_nombre_grupo'] = $nombre_grupo;
                    // Permitir que el usuario escriba manualmente la clase CSS (sin punto)
                    if ($clase_css_grupo !== '') {
                        $bind_params[':p_clase_css_grupo'] = ltrim($clase_css_grupo, '.');
                    } else {
                        $bind_params[':p_clase_css_grupo'] = null;
                    }
                    $valid_insert = true;
                } else {
                    $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => 'El nombre del grupo es obligatorio.'];
                }
            } elseif ($catalogo_target_post === 'emociones') {
                if (!empty($nombre_emocion) && !empty($fk_id_grupo_emocion)) {
                    $bind_params[':p_nombre_emocion'] = $nombre_emocion;
                    $bind_params[':p_fk_id_grupo_emocion'] = $fk_id_grupo_emocion;
                    $valid_insert = true;
                } else {
                    $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => 'El nombre de la emoción y el grupo son obligatorios.'];
                }
            } elseif ($catalogo_target_post === 'clases_css') {
                if (!empty($titulo)) {
                    $bind_params[':p_titulo'] = $titulo;
                    $bind_params[':p_background'] = $background !== '' ? $background : null;
                    $bind_params[':p_border'] = $border !== '' ? $border : null;
                    $valid_insert = true;
                } else {
                    $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => 'El título es obligatorio para la clase CSS.'];
                }
            }

            if ($valid_insert) {
                $stmt = $pdo->prepare($sp_call_str);
                $stmt->execute($bind_params);
                $resultado_sp = $stmt->fetch(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                if ($resultado_sp && $resultado_sp['RESULTADO'] == 'OK') {
                    $_SESSION['flash_message_config'] = ['tipo' => 'success', 'texto' => $resultado_sp['MENSAJE']];
                } else {
                    $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => $resultado_sp['MENSAJE'] ?? 'Error al agregar el item.'];
                }
            }
        } elseif ($accion === 'eliminar_item' && isset($catalogos_disponibles[$catalogo_target_post])) {
            // Eliminar registro según catálogo
            $sp_call_str = "EXEC SP_GESTIONAR_EMOCIONES_CONFIG @P_BANDERA = :bandera, @P_CATALOGO_NOMBRE = :catalogo_nombre, @P_ID_GRUPO_EMOCION = :p_id_grupo_emocion, @P_NOMBRE_GRUPO = :p_nombre_grupo, @P_CLASE_CSS_GRUPO = :p_clase_css_grupo, @P_ID_EMOCION = :p_id_emocion, @P_NOMBRE_EMOCION = :p_nombre_emocion, @P_FK_ID_GRUPO_EMOCION = :p_fk_id_grupo_emocion, @P_ID_CLASE_CSS = :p_id_clase_css, @P_TITULO = :p_titulo, @P_BACKGROUND = :p_background, @P_BORDER = :p_border, @P_ACTIVO = :p_activo";
            $bind_params = [
                ':bandera' => 4,
                ':catalogo_nombre' => strtoupper($catalogo_target_post),
                ':p_id_grupo_emocion' => null,
                ':p_nombre_grupo' => null,
                ':p_clase_css_grupo' => null,
                ':p_id_emocion' => null,
                ':p_nombre_emocion' => null,
                ':p_fk_id_grupo_emocion' => null,
                ':p_id_clase_css' => null,
                ':p_titulo' => null,
                ':p_background' => null,
                ':p_border' => null,
                ':p_activo' => null
            ];
            // Asignar el ID correcto según el catálogo
            if ($catalogo_target_post === 'grupos_emociones') {
                $bind_params[':p_id_grupo_emocion'] = $_POST['id_eliminar'] ?? null;
            } elseif ($catalogo_target_post === 'emociones') {
                $bind_params[':p_id_emocion'] = $_POST['id_eliminar'] ?? null;
            } elseif ($catalogo_target_post === 'clases_css') {
                $bind_params[':p_id_clase_css'] = $_POST['id_eliminar'] ?? null;
            }
            $stmt = $pdo->prepare($sp_call_str);
            $stmt->execute($bind_params);
            $resultado_sp = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            if ($resultado_sp && $resultado_sp['RESULTADO'] == 'OK') {
                $_SESSION['flash_message_config'] = ['tipo' => 'success', 'texto' => $resultado_sp['MENSAJE']];
            } else {
                $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => $resultado_sp['MENSAJE'] ?? 'Error al eliminar el item.'];
            }
            header('Location: configuracion.php?catalogo=' . $catalogo_target_post);
            exit;
        }
        // ...actualización y otras acciones pueden agregarse aquí si se requiere...
    } catch (PDOException $e) {
        error_log("Error en SP_GESTIONAR_EMOCIONES_CONFIG (configuracion): " . $e->getMessage());
        $_SESSION['flash_message_config'] = ['tipo' => 'error', 'texto' => 'Error de base de datos. Detalles: ' . $e->getMessage()];
    }
    header('Location: configuracion.php?catalogo=' . $catalogo_target_post);
    exit;
}

// --- DEFINIR ESTRUCTURA DEL CATÁLOGO SELECCIONADO ---
switch ($catalogo_seleccionado_key) {
    case 'grupos_emociones':
        $columnas_catalogo = [
            'ID_GRUPO_EMOCION' => 'ID',
            'NOMBRE_GRUPO' => 'Nombre del Grupo',
            'CLASE_CSS_GRUPO' => 'Clase CSS'
        ];
        // Para el select de clases CSS, obtener las clases existentes
        $clases_css = [];
        try {
            $stmt_css = $pdo->prepare("EXEC SP_GESTIONAR_EMOCIONES_CONFIG @P_BANDERA = 1, @P_CATALOGO_NOMBRE = 'CLASES_CSS', @P_ID_GRUPO_EMOCION = NULL, @P_NOMBRE_GRUPO = NULL, @P_CLASE_CSS_GRUPO = NULL, @P_ID_EMOCION = NULL, @P_NOMBRE_EMOCION = NULL, @P_FK_ID_GRUPO_EMOCION = NULL, @P_ID_CLASE_CSS = NULL, @P_TITULO = NULL, @P_BACKGROUND = NULL, @P_BORDER = NULL, @P_ACTIVO = NULL");
            $stmt_css->execute();
            $clases_css = $stmt_css->fetchAll(PDO::FETCH_ASSOC);
            $stmt_css->closeCursor();
            $clases_css = array_map(function($row) {
                $row_upper = [];
                foreach ($row as $k => $v) {
                    $row_upper[strtoupper($k)] = $v;
                }
                return $row_upper;
            }, $clases_css);
        } catch (PDOException $e) {
            $clases_css = [];
        }
        $campos_formulario_agregar = [
            ['name' => 'nombre_grupo', 'label' => 'Nombre del Grupo', 'type' => 'text', 'required' => true],
            // Cambiar a input manual (text) para clase_css_grupo
            ['name' => 'clase_css_grupo', 'label' => 'Clase CSS', 'type' => 'text', 'required' => false]
        ];
        break;
    case 'emociones':
        $columnas_catalogo = [
            'ID_EMOCION' => 'ID',
            'NOMBRE_EMOCION' => 'Nombre de la Emoción',
            'FK_ID_GRUPO_EMOCION' => 'ID Grupo',
            'NOMBRE_GRUPO_PADRE' => 'Grupo'
        ];
        // Para el select de grupos, obtener los grupos existentes
        $grupos_emociones = [];
        try {
            $stmt_grupos = $pdo->prepare("EXEC SP_GESTIONAR_EMOCIONES_CONFIG @P_BANDERA = 1, @P_CATALOGO_NOMBRE = 'GRUPOS_EMOCIONES', @P_ID_GRUPO_EMOCION = NULL, @P_NOMBRE_GRUPO = NULL, @P_CLASE_CSS_GRUPO = NULL, @P_ID_EMOCION = NULL, @P_NOMBRE_EMOCION = NULL, @P_FK_ID_GRUPO_EMOCION = NULL, @P_ID_CLASE_CSS = NULL, @P_TITULO = NULL, @P_BACKGROUND = NULL, @P_BORDER = NULL, @P_ACTIVO = NULL");
            $stmt_grupos->execute();
            $grupos_emociones = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);
            $stmt_grupos->closeCursor();
            // Normalizar claves a mayúsculas
            $grupos_emociones = array_map(function($row) {
                $row_upper = [];
                foreach ($row as $k => $v) {
                    $row_upper[strtoupper($k)] = $v;
                }
                return $row_upper;
            }, $grupos_emociones);
        } catch (PDOException $e) {
            $grupos_emociones = [];
        }
        $campos_formulario_agregar = [
            ['name' => 'nombre_emocion', 'label' => 'Nombre de la Emoción', 'type' => 'text', 'required' => true],
            ['name' => 'fk_id_grupo_emocion', 'label' => 'Grupo de Emoción', 'type' => 'select', 'options' => $grupos_emociones, 'required' => true, 'option_value' => 'ID_GRUPO_EMOCION', 'option_label' => 'NOMBRE_GRUPO']
        ];
        break;
    case 'clases_css':
        $columnas_catalogo = [
            'ID_CLASE_CSS' => 'ID',
            'TITULO' => 'Título',
            'BACKGROUND' => 'Background',
            'BORDER' => 'Border'
        ];
        $campos_formulario_agregar = [
            ['name' => 'titulo', 'label' => 'Título', 'type' => 'text', 'required' => true],
            [
                'name' => 'background',
                'label' => 'Background (opcional)',
                'type' => 'color',
                'inputmode' => 'color',
                'required' => false
            ],
            [
                'name' => 'border',
                'label' => 'Border (opcional)',
                'type' => 'color',
                'inputmode' => 'color',
                'required' => false
            ]
        ];
        break;
    default:
        $catalogo_seleccionado_key = 'grupos_emociones';
        header('Location: configuracion.php?catalogo=grupos_emociones');
        exit;
}

// --- OBTENER DATOS DEL CATÁLOGO SELECCIONADO ---
try {
    $stmt_catalogo = $pdo->prepare("EXEC SP_GESTIONAR_EMOCIONES_CONFIG @P_BANDERA = 1, @P_CATALOGO_NOMBRE = :catalogo_nombre, @P_ID_GRUPO_EMOCION = NULL, @P_NOMBRE_GRUPO = NULL, @P_CLASE_CSS_GRUPO = NULL, @P_ID_EMOCION = NULL, @P_NOMBRE_EMOCION = NULL, @P_FK_ID_GRUPO_EMOCION = NULL, @P_ID_CLASE_CSS = NULL, @P_TITULO = NULL, @P_BACKGROUND = NULL, @P_BORDER = NULL, @P_ACTIVO = NULL");
    $stmt_catalogo->bindValue(':catalogo_nombre', strtoupper($catalogo_seleccionado_key), PDO::PARAM_STR);
    $stmt_catalogo->execute();
    $items_catalogo = $stmt_catalogo->fetchAll(PDO::FETCH_ASSOC);
    $stmt_catalogo->closeCursor();
    // Normalizar claves a mayúsculas para que coincidan con las columnas
    $items_catalogo = array_map(function($row) {
        $row_upper = [];
        foreach ($row as $k => $v) {
            $row_upper[strtoupper($k)] = $v;
        }
        return $row_upper;
    }, $items_catalogo);
} catch (PDOException $e) {
    error_log("Error al cargar catálogo " . $catalogo_seleccionado_key . ": " . $e->getMessage());
    $mensaje_flash = ['tipo' => 'error', 'texto' => 'Error al cargar datos del catálogo: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Catálogos - Emociones</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 20px auto; padding: 25px; background-color: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #e9ecef; }
        .header h1 { font-family: 'Fredoka One', cursive; color: #9B59B6; /* Morado config */ font-size: 2.3rem; margin: 0; }
        .nav-links-top { margin-bottom: 25px; }
        .nav-links-top a { margin-right: 20px; text-decoration: none; color: #007bff; font-weight: 600; font-size: 1rem; }
        .nav-links-top a:hover { text-decoration: underline; }
        
        .catalogo-nav { margin-bottom: 30px; display: flex; flex-wrap: wrap; gap: 10px; }
        .catalogo-nav a {
            padding: 10px 18px; text-decoration: none; border-radius: 8px;
            background-color: #e9ecef; color: #495057; font-weight: 500;
            transition: background-color 0.2s, color 0.2s;
        }
        .catalogo-nav a.active, .catalogo-nav a:hover { background-color: #9B59B6; color: white; }

        .btn { padding: 10px 15px; border-radius: 8px; text-decoration: none; font-weight: 600; cursor: pointer; border: none; transition: background-color 0.3s ease, transform 0.1s ease; font-size: 0.9rem; }
        .btn-primary { background-color: #007bff; color: white; } .btn-primary:hover { background-color: #0056b3; }
        .btn-success { background-color: #28a745; color: white; } .btn-success:hover { background-color: #1e7e34; }
        .btn-danger { background-color: #dc3545; color: white; } .btn-danger:hover { background-color: #b02a37; }
        .btn-sm { padding: 6px 10px; font-size: 0.8rem; }

        .table-responsive { overflow-x: auto; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #dee2e6; }
        th { background-color: #f1f3f5; font-weight: 600; }
        tr:hover { background-color: #f8f9fa; }
        .badge { padding: 5px 10px; border-radius: 15px; font-size: 0.8em; font-weight: 600; }
        .badge-success { background-color: #28a745; color: white; }
        .badge-danger { background-color: #dc3545; color: white; }

        .form-agregar {
            margin-top: 20px; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; background-color: #f8f9fa;
        }
        .form-agregar h3 { margin-top: 0; color: #495057; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input[type="text"], .form-group input[type="email"], .form-group select {
            width: calc(100% - 22px); padding: 10px; border: 1px solid #ced4da; border-radius: 6px;
        }
        .flash-message { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-size: 1rem; }
        .flash-message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .flash-message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .no-items { text-align: center; padding: 20px; font-size: 1.1em; color: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav-links-top">
            <a href="inicio.php">🏠 Volver al Inicio</a>
        </div>
        <div class="header">
            <h1>Configuración de Catálogos</h1>
        </div>

        <?php if ($mensaje_flash): ?>
            <div class="flash-message <?= htmlspecialchars($mensaje_flash['tipo']) ?>">
                <?= htmlspecialchars($mensaje_flash['texto']) ?>
            </div>
        <?php endif; ?>

        <div class="catalogo-nav">
            <?php foreach ($catalogos_disponibles as $key => $value): ?>
                <a href="configuracion.php?catalogo=<?= $key ?>" class="<?= ($catalogo_seleccionado_key == $key) ? 'active' : '' ?>">
                    <?= htmlspecialchars($value) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <h2>Gestionando: <?= htmlspecialchars($catalogos_disponibles[$catalogo_seleccionado_key]) ?></h2>

        <?php if ($permite_agregar && !empty($campos_formulario_agregar)): ?>
            <div class="form-agregar">
                <h3>➕ Agregar Nuevo Item</h3>
                <form action="configuracion.php?catalogo=<?= $catalogo_seleccionado_key ?>" method="POST">
                    <input type="hidden" name="accion" value="agregar_item">
                    <input type="hidden" name="catalogo_target" value="<?= $catalogo_seleccionado_key ?>">
                    <?php foreach ($campos_formulario_agregar as $campo): ?>
                        <div class="form-group">
                            <label for="<?= htmlspecialchars($campo['name']) ?>">
                                <?= htmlspecialchars($campo['label']) ?>
                                <?= ($campo['required'] ?? false) ? '<span style="color:red;">*</span>' : '' ?>
                            </label>
                            <?php if (($campo['type'] ?? '') === 'select'): ?>
                                <select name="<?= htmlspecialchars($campo['name']) ?>" id="<?= htmlspecialchars($campo['name']) ?>" <?= ($campo['required'] ?? false) ? 'required' : '' ?>>
                                    <option value="">Seleccione...</option>
                                    <?php foreach (($campo['options'] ?? []) as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt[$campo['option_value']]) ?>">
                                            <?= htmlspecialchars($opt[$campo['option_label']]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif (($campo['type'] ?? '') === 'color'): ?>
                                <input type="color" name="<?= htmlspecialchars($campo['name']) ?>" id="<?= htmlspecialchars($campo['name']) ?>" value="#673AB7" style="width: 60px; height: 34px; padding: 0; border: none; background: none; vertical-align: middle;">
                                <input type="text" name="<?= htmlspecialchars($campo['name']) ?>_text" id="<?= htmlspecialchars($campo['name']) ?>_text" maxlength="7" pattern="#?[A-Fa-f0-9]{6}" placeholder="#RRGGBB" style="width: 90px; margin-left: 8px;" oninput="if(this.value[0] !== '#') this.value = '#' + this.value.replace(/[^A-Fa-f0-9]/g,''); document.getElementById('<?= htmlspecialchars($campo['name']) ?>').value = this.value;" onchange="document.getElementById('<?= htmlspecialchars($campo['name']) ?>').value = this.value;">
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        var colorInput = document.getElementById('<?= htmlspecialchars($campo['name']) ?>');
                                        var textInput = document.getElementById('<?= htmlspecialchars($campo['name']) ?>_text');
                                        colorInput.addEventListener('input', function() {
                                            textInput.value = colorInput.value;
                                        });
                                        textInput.addEventListener('input', function() {
                                            if(/^#[A-Fa-f0-9]{6}$/.test(textInput.value)) {
                                                colorInput.value = textInput.value;
                                            }
                                        });
                                    });
                                </script>
                            <?php else: ?>
                                <input type="<?= htmlspecialchars($campo['type']) ?>" 
                                       name="<?= htmlspecialchars($campo['name']) ?>" 
                                       id="<?= htmlspecialchars($campo['name']) ?>"
                                       <?= ($campo['required'] ?? false) ? 'required' : '' ?>>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-success">Guardar Nuevo Item</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columnas_catalogo as $col_header): ?>
                            <th><?= htmlspecialchars($col_header) ?></th>
                        <?php endforeach; ?>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items_catalogo) > 0): ?>
                        <?php foreach ($items_catalogo as $item): ?>
                            <tr>
                                <?php foreach ($columnas_catalogo as $col_key => $col_header): ?>
                                    <td>
                                        <?= htmlspecialchars($item[$col_key] ?? '-') ?>
                                    </td>
                                <?php endforeach; ?>
                                <td>
                                    <form method="POST" action="configuracion.php?catalogo=<?= $catalogo_seleccionado_key ?>" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este registro?');">
                                        <input type="hidden" name="accion" value="eliminar_item">
                                        <input type="hidden" name="catalogo_target" value="<?= $catalogo_seleccionado_key ?>">
                                        <?php
                                        if ($catalogo_seleccionado_key === 'grupos_emociones') {
                                            echo '<input type="hidden" name="id_eliminar" value="' . htmlspecialchars($item['ID_GRUPO_EMOCION']) . '">';
                                        } elseif ($catalogo_seleccionado_key === 'emociones') {
                                            echo '<input type="hidden" name="id_eliminar" value="' . htmlspecialchars($item['ID_EMOCION']) . '">';
                                        } elseif ($catalogo_seleccionado_key === 'clases_css') {
                                            echo '<input type="hidden" name="id_eliminar" value="' . htmlspecialchars($item['ID_CLASE_CSS']) . '">';
                                        }
                                        ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= count($columnas_catalogo) + 1 ?>" class="no-items">
                                No hay items en este catálogo.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<script>
    // Pequeño script para confirmaciones, si se desea mejorar la UX.
    // Podría integrarse con los botones de activar/desactivar.
</script>
</body>
</html>
