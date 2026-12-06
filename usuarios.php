<?php
require_once 'helpers/conexion.php';
require_once 'helpers/auth.php';

$admin_actual = requerirAdmin($conexion);
$csrf_token = generarCsrfToken();

$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

$modo_form = 'crear';
$form_id = '';
$form_nombre = '';
$form_correo = '';
$form_rol = 'usuario';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCsrfToken($_POST['csrf_token'] ?? '')) {
        $mensaje = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
        $tipo_mensaje = 'error';
    } else {
        $accion = $_POST['accion'] ?? '';
        $id_usuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rol = $_POST['rol'] ?? 'usuario';
        $roles_validos = ['admin', 'usuario'];

        try {
            if ($accion === 'crear') {
                $modo_form = 'crear';
                $form_nombre = $nombre;
                $form_correo = $correo;
                $form_rol = in_array($rol, $roles_validos, true) ? $rol : 'usuario';

                if ($nombre === '' || $correo === '' || $password === '') {
                    $mensaje = 'Completa todos los campos obligatorios para crear el usuario.';
                    $tipo_mensaje = 'error';
                } elseif (mb_strlen($nombre) > 100) {
                    $mensaje = 'El nombre no puede exceder los 100 caracteres.';
                    $tipo_mensaje = 'error';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
                    $mensaje = 'Ingresa un correo electrónico válido.';
                    $tipo_mensaje = 'error';
                } elseif (mb_strlen($password) < 6) {
                    $mensaje = 'La contraseña debe tener al menos 6 caracteres.';
                    $tipo_mensaje = 'error';
                } elseif (!in_array($rol, $roles_validos, true)) {
                    $mensaje = 'El rol seleccionado no es válido.';
                    $tipo_mensaje = 'error';
                } else {
                    $stmtCheck = $conexion->prepare('SELECT id_usuario FROM usuarios WHERE correo = :correo LIMIT 1');
                    $stmtCheck->execute([':correo' => $correo]);

                    if ($stmtCheck->fetch()) {
                        $mensaje = 'Ya existe un usuario registrado con ese correo.';
                        $tipo_mensaje = 'error';
                    } else {
                        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                        $stmtInsert = $conexion->prepare(
                            'INSERT INTO usuarios (nombre, correo, password, rol) VALUES (:nombre, :correo, :password, :rol)'
                        );
                        $stmtInsert->execute([
                            ':nombre' => $nombre,
                            ':correo' => $correo,
                            ':password' => $passwordHash,
                            ':rol' => $rol,
                        ]);

                        $_SESSION['mensaje'] = 'Usuario creado exitosamente.';
                        $_SESSION['tipo_mensaje'] = 'success';
                        header('Location: usuarios.php');
                        exit();
                    }
                }
            } elseif ($accion === 'editar') {
                $modo_form = 'editar';
                $form_id = $id_usuario ?: '';
                $form_nombre = $nombre;
                $form_correo = $correo;
                $form_rol = in_array($rol, $roles_validos, true) ? $rol : 'usuario';

                if (!$id_usuario || $nombre === '' || $correo === '') {
                    $mensaje = 'Completa los campos obligatorios para actualizar el usuario.';
                    $tipo_mensaje = 'error';
                } elseif (mb_strlen($nombre) > 100) {
                    $mensaje = 'El nombre no puede exceder los 100 caracteres.';
                    $tipo_mensaje = 'error';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
                    $mensaje = 'Ingresa un correo electrónico válido.';
                    $tipo_mensaje = 'error';
                } elseif (!in_array($rol, $roles_validos, true)) {
                    $mensaje = 'El rol seleccionado no es válido.';
                    $tipo_mensaje = 'error';
                } elseif ($password !== '' && mb_strlen($password) < 6) {
                    $mensaje = 'Si cambias la contraseña, debe tener al menos 6 caracteres.';
                    $tipo_mensaje = 'error';
                } elseif ($id_usuario === (int) $admin_actual['id_usuario'] && $rol !== 'admin') {
                    $mensaje = 'No puedes quitarte el rol de administrador a tu propia cuenta.';
                    $tipo_mensaje = 'error';
                } else {
                    $stmtExist = $conexion->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario = :id LIMIT 1');
                    $stmtExist->execute([':id' => $id_usuario]);

                    if (!$stmtExist->fetch()) {
                        $mensaje = 'El usuario que intentas editar no existe.';
                        $tipo_mensaje = 'error';
                    } else {
                        $stmtDup = $conexion->prepare(
                            'SELECT id_usuario FROM usuarios WHERE correo = :correo AND id_usuario != :id LIMIT 1'
                        );
                        $stmtDup->execute([':correo' => $correo, ':id' => $id_usuario]);

                        if ($stmtDup->fetch()) {
                            $mensaje = 'Otro usuario ya está utilizando ese correo electrónico.';
                            $tipo_mensaje = 'error';
                        } else {
                            if ($password !== '') {
                                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                                $stmtUpdate = $conexion->prepare(
                                    'UPDATE usuarios SET nombre = :nombre, correo = :correo, password = :password, rol = :rol WHERE id_usuario = :id'
                                );
                                $stmtUpdate->execute([
                                    ':nombre' => $nombre,
                                    ':correo' => $correo,
                                    ':password' => $passwordHash,
                                    ':rol' => $rol,
                                    ':id' => $id_usuario,
                                ]);
                            } else {
                                $stmtUpdate = $conexion->prepare(
                                    'UPDATE usuarios SET nombre = :nombre, correo = :correo, rol = :rol WHERE id_usuario = :id'
                                );
                                $stmtUpdate->execute([
                                    ':nombre' => $nombre,
                                    ':correo' => $correo,
                                    ':rol' => $rol,
                                    ':id' => $id_usuario,
                                ]);
                            }

                            if ($id_usuario === (int) $admin_actual['id_usuario']) {
                                $_SESSION['usuario_nombre'] = $nombre;
                                $_SESSION['usuario_correo'] = $correo;
                            }

                            $_SESSION['mensaje'] = 'Usuario actualizado exitosamente.';
                            $_SESSION['tipo_mensaje'] = 'success';
                            header('Location: usuarios.php');
                            exit();
                        }
                    }
                }
            } elseif ($accion === 'eliminar') {
                if (!$id_usuario) {
                    $mensaje = 'ID de usuario no válido.';
                    $tipo_mensaje = 'error';
                } elseif ($id_usuario === (int) $admin_actual['id_usuario']) {
                    $mensaje = 'No puedes eliminar tu propia cuenta mientras tienes la sesión iniciada.';
                    $tipo_mensaje = 'error';
                } else {
                    $stmtDelete = $conexion->prepare('DELETE FROM usuarios WHERE id_usuario = :id');
                    $stmtDelete->execute([':id' => $id_usuario]);

                    if ($stmtDelete->rowCount() > 0) {
                        $_SESSION['mensaje'] = 'Usuario eliminado exitosamente.';
                        $_SESSION['tipo_mensaje'] = 'success';
                    } else {
                        $_SESSION['mensaje'] = 'El usuario ya no existe.';
                        $_SESSION['tipo_mensaje'] = 'error';
                    }
                    header('Location: usuarios.php');
                    exit();
                }
            }
        } catch (PDOException $e) {
            $mensaje = 'Error en la base de datos al procesar la operación.';
            $tipo_mensaje = 'error';
        }
    }
}

$buscar = trim($_GET['buscar'] ?? '');
$filtro_rol = trim($_GET['rol'] ?? '');
if (!in_array($filtro_rol, ['', 'admin', 'usuario'], true)) {
    $filtro_rol = '';
}

$usuarios = [];
$stats = ['total' => 0, 'admins' => 0, 'estandares' => 0];

try {
    $sqlStats = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN rol = 'admin' THEN 1 ELSE 0 END) AS admins,
                    SUM(CASE WHEN rol = 'usuario' THEN 1 ELSE 0 END) AS estandares
                 FROM usuarios";
    $resStats = $conexion->query($sqlStats)->fetch();
    if ($resStats) {
        $stats['total'] = (int) $resStats['total'];
        $stats['admins'] = (int) ($resStats['admins'] ?? 0);
        $stats['estandares'] = (int) ($resStats['estandares'] ?? 0);
    }

    $condiciones = [];
    $params = [];

    if ($buscar !== '') {
        $condiciones[] = '(nombre LIKE :buscar OR correo LIKE :buscar)';
        $params[':buscar'] = '%' . $buscar . '%';
    }
    if ($filtro_rol !== '') {
        $condiciones[] = 'rol = :rol';
        $params[':rol'] = $filtro_rol;
    }

    $sqlUsuarios = 'SELECT id_usuario, nombre, correo, rol, fecha_registro FROM usuarios';
    if (!empty($condiciones)) {
        $sqlUsuarios .= ' WHERE ' . implode(' AND ', $condiciones);
    }
    $sqlUsuarios .= ' ORDER BY id_usuario DESC';

    $stmtUsuarios = $conexion->prepare($sqlUsuarios);
    $stmtUsuarios->execute($params);
    $usuarios = $stmtUsuarios->fetchAll();
} catch (PDOException $e) {
    $mensaje = 'Error al cargar la lista de usuarios.';
    $tipo_mensaje = 'error';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar Usuarios - TaskManager</title>
    <link rel="stylesheet" href="css/formularioTarea.css">
    <link rel="stylesheet" href="css/materias.css">
    <link rel="stylesheet" href="css/usuarios.css">
</head>
<body>

    <?php include './includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Administración de Usuarios</h1>
            <p>Gestiona los usuarios registrados y sus roles. Sesión de administrador: <strong><?php echo htmlspecialchars($admin_actual['nombre']); ?></strong></p>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert <?php echo htmlspecialchars($tipo_mensaje); ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-value"><?php echo $stats['total']; ?></span>
                <span class="stat-label">Usuarios totales</span>
            </div>
            <div class="stat-card stat-admin">
                <span class="stat-value"><?php echo $stats['admins']; ?></span>
                <span class="stat-label">Administradores</span>
            </div>
            <div class="stat-card stat-user">
                <span class="stat-value"><?php echo $stats['estandares']; ?></span>
                <span class="stat-label">Usuarios estándar</span>
            </div>
        </div>

        <div class="card card-full">
            <h3 class="card-title" id="tituloFormulario">
                <?php echo $modo_form === 'editar' ? 'Editar Usuario' : 'Registrar Nuevo Usuario'; ?>
            </h3>

            <form action="usuarios.php" method="POST" id="formUsuario">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="accion" id="accion" value="<?php echo htmlspecialchars($modo_form); ?>">
                <input type="hidden" name="id_usuario" id="id_usuario" value="<?php echo htmlspecialchars((string) $form_id); ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre">Nombre completo *</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" maxlength="100" required
                               placeholder="Ej. María López"
                               value="<?php echo htmlspecialchars($form_nombre); ?>">
                    </div>

                    <div class="form-group">
                        <label for="correo">Correo electrónico *</label>
                        <input type="email" id="correo" name="correo" class="form-control" maxlength="150" required
                               placeholder="usuario@correo.com"
                               value="<?php echo htmlspecialchars($form_correo); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password" id="labelPassword">
                            <?php echo $modo_form === 'editar' ? 'Nueva contraseña (opcional)' : 'Contraseña *'; ?>
                        </label>
                        <input type="password" id="password" name="password" class="form-control" minlength="6"
                               <?php echo $modo_form === 'editar' ? '' : 'required'; ?>
                               placeholder="<?php echo $modo_form === 'editar' ? 'Dejar vacío para mantener la actual' : 'Mínimo 6 caracteres'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="rol">Rol *</label>
                        <select id="rol" name="rol" class="form-control" required>
                            <option value="usuario" <?php echo $form_rol === 'usuario' ? 'selected' : ''; ?>>Usuario</option>
                            <option value="admin" <?php echo $form_rol === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" id="btnSubmit" class="btn-submit">
                        <?php echo $modo_form === 'editar' ? 'Actualizar Usuario' : 'Crear Usuario'; ?>
                    </button>
                    <button type="button" id="btnCancelar" class="btn-cancel"
                            style="display: <?php echo $modo_form === 'editar' ? 'inline-block' : 'none'; ?>;">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="toolbar">
                <h3>Usuarios Registrados (<?php echo count($usuarios); ?>)</h3>
                <form action="usuarios.php" method="GET" class="filter-form">
                    <input type="text" name="buscar" class="form-control" placeholder="Buscar por nombre o correo..."
                           value="<?php echo htmlspecialchars($buscar); ?>">
                    <select name="rol" class="form-control">
                        <option value="">Todos los roles</option>
                        <option value="admin" <?php echo $filtro_rol === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                        <option value="usuario" <?php echo $filtro_rol === 'usuario' ? 'selected' : ''; ?>>Usuario</option>
                    </select>
                    <button type="submit" class="btn-filter">Filtrar</button>
                    <?php if ($buscar !== '' || $filtro_rol !== ''): ?>
                        <a href="usuarios.php" class="btn-reset">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Fecha de registro</th>
                            <th style="width: 210px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usuarios) > 0): ?>
                            <?php foreach ($usuarios as $usuario): ?>
                                <?php $es_actual = ((int) $usuario['id_usuario'] === (int) $admin_actual['id_usuario']); ?>
                                <tr>
                                    <td>#<?php echo (int) $usuario['id_usuario']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($usuario['nombre']); ?>
                                        <?php if ($es_actual): ?>
                                            <span class="badge badge-self">Tú</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $usuario['rol'] === 'admin' ? 'badge-admin' : 'badge-usuario'; ?>">
                                            <?php echo htmlspecialchars($usuario['rol']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $fecha = $usuario['fecha_registro'] ? strtotime($usuario['fecha_registro']) : false;
                                        echo $fecha ? date('d/m/Y H:i', $fecha) : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <button type="button"
                                                class="btn-action btn-edit btn-editar-usuario"
                                                data-id="<?php echo (int) $usuario['id_usuario']; ?>"
                                                data-nombre="<?php echo htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-correo="<?php echo htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-rol="<?php echo htmlspecialchars($usuario['rol'], ENT_QUOTES, 'UTF-8'); ?>">
                                            Editar
                                        </button>

                                        <?php if (!$es_actual): ?>
                                            <form action="usuarios.php" method="POST" style="display:inline;"
                                                  onsubmit="return confirm('¿Estás seguro de eliminar a este usuario? También se eliminarán sus tareas, materias y categorías.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id_usuario" value="<?php echo (int) $usuario['id_usuario']; ?>">
                                                <button type="submit" class="btn-action btn-delete">Eliminar</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Sesión activa</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #6b7280;">No se encontraron usuarios registrados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const formTitulo = document.getElementById('tituloFormulario');
        const inputAccion = document.getElementById('accion');
        const inputId = document.getElementById('id_usuario');
        const inputNombre = document.getElementById('nombre');
        const inputCorreo = document.getElementById('correo');
        const inputPassword = document.getElementById('password');
        const labelPassword = document.getElementById('labelPassword');
        const selectRol = document.getElementById('rol');
        const btnSubmit = document.getElementById('btnSubmit');
        const btnCancelar = document.getElementById('btnCancelar');

        document.querySelectorAll('.btn-editar-usuario').forEach(function (btn) {
            btn.addEventListener('click', function () {
                formTitulo.textContent = 'Editar Usuario';
                inputAccion.value = 'editar';
                inputId.value = this.dataset.id;
                inputNombre.value = this.dataset.nombre;
                inputCorreo.value = this.dataset.correo;
                selectRol.value = this.dataset.rol;

                inputPassword.value = '';
                inputPassword.required = false;
                inputPassword.placeholder = 'Dejar vacío para mantener la actual';
                labelPassword.textContent = 'Nueva contraseña (opcional)';

                btnSubmit.textContent = 'Actualizar Usuario';
                btnCancelar.style.display = 'inline-block';

                window.scrollTo({ top: 0, behavior: 'smooth' });
                inputNombre.focus();
            });
        });

        btnCancelar.addEventListener('click', function () {
            formTitulo.textContent = 'Registrar Nuevo Usuario';
            inputAccion.value = 'crear';
            inputId.value = '';
            inputNombre.value = '';
            inputCorreo.value = '';
            inputPassword.value = '';
            inputPassword.required = true;
            inputPassword.placeholder = 'Mínimo 6 caracteres';
            labelPassword.textContent = 'Contraseña *';
            selectRol.value = 'usuario';

            btnSubmit.textContent = 'Crear Usuario';
            this.style.display = 'none';
        });
    </script>
</body>
</html>
