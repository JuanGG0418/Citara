-- Citara · datos de referencia (se cargan siempre, también en producción).
SET NAMES utf8mb4;
-- Los documentos exactos que pide la Secretaría de Salud están por confirmar (docs/modelo-de-datos.md).
-- Estos dos son un punto de partida; se pueden editar desde la tabla.
INSERT INTO documento_requerido (nombre, obligatorio) VALUES
  ('Documento de identidad', 1),
  ('Certificado de manipulación / salud (Secretaría de Salud)', 1),
  ('Hoja de vida', 0);
