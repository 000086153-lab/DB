<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = requireAuth();

$query = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['estado'] ?? '');
$service = trim((string) ($_GET['servicio'] ?? ''));
$where = [];
$params = [];
if ($query !== '') {
    $where[] = '(r.Nombre LIKE :q OR r.Nombre_Empresa LIKE :q OR r.Correo_Contacto LIKE :q OR r.Telefono LIKE :q)';
    $params[':q'] = '%' . $query . '%';
}
if (in_array($status, ['nuevo', 'contactado', 'calificado', 'convertido', 'descartado'], true)) {
    $where[] = 'r.Estado = :estado';
    $params[':estado'] = $status;
}
if ($service !== '') {
    $where[] = 'r.Servicio_Interes = :servicio';
    $params[':servicio'] = $service;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$statement = db()->prepare(
    'SELECT r.ID_Cliente, r.Nombre, r.Nombre_Empresa, r.Tipo_Cliente, r.Correo_Contacto,
            r.Red_Social_Principal, r.Telefono, r.Servicio_Interes, r.Estado,
            COALESCE(u.nombre, \'Sin asignar\') AS Responsable, r.Notas, r.Fecha_Registro
     FROM Registro_Usuarios r LEFT JOIN usuarios u ON u.id = r.Asignado_A' . $whereSql .
    ' ORDER BY r.Fecha_Registro DESC'
);
$statement->execute($params);

function csvSafe(string|int|float|null $value): string
{
    $text = (string) $value;
    return preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;
}

audit('exportar', 'prospectos', null, ['filtros' => array_keys($params)]);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="prospectos-' . date('Y-m-d-His') . '.csv"');
echo "\xEF\xBB\xBF";
$output = fopen('php://output', 'wb');
fputcsv($output, ['ID', 'Nombre', 'Empresa', 'Tipo', 'Correo', 'Red social', 'Teléfono', 'Servicio', 'Estado', 'Responsable', 'Notas', 'Fecha']);
while ($row = $statement->fetch()) {
    fputcsv($output, array_map('csvSafe', array_values($row)));
}
fclose($output);
exit;
