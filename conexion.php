<?php
// conexion.php
// Configuración de la conexión a la base de datos SQL Server

$host = '10.55.37.12';
$db   = 'PDE_DEV';
$user = 'sa';
$pass = 'Enter83';

// Data Source Name (DSN) para SQL Server
$dsn = "sqlsrv:Server=$host;Database=$db;TrustServerCertificate=1";

// Opciones de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Habilitar excepciones para errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Establecer el modo de obtención predeterminado a asociativo
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Desactivar la emulación de preparaciones para mayor seguridad
];

try {
    // Crear una nueva instancia de PDO para la conexión
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Mostrar mensaje si la conexión es exitosa
    if (php_sapi_name() !== 'cli') {
    }
} catch (\PDOException $e) {
    // Manejo de errores de conexión
    error_log("Error de conexión a la base de datos: " . $e->getMessage());
    if (php_sapi_name() !== 'cli') {
        echo '<div style="color: red; font-weight: bold;">Error de conexión con la base de datos SQL Server:<br>' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    die();
}
?>
