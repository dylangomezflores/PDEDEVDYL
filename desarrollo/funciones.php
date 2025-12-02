<?php
function verificarPermiso($permiso) {
    if (!isset($_SESSION['permisos']) || !in_array($permiso, $_SESSION['permisos'])) {
        // Si no tiene el permiso, redirige o muestra error
         header("Location: ../inicio.php");
        exit;
    }
}

function verificarPermiso2($permiso) {
    if (!isset($_SESSION['permisos']) || !in_array($permiso, $_SESSION['permisos'])) {
        // Si no tiene el permiso, redirige o muestra error
         header("Location: inicio.php");
        exit;
    }
}
?>