<?php
require_once __DIR__ . '/_layout.php';
$u = exigir(['dueno']);
$neg = negocio_id();

if (es_post()) {
    csrf_exigir();
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'crear') {
        $nombres = trim($_POST['nombres'] ?? ''); $correo = strtolower(trim($_POST['correo'] ?? ''));
        $clave = (string)($_POST['clave'] ?? '');
        $rol = ($_POST['rol'] ?? '') === 'empleado' ? 'empleado' : 'administrador';
        if ($nombres === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) flash('danger', 'Escribe un nombre y un correo válido.');
        elseif (correo_ocupado($correo)) flash('danger', 'Ese correo ya está registrado.');
        elseif ($err = validar_clave($clave)) flash('danger', $err);
        else {
            ejecutar('INSERT INTO usuario (negocio_id, nombres, correo, clave_hash, rol) VALUES (?,?,?,?,?)', [$neg, $nombres, $correo, password_hash($clave, PASSWORD_DEFAULT), $rol]);
            flash('ok', 'Usuario creado. Entrégale la clave inicial por un canal seguro.');
        }
    } elseif (in_array($accion, ['rol', 'estado'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        $obj = fila('SELECT id, rol, activo FROM usuario WHERE id = ? AND negocio_id = ?', [$id, $neg]);
        if (!$obj || $obj['rol'] === 'dueno' || $id === (int)$u['id']) flash('danger', 'No se puede modificar ese usuario.');
        elseif ($accion === 'rol') {
            $nuevo = ($_POST['rol'] ?? '') === 'administrador' ? 'administrador' : 'empleado';
            if ($obj['rol'] === 'cliente') flash('danger', 'Los clientes no cambian de rol aquí.');
            else { ejecutar('UPDATE usuario SET rol = ? WHERE id = ?', [$nuevo, $id]); flash('ok', 'Rol actualizado.'); }
        } else {
            ejecutar('UPDATE usuario SET activo = ? WHERE id = ?', [$obj['activo'] ? 0 : 1, $id]);
            flash('ok', $obj['activo'] ? 'Usuario desactivado.' : 'Usuario activado.');
        }
    }
    ir('usuarios.php');
}
$usuarios = filas("SELECT id, nombres, apellidos, correo, rol, activo FROM usuario WHERE negocio_id = ? AND rol <> 'cliente' ORDER BY FIELD(rol,'dueno','administrador','empleado'), nombres", [$neg]);
$etiqueta = ['dueno' => 'Dueño', 'administrador' => 'Administrador', 'empleado' => 'Empleado'];
// Permisos: [texto, cliente, empleado, administrador, dueño]
$matriz = [
    ['Reservar y ver sus citas', 1, 0, 0, 0],
    ['Ver su agenda y registrar servicios realizados', 0, 1, 1, 1],
    ['Agenda, clientes y reservas de todos', 0, 0, 1, 1],
    ['Empleados, documentos y turnos', 0, 0, 1, 1],
    ['Facturas e inventario', 0, 0, 1, 1],
    ['Detalle y total individual de pagos', 0, 0, 1, 1],
    ['Costo acumulado de pagos y ganancias', 0, 0, 0, 1],
    ['Finanzas, reportes y gastos', 0, 0, 0, 1],
    ['Usuarios, permisos y sedes', 0, 0, 0, 1],
];
$si = '<i class="bi bi-check-lg permiso-si" aria-label="Sí"></i>'; $no = '<span class="permiso-no" aria-label="No">—</span>';
panel_inicio('Usuarios y permisos', 'usuarios', ['dueno']);
?>
    <div class="mb-3"><h1 class="mb-1">Usuarios y permisos</h1>
      <p class="text-secondary mb-0 ancho-texto">El dueño hace todo lo del administrador y además ve ganancias totales y costo de pagos.</p></div>
    <?= flash_html() ?>
    <div class="row g-3">
      <div class="col-12 col-xl-7">
        <div class="card p-2 p-md-3"><div class="table-responsive"><table class="table tabla-citara tabla-permisos">
          <thead><tr><th>Qué puede hacer</th><th class="text-center">Cliente</th><th class="text-center">Empleado</th><th class="text-center">Administrador</th><th class="text-center">Dueño</th></tr></thead>
          <tbody><?php foreach ($matriz as $f): ?><tr><td><?= e($f[0]) ?></td><?php for ($i = 1; $i <= 4; $i++): ?><td class="text-center"><?= $f[$i] ? $si : $no ?></td><?php endfor; ?></tr><?php endforeach; ?></tbody>
        </table></div></div>
      </div>
      <div class="col-12 col-xl-5">
        <div class="card p-3 p-md-4 mb-3"><h2 class="card-titulo mb-2">Usuarios</h2>
          <div class="table-responsive"><table class="table tabla-citara align-middle">
            <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th></tr></thead>
            <tbody><?php foreach ($usuarios as $x): $nombre = trim($x['nombres'] . ' ' . $x['apellidos']); $fijo = $x['rol'] === 'dueno' || (int)$x['id'] === (int)$u['id']; ?>
              <tr>
                <td><div class="d-flex align-items-center gap-3"><span class="avatar avatar-40 rounded-circle d-inline-flex align-items-center justify-content-center"><?= e(iniciales($nombre)) ?></span><div><strong><?= e($nombre) ?></strong><br><small class="text-secondary"><?= e($x['correo']) ?></small></div></div></td>
                <td><?php if ($fijo): ?><?= e($etiqueta[$x['rol']]) ?><?php else: ?>
                  <form method="post" class="m-0"><?= csrf_campo() ?><input type="hidden" name="accion" value="rol"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                    <select name="rol" class="form-select form-select-sm" aria-label="Rol de <?= e($nombre) ?>" onchange="this.form.submit()"><option value="empleado"<?= $x['rol'] === 'empleado' ? ' selected' : '' ?>>Empleado</option><option value="administrador"<?= $x['rol'] === 'administrador' ? ' selected' : '' ?>>Administrador</option></select></form><?php endif; ?></td>
                <td><?php if ($fijo): ?><span class="badge bg-success-subtle text-success-emphasis">Activo</span><?php else: ?>
                  <form method="post" class="m-0"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                    <button class="badge border-0 <?= $x['activo'] ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>" title="Cambiar estado"><?= $x['activo'] ? 'Activo' : 'Inactivo' ?></button></form><?php endif; ?></td>
              </tr><?php endforeach; ?></tbody>
          </table></div>
        </div>
        <div class="card p-3 p-md-4"><h2 class="card-titulo mb-2">Invitar usuario</h2>
          <form method="post" class="row g-2"><?= csrf_campo() ?><input type="hidden" name="accion" value="crear">
            <div class="col-12"><label class="form-label" for="u-nombres">Nombre</label><input id="u-nombres" name="nombres" class="form-control" required maxlength="120"></div>
            <div class="col-12"><label class="form-label" for="u-correo">Correo</label><input id="u-correo" name="correo" type="email" class="form-control" required maxlength="160"></div>
            <div class="col-7"><label class="form-label" for="u-clave">Clave inicial</label><input id="u-clave" name="clave" type="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
            <div class="col-5"><label class="form-label" for="u-rol">Rol</label><select id="u-rol" name="rol" class="form-select"><option value="administrador">Administrador</option><option value="empleado">Empleado</option></select></div>
            <div class="col-12"><button class="btn btn-primary w-100">Crear usuario</button></div>
          </form>
        </div>
      </div>
    </div>
<?php panel_fin();
