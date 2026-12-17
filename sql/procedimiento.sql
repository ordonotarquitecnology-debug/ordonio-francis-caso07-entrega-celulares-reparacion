-- resumen por sucursal y tecnico. el join con cuenta_ambitos limita a lo que audita la cuenta
-- si sucursal o tecnico llegan en null no se filtra por ese campo
USE caso07;
DROP PROCEDURE IF EXISTS sp_resumen;
DELIMITER $$
CREATE PROCEDURE sp_resumen(IN p_cuenta INT UNSIGNED, IN p_sucursal INT UNSIGNED, IN p_tecnico INT UNSIGNED)
READS SQL DATA
BEGIN
    SELECT s.nombre AS sucursal,
           t.nombre AS tecnico,
           SUM(o.estado = 'Lista para entrega') AS listas,
           SUM(o.estado = 'Entregada') AS entregadas,
           SUM(p.total_cent) AS total_cent
      FROM ordenes o
      JOIN partes p ON p.orden_id = o.id
      JOIN sucursales s ON s.id = o.sucursal_id
      JOIN cuentas t ON t.id = o.tecnico_id
      JOIN cuenta_ambitos a ON a.sucursal_id = o.sucursal_id
                           AND a.cuenta_id = p_cuenta
                           AND a.rol = 'auditoria'
     WHERE o.estado IN ('Lista para entrega', 'Entregada')
       AND (p_sucursal IS NULL OR o.sucursal_id = p_sucursal)
       AND (p_tecnico IS NULL OR o.tecnico_id = p_tecnico)
     GROUP BY s.id, s.nombre, t.id, t.nombre
     ORDER BY s.nombre, t.nombre;
END$$
DELIMITER ;
