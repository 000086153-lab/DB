<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = requireAuth();

$salesWhere = $user['rol'] === 'administrador' ? '' : ' WHERE vendedor_id = :user_id';
$salesParams = $user['rol'] === 'administrador' ? [] : [':user_id' => $user['id']];

$prospectSummary = db()->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(Estado = 'nuevo'), 0) AS nuevos,
            COALESCE(SUM(Estado = 'convertido'), 0) AS convertidos,
            COALESCE(SUM(Fecha_Registro >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS este_mes
     FROM Registro_Usuarios"
)->fetch();

$salesStatement = db()->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(estado = 'cerrada'), 0) AS cerradas,
            COALESCE(SUM(CASE WHEN estado = 'cerrada' THEN monto ELSE 0 END), 0) AS ingresos,
            COALESCE(SUM(CASE WHEN estado = 'cerrada' AND fecha_venta >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN monto ELSE 0 END), 0) AS ingresos_mes
     FROM ventas" . $salesWhere
);
$salesStatement->execute($salesParams);
$salesSummary = $salesStatement->fetch();

$activeUsers = $user['rol'] === 'administrador'
    ? (int) db()->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn()
    : null;

$recentProspects = db()->query(
    'SELECT ID_Cliente, Nombre, Nombre_Empresa, Servicio_Interes, Estado, Fecha_Registro
     FROM Registro_Usuarios ORDER BY Fecha_Registro DESC LIMIT 6'
)->fetchAll();

$recentSalesSql =
    'SELECT v.id, v.cliente_nombre, v.concepto, v.monto, v.estado, v.fecha_venta, u.nombre AS vendedor
     FROM ventas v JOIN usuarios u ON u.id = v.vendedor_id' .
    ($user['rol'] === 'administrador' ? '' : ' WHERE v.vendedor_id = :user_id') .
    ' ORDER BY v.creado_en DESC LIMIT 6';
$recentSalesStatement = db()->prepare($recentSalesSql);
$recentSalesStatement->execute($salesParams);
$recentSales = $recentSalesStatement->fetchAll();

$services = db()->query(
    'SELECT Servicio_Interes AS etiqueta, COUNT(*) AS total
     FROM Registro_Usuarios GROUP BY Servicio_Interes ORDER BY total DESC LIMIT 6'
)->fetchAll();
$serviceMax = max(array_map('intval', array_column($services ?: [['total' => 1]], 'total')));

$pageTitle = 'Resumen';
$activePage = 'dashboard';
require __DIR__ . '/_layout_top.php';
?>
<header class="dashboard-header">
    <div><span class="eyebrow">GALAXYINTERMEDIA CRM</span><h1>Hola, <?= h(explode(' ', (string) $user['nombre'])[0]) ?>.</h1><p>Este es el pulso comercial de tu proyecto al <?= date('d/m/Y') ?>.</p></div>
    <div class="header-actions"><a class="secondary-button" href="prospectos.php">Ver prospectos</a><a class="primary-button" href="ventas.php?nueva=1">+ Registrar venta</a></div>
</header>

<section class="stats-grid" aria-label="Indicadores principales">
    <article class="stat-card"><div class="stat-icon">◎</div><span>Prospectos totales</span><strong><?= number_format((int) $prospectSummary['total']) ?></strong><small><?= number_format((int) $prospectSummary['nuevos']) ?> nuevos por atender</small></article>
    <article class="stat-card"><div class="stat-icon">↗</div><span>Ventas cerradas</span><strong><?= number_format((int) $salesSummary['cerradas']) ?></strong><small>De <?= number_format((int) $salesSummary['total']) ?> oportunidades</small></article>
    <article class="stat-card accent-stat"><div class="stat-icon">$</div><span>Ingresos del mes</span><strong class="money-stat"><?= h(money($salesSummary['ingresos_mes'])) ?></strong><small><?= h(money($salesSummary['ingresos'])) ?> históricos</small></article>
    <article class="stat-card"><div class="stat-icon">◇</div><span><?= $activeUsers === null ? 'Conversión de leads' : 'Usuarios activos' ?></span><strong><?= $activeUsers === null ? number_format((int) $prospectSummary['convertidos']) : number_format($activeUsers) ?></strong><small><?= $activeUsers === null ? 'Prospectos convertidos' : 'Administradores y vendedores' ?></small></article>
</section>

<section class="dashboard-grid">
    <article class="panel-card span-two">
        <div class="panel-heading"><div><span class="eyebrow">ACTIVIDAD RECIENTE</span><h2>Últimos prospectos</h2></div><a href="prospectos.php">Ver todos →</a></div>
        <div class="table-scroll"><table><thead><tr><th>Contacto</th><th>Servicio</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
            <?php if (!$recentProspects): ?><tr><td colspan="4" class="empty-state">Aún no hay registros desde la landing.</td></tr><?php endif; ?>
            <?php foreach ($recentProspects as $prospect): ?><tr><td><strong><?= h($prospect['Nombre']) ?></strong><small><?= h($prospect['Nombre_Empresa'] ?: 'Sin empresa') ?></small></td><td><?= h($prospect['Servicio_Interes']) ?></td><td><span class="status status-<?= h($prospect['Estado']) ?>"><?= h(ucfirst($prospect['Estado'])) ?></span></td><td><?= h(date('d/m/Y', strtotime((string) $prospect['Fecha_Registro']))) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </article>

    <article class="panel-card">
        <div class="panel-heading"><div><span class="eyebrow">DEMANDA</span><h2>Servicios solicitados</h2></div></div>
        <div class="bar-list">
            <?php if (!$services): ?><p class="empty-state">Sin datos todavía.</p><?php endif; ?>
            <?php foreach ($services as $service): $percent = $serviceMax > 0 ? ((int) $service['total'] / $serviceMax) * 100 : 0; ?><div class="bar-item"><div class="bar-label"><span><?= h($service['etiqueta']) ?></span><strong><?= number_format((int) $service['total']) ?></strong></div><div class="bar-track"><span style="width: <?= h(round($percent, 1)) ?>%"></span></div></div><?php endforeach; ?>
        </div>
    </article>
</section>

<section class="panel-card section-gap">
    <div class="panel-heading"><div><span class="eyebrow">PIPELINE</span><h2>Ventas recientes</h2></div><a href="ventas.php">Administrar →</a></div>
    <div class="table-scroll"><table><thead><tr><th>Cliente</th><th>Concepto</th><th>Vendedor</th><th>Estado</th><th>Monto</th><th>Fecha</th></tr></thead><tbody>
        <?php if (!$recentSales): ?><tr><td colspan="6" class="empty-state">Aún no hay ventas registradas.</td></tr><?php endif; ?>
        <?php foreach ($recentSales as $sale): ?><tr><td><strong><?= h($sale['cliente_nombre']) ?></strong></td><td><?= h($sale['concepto']) ?></td><td><?= h($sale['vendedor']) ?></td><td><span class="status status-<?= h($sale['estado']) ?>"><?= h(ucfirst($sale['estado'])) ?></span></td><td><strong><?= h(money($sale['monto'])) ?></strong></td><td><?= h(date('d/m/Y', strtotime((string) $sale['fecha_venta']))) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
