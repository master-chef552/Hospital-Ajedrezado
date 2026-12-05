<?php
// conexion.php — abre la conexión a SQL Server.
// Las credenciales NO viven aquí: se leen de php/config.php (ignorado por git)
// o de variables de entorno. Copia config.example.php a config.php y llénalo.

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$config = [];
if (is_file(__DIR__ . '/config.php')) {
    $config = require __DIR__ . '/config.php';
}

$serverName = $config['server']   ?? getenv('DB_SERVER')   ?: 'localhost\\SQLEXPRESS';
$connectionOptions = [
    'Database'     => $config['database'] ?? getenv('DB_NAME') ?: 'ipn_prueba',
    'Uid'          => $config['user']     ?? getenv('DB_USER') ?: '',
    'PWD'          => $config['password'] ?? getenv('DB_PASS') ?: '',
    'CharacterSet' => 'UTF-8',
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    error_log('Error de conexión a SQL Server: ' . print_r(sqlsrv_errors(), true));
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}
