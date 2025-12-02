<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';
require_once 'funciones.php';
verificarPermiso('RegistrarActividad');
$usuario = $_SESSION['usuario_info']['usuario'];
$rol = $_SESSION['usuario_info']['rol'] ?? '0';

// Obtener clientes y usuarios
$clientes = ejecutar_sp_actividades(['V_BANDERA' => '3']);
$usuarios = ejecutar_sp_actividades(['V_BANDERA' => '13']);
$devs = ejecutar_sp_actividades(['V_BANDERA' => '11']);

// echo '<pre>'; print_r($devs); echo '</pre>';
$usuario_sel = $usuario;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $cliente = $_POST['cliente'] ?? '';
    $usuario_sel = $_POST['usuario'] ?? $usuario;
    $dteini = $_POST['dteini'] ?? '';
    $dtevenc = $_POST['dtevenc'] ?? '';
    $dtecliente = $_POST['dtecliente'] ?? '';
    $enarea = isset($_POST['enarea']) ? 1 : 0;
    $id_mc = $_POST['id_mc'] ?? null;
    $primer_comentario = trim($_POST['primer_comentario'] ?? '');

    $usuario_def="Cesar_Augusto";
    $enarea=4;

    // Crear la actividad y obtener el ID generado
    $res = ejecutar_sp_actividades([
        'V_BANDERA' => '4',
        'Usuario' => $usuario_def,
        'TipoActividad' => $tipo,
        'Descripcion' => $descripcion,
        'ClienteID' => $cliente,
        'DteIni' => $dteini ?: null,
        'DteVencimiento' => $dtevenc ?: null,
        'DteCliente' => $dtecliente ?: null,
        'EnArea' => $enarea,
        'ID_MC' => $id_mc ?: null,
        'responProy'=> $usuario_sel
    ]);
    $nuevo_id = null;
    if (is_array($res) && isset($res[0]['NuevaActividadID'])) {
        $nuevo_id = $res[0]['NuevaActividadID'];
    } elseif (is_array($res) && isset($res[0][0])) {
        $nuevo_id = $res[0][0];
    }
    // Si hay primer comentario y se obtuvo el ID, lo insertamos
    if ($primer_comentario && $nuevo_id) {
        ejecutar_sp_actividades([
            'V_BANDERA' => '9',
            'ActividadID' => $nuevo_id,
            'Comentario' => $primer_comentario,
            'UsuarioComentario' => $usuario_sel
        ]);
    }
    header('Location: actividades.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Actividad</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="puntos.css">
</head>
<body>
    <div class="stars"></div>
    <div class="container tilt-card" style="max-width:500px;">
        <h1><span class="icon emoji-3d" style="font-size:2rem;">🆕</span> Nueva Actividad</h1>
        <form method="post" style="display:flex; flex-direction:column; gap:18px;" onsubmit="return validarFechas();">
            <script>
            function validarFechas() {
                const ini = document.querySelector('[name=dteini]').value;
                const venc = document.querySelector('[name=dtevenc]').value;
                const cliente = document.querySelector('[name=dtecliente]').value;
                // Si todas las fechas están vacías, no validamos orden
                if (!ini && !venc && !cliente) return true;
                // Si hay fecha inicio y vencimiento, vencimiento >= inicio
                if (ini && venc && venc < ini) {
                    alert('La fecha de vencimiento no puede ser anterior a la fecha de inicio.');
                    return false;
                }
                // Si hay fecha inicio y cliente, cliente >= inicio
                if (ini && cliente && cliente < ini) {
                    alert('La fecha de envío a cliente no puede ser anterior a la fecha de inicio.');
                    return false;
                }
                // Si hay fecha vencimiento y cliente, cliente <= vencimiento
                if (venc && cliente && cliente < venc) {
                    alert('La fecha de envío a cliente debe ser igual o posterior a la fecha de vencimiento.');
                    return false;
                }
                return true;
            }
            </script>
            <label>Responsable proyectos:
                <select name="usuario" class="pixel-select" required>
                    <option value="">Selecciona...</option>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= htmlspecialchars($u['USUARIO']) ?>"<?= ($u['USUARIO'] == $usuario_sel) ? ' selected' : '' ?>><?= htmlspecialchars($u['NOMBRE']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Tipo:
                <select name="tipo" class="pixel-select" required>
                    <option value="">Selecciona...</option>
                    <option value="ticket">Ticket</option>
                    <option value="requerimiento">Requerimiento</option>
                    <option value="otro">Otro</option>
                </select>
            </label>
            <label>Cliente:
                <select name="cliente" class="pixel-select" required>
                    <option value="">Selecciona...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= htmlspecialchars($c['ClienteID']) ?>"><?= htmlspecialchars($c['Nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nombre de actividad:
                <input type="text" name="descripcion" class="pixel-select" required maxlength="255" placeholder="Nombre de la actividad">
            </label>
            <label>ID interno (ID_MC):
                <input type="text" name="id_mc" class="pixel-select" maxlength="200" placeholder="Opcional">
            </label>
            <label>Información adicional:</label>
            <div style="width:100%;margin-top:8px;margin-bottom:8px;">
                <textarea name="primer_comentario" class="pixel-select" style="width:90%;min-height:100px;resize:vertical;display:block;"></textarea>
            </div>
            <!-- <label>Fecha inicio:
                <input type="date" name="dteini" class="pixel-select">
            </label>
            <label>Vencimiento:
                <input type="date" name="dtevenc" class="pixel-select">
            </label> -->
            <label>Fecha envio a cliente:
                <input type="date" name="dtecliente" class="pixel-select">
            </label>
            <!-- <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="enarea" value="1" style="width:18px;height:18px;"> En área
            </label> -->
            <button type="submit" class="pixel-select" style="background:#415a77;color:#fff; margin-top:10px;">Crear</button>
        </form>
        <div class="nav tilt-card" style="margin-top:30px;">
            <a href="actividades.php"><span class="emoji-3d">↩️</span> Volver</a>
        </div>
    </div>
</body>
</html>
