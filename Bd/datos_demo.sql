-- Citara · datos de demostración (solo para probar). Contraseña de TODOS los usuarios: Citara2026
-- Cámbiala o borra estos usuarios antes de publicar el sitio.
SET NAMES utf8mb4;

INSERT INTO negocio (id, nombre, nit) VALUES (1, 'Salón Citara (demo)', '900123456-7');
INSERT INTO sede (id, negocio_id, nombre, direccion, ciudad, telefono) VALUES (1, 1, 'Sede principal', 'Calle 10 # 5-20', 'Bogotá', '3001112233');
INSERT INTO sede_horario (sede_id, dia_semana, apertura, cierre) VALUES
  (1,1,'09:00','19:00'),(1,2,'09:00','19:00'),(1,3,'09:00','19:00'),(1,4,'09:00','19:00'),(1,5,'09:00','19:00'),(1,6,'09:00','17:00');
INSERT INTO televisor (sede_id, codigo) VALUES (1, 'tv-sede-principal-demo');

INSERT INTO usuario (id, negocio_id, nombres, apellidos, documento, celular, correo, clave_hash, rol) VALUES
  (1, 1, 'Isabel', 'Rojas', '1020345678', '3001234567', 'dueno@citara.demo',  '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'dueno'),
  (2, 1, 'Marta',  'Gómez', '1030111222', '3002223344', 'admin@citara.demo',  '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'administrador'),
  (3, 1, 'Laura',  'Gómez', '1030456781', '3114567890', 'laura@citara.demo',  '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'empleado'),
  (4, 1, 'Camila', 'Ruiz',  '1030456782', '3114567891', 'camila@citara.demo', '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'empleado'),
  (5, 1, 'Patty',  'Mora',  '1030456783', '3114567892', 'patty@citara.demo',  '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'empleado'),
  (6, 1, 'Andrés', 'Pérez', '1030456784', '3114567893', 'andres@citara.demo', '$2y$10$Ao8LV4wiTohOZC00DEv5iOqgCW0/53nkeMvGW1QL4JGalXBKTRjua', 'empleado');

INSERT INTO area (id, negocio_id, nombre) VALUES (1,1,'Cabello'),(2,1,'Uñas'),(3,1,'Barbería'),(4,1,'Cejas');

INSERT INTO servicio (id, negocio_id, area_id, nombre, duracion_min, precio) VALUES
  (1,1,1,'Corte',30,35000),(2,1,1,'Color',30,120000),(3,1,1,'Peinado',30,40000),
  (4,1,2,'Uñas tradicional',45,30000),(5,1,2,'Uñas acrílicas',45,80000),(6,1,2,'Semipermanentes',45,45000),
  (7,1,3,'Barba',30,20000),(8,1,4,'Cejas',15,15000);

INSERT INTO asesoria_regla (servicio_id, motivo, duracion_min) VALUES (2,'Decoloración',300),(2,'Corrección de color',180),(5,'Retiro y rediseño',90);

INSERT INTO empleado (id, usuario_id, sede_id, nombres, apellidos, documento, celular, ingreso) VALUES
  (1,3,1,'Laura','Gómez','1030456781','3114567890',CURDATE()),
  (2,4,1,'Camila','Ruiz','1030456782','3114567891',CURDATE()),
  (3,5,1,'Patty','Mora','1030456783','3114567892',CURDATE()),
  (4,6,1,'Andrés','Pérez','1030456784','3114567893',CURDATE());
INSERT INTO empleado_area (empleado_id, area_id) VALUES (1,1),(2,2),(3,1),(4,3),(4,4);
INSERT INTO empleado_servicio (empleado_id, servicio_id) VALUES
  (1,1),(1,3),(2,4),(2,5),(2,6),(3,2),(3,1),(4,1),(4,7),(4,8);
INSERT INTO comision_config (empleado_id, porcentaje, periodicidad) VALUES (1,40,'quincenal'),(2,45,'semanal'),(3,40,'quincenal'),(4,40,'quincenal');

-- Dos turnos por día (mañana y tarde), lunes a sábado
INSERT INTO turno_empleado (empleado_id, dia_semana, inicio, fin)
SELECT e.id, d.n, t.i, t.f FROM empleado e
JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) d
JOIN (SELECT '09:00:00' i, '13:00:00' f UNION SELECT '14:00:00', '19:00:00') t;
INSERT INTO turno_empleado (empleado_id, dia_semana, inicio, fin)
SELECT id, 6, '09:00:00', '17:00:00' FROM empleado;

INSERT INTO cliente (id, negocio_id, nombres, celular, correo) VALUES
  (1,1,'Ana Martínez','3007654321','ana@correo.com'),(2,1,'Marta León','3001000001',NULL),
  (3,1,'Julián Rey','3001000002',NULL),(4,1,'Daniela Ruiz','3001000003',NULL);

INSERT INTO producto (id, sede_id, nombre, tipo, existencias_bodega, precio_publico, precio_empleado) VALUES
  (1,1,'Shampoo reparador 500 ml','venta',24,38000,26000),
  (2,1,'Esmalte semipermanente','venta',4,22000,15000),
  (3,1,'Cera para barba','venta',12,30000,20000),
  (4,1,'Tijera profesional','dotacion',6,NULL,NULL),
  (5,1,'Lima de uñas (kit)','dotacion',20,NULL,NULL),
  (6,1,'Capa de corte','dotacion',8,NULL,NULL),
  (7,1,'Toallas','uso_interno',40,NULL,NULL);
INSERT INTO area_dotacion (area_id, producto_id, cantidad) VALUES (1,4,1),(1,6,1),(2,5,2),(3,4,1),(3,6,1);

-- Citas de hoy (si hoy es domingo no habrá turnos: la agenda se verá vacía hasta el lunes)
INSERT INTO cita (id, sede_id, cliente_id, fecha, origen, estado) VALUES (1,1,1,CURDATE(),'whatsapp','programada'),(2,1,2,CURDATE(),'enlace','programada');
INSERT INTO cita_servicio (cita_id, servicio_id, empleado_id, inicio, fin, valor) VALUES
  (1,1,1,CONCAT(CURDATE(),' 10:00:00'),CONCAT(CURDATE(),' 10:30:00'),35000),
  (1,4,2,CONCAT(CURDATE(),' 10:30:00'),CONCAT(CURDATE(),' 11:15:00'),30000),
  (2,1,4,CONCAT(CURDATE(),' 11:00:00'),CONCAT(CURDATE(),' 11:30:00'),35000);
INSERT INTO factura (negocio_id, cita_id, numero, total) VALUES (1,1,1,65000),(1,2,2,35000);

INSERT INTO gasto (sede_id, concepto, detalle, valor, fecha) VALUES (1,'arriendo','Arriendo del mes',1800000,CURDATE()),(1,'servicios','Agua y luz',320000,CURDATE());
