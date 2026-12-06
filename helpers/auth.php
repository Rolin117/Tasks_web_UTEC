<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Obtiene y sincroniza los datos del usuario autenticado desde la base de datos.
 */
function obtenerUsuarioActual(PDO $conexion): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    $stmt = $conexion->prepare(
        'SELECT id_usuario, nombre, correo, rol FROM usuarios WHERE id_usuario = :id LIMIT 1'
    );
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        return null;
    }

    $_SESSION['usuario_id'] = (int) $usuario['id_usuario'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_correo'] = $usuario['correo'];
    $_SESSION['usuario_rol'] = $usuario['rol'];

    return $usuario;
}

/**
 * Verifica que exista una sesión válida y redirige a login.php en caso contrario.
 */
function requerirLogin(PDO $conexion): array
{
    $usuario = obtenerUsuarioActual($conexion);

    if (!$usuario) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('Location: login.php');
        exit();
    }

    return $usuario;
}

/**
 * Verifica que el usuario autenticado tenga rol de administrador.
 */
function requerirAdmin(PDO $conexion): array
{
    $usuario = requerirLogin($conexion);

    if (($usuario['rol'] ?? 'usuario') !== 'admin') {
        $_SESSION['mensaje'] = 'Acceso denegado. Se requieren permisos de administrador.';
        $_SESSION['tipo_mensaje'] = 'error';
        header('Location: formulario_tarea.php');
        exit();
    }

    return $usuario;
}

/**
 * Indica si el usuario en sesión tiene rol administrador.
 */
function esAdmin(): bool
{
    return ($_SESSION['usuario_rol'] ?? '') === 'admin';
}

/**
 * Genera o recupera el token CSRF de la sesión actual.
 */
function generarCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida el token CSRF enviado en una petición POST.
 */
function verificarCsrfToken(?string $token): bool
{
    return !empty($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
