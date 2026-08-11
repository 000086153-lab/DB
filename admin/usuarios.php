<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidPost();

    $id = max(0, (int) ($_POST['id'] ?? 0));
    $name = trim((string) ($_POST['nombre'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $role = (string) ($_POST['rol'] ?? 'vendedor');
    $active = isset($_POST['activo']) ? 1 : 0;

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['administrador', 'vendedor'], true)) {
        setFlash('error', 'Datos no válidos', 'Revisa el nombre, el correo y el tipo de usuario.');
        header('Location: usuarios.php' . ($id ? '?editar=' . $id : ''), true, 303);
        exit;
    }
    if (($id === 0 && strlen($password) < 12) || ($password !== '' && strlen($password) < 12)) {
        setFlash('error', 'Contraseña demasiado corta', 'La contraseña debe tener al menos 12 caracteres.');
        header('Location: usuarios.php' . ($id ? '?editar=' . $id : ''), true, 303);
        exit;
    }

    try {
        if ($id === 0) {
            $statement = db()->prepare(
                'INSERT INTO usuarios (nombre, email, password_hash, rol, activo)
                 VALUES (:nombre, :email, :password, :rol, :activo)'
            );
            $statement->execute([
                ':nombre' => $name,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':rol' => $role,
                ':activo' => $active,
            ]);
            $newId = (int) db()->lastInsertId();
            audit('crear', 'usuarios', $newId, ['rol' => $role]);
            setFlash('success', 'Usuario creado', "La cuenta de {$name} ya puede iniciar sesión.");
        } else {
            $existingStatement = db()->prepare('SELECT id, rol, activo FROM usuarios WHERE id = :id');
            $existingStatement->execute([':id' => $id]);
            $existing = $existingStatement->fetch();
            if (!$existing) {
                throw new RuntimeException('El usuario ya no existe.');
            }
            if ($id === (int) $user['id'] && ($active === 0 || $role !== 'administrador')) {
                throw new RuntimeException('No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.');
            }
            if ($existing['rol'] === 'administrador' && ($role !== 'administrador' || $active === 0)) {
                $adminCount = (int) db()->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador' AND activo = 1")->fetchColumn();
                if ($adminCount <= 1) {
                    throw new RuntimeException('Debe permanecer al menos un administrador activo.');
                }
            }

            $sql = 'UPDATE usuarios SET nombre = :nombre, email = :email, rol = :rol, activo = :activo';
            $params = [':nombre' => $name, ':email' => $email, ':rol' => $role, ':activo' => $active, ':id' => $id];
            if ($password !== '') {
                $sql .= ', password_hash = :password';
                $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id = :id';
            $statement = db()->prepare($sql);
            $statement->execute($params);
            audit('actualizar', 'usuarios', $id, ['rol' => $role, 'activo' => (bool) $active, 'password_changed' => $password !== '']);
            setFlash('success', 'Usuario actualizado', 'Los cambios se guardaron correctamente.');
        }
    } catch (PDOException $exception) {
        $duplicate = (string) $exception->getCode() === '23000';
        setFlash('error', 'No se pudo guardar', $duplicate ? 'Ya existe una cuenta con ese correo.' : 'La base de datos rechazó la operación.');
    } catch (RuntimeException $exception) {
        setFlash('error', 'No se pudo guardar', $exception->getMessage());
    }

    header('Location: usuarios.php', true, 303);
    exit;
}

$editId = max(0, (int) ($_GET['editar'] ?? 0));
$editing = null;
if ($editId > 0) {
    $statement = db()->prepare('SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = :id');
    $statement->execute([':id' => $editId]);
    $editing = $statement->fetch() ?: null;
}

$users = db()->query(
    'SELECT u.id, u.nombre, u.email, u.rol, u.activo, u.ultimo_acceso, u.creado_en,
            COUNT(v.id) AS ventas, COALESCE(SUM(CASE WHEN v.estado = \'cerrada\' THEN v.monto ELSE 0 END), 0) AS ingresos
     FROM usuarios u LEFT JOIN ventas v ON v.vendedor_id = u.id
     GROUP BY u.id ORDER BY u.activo DESC, u.nombre ASC'
)->fetchAll();

$pageTitle = 'Usuarios';
$activePage = 'usuarios';
require __DIR__ . '/_layout_top.php';
?>
<header class="dashboard-header">
    <div><span class="eyebrow">EQUIPO Y PERMISOS</span><h1>Usuarios</h1><p>Administra las cuentas con acceso al CRM y su nivel de permisos.</p></div>
    <?php if ($editing): ?><a class="secondary-button" href="usuarios.php">Cancelar edición</a><?php endif; ?>
</header>

<section class="form-panel">
    <div class="panel-heading"><div><span class="eyebrow"><?= $editing ? 'EDITAR CUENTA' : 'ALTA DE USUARIO' ?></span><h2><?= $editing ? h($editing['nombre']) : 'Crear un nuevo usuario' ?></h2></div><span class="panel-badge">2 roles disponibles</span></div>
    <form method="post" class="management-form">
        <input type="hidden" name="csrf_token" value="<?= h(dashboardCsrfToken()) ?>">
        <input type="hidden" name="id" value="<?= h($editing['id'] ?? 0) ?>">
        <label><span>Nombre completo</span><input type="text" name="nombre" maxlength="120" required value="<?= h($editing['nombre'] ?? '') ?>"></label>
        <label><span>Correo electrónico</span><input type="email" name="email" maxlength="190" required value="<?= h($editing['email'] ?? '') ?>"></label>
        <label><span>Tipo de usuario</span><select name="rol" required><option value="vendedor" <?= ($editing['rol'] ?? 'vendedor') === 'vendedor' ? 'selected' : '' ?>>Vendedor</option><option value="administrador" <?= ($editing['rol'] ?? '') === 'administrador' ? 'selected' : '' ?>>Administrador</option></select></label>
        <label><span>Contraseña <?= $editing ? '(déjala vacía para conservarla)' : '' ?></span><input type="password" name="password" minlength="12" <?= $editing ? '' : 'required' ?> autocomplete="new-password"></label>
        <label class="checkbox-field"><input type="checkbox" name="activo" value="1" <?= !$editing || (bool) $editing['activo'] ? 'checked' : '' ?>><span>Cuenta activa</span></label>
        <button class="primary-button" type="submit"><?= $editing ? 'Guardar cambios' : 'Crear usuario' ?></button>
    </form>
    <div class="role-explainer"><div><strong>Administrador</strong><span>Ve todo y administra usuarios, prospectos y ventas.</span></div><div><strong>Vendedor</strong><span>Consulta prospectos y administra únicamente sus ventas.</span></div></div>
</section>

<section class="panel-card section-gap">
    <div class="panel-heading"><div><span class="eyebrow">DIRECTORIO</span><h2><?= number_format(count($users)) ?> usuarios registrados</h2></div></div>
    <div class="table-scroll"><table><thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th>Ventas</th><th>Ingresos</th><th></th></tr></thead><tbody>
        <?php foreach ($users as $row): ?><tr><td><strong><?= h($row['nombre']) ?></strong><small><?= h($row['email']) ?></small></td><td><span class="role-badge role-<?= h($row['rol']) ?>"><?= h(roleLabel($row['rol'])) ?></span></td><td><span class="status <?= $row['activo'] ? 'status-cerrada' : 'status-cancelada' ?>"><?= $row['activo'] ? 'Activo' : 'Inactivo' ?></span></td><td><?= $row['ultimo_acceso'] ? h(date('d/m/Y H:i', strtotime((string) $row['ultimo_acceso']))) : 'Nunca' ?></td><td><?= number_format((int) $row['ventas']) ?></td><td><?= h(money($row['ingresos'])) ?></td><td><a class="table-action" href="usuarios.php?editar=<?= h($row['id']) ?>">Editar</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
