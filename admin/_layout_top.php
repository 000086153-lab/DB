<?php

declare(strict_types=1);

$layoutUser = currentUser();
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard';
$flash = pullFlash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a0812">
    <title><?= h($pageTitle) ?> | GalaxyInterMedia CRM</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="dashboard-body">
    <button class="sidebar-toggle" type="button" aria-label="Abrir menú" aria-expanded="false">☰</button>
    <aside class="sidebar">
        <a class="admin-brand" href="dashboard.php"><span class="admin-brand-icon">✦</span><span>Galaxy<span>InterMedia</span></span></a>
        <nav class="sidebar-nav" aria-label="Navegación del dashboard">
            <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><span>⌂</span> Resumen</a>
            <a class="<?= $activePage === 'prospectos' ? 'active' : '' ?>" href="prospectos.php"><span>◎</span> Prospectos</a>
            <a class="<?= $activePage === 'ventas' ? 'active' : '' ?>" href="ventas.php"><span>↗</span> Ventas</a>
            <?php if (($layoutUser['rol'] ?? '') === 'administrador'): ?>
                <a class="<?= $activePage === 'usuarios' ? 'active' : '' ?>" href="usuarios.php"><span>◇</span> Usuarios</a>
            <?php endif; ?>
            <a href="../index.php" target="_blank" rel="noopener"><span>↗</span> Ver landing</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="admin-user">
                <span class="avatar"><?= h(mb_strtoupper(mb_substr((string) ($layoutUser['nombre'] ?? 'U'), 0, 1))) ?></span>
                <div><strong><?= h($layoutUser['nombre'] ?? '') ?></strong><small><?= h(roleLabel((string) ($layoutUser['rol'] ?? 'vendedor'))) ?></small></div>
            </div>
            <form action="logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>">
                <button class="logout-button" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </aside>
    <main class="dashboard-main">
        <?php if ($flash): ?>
            <div class="notice <?= h($flash['type'] ?? 'info') ?>"><strong><?= h($flash['title'] ?? 'Aviso') ?></strong><span><?= h($flash['message'] ?? '') ?></span></div>
        <?php endif; ?>
