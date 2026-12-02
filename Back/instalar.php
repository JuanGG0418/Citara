<?php
// Instalador por línea de comandos: php Back/instalar.php [--demo]
// Crea las tablas (¡borra las existentes!) y carga los datos base. Requiere Back/config.local.php.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/conexion.php';
$demo = in_array('--demo', $argv, true);
$archivos = ['schema.sql', 'datos_base.sql'] + ($demo ? [2 => 'datos_demo.sql'] : []);
foreach ($archivos as $a) {
    $sql = file_get_contents(__DIR__ . '/../Bd/' . $a);
    if ($sql === false) { fwrite(STDERR, "No se pudo leer $a\n"); exit(1); }
    if (!$db->multi_query($sql)) { fwrite(STDERR, "Error en $a: {$db->error}\n"); exit(1); }
    do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
    if ($db->errno) { fwrite(STDERR, "Error en $a: {$db->error}\n"); exit(1); }
    echo "OK $a\n";
}
