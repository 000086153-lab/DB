<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = requireAuth();
$isAdmin = $user['rol'] === 'administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidPost();
    $id = max(0, (int) ($_POST['id'] ?? 0));
    $status = (string) ($_POST['estado'] ?? 'nuevo');
    $notes = trim((string) ($_POST['notas'] ?? ''));

    $existingStatement = db()->prepare('SELECT ID_Cliente, Nombre, Asignado_A FROM Registro_Usuarios WHERE ID_Cliente = :id');
    $existingStatement->execute([':id' => $id]);
    $existing = $existingStatement->fetch();

    if (!$existing || !in_array($status, ['nuevo', 'contactado', 'calificado', 'convertido', 'descartado'], true)) {
        setFlash('error', 'Datos no válidos', 'No fue posible localizar el prospecto o el estado no es válido.');
        header('Location: prospectos.php', true, 303);
        exit;
    }

    if ($isAdmin) {
        $assignedTo = max(0, (int) ($_POST['asignado_a'] ?? 0)) ?: null;
    } else {
        $currentAssignment = (int) ($existing['Asignado_A'] ?? 0);
        if ($currentAssignment > 0 && $currentAssignment !== (int) $user['id']) {
            setFlash('error', 'Prospecto asignado', 'Este prospecto pertenece a otro vendedor.');
            header('Location: prospectos.php', true, 303);
            exit;
        }
        $assignedTo = (int) $user['id'];
    }

    try {
        if ($assignedTo !== null) {
            $check = db()->prepare('SELECT COUNT(*) FROM usuarios WHERE id = :id AND activo = 1');
            $check->execute([':id' => $assignedTo]);
            if ((int) $check->fetchColumn() !== 1) {
                throw new RuntimeException('El usuario asignado no está activo.');
            }
        }
        $statement = db()->prepare('UPDATE Registro_Usuarios SET Estado = :estado, Asignado_A = :asignado, Notas = :notas WHERE ID_Cliente = :id');
        $statement->execute([':estado' => $status, ':asignado' => $assignedTo, ':notas' => $notes ?: null, ':id' => $id]);
        audit('actualizar', 'prospectos', $id, ['estado' => $status, 'asignado_a' => $assignedTo]);
        setFlash('success', 'Prospecto actualizado', 'El seguimiento se guardó correctamente.');
    } catch (Throwable $exception) {
        setFlash('error', 'No se pudo actualizar', $exception instanceof RuntimeException ? $exception->getMessage() : 'La base de datos rechazó la operación.');
    }
    header('Location: prospectos.php', true, 303);
    exit;
}

$editId = max(0, (int) ($_GET['editar'] ?? 0));
$editing = null;
if ($editId > 0) {
    $statement = db()->prepare('SELECT * FROM Registro_Usuarios WHERE ID_Cliente = :id');
    $statement->execute([':id' => $editId]);
    $editing = $statement->fetch() ?: null;
}

$query = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['estado'] ?? '');
$serviceFilter = trim((string) ($_GET['servicio'] ?? ''));
$where = [];
$params = [];
if ($query !== '') {
    $where[] = '(r.Nombre LIKE :q OR r.Nombre_Empresa LIKE :q OR r.Correo_Contacto LIKE :q OR r.Telefono LIKE :q)';
    $params[':q'] = '%' . $query . '%';
}
if (in_array($statusFilter, ['nuevo', 'contactado', 'calificado', 'convertido', 'descartado'], true)) {
    $where[] = 'r.Estado = :estado';
    $params[':estado'] = $statusFilter;
}
if ($serviceFilter !== '') {
    $where[] = 'r.Servicio_Interes = :servicio';
    $params[':servicio'] = $serviceFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$statement = db()->prepare(
    'SELECT r.*, u.nombre AS asignado_nombre FROM Registro_Usuarios r
     LEFT JOIN usuarios u ON u.id = r.Asignado_A' . $whereSql .
    ' ORDER BY r.Fecha_Registro DESC LIMIT 250'
);
$statement->execute($params);
$prospects = $statement->fetchAll();

$services = db()->query('SELECT DISTINCT Servicio_Interes FROM Registro_Usuarios ORDER BY Servicio_Interes')->fetchAll(PDO::FETCH_COLUMN);
$sellers = db()->query("SELECT id, nombre FROM usuarios WHERE activo = 1 AND rol IN ('administrador', 'vendedor') ORDER BY nombre")->fetchAll();
$summary = db()->query(
    "SELECT COUNT(*) total,
            COALESCE(SUM(Estado = 'nuevo'), 0) nuevos,
            COALESCE(SUM(Estado = 'calificado'), 0) calificados,
            COALESCE(SUM(Estado = 'convertido'), 0) convertidos
     FROM Registro_Usuarios"
)->fetch();

$pageTitle = 'Prospectos';
$activePage = 'prospectos';
require __DIR__ . '/_layout_top.php';
?>
<header class="dashboard-header">
    <div><span class="eyebrow">CONTACTOS DE LA LANDING</span><h1>Prospectos</h1><p>Clasifica, asigna y acompaña cada solicitud hasta convertirla en una venta.</p></div>
    <a class="secondary-button" href="exportar.php?<?= h(http_build_query(['q' => $query, 'estado' => $statusFilter, 'servicio' => $serviceFilter])) ?>">Descargar CSV</a>
</header>

<section class="stats-grid compact-stats">
    <article class="stat-card"><span>Total</span><strong><?= number_format((int) $summary['total']) ?></strong><small>Registros acumulados</small></article>
    <article class="stat-card"><span>Nuevos</span><strong><?= number_format((int) $summary['nuevos']) ?></strong><small>Esperan primer contacto</small></article>
    <article class="stat-card"><span>Calificados</span><strong><?= number_format((int) $summary['calificados']) ?></strong><small>Oportunidades reales</small></article>
    <article class="stat-card accent-stat"><span>Convertidos</span><strong><?= number_format((int) $summary['convertidos']) ?></strong><small>Prospectos ganados</small></article>
</section>

<?php if ($editing): ?>
<section class="form-panel section-gap" id="seguimiento">
    <div class="panel-heading"><div><span class="eyebrow">SEGUIMIENTO</span><h2><?= h($editing['Nombre']) ?></h2></div><a href="prospectos.php">Cerrar ×</a></div>
    <div class="prospect-detail"><span><strong>Empresa</strong><?= h($editing['Nombre_Empresa'] ?: 'Sin empresa') ?></span><span><strong>Correo</strong><a href="mailto:<?= h($editing['Correo_Contacto']) ?>"><?= h($editing['Correo_Contacto']) ?></a></span><span><strong>Teléfono</strong><a href="tel:<?= h($editing['Telefono']) ?>"><?= h($editing['Telefono']) ?></a></span><span><strong>Servicio</strong><?= h($editing['Servicio_Interes']) ?></span></div>
    <form method="post" class="management-form prospect-form">
        <input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>"><input type="hidden" name="id" value="<?= h($editing['ID_Cliente']) ?>">
        <label><span>Estado</span><select name="estado"><?php foreach (['nuevo', 'contactado', 'calificado', 'convertido', 'descartado'] as $state): ?><option value="<?= h($state) ?>" <?= $editing['Estado'] === $state ? 'selected' : '' ?>><?= h(ucfirst($state)) ?></option><?php endforeach; ?></select></label>
        <?php if ($isAdmin): ?><label><span>Asignar a</span><select name="asignado_a"><option value="0">Sin asignar</option><?php foreach ($sellers as $seller): ?><option value="<?= h($seller['id']) ?>" <?= (int) ($editing['Asignado_A'] ?? 0) === (int) $seller['id'] ? 'selected' : '' ?>><?= h($seller['nombre']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
        <label class="wide-field"><span>Notas de seguimiento</span><textarea name="notas" rows="4" maxlength="3000"><?= h($editing['Notas'] ?? '') ?></textarea></label>
        <button class="primary-button" type="submit">Guardar seguimiento</button>
        <a class="secondary-button" href="ventas.php?nueva=1&prospecto=<?= h($editing['ID_Cliente']) ?>">Convertir en venta</a>
    </form>
</section>
<?php endif; ?>

<section class="panel-card section-gap">
    <div class="panel-heading"><div><span class="eyebrow">BASE DE DATOS</span><h2><?= number_format(count($prospects)) ?> resultados</h2></div></div>
    <form class="filters-card prospect-filters" method="get"><label><span>Buscar</span><input type="search" name="q" value="<?= h($query) ?>" placeholder="Nombre, empresa, correo o teléfono"></label><label><span>Estado</span><select name="estado"><option value="">Todos</option><?php foreach (['nuevo', 'contactado', 'calificado', 'convertido', 'descartado'] as $state): ?><option value="<?= h($state) ?>" <?= $statusFilter === $state ? 'selected' : '' ?>><?= h(ucfirst($state)) ?></option><?php endforeach; ?></select></label><label><span>Servicio</span><select name="servicio"><option value="">Todos</option><?php foreach ($services as $service): ?><option value="<?= h($service) ?>" <?= $serviceFilter === $service ? 'selected' : '' ?>><?= h($service) ?></option><?php endforeach; ?></select></label><button class="secondary-button" type="submit">Filtrar</button><a class="text-button" href="prospectos.php">Limpiar</a></form>
    <div class="table-scroll"><table><thead><tr><th>Contacto</th><th>Tipo</th><th>Servicio</th><th>Estado</th><th>Responsable</th><th>Registro</th><th></th></tr></thead><tbody>
        <?php if (!$prospects): ?><tr><td colspan="7" class="empty-state">No hay prospectos que coincidan con los filtros.</td></tr><?php endif; ?>
        <?php foreach ($prospects as $prospect): ?><tr><td><strong><?= h($prospect['Nombre']) ?></strong><small><?= h($prospect['Correo_Contacto']) ?> · <?= h($prospect['Telefono']) ?></small></td><td><?= h($prospect['Tipo_Cliente']) ?></td><td><?= h($prospect['Servicio_Interes']) ?></td><td><span class="status status-<?= h($prospect['Estado']) ?>"><?= h(ucfirst($prospect['Estado'])) ?></span></td><td><?= h($prospect['asignado_nombre'] ?: 'Sin asignar') ?></td><td><?= h(date('d/m/Y H:i', strtotime((string) $prospect['Fecha_Registro']))) ?></td><td><a class="table-action" href="prospectos.php?editar=<?= h($prospect['ID_Cliente']) ?>#seguimiento">Gestionar</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
