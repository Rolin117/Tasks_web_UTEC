<?php

/**
 * Asegura que el usuario tenga las categorías predeterminadas registradas.
 */
function asegurarCategoriasUsuario(PDO $conexion, int $id_usuario): void
{
    $stmtCheck = $conexion->prepare('SELECT COUNT(*) FROM categorias WHERE id_usuario = :id_usuario');
    $stmtCheck->execute([':id_usuario' => $id_usuario]);

    if ((int) $stmtCheck->fetchColumn() > 0) {
        return;
    }

    $predeterminadas = ['Tarea', 'Actividad', 'Proyecto', 'Laboratorio', 'Examen'];
    $stmtInsert = $conexion->prepare('INSERT INTO categorias (id_usuario, nombre) VALUES (:id_usuario, :nombre)');

    foreach ($predeterminadas as $nombre) {
        $stmtInsert->execute([
            ':id_usuario' => $id_usuario,
            ':nombre' => $nombre,
        ]);
    }
}

/**
 * Busca o crea una categoría por nombre para el usuario.
 */
function resolverCategoriaPorNombre(PDO $conexion, int $id_usuario, string $nombre): ?int
{
    $nombre = trim($nombre);
    if ($nombre === '') {
        return null;
    }

    $stmt = $conexion->prepare(
        'SELECT id_categoria FROM categorias WHERE id_usuario = :id_usuario AND LOWER(nombre) = LOWER(:nombre) LIMIT 1'
    );
    $stmt->execute([':id_usuario' => $id_usuario, ':nombre' => $nombre]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $stmtInsert = $conexion->prepare('INSERT INTO categorias (id_usuario, nombre) VALUES (:id_usuario, :nombre)');
    $stmtInsert->execute([':id_usuario' => $id_usuario, ':nombre' => mb_substr($nombre, 0, 50)]);
    return (int) $conexion->lastInsertId();
}

/**
 * Busca o crea una materia por nombre para el usuario.
 */
function resolverMateriaPorNombre(PDO $conexion, int $id_usuario, string $nombre): ?int
{
    $nombre = trim($nombre);
    if ($nombre === '' || strcasecmp($nombre, 'General') === 0) {
        return null;
    }

    $stmt = $conexion->prepare(
        'SELECT id_materia FROM materias WHERE id_usuario = :id_usuario AND LOWER(nombre) = LOWER(:nombre) LIMIT 1'
    );
    $stmt->execute([':id_usuario' => $id_usuario, ':nombre' => $nombre]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $stmtInsert = $conexion->prepare(
        'INSERT INTO materias (id_usuario, nombre, color_hex) VALUES (:id_usuario, :nombre, :color_hex)'
    );
    $stmtInsert->execute([
        ':id_usuario' => $id_usuario,
        ':nombre' => mb_substr($nombre, 0, 100),
        ':color_hex' => '#CCCCCC',
    ]);
    return (int) $conexion->lastInsertId();
}
