<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$blockedUntil = (int) ($_SESSION['login_blocked_until'] ?? 0);
$remaining = max(0, $blockedUntil - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($remaining > 0) {
        $error = "Demasiados intentos. Espera {$remaining} segundos.";
    } elseif (!validDashboardCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La sesión del formulario venció. Recarga la página.';
    } else {
        try {
            if (attemptLogin((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
                unset($_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
                audit('inicio_sesion', 'usuarios', (int) $_SESSION['dashboard_user_id']);
                header('Location: dashboard.php');
                exit;
            }
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($attempts >= 5) {
                $_SESSION['login_blocked_until'] = time() + 300;
                $_SESSION['login_attempts'] = 0;
                $error = 'Acceso bloqueado durante 5 minutos por seguridad.';
            } else {
                $_SESSION['login_attempts'] = $attempts;
                $error = 'Correo o contraseña incorrectos.';
            }
        } catch (PDOException $exception) {
            error_log('Login error: ' . $exception->getMessage());
            $error = 'El dashboard no pudo conectarse con la base de datos.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Iniciar sesión | GalaxyInterMedia CRM</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-card">
            <a class="admin-brand" href="../index.php"><span class="admin-brand-icon">✦</span><span>Galaxy<span>InterMedia</span></span></a>
            <div class="login-heading"><span class="eyebrow">GALAXYINTERMEDIA CRM</span><h1>Tu centro de control.</h1><p>Administra prospectos, ventas y equipo desde un solo lugar.</p></div>
            <?php if (($_GET['estado'] ?? '') === 'sesion'): ?><div class="notice warning"><span>Tu sesión terminó o necesitas iniciar sesión.</span></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="notice error"><span><?= h($error) ?></span></div><?php endif; ?>
            <form method="post" class="login-form" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>">
                <label><span>Correo electrónico</span><input type="email" name="email" autocomplete="username" required autofocus placeholder="tu@correo.com"></label>
                <label><span>Contraseña</span><input type="password" name="password" autocomplete="current-password" required></label>
                <button type="submit" class="primary-button">Entrar al dashboard <span>→</span></button>
            </form>
            <a class="back-link" href="../index.php">← Volver a la landing</a>
        </section>
    </main>
</body>
</html>
