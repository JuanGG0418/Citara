<?php
// Conexión a MySQL. Las credenciales viven en Back/config.local.php (ignorado por Git).
mysqli_report(MYSQLI_REPORT_OFF);

$rutaConfig = __DIR__ . '/config.local.php';
if (!is_file($rutaConfig)) {
    http_response_code(500);
    die('Falta Back/config.local.php. Copia Back/config.example.php y completa tus datos.');
}
$cfg = require $rutaConfig;

$db = @new mysqli($cfg['host'], $cfg['usuario'], $cfg['clave'], $cfg['bd'], (int)($cfg['puerto'] ?? 3306));
if ($db->connect_error) {
    error_log('Citara: error de conexión a la BD: ' . $db->connect_error);
    http_response_code(500);
    die('No se pudo conectar con la base de datos.');
}
$db->set_charset('utf8mb4');
unset($cfg, $rutaConfig);
