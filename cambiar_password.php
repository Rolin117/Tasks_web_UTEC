<?php
require_once 'helpers/conexion.php';
require_once 'helpers/auth.php';

$usuario_actual = requerirLogin($conexion);
$csrf_token = generarCsrfToken();

$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCsrfToken($_POST['csrf_token'] ?? '')) {
        $mensaje = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
        $tipo_mensaje = 'error';
    } else {
        $password_actual = trim($_POST['password_actual'] ?? '');
        $password_nueva = trim($_POST['password_nueva'] ?? '');
        $password_confirmar = trim($_POST['password_confirmar'] ?? '');

        if ($password_actual === '' || $password_nueva === '' || $password_confirmar === '') {
            $mensaje = 'Por favor, completa todos los campos.';
            $tipo_mensaje = 'error';
        } elseif (mb_strlen($password_nueva) < 6) {
            $mensaje = 'La nueva contraseña debe tener al menos 6 caracteres.';
            $tipo_mensaje = 'error';
        } elseif ($password_nueva !== $password_confirmar) {
            $mensaje = 'La nueva contraseña y su confirmación no coinciden.';
            $tipo_mensaje = 'error';
        } elseif ($password_actual === $password_nueva) {
            $mensaje = 'La nueva contraseña debe ser diferente a la contraseña actual.';
            $tipo_mensaje = 'error';
        } else {
            try {
                $stmt = $conexion->prepare('SELECT password FROM usuarios WHERE id_usuario = :id LIMIT 1');
                $stmt->execute([':id' => $usuario_actual['id_usuario']]);
                $fila = $stmt->fetch();

                $password_valida = $fila && (
                    $password_actual === $fila['password'] ||
                    password_verify($password_actual, $fila['password'])
                );

                if (!$password_valida) {
                    $mensaje = 'La contraseña actual es incorrecta.';
                    $tipo_mensaje = 'error';
                } else {
                    $nuevo_hash = password_hash($password_nueva, PASSWORD_BCRYPT);
                    $stmtUpdate = $conexion->prepare('UPDATE usuarios SET password = :password WHERE id_usuario = :id');
                    $stmtUpdate->execute([
                        ':password' => $nuevo_hash,
                        ':id' => $usuario_actual['id_usuario'],
                    ]);

                    $_SESSION['mensaje'] = '¡Contraseña actualizada exitosamente!';
                    $_SESSION['tipo_mensaje'] = 'success';
                    header('Location: cambiar_password.php');
                    exit();
                }
            } catch (PDOException $e) {
                $mensaje = 'Ocurrió un error al actualizar la contraseña.';
                $tipo_mensaje = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Contraseña - TaskManager</title>
    <link rel="stylesheet" href="css/formularioTarea.css">
</head>
<body>

    <?php include './includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Cambiar Contraseña</h1>
            <p>
                Actualiza tu clave de acceso. Sesión iniciada como:
                <strong><?php echo htmlspecialchars($usuario_actual['nombre']); ?></strong>
                (<?php echo htmlspecialchars($usuario_actual['correo']); ?>)
            </p>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert <?php echo htmlspecialchars($tipo_mensaje); ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form action="cambiar_password.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                <div class="form-group">
                    <label for="password_actual">Contraseña actual *</label>
                    <input type="password" id="password_actual" name="password_actual" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="password_nueva">Nueva contraseña *</label>
                    <input type="password" id="password_nueva" name="password_nueva" class="form-control" minlength="6" placeholder="Mínimo 6 caracteres" required>
                </div>

                <div class="form-group">
                    <label for="password_confirmar">Confirmar nueva contraseña *</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" class="form-control" minlength="6" placeholder="Repite la nueva contraseña" required>
                </div>

                <button type="submit" class="btn-submit">Actualizar Contraseña</button>
            </form>
        </div>
    </div>

</body>
</html>
