<?php
// Panel del empleado: su agenda de hoy y sus servicios.
require_once __DIR__ . '/_layout.php';
$u = exigir(['empleado']);
$emp = fila('SELECT id, sede_id, nombres FROM empleado WHERE usuario_id = ? AND activo = 1', [(int)$u['id']]);
if (!$emp) { logout(); session_start(); flash('error', 'Tu usuario no está vinculado a un empleado activo. Habla con el administrador.'); ir('Index.php'); }
$_SESSION['sede_id'] = (int)$emp['sede_id'];
$fecha = fecha_valida($_GET['fecha'] ?? $_POST['fecha'] ?? null) ?? date('Y-m-d');

if (es_post()) {
    csrf_exigir();
    $cs = fila('SELECT cs.id FROM cita_servicio cs WHERE cs.id = ? AND cs.empleado_id = ?', [(int)($_POST['cs_id'] ?? 0), (int)$emp['id']]);
    $estado = ($_POST['estado'] ?? '') === 'en_curso' ? 'en_curso' : (($_POST['estado'] ?? '') === 'realizado' ? 'realizado' : '');
    if ($cs && $estado && cambiar_estado_servicio((int)$cs['id'], (int)$emp['sede_id'], $estado)) flash('ok', 'Servicio actualizado.');
    else flash('error', 'No se pudo actualizar el servicio.');
    ir('mi-dia.php?fecha=' . urlencode($fecha));
}
$servicios = filas("SELECT cs.id, cs.inicio, cs.fin, cs.valor, cs.estado, s.nombre AS servicio, cl.nombres AS cliente, c.notas
    FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id JOIN servicio s ON s.id = cs.servicio_id JOIN cliente cl ON cl.id = c.cliente_id
    WHERE cs.empleado_id = ? AND c.fecha = ? AND c.estado <> 'cancelada' AND cs.estado <> 'cancelado' ORDER BY cs.inicio", [(int)$emp['id'], $fecha]);
$ant = date('Y-m-d', strtotime("$fecha -1 day")); $sig = date('Y-m-d', strtotime("$fecha +1 day"));
$hechos = array_filter($servicios, fn($s) => $s['estado'] === 'realizado');
pagina_simple_inicio('Mi día');
?>
<main class="container py-4" style="max-width: 760px">
  <header class="d-flex align-items-center justify-content-between mb-3">
    <div><h1 class="mb-0">Hola, <?= e($emp['nombres']) ?></h1><p class="text-secondary mb-0"><?= e(fecha_larga($fecha)) ?></p></div>
    <form method="post" action="salir.php" class="m-0"><?= csrf_campo() ?><button class="btn btn-outline-secondary btn-sm">Salir</button></form>
  </header>
  <?= flash_html() ?>
  <div class="d-flex gap-2 mb-3"><a class="btn btn-outline-primary btn-sm" href="?fecha=<?= e($ant) ?>">‹ Anterior</a><a class="btn btn-outline-primary btn-sm" href="mi-dia.php">Hoy</a><a class="btn btn-outline-primary btn-sm" href="?fecha=<?= e($sig) ?>">Siguiente ›</a></div>
  <p class="text-secondary"><?= count($hechos) ?> de <?= count($servicios) ?> servicios realizados</p>
  <?php foreach ($servicios as $s): ?>
  <div class="card p-3 mb-2"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div><strong><?= e(hora($s['inicio'])) ?>–<?= e(hora($s['fin'])) ?> · <?= e($s['servicio']) ?></strong><br><span class="text-secondary"><?= e($s['cliente']) ?><?= $s['notas'] ? ' · ' . e($s['notas']) : '' ?></span></div>
    <div class="d-flex align-items-center gap-2"><span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e(str_replace('_', ' ', $s['estado'])) ?></span>
      <?php if ($s['estado'] !== 'realizado'): ?><form method="post" class="m-0"><?= csrf_campo() ?><input type="hidden" name="fecha" value="<?= e($fecha) ?>"><input type="hidden" name="cs_id" value="<?= (int)$s['id'] ?>">
        <?php if ($s['estado'] === 'programado'): ?><button name="estado" value="en_curso" class="btn btn-outline-primary btn-sm">Iniciar</button><?php endif; ?>
        <button name="estado" value="realizado" class="btn btn-primary btn-sm">Terminé</button></form><?php endif; ?></div>
  </div></div>
  <?php endforeach; if (!$servicios): ?><p class="text-secondary">No tienes servicios para este día.</p><?php endif; ?>
</main>
<?php pagina_simple_fin();
