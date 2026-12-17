-- datos ficticios de partida. clave de todas las cuentas: 123456
USE caso07;
SET NAMES utf8mb4;

INSERT INTO sucursales VALUES (1,'CENTRO','Centro'), (2,'MERCADO','Mercado');

INSERT INTO cuentas VALUES
 (1,'dina','Dina','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (2,'jose','José','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (3,'marco','Marco','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (4,'rosa','Rosa','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (5,'ana','Ana','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (6,'luis','Luis','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa'),
 (7,'elena','Elena','$2y$10$ytEiy31CdfrO/ml3GzNx6OmaRxQc.o5cJdqZajm93sbEPK62iQ.Sa');

-- dina y marco tienen el mismo rol pero distinto ambito (para p06)
INSERT INTO cuenta_ambitos VALUES
 (1,1,'tecnico'), (2,1,'tecnico'), (3,2,'tecnico'),
 (4,1,'recepcion'), (6,2,'recepcion'),
 (5,1,'auditoria'), (7,2,'auditoria');

INSERT INTO equipos VALUES
 (1,'EQ-37','SIM-0037','Samsung A54','Cliente ficticio Uno'),
 (2,'EQ-38','SIM-0038','Xiaomi Note 13','Cliente ficticio Dos'),
 (3,'EQ-39','SIM-0039','Motorola G84','Cliente ficticio Tres');

INSERT INTO ordenes VALUES
 (1,'O-37',1,1,1,'Pantalla quebrada y batería inflada',2,'Autorizada','$2y$10$fMlaNYvvY/CKzAsKWRIUGu/cOXdAwYOKXOjC1Zwo8qpRUfw.WGTFS'),
 (2,'O-38',2,2,3,'Conector de carga suelto',1,'Cotizada','$2y$10$ej.9ofqYq7XMPMMBETlubepAyrXlTECcwaY0O7qO63jpZ4dT9kSQq'),
 (3,'O-39',3,1,2,'No carga, revisar conectores',1,'Cotizada','$2y$10$ej.9ofqYq7XMPMMBETlubepAyrXlTECcwaY0O7qO63jpZ4dT9kSQq');

INSERT INTO piezas VALUES
 (1,'Pantalla',14000), (2,'Batería',5500), (3,'Batería alternativa',5500), (4,'Conector de carga',1200);

INSERT INTO inventario VALUES
 (1,1,3), (1,2,1), (1,3,2), (1,4,10),
 (2,1,2), (2,2,2), (2,3,2), (2,4,5);

-- o-37: la v1 era solo pantalla, la v2 agrego la bateria
INSERT INTO presupuestos VALUES (1,1,1,4500), (2,1,2,4500), (3,2,1,3000), (4,3,1,3000);
INSERT INTO lineas_presupuesto VALUES
 (1,1,1,14000),
 (2,1,1,14000), (2,2,1,5500),
 (3,4,1,1200),
 (4,4,2,1200);

INSERT INTO aprobaciones VALUES
 (1,1,'WhatsApp MSG-1001','2026-12-14 10:15:00',18500,4),
 (2,2,'WhatsApp MSG-1002','2026-12-15 16:40:00',24000,4);

INSERT INTO movimientos (orden_id, actor_id, accion, detalle, registrado_en) VALUES
 (1,4,'aprobacion','version 1 aprobada','2026-12-14 10:15:00'),
 (1,4,'nueva_version','version 2: se agrega bateria','2026-12-15 09:05:00'),
 (1,4,'aprobacion','version 2 aprobada','2026-12-15 16:40:00');
