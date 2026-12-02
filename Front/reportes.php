<?php
require_once __DIR__ . '/_layout.php';
$u = exigir(['dueno']);
$neg = negocio_id();
$sedes = filas('SELECT id, nombre FROM sede WHERE negocio_id = ? AND activa = 1 ORDER BY id', [$neg]);
$sedeIds = array_map('intval', array_column($sedes, 'id'));
$mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
$desde = "$mes-01"; $hasta = date('Y-m-t', strtotime($desde));
$sedeSel = (int)($_GET['sede'] ?? 0); $trabSel = (int)($_GET['trabajador'] ?? 0);
$usar = $sedeSel && in_array($sedeSel, $sedeIds, true) ? [$sedeSel] : $sedeIds;
$in = $usar ? implode(',', $usar) : '0';
$trabajadores = filas("SELECT id, nombres FROM empleado WHERE sede_id IN ($in) ORDER BY nombres");

$metricas = function (string $d, string $h) use ($in, $trabSel): array {
    $w = $trabSel ? ' AND cs.empleado_id = ' . $trabSel : '';
    $citas = (int)valor("SELECT COUNT(DISTINCT c.id) FROM cita c JOIN cita_servicio cs ON cs.cita_id = c.id WHERE c.sede_id IN ($in) AND c.estado = 'realizada' AND c.fecha BETWEEN ? AND ?$w", [$d, $h]);
    $servicios = (int)valor("SELECT COUNT(*) FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id WHERE c.sede_id IN ($in) AND cs.estado = 'realizado' AND c.fecha BETWEEN ? AND ?$w", [$d, $h]);
    $ingreso = (float)valor("SELECT COALESCE(SUM(cs.valor),0) FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id WHERE c.sede_id IN ($in) AND cs.estado = 'realizado' AND c.fecha BETWEEN ? AND ?$w", [$d, $h]);
    return compact('citas', 'servicios', 'ingreso');
};
$m = $metricas($desde, $hasta);
$ant = $metricas(date('Y-m-01', strtotime("$desde -1 month")), date('Y-m-t', strtotime("$desde -1 month")));
$porTrab = filas("SELECT e.id, e.nombres, COALESCE(SUM(cs.valor),0) AS ingreso FROM empleado e
    LEFT JOIN (SELECT cs.empleado_id, cs.valor FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id WHERE cs.estado = 'realizado' AND c.fecha BETWEEN ? AND ?) cs ON cs.empleado_id = e.id
    WHERE e.sede_id IN ($in)" . ($trabSel ? ' AND e.id = ' . $trabSel : '') . ' GROUP BY e.id, e.nombres ORDER BY ingreso DESC, e.nombres', [$desde, $hasta]);
$maxIng = max(1, ...array_map(fn($t) => (float)$t['ingreso'], $porTrab ?: [['ingreso' => 1]]));
$conIngreso = count(array_filter($porTrab, fn($t) => $t['ingreso'] > 0));
$ticket = $m['citas'] ? $m['ingreso'] / $m['citas'] : 0;
$vs = $ant['citas'] ? round(($m['citas'] - $ant['citas']) / $ant['citas'] * 100) : null;
$porSede = [];
foreach ($sedes as $s) {
    if (!in_array((int)$s['id'], $usar, true)) continue;
    $f = resumen_finanzas((int)$s['id'], $desde, $hasta);
    $citas = (int)valor("SELECT COUNT(*) FROM cita WHERE sede_id = ? AND estado = 'realizada' AND fecha BETWEEN ? AND ?", [(int)$s['id'], $desde, $hasta]);
    $porSede[] = ['nombre' => $s['nombre'], 'citas' => $citas] + $f;
}
$meses = [];
for ($i = 0; $i < 12; $i++) { $x = date('Y-m', strtotime(date('Y-m-01') . " -$i months")); $meses[$x] = ucfirst(MESES[(int)substr($x, 5, 2)]) . ' ' . substr($x, 0, 4); }
if (!isset($meses[$mes])) $meses[$mes] = ucfirst(MESES[(int)substr($mes, 5, 2)]) . ' ' . substr($mes, 0, 4);

panel_inicio('Reportes', 'reportes', ['dueno']);
?>
    <form method="get" class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
      <div><h1 class="mb-1">Reportes</h1><p class="text-secondary mb-0">Métricas por trabajador, sede y fecha.</p></div>
      <div class="d-flex flex-wrap gap-2">
        <select name="sede" class="form-select w-auto fw-semibold" aria-label="Sede" onchange="this.form.submit()"><option value="0">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $sedeSel === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
        <select name="trabajador" class="form-select w-auto fw-semibold" aria-label="Trabajador" onchange="this.form.submit()"><option value="0">Todos los trabajadores</option><?php foreach ($trabajadores as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $trabSel === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['nombres']) ?></option><?php endforeach; ?></select>
        <select name="mes" class="form-select w-auto fw-semibold" aria-label="Mes" onchange="this.form.submit()"><?php foreach ($meses as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $mes ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
      </div>
    </form>

    <div class="row g-3 mb-3">
      <div class="col-6 col-xl-3"><div class="card p-4 h-100"><p class="etiqueta mb-1">Citas atendidas</p><div class="cifra-stat"><?= $m['citas'] ?></div><small class="text-secondary"><?= $vs === null ? 'Sin datos del mes anterior' : ($vs >= 0 ? '+' : '') . $vs . '% vs. mes anterior' ?></small></div></div>
      <div class="col-6 col-xl-3"><div class="card p-4 h-100"><p class="etiqueta mb-1">Servicios realizados</p><div class="cifra-stat"><?= $m['servicios'] ?></div><small class="text-secondary"><?= $m['citas'] ? e(number_format($m['servicios'] / $m['citas'], 1, ',', '')) . ' por cita' : '—' ?></small></div></div>
      <div class="col-6 col-xl-3"><div class="card p-4 h-100"><p class="etiqueta mb-1">Ticket promedio</p><div class="cifra-stat"><?= e(dinero($ticket)) ?></div><small class="text-secondary">por cita</small></div></div>
      <div class="col-6 col-xl-3"><div class="card p-4 h-100"><p class="etiqueta mb-1">Ingreso por trabajador</p><div class="cifra-stat"><?= e(dinero($conIngreso ? $m['ingreso'] / $conIngreso : 0)) ?></div><small class="text-secondary">promedio del mes</small></div></div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-xl-4"><div class="card p-4 h-100"><h2 class="card-titulo">Ingresos por trabajador</h2>
        <?php foreach ($porTrab as $t): $pct = (int)round($t['ingreso'] / $maxIng * 100); ?>
          <div class="fila-barra"><strong><?= e($t['nombres']) ?></strong>
            <div class="progress barra-gruesa" role="progressbar" aria-label="Ingresos de <?= e($t['nombres']) ?>" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: <?= $pct ?>%"></div></div>
            <strong><?= e(dinero($t['ingreso'])) ?></strong></div>
        <?php endforeach; ?>
        <?php if (!$porTrab): ?><p class="text-secondary mb-0">Sin trabajadores.</p><?php endif; ?>
      </div></div>
      <div class="col-12 col-xl-8"><div class="card p-3 p-md-4 h-100"><h2 class="card-titulo mb-2">Por sede</h2>
        <div class="table-responsive"><table class="table tabla-citara">
          <thead><tr><th>Sede</th><th class="text-end">Citas</th><th class="text-end">Ingresos</th><th class="text-end">Comisiones</th><th class="text-end">Gastos</th><th class="text-end">Ganancia neta</th></tr></thead>
          <tbody><?php foreach ($porSede as $s): ?><tr><td><?= e($s['nombre']) ?></td><td class="text-end"><?= (int)$s['citas'] ?></td><td class="text-end"><?= e(dinero($s['ingresos'])) ?></td><td class="text-end"><?= e(dinero($s['comisiones'])) ?></td><td class="text-end"><?= e(dinero($s['gastos'])) ?></td><td class="text-end"><strong><?= ($s['neta'] < 0 ? '−' : '') . e(dinero(abs($s['neta']))) ?></strong></td></tr><?php endforeach; ?></tbody>
        </table></div>
      </div></div>
    </div>
<?php panel_fin();
