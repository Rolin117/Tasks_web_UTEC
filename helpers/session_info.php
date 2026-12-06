<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$usuario = obtenerUsuarioActual($conexion);

if (!$usuario) {
    echo json_encode([
        'loggedIn' => false,
        'nombre' => null,
        'rol' => null,
    ]);
    exit();
}

echo json_encode([
    'loggedIn' => true,
    'nombre' => $usuario['nombre'],
    'rol' => $usuario['rol'],
]);
