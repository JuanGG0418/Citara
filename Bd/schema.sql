-- Citara · esquema de base de datos (MySQL 5.7+ / MariaDB 10.3+)
-- Sin vistas, triggers ni procedimientos: funciona en hostings gratuitos (InfinityFree) y en XAMPP.
-- Las reglas (traslapes, existencias, liquidaciones) se validan en PHP, dentro de transacciones.
-- Importar en phpMyAdmin sobre una BD vacía (o usar Back/instalar.php por consola).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS liquidacion_detalle, liquidacion, venta_producto, entrega_interna, area_dotacion,
  producto, gasto, asesoria_mensaje, asesoria_chat, asesoria_regla, factura, cita_servicio, cita,
  turno_empleado, comision_config, empleado_servicio, empleado_area, empleado_documento,
  documento_requerido, empleado, cliente, servicio, area, televisor, sede_horario,
  documento_negocio, usuario, sede, negocio;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE negocio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  nit VARCHAR(30) NULL,
  tipo VARCHAR(60) NULL,
  telefono VARCHAR(30) NULL,
  logo VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sede (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  direccion VARCHAR(200) NULL,
  ciudad VARCHAR(80) NULL,
  telefono VARCHAR(30) NULL,
  activa TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sede_horario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sede_id INT NOT NULL,
  dia_semana TINYINT NOT NULL COMMENT '1=lunes ... 7=domingo',
  apertura TIME NOT NULL,
  cierre TIME NOT NULL,
  UNIQUE KEY uq_sede_dia (sede_id, dia_semana),
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE televisor (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sede_id INT NOT NULL UNIQUE,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE documento_negocio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  archivo VARCHAR(255) NULL,
  subido_en DATE NOT NULL,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE usuario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NULL,
  nombres VARCHAR(120) NOT NULL,
  apellidos VARCHAR(120) NULL,
  tipo_documento VARCHAR(30) NULL,
  documento VARCHAR(30) NULL,
  celular VARCHAR(30) NULL,
  correo VARCHAR(160) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  rol ENUM('cliente','empleado','administrador','dueno') NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cliente (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  usuario_id INT NULL,
  nombres VARCHAR(120) NOT NULL,
  celular VARCHAR(30) NULL,
  correo VARCHAR(160) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE empleado (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  sede_id INT NOT NULL,
  nombres VARCHAR(120) NOT NULL,
  apellidos VARCHAR(120) NULL,
  documento VARCHAR(30) NULL,
  celular VARCHAR(30) NULL,
  nacimiento DATE NULL,
  direccion VARCHAR(160) NULL,
  contacto_emergencia VARCHAR(120) NULL,
  telefono_emergencia VARCHAR(30) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ingreso DATE NULL,
  retiro DATE NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE SET NULL,
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE documento_requerido (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(160) NOT NULL,
  obligatorio TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE empleado_documento (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empleado_id INT NOT NULL,
  documento_requerido_id INT NOT NULL,
  archivo VARCHAR(255) NULL,
  subido_en DATE NOT NULL,
  estado ENUM('pendiente','verificado') NOT NULL DEFAULT 'pendiente',
  UNIQUE KEY uq_emp_doc (empleado_id, documento_requerido_id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id) ON DELETE CASCADE,
  FOREIGN KEY (documento_requerido_id) REFERENCES documento_requerido(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE area (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE empleado_area (
  empleado_id INT NOT NULL,
  area_id INT NOT NULL,
  PRIMARY KEY (empleado_id, area_id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id) ON DELETE CASCADE,
  FOREIGN KEY (area_id) REFERENCES area(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE servicio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  area_id INT NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  duracion_min INT NOT NULL,
  precio DECIMAL(12,2) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE,
  FOREIGN KEY (area_id) REFERENCES area(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE empleado_servicio (
  empleado_id INT NOT NULL,
  servicio_id INT NOT NULL,
  PRIMARY KEY (empleado_id, servicio_id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE turno_empleado (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empleado_id INT NOT NULL,
  dia_semana TINYINT NOT NULL COMMENT '1=lunes ... 7=domingo',
  inicio TIME NOT NULL,
  fin TIME NOT NULL,
  FOREIGN KEY (empleado_id) REFERENCES empleado(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comision_config (
  empleado_id INT PRIMARY KEY,
  porcentaje DECIMAL(5,2) NOT NULL DEFAULT 40,
  periodicidad ENUM('diario','semanal','quincenal','mensual') NOT NULL DEFAULT 'quincenal',
  FOREIGN KEY (empleado_id) REFERENCES empleado(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cita (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sede_id INT NOT NULL,
  cliente_id INT NOT NULL,
  fecha DATE NOT NULL,
  origen ENUM('enlace','whatsapp','administrador') NOT NULL DEFAULT 'administrador',
  estado ENUM('programada','en_curso','realizada','cancelada') NOT NULL DEFAULT 'programada',
  notas VARCHAR(255) NULL,
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_cita_fecha (sede_id, fecha),
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE,
  FOREIGN KEY (cliente_id) REFERENCES cliente(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cita_servicio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cita_id INT NOT NULL,
  servicio_id INT NOT NULL,
  empleado_id INT NOT NULL,
  inicio DATETIME NOT NULL,
  fin DATETIME NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  estado ENUM('programado','en_curso','realizado','cancelado') NOT NULL DEFAULT 'programado',
  KEY ix_cs_emp (empleado_id, inicio, fin),
  FOREIGN KEY (cita_id) REFERENCES cita(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicio(id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE factura (
  id INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  cita_id INT NOT NULL UNIQUE,
  numero INT NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  emitida_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_factura_numero (negocio_id, numero),
  FOREIGN KEY (negocio_id) REFERENCES negocio(id) ON DELETE CASCADE,
  FOREIGN KEY (cita_id) REFERENCES cita(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE asesoria_regla (
  id INT AUTO_INCREMENT PRIMARY KEY,
  servicio_id INT NOT NULL,
  motivo VARCHAR(120) NOT NULL,
  duracion_min INT NOT NULL,
  FOREIGN KEY (servicio_id) REFERENCES servicio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE asesoria_chat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  tipo VARCHAR(40) NOT NULL,
  duracion_propuesta_min INT NULL,
  estado VARCHAR(40) NOT NULL DEFAULT 'abierto',
  FOREIGN KEY (cliente_id) REFERENCES cliente(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE asesoria_mensaje (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chat_id INT NOT NULL,
  autor ENUM('bot','cliente') NOT NULL,
  texto TEXT NOT NULL,
  FOREIGN KEY (chat_id) REFERENCES asesoria_chat(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE producto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sede_id INT NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  tipo ENUM('venta','dotacion','uso_interno') NOT NULL,
  existencias_bodega INT NOT NULL DEFAULT 0,
  precio_publico DECIMAL(12,2) NULL,
  precio_empleado DECIMAL(12,2) NULL,
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE area_dotacion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  area_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_area_prod (area_id, producto_id),
  FOREIGN KEY (area_id) REFERENCES area(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES producto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE entrega_interna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  empleado_id INT NOT NULL,
  fecha DATE NOT NULL,
  cantidad INT NOT NULL,
  tipo ENUM('dotacion','venta','uso_interno') NOT NULL,
  precio_unitario DECIMAL(12,2) NULL,
  devueltas INT NOT NULL DEFAULT 0,
  FOREIGN KEY (producto_id) REFERENCES producto(id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE venta_producto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  empleado_id INT NULL,
  entrega_interna_id INT NULL,
  cliente_id INT NULL,
  fecha DATE NOT NULL,
  cantidad INT NOT NULL,
  destino ENUM('cliente','uso_personal','mostrador') NOT NULL,
  precio_cobrado DECIMAL(12,2) NOT NULL,
  precio_empleado DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (producto_id) REFERENCES producto(id),
  FOREIGN KEY (empleado_id) REFERENCES empleado(id),
  FOREIGN KEY (entrega_interna_id) REFERENCES entrega_interna(id),
  FOREIGN KEY (cliente_id) REFERENCES cliente(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE gasto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sede_id INT NOT NULL,
  concepto ENUM('arriendo','servicios','otros') NOT NULL,
  detalle VARCHAR(160) NULL,
  valor DECIMAL(12,2) NOT NULL,
  fecha DATE NOT NULL,
  FOREIGN KEY (sede_id) REFERENCES sede(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE liquidacion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  empleado_id INT NOT NULL,
  desde DATE NOT NULL,
  hasta DATE NOT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','pagado') NOT NULL DEFAULT 'pendiente',
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pagada_en DATETIME NULL,
  FOREIGN KEY (empleado_id) REFERENCES empleado(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE liquidacion_detalle (
  id INT AUTO_INCREMENT PRIMARY KEY,
  liquidacion_id INT NOT NULL,
  tipo ENUM('comision','descuento_venta','descuento_personal','descuento_dotacion') NOT NULL,
  cita_servicio_id INT NULL UNIQUE,
  venta_producto_id INT NULL UNIQUE,
  entrega_interna_id INT NULL,
  descripcion VARCHAR(200) NULL,
  valor DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (liquidacion_id) REFERENCES liquidacion(id) ON DELETE CASCADE,
  FOREIGN KEY (cita_servicio_id) REFERENCES cita_servicio(id),
  FOREIGN KEY (venta_producto_id) REFERENCES venta_producto(id),
  FOREIGN KEY (entrega_interna_id) REFERENCES entrega_interna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
