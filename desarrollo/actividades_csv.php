<?php
session_start();
if (!isset($_SESSION['usuario_info'])) {
    header('Location: ../login.php');
    exit;
}
require_once 'actividades_sp.php';
$usuario = $_SESSION['usuario_info']['usuario'];
$rol = $_SESSION['usuario_info']['rol'] ?? '0';



// Filtros
$usuario_sel = array_key_exists('usuario', $_POST) ? $_POST['usuario'] : $usuario;
$cliente_sel = $_POST['cliente'] ?? '';
$tipo_sel = $_POST['tipo'] ?? '';
$id_mc_sel = $_POST['id_mc'] ?? '';
$fecha_ini = $_POST['fecha_ini'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$proximos = isset($_POST['proximos']) ? 1 : 0;
// Consultar actividades
$param_actividades = [
    'V_BANDERA' => '7',
    'ClienteID' => $cliente_sel ?: null,
    'TipoActividad' => $tipo_sel ?: null,
    'ID_MC' => $id_mc_sel ?: null,
    'FechaInicioIni' => $fecha_ini ?: null,
    'FechaInicioFin' => $fecha_fin ?: null,
    'ProximosVencimientos' => $proximos
];
if ($rol != '4') {
    $param_actividades['Usuario'] = ($usuario_sel === '') ? null : $usuario_sel;
}
$actividades = ejecutar_sp_actividades($param_actividades);


header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=actividades.csv');
$output = fopen('php://output', 'w');
fputcsv($output, [
    'ID', 'ID_MC', 'Usuario', 'Cliente', 'Tipo', 'Nombre de actividad', 'Fecha inicio', 'Vencimiento', 'Estatus', '% calculado', '% real', 'Cumple %', 'En área'
]);
foreach ($actividades as $a) {
    $row = [
        $a['ActividadID'] ?? 'N/A',
        $a['ID_MC'] ?? 'N/A',
        $a['NombreUsuario'] ?? 'N/A',
        $a['NombreCliente'] ?? 'N/A',
        $a['TipoActividad'] ?? 'N/A',
        $a['Descripcion'] ?? 'N/A',
        isset($a['DteIni']) && strtotime($a['DteIni']) ? (new DateTime($a['DteIni']))->format('d/m/Y') : 'N/A',
        isset($a['DteVencimiento']) && strtotime($a['DteVencimiento']) ? (new DateTime($a['DteVencimiento']))->format('d/m/Y') : 'N/A',
        $a['Estatus'] ?? 'N/A',
        (isset($a['PorcentajeDinamico']) && $a['PorcentajeDinamico'] !== '' && $a['PorcentajeDinamico'] !== null) ? $a['PorcentajeDinamico'] . ' %' : 'N/A',
        (isset($a['PorcentajeReal']) && $a['PorcentajeReal'] !== '' && $a['PorcentajeReal'] !== null) ? $a['PorcentajeReal'] . ' %' : 'N/A',
        $a['Cumple'] ?? 'N/A',
        isset($a['NombreArea']) ?? 'N/A',
    ];
    fputcsv($output, $row);
}
fclose($output);
exit;
