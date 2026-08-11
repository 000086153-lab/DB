<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

$attempts = 30;
$pdo = null;

for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
        $pdo = db();
        $pdo->query('SELECT 1');
        break;
    } catch (PDOException $exception) {
        if ($attempt === $attempts) {
            fwrite(STDERR, "MySQL no estuvo disponible después de {$attempts} intentos.\n");
            throw $exception;
        }
        fwrite(STDOUT, "Esperando MySQL ({$attempt}/{$attempts})...\n");
        sleep(2);
    }
}

if (!$pdo instanceof PDO) {
    throw new RuntimeException('No fue posible crear la conexión a MySQL.');
}

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
if ($schema === false) {
    throw new RuntimeException('No fue posible leer database/schema.sql.');
}

foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
    $pdo->exec($statement);
}

function seedUser(PDO $pdo, string $nameKey, string $emailKey, string $passwordKey, string $role, bool $required = false): void
{
    $name = trim((string) env($nameKey, ''));
    $email = strtolower(trim((string) env($emailKey, '')));
    $password = (string) env($passwordKey, '');

    if ($email === '' || $password === '') {
        if ($required) {
            $existing = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador'")->fetchColumn();
            if ($existing === 0) {
                throw new RuntimeException("Define {$emailKey} y {$passwordKey} para crear el primer administrador.");
            }
        }
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        throw new RuntimeException("Las credenciales de {$emailKey} no cumplen los requisitos mínimos.");
    }

    $query = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $query->execute([':email' => $email]);
    if ($query->fetchColumn()) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO usuarios (nombre, email, password_hash, rol)
         VALUES (:nombre, :email, :password_hash, :rol)'
    );
    $insert->execute([
        ':nombre' => $name !== '' ? $name : ucfirst($role),
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':rol' => $role,
    ]);
    fwrite(STDOUT, "Usuario {$role} inicial creado.\n");
}

seedUser($pdo, 'ADMIN_NAME', 'ADMIN_EMAIL', 'ADMIN_PASSWORD', 'administrador', true);
seedUser($pdo, 'SELLER_NAME', 'SELLER_EMAIL', 'SELLER_PASSWORD', 'vendedor');

fwrite(STDOUT, "Esquema de base de datos actualizado correctamente.\n");
