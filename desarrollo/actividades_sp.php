<?php
require_once '../conexion.php';

function ejecutar_sp_actividades($params) {
    global $pdo;
    $sql = "EXEC sp_GestionActividades 
        @V_BANDERA = :V_BANDERA,
        @ClienteID = :ClienteID,
        @NombreCliente = :NombreCliente,
        @Habilitado = :Habilitado,
        @ModificadoPor = :ModificadoPor,
        @ActividadID = :ActividadID,
        @Usuario = :Usuario,
        @TipoActividad = :TipoActividad,
        @Descripcion = :Descripcion,
        @DteIni = :DteIni,
        @DteVencimiento = :DteVencimiento,
        @DteEntregado = :DteEntregado,
        @DteCliente = :DteCliente,
        @DteCierre = :DteCierre,
        @EnArea = :EnArea,
        @ID_MC = :ID_MC,
        @ComentarioID = :ComentarioID,
        @Comentario = :Comentario,
        @UsuarioComentario = :UsuarioComentario,
        @FechaInicioIni = :FechaInicioIni,
        @FechaInicioFin = :FechaInicioFin,
        @FechaVencimientoIni = :FechaVencimientoIni,
        @FechaVencimientoFin = :FechaVencimientoFin,
        @ProximosVencimientos = :ProximosVencimientos,
        @PorcentajeReal = :PorcentajeReal,
        @responProy =:responProy,
        @responQA =:responQA,
        @pruebas =:pruebas,
        @DteIniQA =:DteIniQA,
        @DteFinQA =:DteFinQA,
        @UsuarioModifico=:UsuarioModifico,
        @PorcentajeRealQA =:PorcentajeRealQA"; 

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':V_BANDERA' => $params['V_BANDERA'] ?? null,
        ':ClienteID' => $params['ClienteID'] ?? null,
        ':NombreCliente' => $params['NombreCliente'] ?? null,
        ':Habilitado' => $params['Habilitado'] ?? null,
        ':ModificadoPor' => $params['ModificadoPor'] ?? null,
        ':ActividadID' => $params['ActividadID'] ?? null,
        ':Usuario' => $params['Usuario'] ?? null,
        ':TipoActividad' => $params['TipoActividad'] ?? null,
        ':Descripcion' => $params['Descripcion'] ?? null,
        ':DteIni' => $params['DteIni'] ?? null,
        ':DteVencimiento' => $params['DteVencimiento'] ?? null,
        ':DteEntregado' => $params['DteEntregado'] ?? null,
        ':DteCliente' => $params['DteCliente'] ?? null,
        ':DteCierre' => $params['DteCierre'] ?? null,
        ':EnArea' => $params['EnArea'] ?? null,
        ':ID_MC' => $params['ID_MC'] ?? null,
        ':ComentarioID' => $params['ComentarioID'] ?? null,
        ':Comentario' => $params['Comentario'] ?? null,
        ':UsuarioComentario' => $params['UsuarioComentario'] ?? null,
        ':FechaInicioIni' => $params['FechaInicioIni'] ?? null,
        ':FechaInicioFin' => $params['FechaInicioFin'] ?? null,
        ':FechaVencimientoIni' => $params['FechaVencimientoIni'] ?? null,
        ':FechaVencimientoFin' => $params['FechaVencimientoFin'] ?? null,
        ':ProximosVencimientos' => $params['ProximosVencimientos'] ?? 0,
        ':PorcentajeReal' => $params['PorcentajeReal'] ?? 0,
        //Nuevos parametros
        ':responProy' => $params['responProy'] ?? null,
        ':responQA' => $params['responQA'] ?? null,
        ':pruebas' => $params['pruebas'] ?? null,
        ':DteIniQA' => $params['DteIniQA'] ?? null,
        ':DteFinQA' => $params['DteFinQA'] ?? null,
        ':PorcentajeRealQA' => $params['PorcentajeRealQA'] ?? 0,
        'UsuarioModifico' => $params['UsuarioModifico'] ?? null
    ]);
    if ($stmt->columnCount() > 0) {
    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $resultado = true;
    }
    return $resultado;
}