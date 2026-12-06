<?php
require_once 'helpers/conexion.php';
require_once 'helpers/auth.php';
require_once 'helpers/datos_academicos.php';

$usuario_actual = requerirLogin($conexion);
$id_usuario = (int) $usuario_actual['id_usuario'];

asegurarCategoriasUsuario($conexion, $id_usuario);

// Procesar acciones de completar/reabrir o eliminar tarea desde el panel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id_tarea = filter_input(INPUT_POST, 'id_tarea', FILTER_VALIDATE_INT);

    if ($id_tarea) {
        try {
            if ($accion === 'toggle') {
                $completada = !empty($_POST['completada']) ? 1 : 0;
                $stmt = $conexion->prepare(
                    'UPDATE tareas SET completada = :completada WHERE id_tarea = :id_tarea AND id_usuario = :id_usuario'
                );
                $stmt->execute([
                    ':completada' => $completada,
                    ':id_tarea' => $id_tarea,
                    ':id_usuario' => $id_usuario,
                ]);
                $_SESSION['mensaje'] = $completada ? 'Tarea marcada como completada.' : 'Tarea marcada como pendiente.';
                $_SESSION['tipo_mensaje'] = 'success';
            } elseif ($accion === 'eliminar') {
                $stmt = $conexion->prepare(
                    'DELETE FROM tareas WHERE id_tarea = :id_tarea AND id_usuario = :id_usuario'
                );
                $stmt->execute([
                    ':id_tarea' => $id_tarea,
                    ':id_usuario' => $id_usuario,
                ]);
                $_SESSION['mensaje'] = 'Tarea eliminada exitosamente.';
                $_SESSION['tipo_mensaje'] = 'success';
            }
        } catch (PDOException $e) {
            $_SESSION['mensaje'] = 'Error al actualizar la tarea.';
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }

    header('Location: formulario_tarea.php');
    exit();
}

// Obtener las materias pertenecientes al usuario actual
$materias = [];
try {
    $sql_materias = 'SELECT id_materia, nombre FROM materias WHERE id_usuario = :id_usuario ORDER BY nombre ASC';
    $stmt_materias = $conexion->prepare($sql_materias);
    $stmt_materias->execute([':id_usuario' => $id_usuario]);
    $materias = $stmt_materias->fetchAll();
} catch (PDOException $e) {
    $error_materias = 'Error al cargar las materias: ' . $e->getMessage();
}

// Obtener las categorías pertenecientes al usuario actual
$categorias = [];
try {
    $sql_categorias = 'SELECT id_categoria, nombre FROM categorias WHERE id_usuario = :id_usuario ORDER BY id_categoria ASC';
    $stmt_categorias = $conexion->prepare($sql_categorias);
    $stmt_categorias->execute([':id_usuario' => $id_usuario]);
    $categorias = $stmt_categorias->fetchAll();
} catch (PDOException $e) {
    $error_categorias = 'Error al cargar las categorías: ' . $e->getMessage();
}

// Obtener todas las tareas del usuario para mostrarlas en el panel
$tareas = [];
try {
    $sql_tareas = 'SELECT t.id_tarea, t.titulo, t.completada, t.fecha_asignada,
                          m.nombre AS materia_nombre, c.nombre AS categoria_nombre
                   FROM tareas t
                   LEFT JOIN materias m ON t.id_materia = m.id_materia
                   LEFT JOIN categorias c ON t.id_categoria = c.id_categoria
                   WHERE t.id_usuario = :id_usuario
                   ORDER BY t.completada ASC, t.fecha_asignada ASC, t.id_tarea DESC';
    $stmt_tareas = $conexion->prepare($sql_tareas);
    $stmt_tareas->execute([':id_usuario' => $id_usuario]);
    $tareas = $stmt_tareas->fetchAll();
} catch (PDOException $e) {
    $error_tareas = 'Error al cargar las tareas: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Tarea - TaskManager</title>
    <link rel="stylesheet" href="css/formularioTarea.css">
    <link rel="stylesheet" href="css/materias.css">
    <style>
        .badge-estado {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .badge-pendiente {
            background-color: #fef3c7;
            color: #92400e;
        }
        .badge-completada {
            background-color: #d1fae5;
            color: #065f46;
        }
        .titulo-completado {
            text-decoration: line-through;
            color: #6b7280;
        }
        .btn-toggle {
            background-color: #dbeafe;
            color: #1d4ed8;
        }
        .btn-toggle:hover {
            background-color: #bfdbfe;
        }
    </style>
</head>
<body>

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Nueva Tarea</h1>
            <p>Agrega una nueva tarea a tu lista. Sesión iniciada como: <strong><?php echo htmlspecialchars($usuario_actual['nombre']); ?></strong></p>
        </div>

        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert <?php echo htmlspecialchars($_SESSION['tipo_mensaje']); ?>">
                <?php echo htmlspecialchars($_SESSION['mensaje']); ?>
            </div>
            <?php
                unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
            ?>
        <?php endif; ?>

        <?php if (isset($error_materias)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error_materias); ?></div>
        <?php endif; ?>

        <?php if (isset($error_categorias)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error_categorias); ?></div>
        <?php endif; ?>

        <?php if (isset($error_tareas)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error_tareas); ?></div>
        <?php endif; ?>

        <div class="card">
            <form action="insertar_tarea.php" method="POST">

                <div class="form-group">
                    <label for="titulo">Título de la tarea *</label>
                    <input type="text" id="titulo" name="titulo" class="form-control" placeholder="Ej. Entregar ensayo de filosofía" required>
                </div>

                <div class="form-group">
                    <label for="fecha_asignada">Fecha de entrega *</label>
                    <input type="date" id="fecha_asignada" name="fecha_asignada" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="id_materia">Materia (Opcional)</label>
                    <select id="id_materia" name="id_materia" class="form-control">
                        <option value="">-- Selecciona una materia --</option>
                        <?php foreach ($materias as $materia): ?>
                            <option value="<?php echo (int) $materia['id_materia']; ?>">
                                <?php echo htmlspecialchars($materia['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoría (Opcional)</label>
                    <select id="id_categoria" name="id_categoria" class="form-control">
                        <option value="">-- Selecciona una categoría --</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo (int) $categoria['id_categoria']; ?>">
                                <?php echo htmlspecialchars($categoria['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Guardar Tarea</button>
            </form>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom: 16px; color: #1f2937;">Mis Tareas (<?php echo count($tareas); ?>)</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Materia</th>
                        <th>Categoría</th>
                        <th>Fecha de entrega</th>
                        <th>Estado</th>
                        <th style="width: 240px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($tareas) > 0): ?>
                        <?php foreach ($tareas as $tarea): ?>
                            <?php $completada = (int) $tarea['completada'] === 1; ?>
                            <tr>
                                <td class="<?php echo $completada ? 'titulo-completado' : ''; ?>">
                                    <?php echo htmlspecialchars($tarea['titulo']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($tarea['materia_nombre'] ?? 'General'); ?></td>
                                <td><?php echo htmlspecialchars($tarea['categoria_nombre'] ?? 'Tarea'); ?></td>
                                <td><?php echo htmlspecialchars($tarea['fecha_asignada']); ?></td>
                                <td>
                                    <span class="badge-estado <?php echo $completada ? 'badge-completada' : 'badge-pendiente'; ?>">
                                        <?php echo $completada ? 'Completada' : 'Pendiente'; ?>
                                    </span>
                                </td>
                                <td>
                                    <form action="formulario_tarea.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="accion" value="toggle">
                                        <input type="hidden" name="id_tarea" value="<?php echo (int) $tarea['id_tarea']; ?>">
                                        <input type="hidden" name="completada" value="<?php echo $completada ? '0' : '1'; ?>">
                                        <button type="submit" class="btn-action btn-toggle">
                                            <?php echo $completada ? 'Reabrir' : 'Completar'; ?>
                                        </button>
                                    </form>

                                    <form action="formulario_tarea.php" method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de eliminar esta tarea?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_tarea" value="<?php echo (int) $tarea['id_tarea']; ?>">
                                        <button type="submit" class="btn-action btn-delete">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #6b7280;">No tienes tareas registradas todavía.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
