<?php
// enviar_motivos.php
// Script para enviar por correo un PDF con los motivos de emociones (bandera 13) a adrian.perez@mccollect.mx

require_once 'conexion.php';
require_once 'enviar_correo.php';
require_once 'tcpdf/tcpdf.php';

date_default_timezone_set('America/Mexico_City');

// Fechas: por default, AYER
$fecha_fin = date('Y-m-d', strtotime('-1 day'));
$fecha_inicio = date('Y-m-d', strtotime('-1 day'));

// Permitir override por GET/POST
if (!empty($_GET['fecha_inicio'])) $fecha_inicio = $_GET['fecha_inicio'];
if (!empty($_GET['fecha_fin'])) $fecha_fin = $_GET['fecha_fin'];

// Obtener motivos de emociones (bandera 13)
try {
    $stmt = $pdo->prepare("EXEC SP_REPORTES_EMOCIONES @bandera = 12, @p_fecha_inicio = :fecha_inicio, @p_fecha_fin = :fecha_fin, @p_usuario = NULL, @p_emociones = NULL");
    $stmt->bindValue(':fecha_inicio', $fecha_inicio);
    $stmt->bindValue(':fecha_fin', $fecha_fin);
    $stmt->execute();
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $e) {
    error_log('Error al obtener motivos: ' . $e->getMessage());
    exit;
}

if (empty($resultados)) {
    // No enviar correo si no hay datos
    exit;
}

// Crear PDF con TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Pizarrón de Emociones');
$pdf->SetAuthor('Pizarrón de Emociones');
$pdf->SetTitle('Motivos de emociones');
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Motivos de emociones', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, '' . date('d/m/Y', strtotime($fecha_inicio)) . '', 0, 1, 'C');
$pdf->Ln(5);

// Tabla
$html = '<table border="1" cellpadding="4" cellspacing="0"><thead><tr style="background-color:#FFB6C1;color:#fff;">'
    .'<th><b>Emoción</b></th><th><b>Usuario</b></th><th><b>Comentario</b></th></tr></thead><tbody>';
foreach ($resultados as $row) {
    $html .= '<tr>';
    $html .= '<td>' . htmlspecialchars($row['nombre_emocion']) . '</td>';
    $html .= '<td>' . htmlspecialchars($row['nombre_usuario']) . '</td>';
    $html .= '<td>' . htmlspecialchars($row['comentario']) . '</td>';
    $html .= '</tr>';
}
$html .= '</tbody></table>';
$pdf->writeHTML($html, true, false, true, false, '');

// Guardar PDF temporalmente
$pdf_path = sys_get_temp_dir() . '/motivos_emociones_' . date('Ymd_His') . '.pdf';
$pdf->Output($pdf_path, 'F');

// Enviar correo con PDF adjunto
$asunto = 'Motivos de emociones (' . date('d/m/Y', strtotime($fecha_inicio)) . ')';
$htmlBody = '<p>Se adjunta el PDF con los motivos de emociones del día '.date('d/m/Y', strtotime($fecha_inicio)) . '.</p>';

// Obtener destinatarios por GET (concatenados por ;), si no, default
$destinatario = 'adrian.perez@mccollect.mx';
if (!empty($_GET['destinatarios'])) {
    $destinatario = $_GET['destinatarios'];
}


// Asegurar que las clases de PHPMailer estén disponibles
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);
try {
    global $zohoUser, $zohoPass, $zohoHost, $zohoPort, $zohoSMTPAuth, $zohoSMTPSecure;
    $mail->isSMTP();
    $mail->Host       = $zohoHost;
    $mail->SMTPAuth   = $zohoSMTPAuth;
    $mail->Username   = $zohoUser;
    $mail->Password   = $zohoPass;
    $mail->SMTPSecure = $zohoSMTPSecure;
    $mail->Port       = $zohoPort;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom($zohoUser, 'Pizarrón de emociones');
    // Permitir varios destinatarios separados por ;
    $destinatarios = array_filter(array_map('trim', explode(';', $destinatario)));
    foreach ($destinatarios as $correo) {
        if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $mail->addAddress($correo);
        }
    }
    $mail->isHTML(true);
    $mail->Subject = $asunto;
    $mail->Body    = $htmlBody;
    $mail->AltBody = strip_tags($htmlBody);
    $mail->addAttachment($pdf_path, 'motivos_emociones.pdf');
    $mail->send();
} catch (Exception $e) {
    error_log('Error al enviar correo de motivos: ' . $mail->ErrorInfo);
}
// Eliminar el PDF temporal
@unlink($pdf_path);
// No mostrar nada visualmente
exit;
exit;
