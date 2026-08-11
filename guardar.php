<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
startAppSession();

function backWithNotice(string $type, string $title, string $message, array $old = []): never
{
    $_SESSION['contact_notice'] = compact('type', 'title', 'message');
    $_SESSION['contact_old'] = $old;
    header('Location: /#contacto', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /', true, 303);
    exit;
}

$fields = [
    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
    'nombre_empresa' => trim((string) ($_POST['nombre_empresa'] ?? '')),
    'tipo_cliente' => trim((string) ($_POST['tipo_cliente'] ?? '')),
    'correo_contacto' => strtolower(trim((string) ($_POST['correo_contacto'] ?? ''))),
    'telefono' => trim((string) ($_POST['telefono'] ?? '')),
    'red_social_principal' => trim((string) ($_POST['red_social_principal'] ?? 'No especificada')),
    'servicio_interes' => trim((string) ($_POST['servicio_interes'] ?? '')),
];

if (!empty($_POST['website'])) {
    backWithNotice('success', '¡Registro enviado!', 'Gracias. Tu información fue guardada correctamente.');
}

if (!validPublicCsrf((string) ($_POST['csrf_token'] ?? ''))) {
    backWithNotice('error', 'La sesión venció', 'Recarga la página e intenta nuevamente.', $fields);
}

$lastSubmission = (int) ($_SESSION['last_contact_submission'] ?? 0);
if ($lastSubmission > 0 && time() - $lastSubmission < 20) {
    backWithNotice('error', 'Espera un momento', 'Ya recibimos una solicitud reciente desde este navegador.', $fields);
}

$allowedTypes = ['Creador de contenido', 'Emprendedor', 'Empresa', 'Marca', 'Otro'];
$allowedNetworks = ['No especificada', 'Instagram', 'TikTok', 'Facebook', 'YouTube', 'Twitch', 'X / Twitter', 'LinkedIn', 'Otra'];
$allowedServices = ['Gestión de redes sociales', 'Edición de video', 'Branding e identidad visual', 'Landing page o sitio web', 'Publicidad digital', 'Producción audiovisual', 'Paquete integral'];

if ($fields['nombre'] === '' || mb_strlen($fields['nombre']) > 100) {
    backWithNotice('error', 'Revisa tu nombre', 'Escribe un nombre válido de hasta 100 caracteres.', $fields);
}
if (!filter_var($fields['correo_contacto'], FILTER_VALIDATE_EMAIL)) {
    backWithNotice('error', 'Correo no válido', 'Escribe una dirección de correo electrónico válida.', $fields);
}
if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $fields['telefono'])) {
    backWithNotice('error', 'Teléfono no válido', 'Usa entre 7 y 20 dígitos; puedes incluir espacios, paréntesis, + o guiones.', $fields);
}
if (!in_array($fields['tipo_cliente'], $allowedTypes, true) || !in_array($fields['red_social_principal'], $allowedNetworks, true) || !in_array($fields['servicio_interes'], $allowedServices, true)) {
    backWithNotice('error', 'Selección no válida', 'Revisa las opciones elegidas en el formulario.', $fields);
}
if (($_POST['privacidad'] ?? '') !== '1') {
    backWithNotice('error', 'Falta tu autorización', 'Debes aceptar el uso de datos para que podamos contactarte.', $fields);
}

try {
    $statement = db()->prepare(
        'INSERT INTO Registro_Usuarios
        (Nombre, Nombre_Empresa, Tipo_Cliente, Correo_Contacto, Red_Social_Principal, Telefono, Servicio_Interes)
        VALUES (:nombre, :empresa, :tipo, :correo, :red, :telefono, :servicio)'
    );
    $statement->execute([
        ':nombre' => $fields['nombre'],
        ':empresa' => $fields['nombre_empresa'] ?: null,
        ':tipo' => $fields['tipo_cliente'],
        ':correo' => $fields['correo_contacto'],
        ':red' => $fields['red_social_principal'],
        ':telefono' => $fields['telefono'],
        ':servicio' => $fields['servicio_interes'],
    ]);

    $_SESSION['last_contact_submission'] = time();
    $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
    backWithNotice('success', '¡Registro enviado!', 'Gracias. Tu información quedó registrada y podremos contactarte pronto.');
} catch (PDOException $exception) {
    error_log('Contact form database error: ' . $exception->getMessage());
    backWithNotice('error', 'No pudimos guardar la solicitud', 'Intenta nuevamente en unos minutos.', $fields);
}
