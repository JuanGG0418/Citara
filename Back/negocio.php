<?php
// Lógica de negocio de Citara. Todas las reglas del modelo de datos se validan aquí
// (el hosting gratuito no permite triggers ni vistas) y dentro de transacciones.

function transaccion(callable $fn): array {
    global $db;
    $db->begin_transaction();
    try {
        $r = $fn();
        if (!empty($r['ok'])) { $db->commit(); } else { $db->rollback(); }
        return $r;
    } catch (Throwable $t) {
        $db->rollback();
        error_log('Citara transacción: ' . $t->getMessage());
        return ['ok' => false, 'error' => 'Ocurrió un error al guardar. Inténtalo de nuevo.'];
    }
}
function falla(string $m): array { return ['ok' => false, 'error' => $m]; }

// ---------- Agenda: validaciones ----------
function empleado_presta(int $empleadoId, int $servicioId): bool {
    return (bool)fila('SELECT 1 FROM empleado_servicio WHERE empleado_id = ? AND servicio_id = ?', [$empleadoId, $servicioId]);
}
/** El intervalo debe caer completo dentro de un turno del empleado ese día de la semana. */
function en_turno(int $empleadoId, string $inicio, string $fin): bool {
    $dia = (int)date('N', strtotime($inicio));
    if (date('Y-m-d', strtotime($inicio)) !== date('Y-m-d', strtotime($fin))) return false;
    return (bool)fila('SELECT 1 FROM turno_empleado WHERE empleado_id = ? AND dia_semana = ? AND inicio <= ? AND fin >= ?',
        [$empleadoId, $dia, date('H:i:s', strtotime($inicio)), date('H:i:s', strtotime($fin))]);
}
function hay_traslape_empleado(int $empleadoId, string $inicio, string $fin, int $excluirCita = 0): bool {
    return (bool)fila("SELECT 1 FROM cita_servicio WHERE empleado_id = ? AND estado <> 'cancelado' AND inicio < ? AND fin > ? AND cita_id <> ? LIMIT 1",
        [$empleadoId, $fin, $inicio, $excluirCita]);
}
function hay_traslape_cliente(int $clienteId, string $inicio, string $fin, int $excluirCita = 0): bool {
    return (bool)fila("SELECT 1 FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id
        WHERE c.cliente_id = ? AND cs.estado <> 'cancelado' AND cs.inicio < ? AND cs.fin > ? AND cs.cita_id <> ? LIMIT 1",
        [$clienteId, $fin, $inicio, $excluirCita]);
}
function abierta_sede(int $sedeId, string $inicio, string $fin): bool {
    $h = fila('SELECT apertura, cierre FROM sede_horario WHERE sede_id = ? AND dia_semana = ?', [$sedeId, (int)date('N', strtotime($inicio))]);
    if (!$h) return false;
    return date('H:i:s', strtotime($inicio)) >= $h['apertura'] && date('H:i:s', strtotime($fin)) <= $h['cierre'];
}

/**
 * Valida una lista de servicios [ ['servicio_id'=>, 'empleado_id'=>, 'inicio'=>'Y-m-d H:i:s'] ].
 * Devuelve ['ok'=>true,'items'=>[... con fin y valor]] o un error en español.
 */
function validar_items(int $sedeId, int $clienteId, array $items, int $excluirCita = 0): array {
    if (!$items) return falla('Elige al menos un servicio.');
    $neg = (int)valor('SELECT negocio_id FROM sede WHERE id = ?', [$sedeId]);
    $listos = [];
    foreach ($items as $it) {
        $s = fila('SELECT id, nombre, duracion_min, precio FROM servicio WHERE id = ? AND negocio_id = ? AND activo = 1', [(int)$it['servicio_id'], $neg]);
        if (!$s) return falla('Uno de los servicios no existe o está desactivado.');
        $emp = fila('SELECT id, nombres FROM empleado WHERE id = ? AND sede_id = ? AND activo = 1', [(int)$it['empleado_id'], $sedeId]);
        if (!$emp) return falla('El empleado elegido no pertenece a esta sede o está retirado.');
        if (!empleado_presta($emp['id'], $s['id'])) return falla("{$emp['nombres']} no tiene habilitado el servicio {$s['nombre']}.");
        $ini = strtotime($it['inicio']);
        if (!$ini) return falla('La hora de inicio no es válida.');
        $fin = $ini + (int)$s['duracion_min'] * 60;
        $iniS = date('Y-m-d H:i:s', $ini); $finS = date('Y-m-d H:i:s', $fin);
        if (!abierta_sede($sedeId, $iniS, $finS)) return falla("{$s['nombre']} queda fuera del horario de la sede.");
        if (!en_turno($emp['id'], $iniS, $finS)) return falla("{$emp['nombres']} no tiene turno para {$s['nombre']} a las " . date('H:i', $ini) . '.');
        if (hay_traslape_empleado($emp['id'], $iniS, $finS, $excluirCita)) return falla("{$emp['nombres']} ya tiene una cita que se cruza con " . date('H:i', $ini) . '–' . date('H:i', $fin) . '.');
        if (hay_traslape_cliente($clienteId, $iniS, $finS, $excluirCita)) return falla('El cliente ya tiene otro servicio en ese horario.');
        foreach ($listos as $o) {
            if ($o['inicio'] < $finS && $o['fin'] > $iniS) {
                if ($o['empleado_id'] === $emp['id']) return falla("{$emp['nombres']} quedó con dos servicios cruzados en esta cita.");
                return falla('Dos servicios de esta cita se cruzan en el tiempo para el mismo cliente.');
            }
        }
        $listos[] = ['servicio_id' => (int)$s['id'], 'empleado_id' => (int)$emp['id'], 'inicio' => $iniS, 'fin' => $finS, 'valor' => (float)$s['precio']];
    }
    return ['ok' => true, 'items' => $listos];
}

function crear_cita(int $sedeId, int $clienteId, string $fecha, string $origen, array $items, ?string $notas = null): array {
    if (!fecha_valida($fecha)) return falla('La fecha no es válida.');
    if ($fecha < date('Y-m-d')) return falla('No se pueden crear citas en fechas pasadas.');
    if (!in_array($origen, ['enlace', 'whatsapp', 'administrador'], true)) $origen = 'administrador';
    return transaccion(function () use ($sedeId, $clienteId, $fecha, $origen, $items, $notas) {
        // Se bloquea a los empleados involucrados para que dos reservas simultáneas no se crucen.
        $ids = array_values(array_unique(array_map(fn($i) => (int)$i['empleado_id'], $items)));
        if ($ids) filas('SELECT id FROM empleado WHERE id IN (' . implode(',', $ids) . ') FOR UPDATE');
        $cli = fila('SELECT c.id FROM cliente c JOIN sede s ON s.negocio_id = c.negocio_id WHERE c.id = ? AND s.id = ?', [$clienteId, $sedeId]);
        if (!$cli) return falla('El cliente no existe en este negocio.');
        $v = validar_items($sedeId, $clienteId, $items);
        if (!$v['ok']) return $v;
        foreach ($v['items'] as $it) {
            if (substr($it['inicio'], 0, 10) !== $fecha) return falla('Todos los servicios deben ser del mismo día de la cita.');
        }
        if (ejecutar('INSERT INTO cita (sede_id, cliente_id, fecha, origen, notas) VALUES (?,?,?,?,?)', [$sedeId, $clienteId, $fecha, $origen, $notas ?? '']) === false) return falla('No se pudo crear la cita.');
        $citaId = ultimo_id();
        $total = 0.0;
        foreach ($v['items'] as $it) {
            if (ejecutar('INSERT INTO cita_servicio (cita_id, servicio_id, empleado_id, inicio, fin, valor) VALUES (?,?,?,?,?,?)',
                [$citaId, $it['servicio_id'], $it['empleado_id'], $it['inicio'], $it['fin'], $it['valor']]) === false) return falla('No se pudo guardar un servicio de la cita.');
            $total += $it['valor'];
        }
        $neg = (int)valor('SELECT negocio_id FROM sede WHERE id = ?', [$sedeId]);
        $num = (int)valor('SELECT COALESCE(MAX(numero),0)+1 FROM factura WHERE negocio_id = ? FOR UPDATE', [$neg]);
        if (ejecutar('INSERT INTO factura (negocio_id, cita_id, numero, total) VALUES (?,?,?,?)', [$neg, $citaId, $num, $total]) === false) return falla('No se pudo generar la factura.');
        return ['ok' => true, 'cita_id' => $citaId, 'factura' => $num, 'total' => $total];
    });
}

/** Mueve toda la cita a otra fecha/hora conservando el orden y la separación entre servicios. */
function reprogramar_cita(int $citaId, int $sedeId, string $fecha, string $hora): array {
    if (!fecha_valida($fecha) || !hora_valida($hora)) return falla('Fecha u hora no válidas.');
    if ($fecha < date('Y-m-d')) return falla('No se puede reprogramar a una fecha pasada.');
    return transaccion(function () use ($citaId, $sedeId, $fecha, $hora) {
        $cita = fila('SELECT id, cliente_id, estado FROM cita WHERE id = ? AND sede_id = ? FOR UPDATE', [$citaId, $sedeId]);
        if (!$cita) return falla('La cita no existe.');
        if (in_array($cita['estado'], ['realizada', 'cancelada'], true)) return falla('Una cita realizada o cancelada no se puede reprogramar.');
        $svs = filas("SELECT servicio_id, empleado_id, inicio FROM cita_servicio WHERE cita_id = ? AND estado <> 'cancelado' ORDER BY inicio", [$citaId]);
        if (!$svs) return falla('La cita no tiene servicios activos.');
        $delta = strtotime("$fecha $hora:00") - strtotime($svs[0]['inicio']);
        $items = array_map(fn($s) => ['servicio_id' => $s['servicio_id'], 'empleado_id' => $s['empleado_id'], 'inicio' => date('Y-m-d H:i:s', strtotime($s['inicio']) + $delta)], $svs);
        $ids = array_values(array_unique(array_column($items, 'empleado_id')));
        filas('SELECT id FROM empleado WHERE id IN (' . implode(',', array_map('intval', $ids)) . ') FOR UPDATE');
        $v = validar_items($sedeId, (int)$cita['cliente_id'], $items, $citaId);
        if (!$v['ok']) return $v;
        $actuales = filas("SELECT id FROM cita_servicio WHERE cita_id = ? AND estado <> 'cancelado' ORDER BY inicio", [$citaId]);
        foreach ($v['items'] as $i => $it) {
            ejecutar("UPDATE cita_servicio SET inicio = ?, fin = ?, estado = 'programado' WHERE id = ?", [$it['inicio'], $it['fin'], (int)$actuales[$i]['id']]);
        }
        ejecutar("UPDATE cita SET fecha = ?, estado = 'programada' WHERE id = ?", [$fecha, $citaId]);
        return ['ok' => true];
    });
}

function recalcular_estado_cita(int $citaId): void {
    $e = filas('SELECT estado FROM cita_servicio WHERE cita_id = ?', [$citaId]);
    $estados = array_column($e, 'estado');
    $activos = array_filter($estados, fn($s) => $s !== 'cancelado');
    if (!$estados || !$activos) $nuevo = 'cancelada';
    elseif (count(array_filter($activos, fn($s) => $s === 'realizado')) === count($activos)) $nuevo = 'realizada';
    elseif (in_array('en_curso', $activos, true) || in_array('realizado', $activos, true)) $nuevo = 'en_curso';
    else $nuevo = 'programada';
    ejecutar('UPDATE cita SET estado = ? WHERE id = ?', [$nuevo, $citaId]);
}
function cambiar_estado_servicio(int $csId, int $sedeId, string $estado): bool {
    if (!in_array($estado, ['programado', 'en_curso', 'realizado', 'cancelado'], true)) return false;
    $cs = fila('SELECT cs.id, cs.cita_id FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id WHERE cs.id = ? AND c.sede_id = ?', [$csId, $sedeId]);
    if (!$cs) return false;
    // Un servicio ya liquidado no se puede reabrir.
    if (valor('SELECT COUNT(*) FROM liquidacion_detalle WHERE cita_servicio_id = ?', [$csId]) > 0) return false;
    ejecutar('UPDATE cita_servicio SET estado = ? WHERE id = ?', [$estado, $csId]);
    recalcular_estado_cita((int)$cs['cita_id']);
    return true;
}
function marcar_cita_realizada(int $citaId, int $sedeId): bool {
    $c = fila('SELECT id FROM cita WHERE id = ? AND sede_id = ?', [$citaId, $sedeId]);
    if (!$c) return false;
    ejecutar("UPDATE cita_servicio SET estado = 'realizado' WHERE cita_id = ? AND estado IN ('programado','en_curso')", [$citaId]);
    recalcular_estado_cita($citaId);
    return true;
}
function cancelar_cita(int $citaId, int $sedeId): bool {
    $c = fila('SELECT id, estado FROM cita WHERE id = ? AND sede_id = ?', [$citaId, $sedeId]);
    if (!$c || $c['estado'] === 'realizada') return false;
    ejecutar("UPDATE cita_servicio SET estado = 'cancelado' WHERE cita_id = ? AND estado <> 'realizado'", [$citaId]);
    recalcular_estado_cita($citaId);
    return true;
}

// ---------- Comisiones y liquidaciones ----------
/**
 * Genera la liquidación de un empleado para un periodo: suma la comisión de los servicios realizados
 * que aún no se han liquidado y descuenta lo vendido a precio de empleado y el uso personal.
 * Cada servicio o venta solo puede entrar una vez (llaves únicas en liquidacion_detalle).
 */
function generar_liquidacion(int $empleadoId, int $sedeId, string $desde, string $hasta): array {
    if (!fecha_valida($desde) || !fecha_valida($hasta) || $desde > $hasta) return falla('El periodo no es válido.');
    return transaccion(function () use ($empleadoId, $sedeId, $desde, $hasta) {
        $emp = fila('SELECT id, nombres FROM empleado WHERE id = ? AND sede_id = ? FOR UPDATE', [$empleadoId, $sedeId]);
        if (!$emp) return falla('El empleado no existe en esta sede.');
        $pct = (float)valor('SELECT porcentaje FROM comision_config WHERE empleado_id = ?', [$empleadoId], 0);
        $servicios = filas("SELECT cs.id, cs.valor, s.nombre FROM cita_servicio cs JOIN servicio s ON s.id = cs.servicio_id
            WHERE cs.empleado_id = ? AND cs.estado = 'realizado' AND DATE(cs.inicio) BETWEEN ? AND ?
              AND NOT EXISTS (SELECT 1 FROM liquidacion_detalle d WHERE d.cita_servicio_id = cs.id)", [$empleadoId, $desde, $hasta]);
        $ventas = filas("SELECT v.id, v.cantidad, v.destino, v.precio_empleado, p.nombre FROM venta_producto v JOIN producto p ON p.id = v.producto_id
            WHERE v.empleado_id = ? AND v.destino IN ('cliente','uso_personal') AND v.fecha BETWEEN ? AND ?
              AND NOT EXISTS (SELECT 1 FROM liquidacion_detalle d WHERE d.venta_producto_id = v.id)", [$empleadoId, $desde, $hasta]);
        if (!$servicios && !$ventas) return falla('No hay servicios realizados ni ventas pendientes en ese periodo.');
        ejecutar('INSERT INTO liquidacion (empleado_id, desde, hasta) VALUES (?,?,?)', [$empleadoId, $desde, $hasta]);
        $liqId = ultimo_id();
        $total = 0.0;
        foreach ($servicios as $s) {
            $com = round((float)$s['valor'] * $pct / 100, 2);
            ejecutar("INSERT INTO liquidacion_detalle (liquidacion_id, tipo, cita_servicio_id, descripcion, valor) VALUES (?,'comision',?,?,?)", [$liqId, (int)$s['id'], $s['nombre'], $com]);
            $total += $com;
        }
        foreach ($ventas as $v) {
            $desc = round((float)$v['precio_empleado'] * (int)$v['cantidad'], 2);
            $tipo = $v['destino'] === 'uso_personal' ? 'descuento_personal' : 'descuento_venta';
            ejecutar('INSERT INTO liquidacion_detalle (liquidacion_id, tipo, venta_producto_id, descripcion, valor) VALUES (?,?,?,?,?)',
                [$liqId, $tipo, (int)$v['id'], $v['cantidad'] . ' × ' . $v['nombre'], $desc]);
            $total -= $desc;
        }
        ejecutar('UPDATE liquidacion SET total = ? WHERE id = ?', [$total, $liqId]);
        return ['ok' => true, 'liquidacion_id' => $liqId, 'total' => $total];
    });
}
function marcar_liquidacion_pagada(int $liqId, int $sedeId): bool {
    $n = ejecutar("UPDATE liquidacion l JOIN empleado e ON e.id = l.empleado_id SET l.estado = 'pagado', l.pagada_en = NOW()
        WHERE l.id = ? AND e.sede_id = ? AND l.estado = 'pendiente'", [$liqId, $sedeId]);
    return $n > 0;
}

// ---------- Inventario ----------
/** Unidades que el empleado tiene en mano de un producto entregado para vender. */
function en_mano_entrega(int $entregaId): int {
    $e = fila("SELECT cantidad, devueltas FROM entrega_interna WHERE id = ?", [$entregaId]);
    if (!$e) return 0;
    $vend = (int)valor('SELECT COALESCE(SUM(cantidad),0) FROM venta_producto WHERE entrega_interna_id = ?', [$entregaId]);
    return max(0, (int)$e['cantidad'] - (int)$e['devueltas'] - $vend);
}

function registrar_entrega(int $sedeId, int $productoId, int $empleadoId, string $fecha, int $cantidad, string $tipo): array {
    if ($cantidad < 1) return falla('La cantidad debe ser al menos 1.');
    if (!in_array($tipo, ['dotacion', 'venta', 'uso_interno'], true)) return falla('Tipo de entrega no válido.');
    if (!fecha_valida($fecha)) return falla('La fecha no es válida.');
    return transaccion(function () use ($sedeId, $productoId, $empleadoId, $fecha, $cantidad, $tipo) {
        $p = fila('SELECT id, nombre, tipo, existencias_bodega, precio_empleado FROM producto WHERE id = ? AND sede_id = ? FOR UPDATE', [$productoId, $sedeId]);
        if (!$p) return falla('El producto no existe en esta sede.');
        if (!fila('SELECT id FROM empleado WHERE id = ? AND sede_id = ? AND activo = 1', [$empleadoId, $sedeId])) return falla('El empleado no existe o está retirado.');
        if ($p['tipo'] !== $tipo) return falla("«{$p['nombre']}» es un producto de tipo {$p['tipo']}; la entrega debe ser del mismo tipo.");
        if ((int)$p['existencias_bodega'] < $cantidad) return falla("Solo hay {$p['existencias_bodega']} unidades de {$p['nombre']} en bodega.");
        $precio = $tipo === 'venta' ? (float)$p['precio_empleado'] : null;
        ejecutar('INSERT INTO entrega_interna (producto_id, empleado_id, fecha, cantidad, tipo, precio_unitario) VALUES (?,?,?,?,?,?)',
            [$productoId, $empleadoId, $fecha, $cantidad, $tipo, $precio]);
        $id = ultimo_id();
        ejecutar('UPDATE producto SET existencias_bodega = existencias_bodega - ? WHERE id = ?', [$cantidad, $productoId]);
        return ['ok' => true, 'entrega_id' => $id];
    });
}

/** Entrega al empleado el kit de dotación de todas sus áreas. Devuelve los faltantes sin detener el resto. */
function entregar_kit(int $sedeId, int $empleadoId): array {
    $kit = filas('SELECT ad.producto_id, ad.cantidad, p.nombre FROM empleado_area ea JOIN area_dotacion ad ON ad.area_id = ea.area_id
        JOIN producto p ON p.id = ad.producto_id WHERE ea.empleado_id = ? AND p.sede_id = ?', [$empleadoId, $sedeId]);
    $entregadas = 0; $faltantes = [];
    foreach ($kit as $k) {
        $r = registrar_entrega($sedeId, (int)$k['producto_id'], $empleadoId, date('Y-m-d'), (int)$k['cantidad'], 'dotacion');
        if ($r['ok']) $entregadas++; else $faltantes[] = $k['nombre'];
    }
    return ['entregadas' => $entregadas, 'faltantes' => $faltantes];
}

function devolver_entrega(int $entregaId, int $sedeId, int $cantidad): array {
    if ($cantidad < 1) return falla('La cantidad debe ser al menos 1.');
    return transaccion(function () use ($entregaId, $sedeId, $cantidad) {
        $e = fila('SELECT e.id, e.producto_id, e.tipo FROM entrega_interna e JOIN producto p ON p.id = e.producto_id WHERE e.id = ? AND p.sede_id = ? FOR UPDATE', [$entregaId, $sedeId]);
        if (!$e) return falla('La entrega no existe.');
        $queda = $e['tipo'] === 'venta' ? en_mano_entrega($entregaId)
            : (int)valor('SELECT cantidad - devueltas FROM entrega_interna WHERE id = ?', [$entregaId]);
        if ($cantidad > $queda) return falla("Solo se pueden devolver $queda unidades.");
        ejecutar('UPDATE entrega_interna SET devueltas = devueltas + ? WHERE id = ?', [$cantidad, $entregaId]);
        ejecutar('UPDATE producto SET existencias_bodega = existencias_bodega + ? WHERE id = ?', [$cantidad, (int)$e['producto_id']]);
        return ['ok' => true];
    });
}

/** Venta de un producto: por un empleado (a cliente o uso personal, sale de lo que tiene en mano) o de mostrador. */
function registrar_venta(int $sedeId, int $productoId, ?int $empleadoId, string $destino, int $cantidad, ?int $clienteId = null): array {
    if ($cantidad < 1) return falla('La cantidad debe ser al menos 1.');
    if (!in_array($destino, ['cliente', 'uso_personal', 'mostrador'], true)) return falla('Destino no válido.');
    return transaccion(function () use ($sedeId, $productoId, $empleadoId, $destino, $cantidad, $clienteId) {
        $p = fila("SELECT id, nombre, existencias_bodega, precio_publico, precio_empleado FROM producto WHERE id = ? AND sede_id = ? AND tipo = 'venta' FOR UPDATE", [$productoId, $sedeId]);
        if (!$p) return falla('Ese producto no está disponible para la venta.');
        $entregaId = null;
        if ($destino === 'mostrador') {
            if ((int)$p['existencias_bodega'] < $cantidad) return falla("Solo hay {$p['existencias_bodega']} unidades en bodega.");
            ejecutar('UPDATE producto SET existencias_bodega = existencias_bodega - ? WHERE id = ?', [$cantidad, $productoId]);
            $cobrado = (float)$p['precio_publico']; $emp = null; $pe = (float)$p['precio_empleado'];
        } else {
            if (!$empleadoId || !fila('SELECT id FROM empleado WHERE id = ? AND sede_id = ?', [$empleadoId, $sedeId])) return falla('Elige el empleado que registra la venta.');
            $restante = $cantidad;
            $entregas = filas("SELECT id FROM entrega_interna WHERE producto_id = ? AND empleado_id = ? AND tipo = 'venta' ORDER BY fecha, id FOR UPDATE", [$productoId, $empleadoId]);
            $tramos = [];
            foreach ($entregas as $en) {
                $disp = en_mano_entrega((int)$en['id']);
                if ($disp < 1) continue;
                $toma = min($disp, $restante);
                $tramos[] = [(int)$en['id'], $toma];
                $restante -= $toma;
                if ($restante === 0) break;
            }
            if ($restante > 0) return falla('El empleado no tiene esa cantidad en mano para vender.');
            $cobrado = $destino === 'uso_personal' ? (float)$p['precio_empleado'] : (float)$p['precio_publico'];
            $pe = (float)$p['precio_empleado'];
            foreach ($tramos as [$entId, $toma]) {
                ejecutar('INSERT INTO venta_producto (producto_id, empleado_id, entrega_interna_id, cliente_id, fecha, cantidad, destino, precio_cobrado, precio_empleado) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$productoId, $empleadoId, $entId, $clienteId, date('Y-m-d'), $toma, $destino, $cobrado, $pe]);
            }
            return ['ok' => true];
        }
        ejecutar('INSERT INTO venta_producto (producto_id, empleado_id, entrega_interna_id, cliente_id, fecha, cantidad, destino, precio_cobrado, precio_empleado) VALUES (?,?,?,?,?,?,?,?,?)',
            [$productoId, null, null, $clienteId, date('Y-m-d'), $cantidad, 'mostrador', $cobrado, $pe]);
        return ['ok' => true];
    });
}

// ---------- Finanzas ----------
function resumen_finanzas(int $sedeId, string $desde, string $hasta): array {
    $servicios = (float)valor("SELECT COALESCE(SUM(cs.valor),0) FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id WHERE c.sede_id = ? AND cs.estado = 'realizado' AND c.fecha BETWEEN ? AND ?", [$sedeId, $desde, $hasta]);
    $productos = (float)valor("SELECT COALESCE(SUM(CASE WHEN v.destino = 'mostrador' THEN v.precio_cobrado ELSE v.precio_empleado END * v.cantidad),0)
        FROM venta_producto v JOIN producto p ON p.id = v.producto_id WHERE p.sede_id = ? AND v.fecha BETWEEN ? AND ?", [$sedeId, $desde, $hasta]);
    $comisiones = (float)valor("SELECT COALESCE(SUM(cs.valor * COALESCE(cc.porcentaje,0) / 100),0)
        FROM cita_servicio cs JOIN cita c ON c.id = cs.cita_id LEFT JOIN comision_config cc ON cc.empleado_id = cs.empleado_id
        WHERE c.sede_id = ? AND cs.estado = 'realizado' AND c.fecha BETWEEN ? AND ?", [$sedeId, $desde, $hasta]);
    $gastos = (float)valor('SELECT COALESCE(SUM(valor),0) FROM gasto WHERE sede_id = ? AND fecha BETWEEN ? AND ?', [$sedeId, $desde, $hasta]);
    $bruta = $servicios + $productos - $comisiones;
    return compact('servicios', 'productos', 'comisiones', 'gastos') + ['ingresos' => $servicios + $productos, 'bruta' => $bruta, 'neta' => $bruta - $gastos];
}

// ---------- Alta de dueño y negocio ----------
function correo_ocupado(string $correo): bool {
    return (bool)fila('SELECT 1 FROM usuario WHERE correo = ?', [mb_strtolower(trim($correo))]);
}
function validar_clave(string $c): ?string {
    if (strlen($c) < 8) return 'La contraseña debe tener al menos 8 caracteres.';
    if (!preg_match('/[A-Za-z]/', $c) || !preg_match('/\d/', $c)) return 'La contraseña debe combinar letras y números.';
    return null;
}

// ---------- Archivos subidos (logo y documentos) ----------
/** Guarda un archivo subido (pdf, jpg, png, máx. 3 MB) con nombre aleatorio. Devuelve el nombre o null. */
function guardar_archivo(string $campo): ?string {
    if (empty($_FILES[$campo]) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) return null;
    $f = $_FILES[$campo];
    if ($f['size'] > 3 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if (!$ext) return null;
    $dir = __DIR__ . '/uploads';   // fuera del alcance del navegador (Back/.htaccess); se sirven con Front/archivo.php
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $nombre = bin2hex(random_bytes(16)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], "$dir/$nombre") ? $nombre : null;
}

/** Catálogo inicial del registro del dueño (paso 3): área => [[nombre, minutos, precio]]. */
function catalogo_inicial(): array {
    return [
        'Cabello'  => [['Corte', 30, 35000], ['Color', 30, 80000], ['Peinado', 30, 40000]],
        'Uñas'     => [['Tradicional', 45, 30000], ['Acrílicas', 45, 70000], ['Semipermanentes', 45, 45000]],
        'Barbería' => [['Barba', 30, 20000]],
        'Cejas'    => [['Cejas', 15, 15000]],
    ];
}

/**
 * Registro completo del dueño (3 pasos): crea negocio, sede, horario, televisor, usuario dueño, áreas y servicios.
 * $d = datos de los pasos 1 y 2; $servicios = [ 'Área|Nombre' => precio ] de los que quedaron activos.
 */
function registrar_negocio(array $d, array $servicios): array {
    return transaccion(function () use ($d, $servicios) {
        if (correo_ocupado($d['correo'])) return falla('Ya existe una cuenta con ese correo.');
        ejecutar('INSERT INTO negocio (nombre, nit, tipo, telefono, logo) VALUES (?,?,?,?,?)', [$d['negocio'], $d['nit'] ?? '', $d['tipo'] ?? '', $d['tel'] ?? '', $d['logo'] ?? null]);
        $neg = ultimo_id();
        ejecutar('INSERT INTO sede (negocio_id, nombre, direccion, ciudad, telefono) VALUES (?,?,?,?,?)', [$neg, $d['sede'], $d['dir'], $d['ciudad'], $d['tel'] ?? '']);
        $sede = ultimo_id();
        foreach ($d['dias'] as $dia) {
            ejecutar('INSERT INTO sede_horario (sede_id, dia_semana, apertura, cierre) VALUES (?,?,?,?)', [$sede, (int)$dia, $d['abre'], $d['cierra']]);
        }
        ejecutar('INSERT INTO televisor (sede_id, codigo) VALUES (?,?)', [$sede, bin2hex(random_bytes(12))]);
        ejecutar("INSERT INTO usuario (negocio_id, nombres, apellidos, tipo_documento, documento, celular, correo, clave_hash, rol) VALUES (?,?,?,?,?,?,?,?, 'dueno')",
            [$neg, $d['nombres'], $d['apellidos'], $d['tipodoc'] ?? '', $d['numdoc'], $d['celular'], mb_strtolower(trim($d['correo'])), $d['clave_hash']]);
        $usuario = ultimo_id();
        foreach (catalogo_inicial() as $area => $lista) {
            ejecutar('INSERT INTO area (negocio_id, nombre) VALUES (?,?)', [$neg, $area]);
            $areaId = ultimo_id();
            foreach ($lista as [$nombre, $min, $precio]) {
                $clave = "$area|$nombre";
                $activo = array_key_exists($clave, $servicios) ? 1 : 0;
                $p = $activo ? (float)$servicios[$clave] : (float)$precio;
                ejecutar('INSERT INTO servicio (negocio_id, area_id, nombre, duracion_min, precio, activo) VALUES (?,?,?,?,?,?)', [$neg, $areaId, $nombre, $min, $p, $activo]);
            }
        }
        return ['ok' => true, 'negocio_id' => $neg, 'usuario_id' => $usuario];
    });
}

// ---------- Equipo: estado de documentos y dotación ----------
/** Resumen de documentos de un empleado: obligatorios, verificados, subidos pendientes y faltantes. */
function estado_documentos(int $empleadoId): array {
    $oblig = (int)valor('SELECT COUNT(*) FROM documento_requerido WHERE obligatorio = 1');
    $ver = (int)valor("SELECT COUNT(*) FROM empleado_documento ed JOIN documento_requerido d ON d.id = ed.documento_requerido_id WHERE ed.empleado_id = ? AND d.obligatorio = 1 AND ed.estado = 'verificado'", [$empleadoId]);
    $pend = (int)valor("SELECT COUNT(*) FROM empleado_documento ed JOIN documento_requerido d ON d.id = ed.documento_requerido_id WHERE ed.empleado_id = ? AND d.obligatorio = 1 AND ed.estado = 'pendiente'", [$empleadoId]);
    return ['obligatorios' => $oblig, 'verificados' => $ver, 'pendientes' => $pend, 'faltan' => max(0, $oblig - $ver - $pend)];
}
/** Piezas del kit de dotación: las que le corresponden por sus áreas y las que tiene entregadas sin devolver. */
function estado_dotacion(int $empleadoId): array {
    $debe = (int)valor('SELECT COALESCE(SUM(ad.cantidad),0) FROM empleado_area ea JOIN area_dotacion ad ON ad.area_id = ea.area_id WHERE ea.empleado_id = ?', [$empleadoId]);
    $tiene = (int)valor("SELECT COALESCE(SUM(cantidad - devueltas),0) FROM entrega_interna WHERE empleado_id = ? AND tipo = 'dotacion'", [$empleadoId]);
    return ['debe' => $debe, 'tiene' => $tiene, 'faltan' => max(0, $debe - $tiene)];
}

/** Contraseña inicial legible para entregar al empleado (letras y números sin caracteres ambiguos). */
function clave_inicial(): string {
    $c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $o = '';
    for ($i = 0; $i < 9; $i++) $o .= $c[random_int(0, strlen($c) - 1)];
    return $o . random_int(2, 9);
}

/** Retira a un empleado: devuelve su dotación y lo que tenga en mano, lo desactiva y conserva el historial. */
function retirar_empleado(int $empleadoId, int $sedeId): array {
    return transaccion(function () use ($empleadoId, $sedeId) {
        $e = fila('SELECT id, usuario_id, activo FROM empleado WHERE id = ? AND sede_id = ? FOR UPDATE', [$empleadoId, $sedeId]);
        if (!$e || !$e['activo']) return falla('El empleado no existe o ya está retirado.');
        $futuras = (int)valor("SELECT COUNT(*) FROM cita_servicio WHERE empleado_id = ? AND estado IN ('programado','en_curso') AND fin >= NOW()", [$empleadoId]);
        if ($futuras > 0) return falla("Tiene $futuras servicio(s) pendientes en la agenda. Reprográmalos o cancélalos antes de retirarlo.");
        foreach (filas('SELECT id, tipo FROM entrega_interna WHERE empleado_id = ?', [$empleadoId]) as $en) {
            $queda = $en['tipo'] === 'venta' ? en_mano_entrega((int)$en['id']) : (int)valor('SELECT cantidad - devueltas FROM entrega_interna WHERE id = ?', [(int)$en['id']]);
            if ($queda > 0) {
                $r = devolver_entrega((int)$en['id'], $sedeId, $queda);
                if (!$r['ok']) return $r;
            }
        }
        ejecutar('UPDATE empleado SET activo = 0, retiro = CURDATE() WHERE id = ?', [$empleadoId]);
        ejecutar('DELETE FROM turno_empleado WHERE empleado_id = ?', [$empleadoId]);
        if ($e['usuario_id']) ejecutar('UPDATE usuario SET activo = 0 WHERE id = ?', [(int)$e['usuario_id']]);
        return ['ok' => true];
    });
}
