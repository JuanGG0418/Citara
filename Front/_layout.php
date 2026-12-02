<?php
// Cabecera, menú lateral y pie compartidos por todas las pantallas del panel.
// Reemplaza al antiguo menu.js: ahora el menú se genera en el servidor con el usuario real.
require_once __DIR__ . '/../Back/funciones.php';

function panel_inicio(string $titulo, string $activo, array $roles = ['administrador', 'dueno']): array {
    $u = exigir($roles);
    $sede = fila('SELECT nombre FROM sede WHERE id = ?', [sede_id()]);
    $GLOBALS['__panel'] = ['titulo' => $titulo, 'activo' => $activo, 'u' => $u, 'sede' => $sede['nombre'] ?? 'Sin sede'];
    ?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?> · Citara</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="Style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex flex-column flex-lg-row">
<?php menu_lateral(); ?>
  <main class="contenido p-3 p-lg-4">
<?= flash_html() ?>
<?php
    return $u;
}

function menu_lateral(): void {
    $p = $GLOBALS['__panel'];
    $opciones = [
        ['agenda', 'Agenda', 'calendar3', 'agenda.php', false],
        ['clientes', 'Clientes', 'people', 'clientes.php', false],
        ['equipo', 'Equipo', 'person-vcard', 'equipo.php', false],
        ['servicios', 'Servicios', 'scissors', 'servicios.php', false],
        ['facturas', 'Facturas', 'receipt', 'facturas.php', false],
        ['comisiones', 'Comisiones y pagos', 'cash-coin', 'comisiones.php', false],
        ['inventario', 'Inventario', 'box-seam', 'inventario.php', false],
        ['finanzas', 'Finanzas', 'bar-chart', 'finanzas.php', true],
        ['reportes', 'Reportes', 'file-earmark-text', 'reportes.php', true],
        ['usuarios', 'Usuarios y permisos', 'shield-check', 'usuarios.php', true],
        ['sedes', 'Negocio y sedes', 'geo-alt', 'sedes.php', true],
    ];
    $dueno = $p['u']['rol'] === 'dueno';
    $lista = '';
    foreach ($opciones as [$id, $texto, $icono, $href, $soloDueno]) {
        if ($soloDueno && !$dueno) continue;
        $lista .= '<a class="nav-link' . ($id === $p['activo'] ? ' active' : '') . '" href="' . $href . '"><i class="bi bi-' . $icono . ' me-3"></i>' . e($texto) . '</a>';
    }
    $rol = $dueno ? 'Dueño' : 'Administrador';
    $usuario = '<div class="usuario-caja d-flex align-items-center gap-2">'
        . '<span class="avatar rounded-circle d-inline-flex align-items-center justify-content-center">' . e(iniciales($p['u']['nombre'])) . '</span>'
        . '<div class="lh-sm"><strong class="d-block">' . e($p['u']['nombre']) . '</strong><small>' . $rol . ' · ' . e($p['sede']) . '</small></div></div>'
        . '<form method="post" action="salir.php" class="mt-2">' . csrf_campo() . '<button class="btn btn-outline-light btn-sm w-100" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión</button></form>';
    $logo = '../assets/citara-logo.png';
    ?>
  <div id="menu-lateral" class="menu-envoltura">
    <header class="barra-movil d-lg-none d-flex align-items-center gap-3 px-3 py-2">
      <button class="btn btn-outline-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu-movil" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
      <div class="logo-caja"><img src="<?= $logo ?>" alt="Citara" height="28"></div>
    </header>
    <div class="offcanvas offcanvas-start offcanvas-citara" tabindex="-1" id="menu-movil" aria-label="Menú">
      <div class="offcanvas-header">
        <div class="logo-caja"><img src="<?= $logo ?>" alt="Citara" height="32"></div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column">
        <nav class="nav nav-pills nav-citara flex-column gap-1"><?= $lista ?></nav>
        <div class="mt-auto pt-3"><?= $usuario ?></div>
      </div>
    </div>
    <aside class="menu-lateral d-none d-lg-flex flex-column">
      <nav class="nav nav-pills nav-citara flex-column gap-1"><?= $lista ?></nav>
      <div class="mt-auto pt-3">
        <div class="logo-caja mb-3"><img src="<?= $logo ?>" alt="Citara" height="40"></div>
        <?= $usuario ?>
      </div>
    </aside>
  </div>
<?php
}

function panel_fin(): void { ?>
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php }

/** Cabecera mínima para pantallas sin menú (login y registro). */
function pagina_simple_inicio(string $titulo): void { ?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?> · Citara</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="Style.css" rel="stylesheet">
</head>
<body>
<?php }
function pagina_simple_fin(): void { ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php }
