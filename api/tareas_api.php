<?php
require_once __DIR__ . '/../helpers/conexion.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/datos_academicos.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$usuario = obtenerUsuarioActual($conexion);
if (!$usuario) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'loggedIn' => false,
        'error' => 'Debes iniciar sesión para gestionar tus tareas y materias.',
    ]);
    exit();
}

$id_usuario = (int) $usuario['id_usuario'];
asegurarCategoriasUsuario($conexion, $id_usuario);

function cargarEstadoUsuario(PDO $conexion, int $id_usuario, array $usuario): array
{
    $stmtTareas = $conexion->prepare(
        'SELECT t.id_tarea, t.titulo, t.completada, t.fecha_asignada, t.id_materia, t.id_categoria,
                m.nombre AS materia_nombre, c.nombre AS categoria_nombre
         FROM tareas t
         LEFT JOIN materias m ON t.id_materia = m.id_materia
         LEFT JOIN categorias c ON t.id_categoria = c.id_categoria
         WHERE t.id_usuario = :id_usuario
         ORDER BY t.completada ASC, t.fecha_asignada ASC, t.id_tarea DESC'
    );
    $stmtTareas->execute([':id_usuario' => $id_usuario]);
    $tareas = $stmtTareas->fetchAll();

    $stmtMaterias = $conexion->prepare(
        'SELECT id_materia, nombre, color_hex FROM materias WHERE id_usuario = :id_usuario ORDER BY nombre ASC'
    );
    $stmtMaterias->execute([':id_usuario' => $id_usuario]);
    $materias = $stmtMaterias->fetchAll();

    $stmtCategorias = $conexion->prepare(
        'SELECT id_categoria, nombre FROM categorias WHERE id_usuario = :id_usuario ORDER BY id_categoria ASC'
    );
    $stmtCategorias->execute([':id_usuario' => $id_usuario]);
    $categorias = $stmtCategorias->fetchAll();

    return [
        'ok' => true,
        'loggedIn' => true,
        'usuario' => [
            'id_usuario' => $id_usuario,
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol'],
        ],
        'tareas' => $tareas,
        'materias' => $materias,
        'categorias' => $categorias,
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(cargarEstadoUsuario($conexion, $id_usuario, $usuario));
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $accion = $data['accion'] ?? '';

        if ($accion === 'crear') {
            $titulo = trim($data['titulo'] ?? '');
            $fecha = trim($data['fecha_asignada'] ?? '');
            $tipo = trim($data['tipo'] ?? '');
            $materiaTexto = trim($data['materia'] ?? '');

            if ($titulo === '' || $fecha === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Título y fecha son obligatorios.']);
                exit();
            }

            $id_categoria = !empty($data['id_categoria'])
                ? (int) $data['id_categoria']
                : resolverCategoriaPorNombre($conexion, $id_usuario, $tipo);

            $id_materia = !empty($data['id_materia'])
                ? (int) $data['id_materia']
                : resolverMateriaPorNombre($conexion, $id_usuario, $materiaTexto);

            $stmtInsert = $conexion->prepare(
                'INSERT INTO tareas (id_usuario, id_materia, id_categoria, titulo, completada, fecha_asignada)
                 VALUES (:id_usuario, :id_materia, :id_categoria, :titulo, 0, :fecha_asignada)'
            );
            $stmtInsert->execute([
                ':id_usuario' => $id_usuario,
                ':id_materia' => $id_materia,
                ':id_categoria' => $id_categoria,
                ':titulo' => mb_substr($titulo, 0, 255),
                ':fecha_asignada' => $fecha,
            ]);

            echo json_encode(cargarEstadoUsuario($conexion, $id_usuario, $usuario));
            exit();
        }

        if ($accion === 'toggle') {
            $id_tarea = filter_var($data['id_tarea'] ?? null, FILTER_VALIDATE_INT);
            $completada = !empty($data['completada']) ? 1 : 0;

            if (!$id_tarea) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'ID de tarea inválido.']);
                exit();
            }

            $stmtUpdate = $conexion->prepare(
                'UPDATE tareas SET completada = :completada WHERE id_tarea = :id_tarea AND id_usuario = :id_usuario'
            );
            $stmtUpdate->execute([
                ':completada' => $completada,
                ':id_tarea' => $id_tarea,
                ':id_usuario' => $id_usuario,
            ]);

            echo json_encode(cargarEstadoUsuario($conexion, $id_usuario, $usuario));
            exit();
        }

        if ($accion === 'eliminar') {
            $id_tarea = filter_var($data['id_tarea'] ?? null, FILTER_VALIDATE_INT);

            if (!$id_tarea) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'ID de tarea inválido.']);
                exit();
            }

            $stmtDelete = $conexion->prepare(
                'DELETE FROM tareas WHERE id_tarea = :id_tarea AND id_usuario = :id_usuario'
            );
            $stmtDelete->execute([
                ':id_tarea' => $id_tarea,
                ':id_usuario' => $id_usuario,
            ]);

            echo json_encode(cargarEstadoUsuario($conexion, $id_usuario, $usuario));
            exit();
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Acción no reconocida.']);
        exit();
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error en la base de datos.']);
}
