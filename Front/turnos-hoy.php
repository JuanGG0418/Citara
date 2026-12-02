<?php
// Pantalla pública para el televisor del salón. Se accede con un código aleatorio por sede (sedes.php).
require_once __DIR__ . '/../Back/funciones.php';
$cod = (string)($_GET['c'] ?? '');
$sede = preg_match('/^[a-f0-9]{24}$/', $cod) ? fila('SELECT s.id, s.nombre FROM televisor t JOIN sede s ON s.id = t.sede_id WHERE t.codigo = ? AND s.activa = 1', [$cod]) : null;
if (!$sede) { http_response_code(404); exit('Pantalla no encontrada.'); }
header('Cache-Control: no-store');
$hoy = date('Y-m-d'); $ahora = time(); $dia = (int)date('N');
$emps = filas('SELECT e.id, e.nombres, e.apellidos, (SELECT GROUP_CONCAT(a.nombre SEPARATOR \', \') FROM empleado_area ea JOIN area a ON a.id = ea.area_id WHERE ea.empleado_id = e.id) AS areas
    FROM empleado e WHERE e.sede_id = ? AND e.activo = 1 ORDER BY e.nombres', [(int)$sede['id']]);
$turnos = []; foreach (filas('SELECT t.empleado_id, t.inicio, t.fin FROM turno_empleado t JOIN empleado e ON e.id = t.empleado_id WHERE e.sede_id = ? AND t.dia_semana = ? ORDER BY t.inicio', [(int)$sede['id'], $dia]) as $t) $turnos[$t['empleado_id']][] = $t;
$citas = []; foreach (filas("SELECT cs.empleado_id, cs.inicio, cs.fin, cs.estado, sv.nombre AS servicio, cl.nombres AS cliente
    FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id JOIN servicio sv ON sv.id = cs.servicio_id JOIN cliente cl ON cl.id = c.cliente_id
    WHERE c.sede_id = ? AND c.fecha = ? AND c.estado <> 'cancelada' AND cs.estado <> 'cancelado' ORDER BY cs.inicio", [(int)$sede['id'], $hoy]) as $c) $citas[$c['empleado_id']][] = $c;
$trabajan = array_filter($emps, fn($e) => !empty($turnos[$e['id']]));
$cuenta = function (int $seg): string { $m = max(0, (int)ceil($seg / 60)); return $m >= 60 ? intdiv($m, 60) . ' h ' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) : $m . ' min'; };
?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="30">
  <title>Turnos de hoy · <?= e($sede['nombre']) ?> · Citara</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="Style.css" rel="stylesheet">
</head>
<body class="pantalla-oscura p-3 p-lg-5">
  <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div><div class="logo-caja mb-3"><img src="../assets/citara-logo.png" alt="Citara" height="56"></div><h1 class="mb-0">Turnos de hoy · <?= e($sede['nombre']) ?></h1></div>
    <div class="text-lg-end"><div class="reloj"><?= date('H:i') ?></div><div class="reloj-fecha mt-2"><?= e(fecha_larga($hoy)) ?> · Se actualiza cada 30 segundos</div></div>
  </header>
  <main class="row g-3">
  <?php foreach ($trabajan as $e):
    $lista = $citas[$e['id']] ?? []; $actual = null; $sig = null;
    foreach ($lista as $c) { $i = strtotime($c['inicio']); $f = strtotime($c['fin']);
        if ($c['estado'] !== 'realizado' && $i <= $ahora && $f > $ahora) $actual = $c;
        elseif ($i > $ahora && !$sig) $sig = $c; }
    $enTurno = false; $rango = [];
    foreach ($turnos[$e['id']] as $t) { $rango[] = substr($t['inicio'], 0, 5) . '–' . substr($t['fin'], 0, 5); if (strtotime("$hoy {$t['inicio']}") <= $ahora && strtotime("$hoy {$t['fin']}") > $ahora) $enTurno = true; }
    $nom = trim($e['nombres'] . ' ' . $e['apellidos']); $libre = !$actual; ?>
    <div class="col-12 col-md-6 col-xl-3"><article class="tarjeta-turno<?= $libre ? ' tarjeta-libre' : '' ?>">
      <div class="d-flex align-items-start gap-3 mb-2">
        <span class="avatar avatar-56 rounded-circle d-inline-flex align-items-center justify-content-center"><?= e(iniciales($nom)) ?></span>
        <div class="flex-grow-1 lh-1"><div class="nombre"><?= e($e['nombres']) ?></div><small class="text-secondary"><?= e($e['areas'] ?? '') ?></small></div>
        <span class="estado-turno<?= $libre ? ' estado-libre' : '' ?>"><?= $actual ? 'En servicio' : ($enTurno ? 'Libre' : 'Fuera de turno') ?></span>
      </div>
      <p class="small text-secondary mb-3">Turnos: <strong class="text-body"><?= e(implode(' · ', $rango)) ?></strong></p>
      <p class="etiqueta mb-1">Ahora</p>
      <?php if ($actual): ?><div class="ahora-titulo"><?= e($actual['servicio']) ?> · <?= e($actual['cliente']) ?></div><div class="text-secondary mb-3"><?= e(hora($actual['inicio'])) ?> a <?= e(hora($actual['fin'])) ?></div>
        <div class="d-flex align-items-baseline gap-2 mb-3"><span class="etiqueta">Termina en</span><span class="cuenta"><?= e($cuenta(strtotime($actual['fin']) - $ahora)) ?></span></div>
      <?php else: ?><div class="ahora-titulo">Sin cliente por ahora</div><div class="text-secondary mb-3"><?= $sig ? 'Próximo a las ' . e(hora($sig['inicio'])) : 'Sin más citas hoy' ?></div>
        <?php if ($sig): ?><div class="d-flex align-items-baseline gap-2 mb-3"><span class="etiqueta">Empieza en</span><span class="cuenta"><?= e($cuenta(strtotime($sig['inicio']) - $ahora)) ?></span></div><?php endif; ?>
      <?php endif; ?>
      <p class="etiqueta mb-2">Turnos de hoy</p>
      <div class="cola-turnos"><?php foreach ($lista as $c): $pasada = $c['estado'] === 'realizado' || strtotime($c['fin']) <= $ahora; $es = $c === $actual; ?>
        <div class="linea<?= $pasada ? ' pasada' : '' ?><?= $es ? ' actual' : '' ?>"><span class="hora"><?= e(hora($c['inicio'])) ?></span><span class="texto"><strong><?= e($c['servicio']) ?></strong> · <?= e(explode(' ', trim($c['cliente']))[0]) ?></span><?= $es ? '<span class="etq-ahora">AHORA</span>' : ($pasada ? '<i class="bi bi-check-lg marca-hecho"></i>' : '') ?></div>
      <?php endforeach; if (!$lista): ?><div class="linea"><span class="texto text-secondary">Sin citas hoy</span></div><?php endif; ?></div>
    </article></div>
  <?php endforeach; if (!$trabajan): ?><p class="text-secondary fs-4">Hoy no hay empleados con turno.</p><?php endif; ?>
  </main>
</body>
</html>
