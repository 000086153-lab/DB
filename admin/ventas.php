<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = requireAuth();
$isAdmin = $user['rol'] === 'administrador';

function loadSaleForUser(int $id, array $user): ?array
{
    $sql = 'SELECT * FROM ventas WHERE id = :id';
    $params = [':id' => $id];
    if ($user['rol'] !== 'administrador') {
        $sql .= ' AND vendedor_id = :user_id';
        $params[':user_id'] = $user['id'];
    }
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidPost();
    $action = (string) ($_POST['action'] ?? 'save');
    $id = max(0, (int) ($_POST['id'] ?? 0));

    if ($action === 'delete') {
        $sale = loadSaleForUser($id, $user);
        if (!$sale) {
            setFlash('error', 'Venta no encontrada', 'No existe o no tienes permiso para eliminarla.');
        } else {
            $statement = db()->prepare('DELETE FROM ventas WHERE id = :id');
            $statement->execute([':id' => $id]);
            audit('eliminar', 'ventas', $id, ['cliente' => $sale['cliente_nombre']]);
            setFlash('success', 'Venta eliminada', 'El registro se eliminó del pipeline.');
        }
        header('Location: ventas.php', true, 303);
        exit;
    }

    $client = trim((string) ($_POST['cliente_nombre'] ?? ''));
    $concept = trim((string) ($_POST['concepto'] ?? ''));
    $amountRaw = str_replace([',', '$', ' '], '', (string) ($_POST['monto'] ?? ''));
    $amount = is_numeric($amountRaw) ? (float) $amountRaw : -1;
    $status = (string) ($_POST['estado'] ?? 'prospecto');
    $date = (string) ($_POST['fecha_venta'] ?? '');
    $notes = trim((string) ($_POST['notas'] ?? ''));
    $prospectId = max(0, (int) ($_POST['prospecto_id'] ?? 0));
    $sellerId = $isAdmin ? max(0, (int) ($_POST['vendedor_id'] ?? 0)) : (int) $user['id'];

    $dateObject = DateTime::createFromFormat('Y-m-d', $date);
    $validDate = $dateObject && $dateObject->format('Y-m-d') === $date;
    if ($client === '' || mb_strlen($client) > 150 || $concept === '' || mb_strlen($concept) > 180 || $amount < 0 || !$validDate || !in_array($status, ['prospecto', 'cotizada', 'cerrada', 'cancelada'], true) || $sellerId < 1) {
        setFlash('error', 'Datos no válidos', 'Revisa cliente, concepto, monto, fecha, estado y vendedor.');
        header('Location: ventas.php' . ($id ? '?editar=' . $id : '?nueva=1'), true, 303);
        exit;
    }

    try {
        $sellerCheck = db()->prepare('SELECT COUNT(*) FROM usuarios WHERE id = :id AND activo = 1');
        $sellerCheck->execute([':id' => $sellerId]);
        if ((int) $sellerCheck->fetchColumn() !== 1) {
            throw new RuntimeException('Selecciona un vendedor activo.');
        }
        if ($id > 0 && !loadSaleForUser($id, $user)) {
            throw new RuntimeException('La venta no existe o no tienes permiso para editarla.');
        }

        db()->beginTransaction();
        if ($id > 0) {
            $statement = db()->prepare(
                'UPDATE ventas SET prospecto_id = :prospecto, cliente_nombre = :cliente, concepto = :concepto,
                 monto = :monto, estado = :estado, fecha_venta = :fecha, vendedor_id = :vendedor, notas = :notas
                 WHERE id = :id'
            );
            $params = [':id' => $id];
            $auditAction = 'actualizar';
        } else {
            $statement = db()->prepare(
                'INSERT INTO ventas (prospecto_id, cliente_nombre, concepto, monto, estado, fecha_venta, vendedor_id, notas)
                 VALUES (:prospecto, :cliente, :concepto, :monto, :estado, :fecha, :vendedor, :notas)'
            );
            $params = [];
            $auditAction = 'crear';
        }
        $statement->execute($params + [
            ':prospecto' => $prospectId ?: null,
            ':cliente' => $client,
            ':concepto' => $concept,
            ':monto' => $amount,
            ':estado' => $status,
            ':fecha' => $date,
            ':vendedor' => $sellerId,
            ':notas' => $notes ?: null,
        ]);
        if ($id === 0) {
            $id = (int) db()->lastInsertId();
        }
        if ($prospectId > 0 && $status === 'cerrada') {
            $convert = db()->prepare("UPDATE Registro_Usuarios SET Estado = 'convertido', Asignado_A = :vendedor WHERE ID_Cliente = :id");
            $convert->execute([':vendedor' => $sellerId, ':id' => $prospectId]);
        }
        db()->commit();
        audit($auditAction, 'ventas', $id, ['estado' => $status, 'monto' => $amount]);
        setFlash('success', $auditAction === 'crear' ? 'Venta registrada' : 'Venta actualizada', 'El pipeline comercial quedó actualizado.');
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('Sale save error: ' . $exception->getMessage());
        setFlash('error', 'No se pudo guardar', $exception instanceof RuntimeException ? $exception->getMessage() : 'La base de datos rechazó la operación.');
    }

    header('Location: ventas.php', true, 303);
    exit;
}

$editing = null;
$editId = max(0, (int) ($_GET['editar'] ?? 0));
if ($editId > 0) {
    $editing = loadSaleForUser($editId, $user);
    if (!$editing) {
        setFlash('error', 'Venta no encontrada', 'No existe o no tienes permiso para editarla.');
        header('Location: ventas.php', true, 303);
        exit;
    }
}
$showForm = isset($_GET['nueva']) || $editing !== null;

$formData = $editing ?: [];
$prefillProspectId = max(0, (int) ($_GET['prospecto'] ?? 0));
if (!$editing && $prefillProspectId > 0) {
    $prefillStatement = db()->prepare('SELECT ID_Cliente, Nombre, Servicio_Interes FROM Registro_Usuarios WHERE ID_Cliente = :id');
    $prefillStatement->execute([':id' => $prefillProspectId]);
    $prefill = $prefillStatement->fetch();
    if ($prefill) {
        $formData['cliente_nombre'] = $prefill['Nombre'];
        $formData['concepto'] = $prefill['Servicio_Interes'];
        $formData['prospecto_id'] = $prefill['ID_Cliente'];
        $showForm = true;
    }
}

$sellers = db()->query("SELECT id, nombre FROM usuarios WHERE activo = 1 AND rol IN ('administrador', 'vendedor') ORDER BY nombre")->fetchAll();
$prospects = db()->query("SELECT ID_Cliente, Nombre, Nombre_Empresa FROM Registro_Usuarios WHERE Estado <> 'descartado' ORDER BY Fecha_Registro DESC LIMIT 200")->fetchAll();

$query = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['estado'] ?? '');
$where = [];
$params = [];
if (!$isAdmin) {
    $where[] = 'v.vendedor_id = :user_id';
    $params[':user_id'] = $user['id'];
}
if ($query !== '') {
    $where[] = '(v.cliente_nombre LIKE :q OR v.concepto LIKE :q)';
    $params[':q'] = '%' . $query . '%';
}
if (in_array($statusFilter, ['prospecto', 'cotizada', 'cerrada', 'cancelada'], true)) {
    $where[] = 'v.estado = :estado';
    $params[':estado'] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$summaryStatement = db()->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(v.estado = 'cerrada'), 0) AS cerradas,
            COALESCE(SUM(CASE WHEN v.estado = 'cerrada' THEN v.monto ELSE 0 END), 0) AS ingresos,
            COALESCE(SUM(CASE WHEN v.estado IN ('prospecto', 'cotizada') THEN v.monto ELSE 0 END), 0) AS pipeline
     FROM ventas v" . ($isAdmin ? '' : ' WHERE v.vendedor_id = :user_id')
);
$summaryStatement->execute($isAdmin ? [] : [':user_id' => $user['id']]);
$summary = $summaryStatement->fetch();

$salesStatement = db()->prepare(
    'SELECT v.*, u.nombre AS vendedor FROM ventas v JOIN usuarios u ON u.id = v.vendedor_id' . $whereSql .
    ' ORDER BY v.fecha_venta DESC, v.id DESC LIMIT 200'
);
$salesStatement->execute($params);
$sales = $salesStatement->fetchAll();

$pageTitle = 'Ventas';
$activePage = 'ventas';
require __DIR__ . '/_layout_top.php';
?>
<header class="dashboard-header">
    <div><span class="eyebrow">PIPELINE COMERCIAL</span><h1>Ventas</h1><p>Registra oportunidades, cotizaciones y cierres sin perder de vista al responsable.</p></div>
    <a class="primary-button" href="ventas.php?nueva=1">+ Registrar venta</a>
</header>

<section class="stats-grid compact-stats">
    <article class="stat-card"><span>Oportunidades</span><strong><?= number_format((int) $summary['total']) ?></strong><small>Todos los estados</small></article>
    <article class="stat-card"><span>Ventas cerradas</span><strong><?= number_format((int) $summary['cerradas']) ?></strong><small>Negocios ganados</small></article>
    <article class="stat-card accent-stat"><span>Ingresos cerrados</span><strong class="money-stat"><?= h(money($summary['ingresos'])) ?></strong><small>Valor confirmado</small></article>
    <article class="stat-card"><span>Pipeline abierto</span><strong class="money-stat"><?= h(money($summary['pipeline'])) ?></strong><small>Prospectos + cotizaciones</small></article>
</section>

<?php if ($showForm): ?>
<section class="form-panel section-gap" id="formulario">
    <div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'EDITAR REGISTRO' : 'NUEVA OPORTUNIDAD' ?></span><h2><?= $editing ? 'Actualizar venta #' . h($editing['id']) : 'Registrar una venta' ?></h2></div><a href="ventas.php">Cerrar ×</a></div>
    <form method="post" class="management-form sales-form">
        <input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($editing['id'] ?? 0) ?>">
        <label><span>Cliente *</span><input type="text" name="cliente_nombre" maxlength="150" required value="<?= h($formData['cliente_nombre'] ?? '') ?>"></label>
        <label><span>Concepto *</span><input type="text" name="concepto" maxlength="180" required value="<?= h($formData['concepto'] ?? '') ?>" placeholder="Ej. Paquete mensual de contenido"></label>
        <label><span>Monto (MXN) *</span><input type="number" name="monto" min="0" step="0.01" required value="<?= h($formData['monto'] ?? '0.00') ?>"></label>
        <label><span>Estado *</span><select name="estado"><?php foreach (['prospecto' => 'Prospecto', 'cotizada' => 'Cotizada', 'cerrada' => 'Cerrada', 'cancelada' => 'Cancelada'] as $value => $label): ?><option value="<?= h($value) ?>" <?= ($formData['estado'] ?? 'prospecto') === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
        <label><span>Fecha *</span><input type="date" name="fecha_venta" required value="<?= h($formData['fecha_venta'] ?? date('Y-m-d')) ?>"></label>
        <?php if ($isAdmin): ?><label><span>Vendedor *</span><select name="vendedor_id" required><?php foreach ($sellers as $seller): ?><option value="<?= h($seller['id']) ?>" <?= (int) ($formData['vendedor_id'] ?? $user['id']) === (int) $seller['id'] ? 'selected' : '' ?>><?= h($seller['nombre']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
        <label class="wide-field"><span>Prospecto relacionado</span><select name="prospecto_id"><option value="0">Sin relación</option><?php foreach ($prospects as $prospect): ?><option value="<?= h($prospect['ID_Cliente']) ?>" <?= (int) ($formData['prospecto_id'] ?? 0) === (int) $prospect['ID_Cliente'] ? 'selected' : '' ?>><?= h($prospect['Nombre'] . ($prospect['Nombre_Empresa'] ? ' · ' . $prospect['Nombre_Empresa'] : '')) ?></option><?php endforeach; ?></select></label>
        <label class="wide-field"><span>Notas</span><textarea name="notas" rows="3" maxlength="2000"><?= h($formData['notas'] ?? '') ?></textarea></label>
        <button class="primary-button" type="submit"><?= $editing ? 'Guardar cambios' : 'Registrar venta' ?></button>
    </form>
</section>
<?php endif; ?>

<section class="panel-card section-gap">
    <div class="panel-heading"><div><span class="eyebrow">REGISTROS</span><h2><?= number_format(count($sales)) ?> resultados</h2></div></div>
    <form class="filters-card" method="get"><label><span>Buscar</span><input type="search" name="q" value="<?= h($query) ?>" placeholder="Cliente o concepto"></label><label><span>Estado</span><select name="estado"><option value="">Todos</option><?php foreach (['prospecto', 'cotizada', 'cerrada', 'cancelada'] as $state): ?><option value="<?= h($state) ?>" <?= $statusFilter === $state ? 'selected' : '' ?>><?= h(ucfirst($state)) ?></option><?php endforeach; ?></select></label><button class="secondary-button" type="submit">Aplicar filtros</button><a class="text-button" href="ventas.php">Limpiar</a></form>
    <div class="table-scroll"><table><thead><tr><th>Cliente</th><th>Concepto</th><th>Vendedor</th><th>Estado</th><th>Monto</th><th>Fecha</th><th>Acciones</th></tr></thead><tbody>
        <?php if (!$sales): ?><tr><td colspan="7" class="empty-state">No hay ventas que coincidan con los filtros.</td></tr><?php endif; ?>
        <?php foreach ($sales as $sale): ?><tr><td><strong><?= h($sale['cliente_nombre']) ?></strong></td><td><?= h($sale['concepto']) ?></td><td><?= h($sale['vendedor']) ?></td><td><span class="status status-<?= h($sale['estado']) ?>"><?= h(ucfirst($sale['estado'])) ?></span></td><td><strong><?= h(money($sale['monto'])) ?></strong></td><td><?= h(date('d/m/Y', strtotime((string) $sale['fecha_venta']))) ?></td><td><div class="row-actions"><a class="table-action" href="ventas.php?editar=<?= h($sale['id']) ?>#formulario">Editar</a><form method="post" data-confirm="¿Eliminar esta venta? Esta acción no se puede deshacer."><input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= h($sale['id']) ?>"><button class="danger-link" type="submit">Eliminar</button></form></div></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
