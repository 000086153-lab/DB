<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validDashboardCsrf((string) ($_POST['csrf_token'] ?? ''))) {
    $user = currentUser();
    if ($user) {
        audit('cierre_sesion', 'usuarios', (int) $user['id']);
    }
    logoutDashboard();
}

header('Location: login.php', true, 303);
exit;
