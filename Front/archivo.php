<?php
// Entrega archivos subidos (documentos y logo) solo a usuarios con sesión y del mismo negocio.
require_once __DIR__ . '/../Back/funciones.php';
$u = exigir();
$neg = negocio_id();
$archivo = null;
if (isset($_GET['doc'])) {
    $r = fila('SELECT ed.archivo FROM empleado_documento ed JOIN empleado e ON e.id = ed.empleado_id JOIN sede s ON s.id = e.sede_id WHERE ed.id = ? AND s.negocio_id = ?', [(int)$_GET['doc'], $neg]);
    $archivo = $r['archivo'] ?? null;
} elseif (isset($_GET['logo'])) {
    $archivo = valor('SELECT logo FROM negocio WHERE id = ?', [$neg], null);
}
if (!$archivo || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $archivo) || !is_file(__DIR__ . '/../Back/uploads/' . $archivo)) { http_response_code(404); exit('Archivo no encontrado.'); }
$tipos = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
header('Content-Type: ' . $tipos[pathinfo($archivo, PATHINFO_EXTENSION)]);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $archivo . '"');
readfile(__DIR__ . '/../Back/uploads/' . $archivo);
