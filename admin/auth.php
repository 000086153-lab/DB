<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
startAppSession('galaxy_dashboard_session');

function dashboardCsrfToken(): string
{
    if (empty($_SESSION['dashboard_csrf'])) {
        $_SESSION['dashboard_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['dashboard_csrf'];
}

function validDashboardCsrf(string $token): bool
{
    $known = (string) ($_SESSION['dashboard_csrf'] ?? '');
    return $known !== '' && hash_equals($known, $token);
}

function logoutDashboard(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function currentUser(): ?array
{
    static $cached = false;
    if (is_array($cached)) {
        return $cached;
    }

    $userId = (int) ($_SESSION['dashboard_user_id'] ?? 0);
    if ($userId < 1) {
        return null;
    }

    $timeout = (int) (env('SESSION_TIMEOUT', '7200') ?? '7200');
    $lastActivity = (int) ($_SESSION['dashboard_last_activity'] ?? 0);
    if ($lastActivity > 0 && time() - $lastActivity > $timeout) {
        logoutDashboard();
        return null;
    }

    try {
        $statement = db()->prepare('SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = :id LIMIT 1');
        $statement->execute([':id' => $userId]);
        $user = $statement->fetch();
    } catch (PDOException $exception) {
        error_log('Auth database error: ' . $exception->getMessage());
        return null;
    }

    if (!$user || !(bool) $user['activo']) {
        logoutDashboard();
        return null;
    }

    $_SESSION['dashboard_last_activity'] = time();
    $cached = $user;
    return $cached;
}

function attemptLogin(string $email, string $password): bool
{
    $statement = db()->prepare('SELECT id, password_hash FROM usuarios WHERE email = :email AND activo = 1 LIMIT 1');
    $statement->execute([':email' => strtolower(trim($email))]);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $rehash->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['dashboard_user_id'] = (int) $user['id'];
    $_SESSION['dashboard_last_activity'] = time();
    $_SESSION['dashboard_csrf'] = bin2hex(random_bytes(32));

    $update = db()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id');
    $update->execute([':id' => $user['id']]);
    return true;
}

function requireAuth(): array
{
    $user = currentUser();
    if (!$user) {
        header('Location: login.php?estado=sesion');
        exit;
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireAuth();
    if ($user['rol'] !== 'administrador') {
        setFlash('error', 'Acceso restringido', 'Solo un administrador puede gestionar cuentas de usuario.');
        header('Location: dashboard.php', true, 303);
        exit;
    }
    return $user;
}

function requireValidPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validDashboardCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419);
        exit('La sesión del formulario venció. Vuelve al dashboard e intenta nuevamente.');
    }
}

function setFlash(string $type, string $title, string $message): void
{
    $_SESSION['dashboard_flash'] = compact('type', 'title', 'message');
}

function pullFlash(): ?array
{
    $flash = $_SESSION['dashboard_flash'] ?? null;
    unset($_SESSION['dashboard_flash']);
    return is_array($flash) ? $flash : null;
}

function audit(string $action, string $entity, int|string|null $entityId = null, array $details = []): void
{
    try {
        $user = currentUser();
        $statement = db()->prepare(
            'INSERT INTO auditoria (usuario_id, accion, entidad, entidad_id, detalles)
             VALUES (:usuario_id, :accion, :entidad, :entidad_id, :detalles)'
        );
        $statement->execute([
            ':usuario_id' => $user['id'] ?? null,
            ':accion' => $action,
            ':entidad' => $entity,
            ':entidad_id' => $entityId === null ? null : (string) $entityId,
            ':detalles' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
        ]);
    } catch (Throwable $exception) {
        error_log('Audit error: ' . $exception->getMessage());
    }
}

function money(float|string|int $amount): string
{
    return '$' . number_format((float) $amount, 2) . ' MXN';
}

function roleLabel(string $role): string
{
    return $role === 'administrador' ? 'Administrador' : 'Vendedor';
}
