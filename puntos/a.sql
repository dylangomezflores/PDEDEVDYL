USE [pde]
GO
/****** Object:  StoredProcedure [dbo].[sp_movimientos]    Script Date: 30/06/2025 05:31:33 p. m. ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
ALTER   PROCEDURE [dbo].[sp_movimientos]
    @v_bandera INT,
    @usuario VARCHAR(255) = NULL,
    @id_movimiento INT = NULL,
    @nombre VARCHAR(255) = NULL,
    @tipo VARCHAR(10) = NULL,
    @puntos INT = NULL,
    @cantidad_disponible INT = NULL,
    @habilitado BIT = NULL,
    @realizado_por VARCHAR(255) = NULL,
    @fecha_inicio DATE = NULL,
    @fecha_fin DATE = NULL,
	@v_imagen varchar(max) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    -- 1. Saldo de todos los usuarios
    IF @v_bandera = 1
    BEGIN
        SELECT 
            cu.usuario,
            ISNULL(SUM(CASE WHEN h.tipo = 'ingreso' THEN h.puntos ELSE -h.puntos END), 0) AS saldo
        FROM catalogo_usuarios cu
        LEFT JOIN historial h ON h.usuario = cu.usuario
        GROUP BY cu.usuario;
    END

    -- 2. Saldo de un solo usuario
    ELSE IF @v_bandera = 2
    BEGIN
        SELECT 
            @usuario AS usuario,
            ISNULL(SUM(CASE WHEN tipo = 'ingreso' THEN puntos ELSE -puntos END), 0) AS saldo
        FROM historial
        WHERE usuario = @usuario;
    END

    -- 3. Historial de un usuario
    ELSE IF @v_bandera = 3
    BEGIN
        SELECT 
            h.id,
            h.usuario,
            h.tipo,
            h.id_movimiento,
            h.puntos,
            h.realizado_por,
            h.fecha,
            tm.nombre AS nombre_movimiento,
            tm.tipo AS tipo_movimiento
        FROM historial h
        JOIN tipos_movimiento tm ON h.id_movimiento = tm.id
        WHERE h.usuario = @usuario
        ORDER BY h.fecha DESC;
    END

    -- 4. Premios disponibles
    ELSE IF @v_bandera = 4
    BEGIN
        SELECT 
            id,
            nombre,
            tipo,
            puntos,
            cantidad_disponible,
            habilitado,
            actualizado_por,
            fecha_actualizacion,
			imagen
        FROM tipos_movimiento
        WHERE tipo = 'gasto' AND habilitado = 1 AND ISNULL(cantidad_disponible, 1) > 0;
    END

    -- 5. Ingresos disponibles
    ELSE IF @v_bandera = 5
    BEGIN
        SELECT 
            id,
            nombre,
            tipo,
            puntos,
            cantidad_disponible,
            habilitado,
            actualizado_por,
            fecha_actualizacion,
			imagen
        FROM tipos_movimiento
        WHERE tipo = 'ingreso' AND habilitado = 1;
    END

    -- 6. Registro de nuevo tipo_movimiento
    ELSE IF @v_bandera = 6
    BEGIN
        INSERT INTO tipos_movimiento (
            nombre, tipo, puntos, cantidad_disponible, habilitado, actualizado_por, fecha_actualizacion, imagen
        )
        VALUES (
            @nombre, @tipo, @puntos, @cantidad_disponible, @habilitado, @realizado_por, GETDATE(), @v_imagen
        );

		select 'OK' AS MSG
    END

    -- 7. Modificación de tipo_movimiento
    ELSE IF @v_bandera = 7
    BEGIN
        UPDATE tipos_movimiento
        SET nombre = @nombre,
            tipo = @tipo,
            puntos = @puntos,
            cantidad_disponible = @cantidad_disponible,
            habilitado = @habilitado,
            actualizado_por = @realizado_por,
            fecha_actualizacion = GETDATE(),
			imagen = case when @v_imagen is not null then @v_imagen else imagen end
        WHERE id = @id_movimiento;

		select 'OK' AS MSG
    END

    -- 8. Ingreso en historial
    ELSE IF @v_bandera = 8
    BEGIN
        INSERT INTO historial (
            usuario, tipo, id_movimiento, puntos, realizado_por, fecha, realizado
        )
        VALUES (
            @usuario, @tipo, @id_movimiento, @puntos, @realizado_por, GETDATE(), 0
        );
		SELECT 'OK' AS MSG
    END

    -- 9. Historial completo
    ELSE IF @v_bandera = 9
    BEGIN
        SELECT 
            h.id,
            h.usuario,
            h.tipo,
            h.id_movimiento,
            h.puntos,
            h.realizado_por,
            h.fecha,
            tm.nombre AS nombre_movimiento,
            tm.tipo AS tipo_movimiento
        FROM historial h
        JOIN tipos_movimiento tm ON h.id_movimiento = tm.id
        ORDER BY h.fecha DESC;
    END
	-- 10. Validar stock y saldo antes de registrar un gasto
	ELSE IF @v_bandera = 10
	BEGIN
		DECLARE @saldo_actual INT = (
			SELECT ISNULL(SUM(CASE WHEN tipo = 'ingreso' THEN puntos ELSE -puntos END), 0)
			FROM historial
			WHERE usuario = @usuario
		);

		DECLARE @stock_actual INT = (
			SELECT cantidad_disponible FROM tipos_movimiento WHERE id = @id_movimiento
		);

		IF @tipo = 'gasto'
		BEGIN
			IF @saldo_actual < @puntos
			BEGIN
				SELECT 'ERROR: El usuario no tiene suficientes puntos para este gasto.' AS MSG;
				RETURN;
			END

			IF @stock_actual IS NOT NULL AND @stock_actual <= 0
			BEGIN
				SELECT 'ERROR: No hay stock disponible para este premio.' AS MSG;
				RETURN;
			END

			UPDATE tipos_movimiento
            SET cantidad_disponible = cantidad_disponible - 1
            WHERE id = @id_movimiento AND cantidad_disponible IS NOT NULL;

		END

		-- Si pasa validación, registrar movimiento
		EXEC sp_movimientos
			@v_bandera = 8,
			@usuario = @usuario,
			@tipo = @tipo,
			@id_movimiento = @id_movimiento,
			@puntos = @puntos,
			@realizado_por = @realizado_por;

		select 'OK' AS MSG
	END


    -- 11. Top 10 usuarios con más puntos
    ELSE IF @v_bandera = 11
    BEGIN
        SELECT TOP (@cantidad_disponible)
            catalogo_usuarios.usuario usuario,
            isnull(SUM(CASE WHEN tipo = 'ingreso' THEN puntos ELSE -puntos END),0) AS saldo
        FROM catalogo_usuarios
		left join historial on catalogo_usuarios.USUARIO = historial.usuario
        GROUP BY catalogo_usuarios.usuario
        ORDER BY saldo DESC;
    END

    -- 12. Historial con filtro de fechas
    ELSE IF @v_bandera = 12
    BEGIN
        SELECT 
            h.id,
            h.usuario,
            h.tipo,
            h.id_movimiento,
            h.puntos,
            h.realizado_por,
            h.fecha,
            tm.nombre AS nombre_movimiento
        FROM historial h
        JOIN tipos_movimiento tm ON h.id_movimiento = tm.id
        WHERE (@usuario IS NULL OR h.usuario = @usuario)
          AND (@fecha_inicio IS NULL OR h.fecha >= @fecha_inicio)
          AND (@fecha_fin IS NULL OR h.fecha <= @fecha_fin)
        ORDER BY h.fecha DESC;
    END

    -- 13. Resumen mensual de puntos por usuario y tipo
    ELSE IF @v_bandera = 13
    BEGIN
        SELECT 
            FORMAT(h.fecha, 'yyyy-MM') AS periodo,
            h.usuario,
            h.tipo,
            SUM(h.puntos) AS total_puntos
        FROM historial h
        WHERE (@fecha_inicio IS NULL OR h.fecha >= @fecha_inicio)
          AND (@fecha_fin IS NULL OR h.fecha <= @fecha_fin)
        GROUP BY FORMAT(h.fecha, 'yyyy-MM'), h.usuario, h.tipo
        ORDER BY periodo, usuario, tipo;
    END

	ELSE IF @v_bandera = 14
    BEGIN
        SELECT 
            id,
            nombre,
            tipo,
            puntos,
            cantidad_disponible,
            habilitado,
            actualizado_por,
            fecha_actualizacion,
			imagen
        FROM tipos_movimiento
        WHERE tipo = 'gasto' --AND habilitado = 1 AND ISNULL(cantidad_disponible, 1) > 0;
    END

    -- 5. Ingresos disponibles
    ELSE IF @v_bandera = 15
    BEGIN
        SELECT 
            id,
            nombre,
            tipo,
            puntos,
            cantidad_disponible,
            habilitado,
            actualizado_por,
            fecha_actualizacion,
			imagen
        FROM tipos_movimiento
        WHERE tipo = 'ingreso'-- AND habilitado = 1;
    END
    ELSE IF @v_bandera = 16
    BEGIN
        SELECT  historial.id,  usuario, nombre nombre_movimiento, historial.puntos, isnull(realizado,'0') activado, fecha FROM historial join tipos_movimiento on tipos_movimiento.id = id_movimiento  where historial.tipo = 'gasto' order by fecha desc --where isnull(realizado,'0') = 0
    END
	ELSE IF @v_bandera = 17
    BEGIN
		if (@tipo = 'activar')
		begin
		update historial
		set realizado = 1 
		where id = @id_movimiento
		end
		else if (@tipo = 'confirmar')
		begin
		update historial
		set realizado = 2 
		where id = @id_movimiento
		end
		else
		begin
		delete historial
		where id = @id_movimiento
		end
		select 'OK' as MSG
    END
END;
