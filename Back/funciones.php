<?php
// Funciones comunes de Citara: sesión, CSRF, consultas, permisos y formato.
date_default_timezone_set('America/Bogota');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

require_once __DIR__ . '/conexion.php';

// ---------- Salida segura ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function dinero($v): string { return '$' . number_format((float)$v, 0, ',', '.'); }

const MESES = ['', 'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
const DIAS  = ['', 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];

function fecha_larga(string $ymd): string {
    $t = strtotime($ymd);
    return DIAS[(int)date('N', $t)] . ' ' . (int)date('j', $t) . ' de ' . MESES[(int)date('n', $t)];
}
function hora(string $dt): string { return date('H:i', strtotime($dt)); }
function iniciales(string $nombre): string {
    $p = preg_split('/\s+/', trim($nombre));
    return mb_strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
}
function fecha_valida(?string $s): ?string {
    if (!$s || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return null;
    [$y, $m, $d] = array_map('intval', explode('-', $s));
    return checkdate($m, $d, $y) ? $s : null;
}
function hora_valida(?string $s): ?string {
    return ($s && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s)) ? $s : null;
}

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_campo(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_exigir(): void {
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        http_response_code(403);
        die('Solicitud no válida (token de seguridad). Recarga la página e inténtalo de nuevo.');
    }
}
function es_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

// ---------- Mensajes entre páginas ----------
function flash(string $tipo, string $texto): void { $_SESSION['flash'][] = [$tipo, $texto]; }
function flash_html(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$tipo, $texto]) {
        $clase = $tipo === 'ok' ? 'success' : ($tipo === 'aviso' ? 'warning' : 'danger');
        $out .= '<div class="alert alert-' . $clase . ' py-2" role="alert">' . e($texto) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}
function ir(string $url): never { header('Location: ' . $url); exit; }

// ---------- Consultas preparadas ----------
function consulta(string $sql, array $params = []): mysqli_stmt|false {
    global $db;
    $st = $db->prepare($sql);
    if (!$st) { error_log('Citara SQL: ' . $db->error . ' :: ' . $sql); return false; }
    if ($params) {
        $tipos = '';
        foreach ($params as $p) $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        $st->bind_param($tipos, ...$params);
    }
    if (!$st->execute()) { error_log('Citara SQL: ' . $st->error); return false; }
    return $st;
}
function filas(string $sql, array $params = []): array {
    $st = consulta($sql, $params);
    return $st ? $st->get_result()->fetch_all(MYSQLI_ASSOC) : [];
}
function fila(string $sql, array $params = []): ?array {
    return filas($sql, $params)[0] ?? null;
}
function valor(string $sql, array $params = [], $defecto = 0) {
    $f = fila($sql, $params);
    return $f ? (array_values($f)[0] ?? $defecto) : $defecto;
}
/** Ejecuta INSERT/UPDATE/DELETE. Devuelve filas afectadas o false. */
function ejecutar(string $sql, array $params = []): int|false {
    $st = consulta($sql, $params);
    return $st ? $st->affected_rows : false;
}
function ultimo_id(): int { global $db; return (int)$db->insert_id; }

// ---------- Sesión y permisos ----------
const ROLES = ['cliente', 'empleado', 'administrador', 'dueno'];

function usuario_actual(): ?array { return $_SESSION['usuario'] ?? null; }
function negocio_id(): int { return (int)($_SESSION['usuario']['negocio_id'] ?? 0); }
function sede_id(): int { return (int)($_SESSION['sede_id'] ?? 0); }
function es_dueno(): bool { return ($_SESSION['usuario']['rol'] ?? '') === 'dueno'; }

/** Exige sesión y uno de los roles. Por defecto: administrador o dueño. */
function exigir(array $roles = ['administrador', 'dueno']): array {
    $u = usuario_actual();
    if (!$u) ir('Index.php');
    if (!in_array($u['rol'], $roles, true)) {
        http_response_code(403);
        die('No tienes permiso para ver esta pantalla.');
    }
    if (!sede_id()) elegir_sede($u['negocio_id']);
    return $u;
}
function elegir_sede(?int $negocioId, ?int $pedida = null): void {
    $sedes = filas('SELECT id FROM sede WHERE negocio_id = ? AND activa = 1 ORDER BY id', [(int)$negocioId]);
    $ids = array_column($sedes, 'id');
    $_SESSION['sede_id'] = ($pedida && in_array($pedida, $ids, true)) ? $pedida : (int)($ids[0] ?? 0);
}

function login(string $correo, string $clave): array {
    $u = fila('SELECT id, negocio_id, nombres, apellidos, correo, clave_hash, rol FROM usuario WHERE correo = ? AND activo = 1 LIMIT 1', [mb_strtolower(trim($correo))]);
    // Se verifica siempre un hash para que el tiempo de respuesta no revele si el correo existe.
    $hash = $u['clave_hash'] ?? '$2y$10$usesomesillystringforsaltuaSdWx8Xr3cYk3xq0L0mP1y8m3jQ2e';
    if (!password_verify($clave, $hash) || !$u) {
        return ['ok' => false, 'mensaje' => 'Correo o contraseña incorrectos.'];
    }
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['usuario'] = [
        'id' => (int)$u['id'], 'negocio_id' => $u['negocio_id'] ? (int)$u['negocio_id'] : null,
        'nombre' => trim($u['nombres'] . ' ' . $u['apellidos']), 'correo' => $u['correo'], 'rol' => $u['rol'],
    ];
    elegir_sede($u['negocio_id'] ? (int)$u['negocio_id'] : null);
    return ['ok' => true, 'rol' => $u['rol']];
}
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

require_once __DIR__ . '/negocio.php';
