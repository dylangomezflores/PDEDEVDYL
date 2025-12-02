<?php
session_start();

require_once 'desarrollo/funciones.php';

if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['rol'])) {
    header('Location: inicio.php');
    exit;
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_info']) || !isset($_SESSION['usuario_info']['nombre'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexion.php';

verificarPermiso2('ReportesEmociones');

date_default_timezone_set('America/Mexico_City');

// Obtener usuarios y emociones
$usuarios = [];
$emociones = [];
try {
    // Obtener usuarios activos (bandera 6)
    $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 6, @p_fecha_inicio = NULL, @p_fecha_fin = NULL, @p_usuario = NULL, @p_emociones = NULL");
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    // Obtener emociones (bandera 7)
    $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 7, @p_fecha_inicio = NULL, @p_fecha_fin = NULL, @p_usuario = NULL, @p_emociones = NULL");
    $stmt->execute();
    $emociones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $e) {
    die('Error al obtener usuarios o emociones: ' . $e->getMessage());
}

// Procesar el formulario cuando se envía
$reporte_resultado = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?? '';
    $tipo_reporte = $_POST['tipo_reporte'] ?? '';
    $usuario_seleccionado = $_POST['usuario'] ?? '';
    $emociones_seleccionadas = $_POST['emociones'] ?? [];

    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        try {
            if ($tipo_reporte === 'motivos') {
                // Reporte de motivos de emociones (bandera 11)
                $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 11, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = NULL, @p_emociones = NULL");
                $stmt->bindValue(':fecha_inicio', $fecha_inicio);
                $stmt->bindValue(':fecha_fin', $fecha_fin);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                $reporte_resultado = "<h3>Motivos de emociones</h3>";
                $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "</p>";
                if (count($resultados) > 0) {
                    $reporte_resultado .= '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;">';
                    $reporte_resultado .= '<thead><tr style="background:#FFB6C1;color:#fff;"><th style="padding:8px;border:1px solid #FFB6C1;">Emoción</th><th style="padding:8px;border:1px solid #FFB6C1;">Usuario</th><th style="padding:8px;border:1px solid #FFB6C1;">Comentario</th><th style="padding:8px;border:1px solid #FFB6C1;">Fecha</th></tr></thead><tbody>';
                    foreach ($resultados as $row) {
                        $reporte_resultado .= '<tr>';
                        $reporte_resultado .= '<td style="padding:8px;border:1px solid #FFB6C1;">' . htmlspecialchars($row['nombre_emocion']) . '</td>';
                        $reporte_resultado .= '<td style="padding:8px;border:1px solid #FFB6C1;">' . htmlspecialchars($row['nombre_usuario']) . '</td>';
                        $reporte_resultado .= '<td style="padding:8px;border:1px solid #FFB6C1;">' . htmlspecialchars($row['comentario']) . '</td>';
                        $reporte_resultado .= '<td style="padding:8px;border:1px solid #FFB6C1;">' . date('d/m/Y', strtotime($row['fecha_registro'])) . '</td>';
                        $reporte_resultado .= '</tr>';
                    }
                    $reporte_resultado .= '</tbody></table></div>';
                } else {
                    $reporte_resultado .= '<p>No hay motivos registrados en el periodo seleccionado.</p>';
                }
            } elseif ($tipo_reporte === 'general') {
                // Reporte general de emociones (bandera 1)
                $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 1, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = NULL, @p_emociones = NULL");
                $stmt->bindValue(':fecha_inicio', $fecha_inicio);
                $stmt->bindValue(':fecha_fin', $fecha_fin);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                // Calcular total para porcentajes
                $total_registros = array_sum(array_column($resultados, 'total'));

                $reporte_resultado = "<h3>Reporte General de Emociones</h3>";
                $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "</p>";
                $reporte_resultado .= "<ul>";
                foreach ($resultados as $row) {
                    $porcentaje = ($total_registros > 0) ? round(($row['total'] / $total_registros) * 100, 1) : 0;
                    $colaboradores = isset($row['colaboradores']) ? $row['colaboradores'] : '';
                    $reporte_resultado .= "<li>{$row['nombre_emocion']}: {$row['total']} personas ({$porcentaje}%)<br><span style='font-size:0.85em;color:#888;'>Colaboradores: {$colaboradores}</span></li>";
                }
                $reporte_resultado .= "</ul>";

            } elseif ($tipo_reporte === 'usuario' && !empty($usuario_seleccionado)) {
                // Reporte por usuario (bandera 2)
                $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 2, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = :usuario, @p_emociones = NULL");
                $stmt->bindValue(':fecha_inicio', $fecha_inicio);
                $stmt->bindValue(':fecha_fin', $fecha_fin);
                $stmt->bindValue(':usuario', $usuario_seleccionado);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                $nombre_usuario = '';
                foreach ($usuarios as $usuario) {
                    if ($usuario['USUARIO'] === $usuario_seleccionado) {
                        $nombre_usuario = $usuario['NOMBRE'];
                        break;
                    }
                }

                // Calcular estadísticas por emoción
                $emociones_count = [];
                foreach ($resultados as $row) {
                    $emociones_count[$row['nombre_emocion']] = ($emociones_count[$row['nombre_emocion']] ?? 0) + 1;
                }
                $total_dias = count($resultados);

                $reporte_resultado = "<h3>Reporte de Emociones de {$nombre_usuario}</h3>";
                $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "</p>";
                
                // Mostrar estadísticas
                $reporte_resultado .= "<h4>Estadísticas:</h4><ul>";
                foreach ($emociones_count as $emocion => $count) {
                    $porcentaje = ($total_dias > 0) ? round(($count / $total_dias) * 100, 1) : 0;
                    $reporte_resultado .= "<li>{$emocion}: {$count} días ({$porcentaje}%)</li>";
                }
                $reporte_resultado .= "</ul>";

                // Mostrar historial detallado
                $reporte_resultado .= "<h4>Historial Detallado:</h4><ul>";
                foreach ($resultados as $row) {
                    $reporte_resultado .= "<li>" . date('d/m/Y', strtotime($row['fecha_registro'])) . ": {$row['nombre_emocion']}</li>";
                }
                $reporte_resultado .= "</ul>";

            } elseif ($tipo_reporte === 'emociones' && !empty($emociones_seleccionadas)) {
                // Reporte de emociones específicas (bandera 3)
                // Convertir a lista SQL: '"Triste","Feliz"'
                $emociones_sql = implode(',', array_map(function($e) use ($pdo) {
                    return $pdo->quote($e);
                }, $emociones_seleccionadas));
                $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 3, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = NULL, @p_emociones = :emociones");
                $stmt->bindValue(':fecha_inicio', $fecha_inicio);
                $stmt->bindValue(':fecha_fin', $fecha_fin);
                $stmt->bindValue(':emociones', $emociones_sql);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                // Calcular total para porcentajes
                $total_registros = array_sum(array_column($resultados, 'total'));

                $reporte_resultado = "<h3>Reporte de Emociones Específicas</h3>";
                if (!empty($fecha_inicio) && !empty($fecha_fin)) {
                    $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "</p>";
                }
                $reporte_resultado .= "<ul>";
                foreach ($resultados as $row) {
                    $porcentaje = ($total_registros > 0) ? round(($row['total'] / $total_registros) * 100, 1) : 0;
                    $colaboradores = isset($row['colaboradores']) ? $row['colaboradores'] : '';
                    $reporte_resultado .= "<li>{$row['nombre_emocion']}: {$row['total']} registros ({$porcentaje}%)<br><span style='font-size:0.95em;color:#888;'>Colaboradores: {$colaboradores}</span></li>";
                }
                $reporte_resultado .= "</ul>";
            } elseif ($tipo_reporte === 'tristesemana') {
                // Reporte de usuarios que han estado 3 días o más en grupo Verde en la última semana (bandera 4)
                $fecha_hoy = date('Y-m-d');
                $fecha_hace_7 = date('Y-m-d', strtotime('-6 days'));
                $stmt = $pdo->prepare('EXEC SP_REPORTES_EMOCIONES @bandera = 4, @p_fecha_inicio = :fecha_hace_7, @p_fecha_fin = :fecha_hoy, @p_usuario = NULL, @p_emociones = NULL');
                $stmt->bindValue(':fecha_hace_7', $fecha_hace_7);
                $stmt->bindValue(':fecha_hoy', $fecha_hoy);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                $reporte_resultado = "<h3>Reporte triste: Usuarios con 3 o más días en grupo Verde (últimos 7 días)</h3>";
                $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_hace_7)) . " al " . date('d/m/Y', strtotime($fecha_hoy)) . "</p>";
                if (count($resultados) > 0) {
                    $reporte_resultado .= "<ul>";
                    foreach ($resultados as $row) {
                        $reporte_resultado .= "<li>" . htmlspecialchars($row['NOMBRE']) . " ({$row['USUARIO']}): " . $row['dias_verde'] . " días en grupo Verde</li>";
                    }
                    $reporte_resultado .= "</ul>";
                } else {
                    $reporte_resultado .= "<p>No hay usuarios que hayan estado 3 días o más en grupo Verde en la última semana.</p>";
                }
            } elseif ($tipo_reporte === 'faltantes') {
                // Reporte de usuarios que NO registraron emoción (bandera 8)
                $usuario_param = !empty($usuario_seleccionado) ? $usuario_seleccionado : null;
                $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 8, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = :usuario, @p_emociones = NULL");
                $stmt->bindValue(':fecha_inicio', $fecha_inicio);
                $stmt->bindValue(':fecha_fin', $fecha_fin);
                $stmt->bindValue(':usuario', $usuario_param);
                $stmt->execute();
                $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();

                // Agrupar por usuario y juntar fechas
                $faltas_por_usuario = [];
                foreach ($resultados as $row) {
                    $key = $row['NOMBRE'] . ' (' . $row['USUARIO'] . ')';
                    if (!isset($faltas_por_usuario[$key])) {
                        $faltas_por_usuario[$key] = [];
                    }
                    $faltas_por_usuario[$key][] = date('d/m/Y', strtotime($row['Fecha']));
                }

                $reporte_resultado = "<h3>Usuarios que NO registraron emoción</h3>";
                $reporte_resultado .= "<p>Del " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "</p>";
                if (count($faltas_por_usuario) > 0) {
                    $reporte_resultado .= "<ul>";
                    foreach ($faltas_por_usuario as $usuario => $fechas) {
                        $veces = count($fechas);
                        $fechas_str = implode(', ', $fechas);
                        $reporte_resultado .= "<li>" . htmlspecialchars($usuario) . " - " . $veces . " ve" . ($veces > 1 ? 'ces' : 'z') . ": " . $fechas_str . "</li>";
                    }
                    $reporte_resultado .= "</ul>";
                } else {
                    $reporte_resultado .= "<p>Todos los usuarios registraron su emoción en el periodo seleccionado.</p>";
                }
            }
        } catch (PDOException $e) {
            $reporte_resultado = "Error al generar el reporte: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Emociones</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Fredoka+One&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FFC0CB, #FFDAB9);
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 800px;
        }

        h1 {
            font-family: 'Fredoka One', cursive;
            color: #FF69B4;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 600;
        }

        select, input[type="date"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #FFB6C1;
            border-radius: 10px;
            font-size: 1rem;
            color: #333;
            background-color: white;
            transition: border-color 0.3s ease;
        }

        select:focus, input[type="date"]:focus {
            outline: none;
            border-color: #FF69B4;
        }

        button {
            background: linear-gradient(135deg, #FF69B4, #FFB6C1);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.3);
        }

        .reporte-container {
            margin-top: 30px;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .reporte-container h3 {
            color: #FF69B4;
            margin-top: 0;
        }

        .reporte-container ul {
            list-style: none;
            padding: 0;
        }

        .reporte-container li {
            padding: 10px;
            margin: 5px 0;
            background-color: #FFF5F7;
            border-radius: 8px;
            border-left: 4px solid #FFB6C1;
        }

        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #FFB6C1;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        .back-button:hover {
            background-color: #FF69B4;
        }

        .emociones-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .emocion-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px;
            background-color: #FFF5F7;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .emocion-checkbox:hover {
            background-color: #FFE4E8;
        }

        .emocion-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .fechas-optional {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .export-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .pdf-button {
            background: linear-gradient(135deg, #FF69B4, #FFB6C1);
            color: white;
        }

        .excel-button {
            background: linear-gradient(135deg, #217346, #1e6b3d);
            color: white;
        }

        .export-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .export-button:active {
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Reportes de Emociones</h1>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="tipo_reporte">Tipo de Reporte:</label>
                <select name="tipo_reporte" id="tipo_reporte" required>
                    <option value="general">Reporte General de Emociones</option>
                    <option value="usuario">Reporte por Usuario</option>
                    <option value="emociones">Reporte de Emociones Específicas</option>
                    <option value="tristesemana">Reporte triste (3+ días en grupo Verde, última semana)</option>
                    <option value="faltantes">Usuarios que NO registraron emoción</option>
                    <option value="motivos">Motivos de emociones</option>
                </select>
            </div>

            <div class="form-group" id="usuario_group" style="display: none;">
                <label for="usuario">Seleccionar Usuario:</label>
                <select name="usuario" id="usuario">
                    <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?= htmlspecialchars($usuario['USUARIO']) ?>">
                            <?= htmlspecialchars($usuario['NOMBRE']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="emociones_group" style="display: none;">
                <label>Seleccionar Emociones:</label>
                <div class="emociones-group">
                    <?php foreach ($emociones as $emocion): ?>
                        <label class="emocion-checkbox">
                            <input type="checkbox" name="emociones[]" value="<?= htmlspecialchars($emocion['nombre_emocion']) ?>">
                            <?= htmlspecialchars($emocion['nombre_emocion']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="fechas-optional">Las fechas son opcionales para este reporte</p>
            </div>

            <div class="form-group" id="fechas_group">
                <label for="fecha_inicio">Fecha Inicio:</label>
                <input type="date" name="fecha_inicio" id="fecha_inicio">
            </div>

            <div class="form-group" id="fechas_fin_group">
                <label for="fecha_fin">Fecha Fin:</label>
                <input type="date" name="fecha_fin" id="fecha_fin">
            </div>

            <button type="submit">Generar Reporte</button>
        </form>

        <?php if (!empty($reporte_resultado)): ?>
            <div class="reporte-container">
                <?= $reporte_resultado ?>
                <div class="action-buttons">
                    <button onclick="exportarPDF()" class="export-button pdf-button">
                        📄 Exportar PDF
                    </button>
                    <button onclick="exportarExcel()" class="export-button excel-button">
                        📊 Exportar Excel
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <a href="inicio.php" class="back-button">← Volver al Inicio</a>
    </div>

    <script>
        // Mostrar/ocultar campos según el tipo de reporte
        document.getElementById('tipo_reporte').addEventListener('change', function() {
            const usuarioGroup = document.getElementById('usuario_group');
            const emocionesGroup = document.getElementById('emociones_group');
            const fechasGroup = document.getElementById('fechas_group');
            const fechasFinGroup = document.getElementById('fechas_fin_group');

            usuarioGroup.style.display = this.value === 'usuario' ? 'block' : 'none';
            emocionesGroup.style.display = this.value === 'emociones' ? 'block' : 'none';
            // Ocultar fechas si es reporte triste
            if (this.value === 'tristesemana') {
                fechasGroup.style.display = 'none';
                fechasFinGroup.style.display = 'none';
            } else {
                fechasGroup.style.display = '';
                fechasFinGroup.style.display = '';
            }
            // Mostrar/ocultar fechas solo para motivos
            if (this.value === 'motivos') {
                fechasGroup.style.display = '';
                fechasFinGroup.style.display = '';
                fechasGroup.querySelector('input').setAttribute('required', 'required');
                fechasFinGroup.querySelector('input').setAttribute('required', 'required');
            }
            // Las fechas son opcionales para el reporte de emociones específicas
            if (this.value === 'emociones') {
                fechasGroup.querySelector('input').removeAttribute('required');
                fechasFinGroup.querySelector('input').removeAttribute('required');
            } else if (this.value !== 'tristesemana') {
                fechasGroup.querySelector('input').setAttribute('required', 'required');
                fechasFinGroup.querySelector('input').setAttribute('required', 'required');
            }
        });

        // Establecer fechas por defecto: inicio = hace 6 días, fin = ayer
        const today = new Date();
        // Ajustar a medianoche en la zona local para evitar problemas de horario
        today.setHours(0, 0, 0, 0);
        const yesterday = new Date(today);
        yesterday.setDate(today.getDate() - 1);
        const lastWeek = new Date(today);
        lastWeek.setDate(today.getDate() - 7); 

        document.getElementById('fecha_inicio').value = lastWeek.toISOString().split('T')[0];
        document.getElementById('fecha_fin').value = yesterday.toISOString().split('T')[0];

        function exportarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            const titulo = document.querySelector('.reporte-container h3').textContent;
            const fecha = document.querySelector('.reporte-container p')?.textContent || '';
            doc.setFont("helvetica", "bold");
            doc.setFontSize(16);
            doc.text(titulo, 14, 20);
            doc.setFont("helvetica", "normal");
            doc.setFontSize(12);
            doc.text(fecha, 14, 30);

            // Detectar si hay tabla o lista
            const tabla = document.querySelector('.reporte-container table');
            if (tabla) {
                // Exportar tabla
                const head = [];
                const body = [];
                const ths = tabla.querySelectorAll('thead th');
                ths.forEach(th => head.push(th.textContent));
                const trs = tabla.querySelectorAll('tbody tr');
                trs.forEach(tr => {
                    const row = [];
                    tr.querySelectorAll('td').forEach(td => row.push(td.textContent));
                    body.push(row);
                });
                doc.autoTable({
                    startY: 40,
                    head: [head],
                    body: body,
                    theme: 'grid',
                    styles: {
                        fontSize: 10,
                        cellPadding: 5
                    },
                    headStyles: {
                        fillColor: [255, 105, 180],
                        textColor: 255
                    }
                });
            } else {
                // Exportar lista
                const items = Array.from(document.querySelectorAll('.reporte-container li')).map(li => [li.textContent]);
                doc.autoTable({
                    startY: 40,
                    head: [['Resultados']],
                    body: items,
                    theme: 'grid',
                    styles: {
                        fontSize: 10,
                        cellPadding: 5
                    },
                    headStyles: {
                        fillColor: [255, 105, 180],
                        textColor: 255
                    }
                });
            }
            doc.save('reporte_emociones.pdf');
        }

        function exportarExcel() {
            const titulo = document.querySelector('.reporte-container h3').textContent;
            const fecha = document.querySelector('.reporte-container p')?.textContent || '';
            const tabla = document.querySelector('.reporte-container table');
            let csvContent = `${titulo}\n${fecha}\n\n`;
            if (tabla) {
                // Exportar tabla
                const ths = tabla.querySelectorAll('thead th');
                const head = Array.from(ths).map(th => '"' + th.textContent.replace(/"/g, '""') + '"').join(',');
                csvContent += head + '\n';
                const trs = tabla.querySelectorAll('tbody tr');
                trs.forEach(tr => {
                    const row = Array.from(tr.querySelectorAll('td')).map(td => '"' + td.textContent.replace(/"/g, '""') + '"').join(',');
                    csvContent += row + '\n';
                });
            } else {
                // Exportar lista
                csvContent += 'Resultados\n';
                const items = Array.from(document.querySelectorAll('.reporte-container li')).map(li => li.textContent);
                items.forEach(item => {
                    csvContent += '"' + item.replace(/"/g, '""') + '"' + '\n';
                });
            }
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'reporte_emociones.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>