<?php
// Obtenemos el nombre del archivo actual (ej. "materias.php")
$pagina_actual = basename($_SERVER['PHP_SELF']);
$es_admin = ($_SESSION['usuario_rol'] ?? '') === 'admin';
?>
<!-- Menú lateral -->
<div class="sidebar">
    <h2>TaskManager</h2>
    <a href="index.html" class="nav-item <?php echo ($pagina_actual == 'index.html') ? 'active' : ''; ?>">Inicio</a>
    <a href="formulario_tarea.php" class="nav-item <?php echo ($pagina_actual == 'formulario_tarea.php') ? 'active' : ''; ?>">Tareas</a>
    <a href="#" class="nav-item">Calendario</a>
    <a href="materias.php" class="nav-item <?php echo ($pagina_actual == 'materias.php') ? 'active' : ''; ?>">Materias</a>
    <?php if ($es_admin): ?>
        <a href="usuarios.php" class="nav-item <?php echo ($pagina_actual == 'usuarios.php') ? 'active' : ''; ?>">Usuarios (Admin)</a>
    <?php endif; ?>
    <a href="cambiar_password.php" class="nav-item <?php echo ($pagina_actual == 'cambiar_password.php') ? 'active' : ''; ?>" style="margin-top: auto;">Cambiar Contraseña</a>
    <a href="logout.php" class="nav-item">Cerrar Sesión</a>
</div>