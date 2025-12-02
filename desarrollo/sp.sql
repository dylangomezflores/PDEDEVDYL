CREATE TABLE dbo.Clientes (

    ClienteID            INT IDENTITY(1,1) NOT NULL PRIMARY KEY,

    Nombre               varchar(100)      NOT NULL,

    Habilitado           BIT                NOT NULL 

        CONSTRAINT DF_Clientes_Habilitado DEFAULT(1),

    ModificadoPor        varchar(50)                NOT NULL,

    DteModificación    DATETIME2          NOT NULL 

        CONSTRAINT DF_Clientes_FechaModificacion DEFAULT (SYSUTCDATETIME()),

    CONSTRAINT FK_Clientes_ModificadoPor 

        FOREIGN KEY (ModificadoPor) REFERENCES dbo.Catalogo_Usuarios (Usuario)

);



CREATE TABLE dbo.ActividadesUsuario (

    ActividadID       INT IDENTITY(1,1)   NOT NULL PRIMARY KEY,

    Usuario         varchar(50)                 NOT NULL,

    TipoActividad     VARCHAR(20)        NOT NULL

        CONSTRAINT CHK_Actividad_Tipo CHECK (TipoActividad IN ('ticket','requerimiento','otro')),

    Descripcion       VARCHAR(500)       NULL,

    ClienteID         INT                 NOT NULL,

DteIni datetime null,

    DteVencimiento   DATETIME           NULL,

    DteEntregado   DATETIME           NULL,

    DteCliente   DATETIME           NULL,

    DteCierre       DATETIME           NULL,

EnArea bit,

    CONSTRAINT FK_Actividad_Usuario 

        FOREIGN KEY (Usuario) REFERENCES dbo.Catalogo_Usuarios (Usuario),

    CONSTRAINT FK_Actividad_Cliente 

        FOREIGN KEY (ClienteID) REFERENCES dbo.Clientes (ClienteID)

);

alter table ActividadesUsuario add ID_MC varchar(200) null

CREATE TABLE dbo.ActividadesComentarios (

    ComentarioID      INT IDENTITY(1,1) NOT NULL PRIMARY KEY,

    ActividadID       INT               NOT NULL,

    Comentario        VARCHAR(5000)    NOT NULL,

Usuario Varchar(250) null,

    FechaComentario   DATETIME         NOT NULL

        CONSTRAINT DF_ActividadesComentarios_FechaComentario 

        DEFAULT (SYSUTCDATETIME()),



    CONSTRAINT FK_ActividadesComentarios_Actividad

        FOREIGN KEY (ActividadID) 

        REFERENCES dbo.ActividadesUsuario (ActividadID)

);

USE [pde]
GO
/****** Object:  StoredProcedure [dbo].[sp_GestionActividades]    Script Date: 02/07/2025 12:06:14 p. m. ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
ALTER   PROCEDURE [dbo].[sp_GestionActividades]
    -- Parámetro principal para controlar la acción a realizar
    @V_BANDERA VARCHAR(50),
	@ID_MC varchar(200) = NULL,

    -- Parámetros para Clientes
    @ClienteID INT = NULL,
    @NombreCliente VARCHAR(100) = NULL,
    @Habilitado BIT = NULL,
    @ModificadoPor VARCHAR(50) = NULL,

    -- Parámetros para Actividades
    @ActividadID INT = NULL,
    @Usuario VARCHAR(50) = NULL,
    @TipoActividad VARCHAR(20) = NULL,
    @Descripcion VARCHAR(500) = NULL,
    @DteIni DATETIME = NULL,
    @DteVencimiento DATETIME = NULL,
    @DteEntregado DATETIME = NULL,
    @DteCliente DATETIME = NULL,
    @DteCierre DATETIME = NULL,
    @EnArea BIT = NULL,

    -- Parámetros para Comentarios
    @ComentarioID INT = NULL,
    @Comentario VARCHAR(5000) = NULL,
    @UsuarioComentario VARCHAR(250) = NULL,

    -- Parámetros para Filtros de Búsqueda
    @FechaInicioIni DATETIME = NULL,
    @FechaInicioFin DATETIME = NULL,
    @FechaVencimientoIni DATETIME = NULL,
    @FechaVencimientoFin DATETIME = NULL,
	@PorcentajeReal int = NULL,
    @ProximosVencimientos BIT = 0

AS
BEGIN
    SET NOCOUNT ON;

    --------------------------------------------------------------------------------
    -- GESTIÓN DE CLIENTES
    --------------------------------------------------------------------------------

    -- Acción: Crear un nuevo cliente
    -- Parámetros requeridos: @V_BANDERA='CrearCliente', @NombreCliente, @ModificadoPor
    IF @V_BANDERA = '1'
    BEGIN
        INSERT INTO dbo.Clientes (Nombre, ModificadoPor)
        VALUES (@NombreCliente, @ModificadoPor);
        SELECT SCOPE_IDENTITY() AS NuevoClienteID;
    END

    -- Acción: Editar un cliente existente
    -- Parámetros requeridos: @V_BANDERA='EditarCliente', @ClienteID, @NombreCliente, @Habilitado, @ModificadoPor
    ELSE IF @V_BANDERA = '2'
    BEGIN
        UPDATE dbo.Clientes
        SET Nombre = @NombreCliente,
            Habilitado = @Habilitado,
            ModificadoPor = @ModificadoPor,
            DteModificación = SYSUTCDATETIME()
        WHERE ClienteID = @ClienteID;
		select 'OK' as MSG
    END

    -- Acción: Ver clientes (todos o uno en específico)
    -- Parámetros requeridos: @V_BANDERA='VerClientes'
    -- Parámetros opcionales: @ClienteID
    ELSE IF @V_BANDERA = '3'
    BEGIN
        SELECT
            ClienteID,
            Nombre,
            Habilitado,
            ModificadoPor,
            DteModificación
        FROM dbo.Clientes
        WHERE (@ClienteID IS NULL OR ClienteID = @ClienteID)
        ORDER BY Nombre;
    END

    --------------------------------------------------------------------------------
    -- GESTIÓN DE ACTIVIDADES
    --------------------------------------------------------------------------------

    -- Acción: Crear una nueva actividad
    -- Parámetros requeridos: @V_BANDERA='CrearActividad', @Usuario, @TipoActividad, @Descripcion, @ClienteID, @EnArea, @ID_MC
    -- Parámetros opcionales: @DteIni, @DteVencimiento
    ELSE IF @V_BANDERA = '4'
    BEGIN
        INSERT INTO dbo.ActividadesUsuario (
            Usuario, TipoActividad, Descripcion, ClienteID, DteIni, DteVencimiento, dteCliente, EnArea, ID_MC
        )
        VALUES (
            @Usuario, @TipoActividad, @Descripcion, @ClienteID, @DteIni, @DteVencimiento,  @DteCliente, @EnArea, @ID_MC
        );
        SELECT SCOPE_IDENTITY() AS NuevaActividadID;
    END

    -- Acción: Editar una actividad existente
    -- Parámetros requeridos: @V_BANDERA='EditarActividad', @ActividadID
    -- Parámetros opcionales: @Usuario, @TipoActividad, @Descripcion, @ClienteID, @DteIni, @DteVencimiento, @DteEntregado, @DteCliente, @DteCierre, @EnArea, @ID_MC
    ELSE IF @V_BANDERA = '5'
    BEGIN
        UPDATE dbo.ActividadesUsuario
        SET Usuario = ISNULL(@Usuario, Usuario),
            TipoActividad = ISNULL(@TipoActividad, TipoActividad),
            Descripcion = ISNULL(@Descripcion, Descripcion),
            ClienteID = ISNULL(@ClienteID, ClienteID),
            DteIni = ISNULL(@DteIni, DteIni),
            DteVencimiento = ISNULL(@DteVencimiento, DteVencimiento),
            DteEntregado = ISNULL(@DteEntregado,DteEntregado), -- Se permite NULL para limpiar la fecha
            DteCliente = ISNULL(@DteCliente,DteCliente),     -- Se permite NULL
            DteCierre = ISNULL(@DteCierre,DteCierre),       -- Se permite NULL
            EnArea = ISNULL(@EnArea, EnArea),
            ID_MC = ISNULL(@ID_MC, ID_MC),
			PorcentajeReal = ISNULL(@PorcentajeReal,PorcentajeReal)
        WHERE ActividadID = @ActividadID;

    SELECT 'OK' AS MSG
    END

    -- Acción: Eliminar una actividad (y sus comentarios asociados)
    -- Parámetros requeridos: @V_BANDERA='EliminarActividad', @ActividadID
    ELSE IF @V_BANDERA = '6'
    BEGIN
        -- Primero eliminamos los comentarios para evitar conflictos de FK
        DELETE FROM dbo.ActividadesComentarios WHERE ActividadID = @ActividadID;
        -- Luego eliminamos la actividad
        DELETE FROM dbo.ActividadesUsuario WHERE ActividadID = @ActividadID;

        SELECT 'OK' AS MSG
    END

    -- Acción: Ver actividades con filtros dinámicos
    -- Parámetros requeridos: @V_BANDERA='VerActividades'
    -- Parámetros opcionales de filtro: @Usuario, @ClienteID, @TipoActividad, @FechaInicioIni, @FechaInicioFin, @FechaVencimientoIni, @FechaVencimientoFin, @ProximosVencimientos
    ELSE IF @V_BANDERA = '7'
    BEGIN
        SELECT
            au.ActividadID,
            au.Usuario,
            cu.NOMBRE AS NombreUsuario,
            au.TipoActividad,
            au.Descripcion,
            au.ClienteID,
            c.Nombre AS NombreCliente,
            au.DteIni,
            au.DteVencimiento,
            au.DteEntregado,
            au.DteCliente,
            au.DteCierre,
            au.EnArea,
			au.ID_MC,
			isnull(au.PorcentajeReal,0),
			CASE WHEN enarea = 0 AND GETDATE() > dtecierre THEN 'Cerrado' WHEN enarea = 0 AND GETDATE() > dtecliente THEN 'Con cliente' WHEN enarea = 0 THEN 'No en area' WHEN enarea = 1 AND GETDATE() > dtevencimiento AND dteentregado IS NULL THEN 'Retrasado' WHEN enarea = 1 AND dteentregado IS NOT NULL THEN 'Regresado' ELSE 'Error' END as Estatus
        FROM dbo.ActividadesUsuario AS au
        INNER JOIN dbo.Clientes AS c ON au.ClienteID = c.ClienteID
        INNER JOIN dbo.Catalogo_Usuarios AS cu ON au.Usuario = cu.USUARIO
        WHERE
            (@Usuario IS NULL OR au.Usuario = @Usuario)
            AND (@ClienteID IS NULL OR au.ClienteID = @ClienteID)
            AND (@TipoActividad IS NULL OR au.TipoActividad = @TipoActividad)
            AND (au.DteIni >= @FechaInicioIni OR @FechaInicioIni IS NULL)
            AND (au.DteIni <= @FechaInicioFin OR @FechaInicioFin IS NULL)
            AND (au.DteVencimiento >= @FechaVencimientoIni OR @FechaVencimientoIni IS NULL)
            AND (au.DteVencimiento <= @FechaVencimientoFin OR @FechaVencimientoFin IS NULL)
            AND (@ProximosVencimientos = 0 OR au.DteVencimiento > GETDATE())
			AND (au.ActividadID = @ActividadID or @ActividadID is null)
			AND (au.ID_MC like '%' + @ID_MC + '%' or @ID_MC is null)
        ORDER BY EnArea desc,au.DteVencimiento ASC;
    END

    -- Acción: Ver un resumen de actividades por usuario activo
    -- Parámetros requeridos: @V_BANDERA='VerResumenPorUsuario'
    ELSE IF @V_BANDERA = '8'
    BEGIN
        SELECT
            u.USUARIO,
            u.NOMBRE,
            COUNT(a.ActividadID) AS TotalActividadesEnArea,
            MIN(a.DteVencimiento) AS ProximoVencimiento,
            -- STRING_AGG está disponible en SQL Server 2017+
            -- Concatena las descripciones de las actividades activas
            STRING_AGG(a.Descripcion, ', ') WITHIN GROUP (ORDER BY a.DteVencimiento ASC) AS ActividadesConcatenadas
        FROM dbo.Catalogo_Usuarios AS u
        LEFT JOIN dbo.ActividadesUsuario AS a ON u.USUARIO = a.Usuario AND a.EnArea = 1
        WHERE u.ROL in (2,4) AND u.ESTATUS = 1
        GROUP BY u.USUARIO, u.NOMBRE
        ORDER BY u.NOMBRE;
    END

    --------------------------------------------------------------------------------
    -- GESTIÓN DE COMENTARIOS
    --------------------------------------------------------------------------------

    -- Acción: Crear un nuevo comentario en una actividad
    -- Parámetros requeridos: @V_BANDERA='CrearComentario', @ActividadID, @Comentario, @UsuarioComentario
    ELSE IF @V_BANDERA = '9'
    BEGIN
        INSERT INTO dbo.ActividadesComentarios (ActividadID, Comentario, Usuario, fechacomentario)
        VALUES (@ActividadID, @Comentario, @UsuarioComentario, GETDATE());
        SELECT SCOPE_IDENTITY() AS NuevoComentarioID;
    END

    -- Acción: Ver todos los comentarios de una actividad
    -- Parámetros requeridos: @V_BANDERA='VerComentarios', @ActividadID
    ELSE IF @V_BANDERA = '10'
    BEGIN
        SELECT
            ComentarioID,
            ActividadID,
            Comentario,
            Usuario,
            FechaComentario
        FROM dbo.ActividadesComentarios
        WHERE ActividadID = @ActividadID
        ORDER BY FechaComentario DESC;
    END

    ELSE IF @V_BANDERA = '11' -- solo usuarios
    BEGIN
        select USUARIO, NOMBRE from catalogo_usuarios where ROL in (2,4) and ESTATUS = 1
    END

    ELSE
    BEGIN
        -- Si la acción no es válida, devuelve un mensaje de error.
        select 'La acción especificada no es válida.' as MSG
        RETURN;
    END

END
