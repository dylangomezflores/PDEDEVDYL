<?php

// Carga manual de clases de PHPMailer (SIN COMPOSER)
// Asegúrate de que las rutas coincidan con tu estructura de carpetas.
require_once 'phpmailer_lib/src/Exception.php';
require_once 'phpmailer_lib/src/PHPMailer.php';
require_once 'phpmailer_lib/src/SMTP.php';

// Importa las clases de PHPMailer al espacio de nombres global
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// --- Configuración ---
$tokenEsperado = 'SUperTokenAsoAlgo2014';
$zohoUser = 'notificaciones@mccollect.com.mx';
$zohoPass = 'fqgdogwxxalpsfpu';
$zohoHost = 'smtp.gmail.com';
$zohoPort = 587;
$zohoSMTPAuth = true;
$zohoSMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

// --- Nueva función para enviar correo directamente ---
function enviarCorreoDirecto($nombreRemitente, $asunto, $correos, $htmlBody) {
    global $zohoUser, $zohoPass, $zohoHost, $zohoPort, $zohoSMTPAuth, $zohoSMTPSecure;
    $listaCorreosInput = array_map('trim', explode(';', $correos));
    $listaCorreosInput = array_filter($listaCorreosInput);
    if (empty($listaCorreosInput)) return false;
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $zohoHost;
        $mail->SMTPAuth   = $zohoSMTPAuth;
        $mail->Username   = $zohoUser;
        $mail->Password   = $zohoPass;
        $mail->SMTPSecure = $zohoSMTPSecure;
        $mail->Port       = $zohoPort;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($zohoUser, $nombreRemitente);
        $correosValidosAgregados = [];
        foreach ($listaCorreosInput as $correoDestino) {
            if (filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($correoDestino);
                $correosValidosAgregados[] = $correoDestino;
            }
        }
        if (empty($correosValidosAgregados)) return false;
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags($htmlBody);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar correo: " . $mail->ErrorInfo);
        return false;
    }
}

?>