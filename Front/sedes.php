<?php
require_once __DIR__ . '/_layout.php';
$u = exigir(['dueno']);
$neg = negocio_id();

function horario_sede(int $sedeId, string $ap, string $ci, array $dias): void {
    ejecutar('DELETE FROM sede_horario WHERE sede_id = ?', [$sedeId]);
    foreach ($dias as $d) ejecutar('INSERT INTO sede_horario (sede_id, dia_semana, apertura, cierre) VALUES (?,?,?,?)', [$sedeId, $d, $ap, $ci]);
}
function dias_post(): array { return array_values(array_unique(array_filter(array_map('intval', (array)($_POST['dias'] ?? [])), fn($d) => $d >= 1 && $d <= 7))); }

if (es_post()) {
    csrf_exigir();
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'negocio') {
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '') flash('danger', 'El nombre del negocio es obligatorio.');
        else { ejecutar('UPDATE negocio SET nombre = ?, nit = ?, telefono = ? WHERE id = ?', [$nombre, trim($_POST['nit'] ?? '') ?: null, trim($_POST['telefono'] ?? '') ?: null, $neg]); flash('ok', 'Negocio actualizado.'); }
    } elseif ($accion === 'sede' || $accion === 'nueva') {
        $nombre = trim($_POST['nombre'] ?? ''); $ap = hora_valida($_POST['apertura'] ?? ''); $ci = hora_valida($_POST['cierre'] ?? ''); $dias = dias_post();
        if ($nombre === '' || !$ap || !$ci || $ap >= $ci || !$dias) flash('danger', 'Revisa el nombre, los días y que la apertura sea anterior al cierre.');
        else {
            $dir = trim($_POST['direccion'] ?? '') ?: null; $ciudad = trim($_POST['ciudad'] ?? '') ?: null;
            if ($accion === 'nueva') {
                ejecutar('INSERT INTO sede (negocio_id, nombre, direccion, ciudad) VALUES (?,?,?,?)', [$neg, $nombre, $dir, $ciudad]);
                $id = ultimo_id();
                ejecutar('INSERT INTO televisor (sede_id, codigo) VALUES (?,?)', [$id, bin2hex(random_bytes(12))]);
                horario_sede($id, $ap, $ci, $dias); flash('ok', 'Sede creada.');
            } else {
                $id = (int)($_POST['id'] ?? 0);
                if (!fila('SELECT id FROM sede WHERE id = ? AND negocio_id = ?', [$id, $neg])) flash('danger', 'Sede no encontrada.');
                else {
                    ejecutar('UPDATE sede SET nombre = ?, direccion = ?, ciudad = ?, activa = ? WHERE id = ?', [$nombre, $dir, $ciudad, isset($_POST['activa']) ? 1 : 0, $id]);
                    horario_sede($id, $ap, $ci, $dias); flash('ok', 'Sede actualizada.');
                }
            }
        }
    } elseif ($accion === 'codigo') {
        $id = (int)($_POST['id'] ?? 0);
        if (fila('SELECT id FROM sede WHERE id = ? AND negocio_id = ?', [$id, $neg])) {
            ejecutar('DELETE FROM televisor WHERE sede_id = ?', [$id]);
            ejecutar('INSERT INTO televisor (sede_id, codigo) VALUES (?,?)', [$id, bin2hex(random_bytes(12))]);
            flash('ok', 'Enlace del televisor renovado; el anterior dejó de funcionar.');
        }
    }
    ir('sedes.php');
}
$neg_d = fila('SELECT nombre, nit, telefono FROM negocio WHERE id = ?', [$neg]) ?: [];
$sedes = filas('SELECT s.*, (SELECT COUNT(*) FROM empleado e WHERE e.sede_id = s.id AND e.activo = 1) AS n_emp, (SELECT codigo FROM televisor t WHERE t.sede_id = s.id) AS codigo FROM sede s WHERE s.negocio_id = ? ORDER BY s.id', [$neg]);
$horas = [];
foreach (filas('SELECT h.* FROM sede_horario h JOIN sede s ON s.id = h.sede_id WHERE s.negocio_id = ?', [$neg]) as $h) $horas[$h['sede_id']][(int)$h['dia_semana']] = [substr($h['apertura'], 0, 5), substr($h['cierre'], 0, 5)];
$corto = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
$formSede = function (string $accion, array $s, array $h) use ($corto) {
    $dias = array_keys($h); $ap = $h ? reset($h)[0] : '08:00'; $ci = $h ? reset($h)[1] : '19:00'; if (!$h) $dias = [1, 2, 3, 4, 5, 6];
    $p = $accion . ($s['id'] ?? 0); ?>
    <form method="post" class="row g-2"><?= csrf_campo() ?><input type="hidden" name="accion" value="<?= e($accion) ?>"><input type="hidden" name="id" value="<?= (int)($s['id'] ?? 0) ?>">
      <div class="col-12"><label class="form-label" for="n<?= $p ?>">Nombre</label><input id="n<?= $p ?>" name="nombre" class="form-control" required maxlength="120" value="<?= e($s['nombre'] ?? '') ?>"></div>
      <div class="col-8"><label class="form-label" for="d<?= $p ?>">Dirección</label><input id="d<?= $p ?>" name="direccion" class="form-control" maxlength="200" value="<?= e($s['direccion'] ?? '') ?>"></div>
      <div class="col-4"><label class="form-label" for="c<?= $p ?>">Ciudad</label><input id="c<?= $p ?>" name="ciudad" class="form-control" maxlength="80" value="<?= e($s['ciudad'] ?? '') ?>"></div>
      <div class="col-6"><label class="form-label" for="a<?= $p ?>">Apertura</label><input id="a<?= $p ?>" name="apertura" type="time" class="form-control" value="<?= e($ap) ?>" required></div>
      <div class="col-6"><label class="form-label" for="z<?= $p ?>">Cierre</label><input id="z<?= $p ?>" name="cierre" type="time" class="form-control" value="<?= e($ci) ?>" required></div>
      <div class="col-12 d-flex flex-wrap gap-2"><?php foreach ($corto as $n => $t): ?><label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="dias[]" value="<?= $n ?>"<?= in_array($n, $dias, true) ? ' checked' : '' ?>><?= $t ?></label><?php endforeach; ?></div>
      <?php if ($accion === 'sede'): ?><div class="col-12"><label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="activa" value="1"<?= !empty($s['activa']) ? ' checked' : '' ?>>Sede activa</label></div><?php endif; ?>
      <div class="col-12"><button class="btn btn-outline-primary w-100"><?= $accion === 'nueva' ? 'Agregar sede' : 'Guardar sede' ?></button></div>
    </form><?php };
panel_inicio('Negocio y sedes', 'sedes', ['dueno']);
$url = (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/turnos-hoy.php?c=';
?>
    <h1 class="mb-1">Negocio y sedes</h1>
    <p class="text-secondary mb-3">Cada sede tiene su agenda, equipo e inventario.</p>
    <?= flash_html() ?>
    <div class="card p-4 mb-3">
      <form method="post" class="row g-3 align-items-end"><?= csrf_campo() ?><input type="hidden" name="accion" value="negocio">
        <div class="col-12 col-md-4"><label class="form-label" for="negocio">Negocio</label><input id="negocio" name="nombre" class="form-control" required maxlength="120" value="<?= e($neg_d['nombre'] ?? '') ?>"></div>
        <div class="col-12 col-md-3"><label class="form-label" for="nit">NIT</label><input id="nit" name="nit" class="form-control" maxlength="30" value="<?= e($neg_d['nit'] ?? '') ?>"></div>
        <div class="col-12 col-md-3"><label class="form-label" for="tel">Teléfono</label><input id="tel" name="telefono" type="tel" class="form-control" maxlength="30" value="<?= e($neg_d['telefono'] ?? '') ?>"></div>
        <div class="col-12 col-md"><button class="btn btn-outline-primary px-4 w-100">Guardar</button></div>
      </form>
    </div>
    <div class="row g-3">
      <?php foreach ($sedes as $s): ?>
      <div class="col-12 col-md-6 col-xl-4"><div class="card p-4 h-100<?= (int)$s['id'] === sede_id() ? ' card-borde-azul' : '' ?>">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2"><span class="sede-titulo"><?= e($s['nombre']) ?></span>
          <span class="badge <?= $s['activa'] ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= $s['activa'] ? 'Activa' : 'Inactiva' ?></span></div>
        <p class="text-secondary mb-2"><i class="bi bi-geo-alt me-2"></i><?= e(trim(($s['direccion'] ?? '') . ' ' . ($s['ciudad'] ?? '')) ?: 'Dirección por definir') ?></p>
        <p class="text-secondary mb-2"><?= (int)$s['n_emp'] ?> empleados activos</p>
        <?php if ($s['codigo']): ?><p class="small mb-2">Televisor: <a href="<?= e($url . $s['codigo']) ?>" target="_blank" rel="noopener">abrir pantalla de turnos</a></p>
        <form method="post" class="mb-2"><?= csrf_campo() ?><input type="hidden" name="accion" value="codigo"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm btn-link p-0">Renovar enlace</button></form><?php endif; ?>
        <details><summary class="enlace-fuerte" style="cursor:pointer">Editar horario y datos</summary><div class="mt-3"><?php $formSede('sede', $s, $horas[$s['id']] ?? []); ?></div></details>
      </div></div>
      <?php endforeach; ?>
      <div class="col-12 col-md-6 col-xl-4"><div class="card p-4 h-100"><h2 class="card-titulo mb-2">Agregar sede</h2><?php $formSede('nueva', [], []); ?></div></div>
    </div>
<?php panel_fin();
