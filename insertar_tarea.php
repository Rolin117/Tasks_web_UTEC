<?php
require_once 'helpers/conexion.php';
require_once 'helpers/auth.php';

$usuario_actual = requerirLogin($conexion);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulo = trim($_POST['titulo'] ?? '');
    $fecha_asignada = $_POST['fecha_asignada'] ?? '';
    $id_usuario = (int) $usuario_actual['id_usuario'];

    // Manejar campos que aceptan NULL
    $id_materia = !empty($_POST['id_materia']) ? (int) $_POST['id_materia'] : null;
    $id_categoria = !empty($_POST['id_categoria']) ? (int) $_POST['id_categoria'] : null;

    if (!empty($titulo) && !empty($fecha_asignada) && !empty($id_usuario)) {
        try {
            if ($id_materia !== null) {
                $chkMat = $conexion->prepare('SELECT id_materia FROM materias WHERE id_materia = :id AND id_usuario = :id_usuario LIMIT 1');
                $chkMat->execute([':id' => $id_materia, ':id_usuario' => $id_usuario]);
                if (!$chkMat->fetch()) {
                    $id_materia = null;
                }
            }

            if ($id_categoria !== null) {
                $chkCat = $conexion->prepare('SELECT id_categoria FROM categorias WHERE id_categoria = :id AND id_usuario = :id_usuario LIMIT 1');
                $chkCat->execute([':id' => $id_categoria, ':id_usuario' => $id_usuario]);
                if (!$chkCat->fetch()) {
                    $id_categoria = null;
                }
            }

            $sql = "INSERT INTO tareas (id_usuario, id_materia, id_categoria, titulo, fecha_asignada) 
                    VALUES (:id_usuario, :id_materia, :id_categoria, :titulo, :fecha_asignada)";
            
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_materia' => $id_materia,
                ':id_categoria' => $id_categoria,
                ':titulo' => $titulo,
                ':fecha_asignada' => $fecha_asignada
            ]);
            
            $_SESSION['mensaje'] = "¡Tarea agregada exitosamente!";
            $_SESSION['tipo_mensaje'] = "success";
        } catch (PDOException $e) {
            $_SESSION['mensaje'] = "Error al guardar: " . $e->getMessage();
            $_SESSION['tipo_mensaje'] = "error";
        }
    } else {
        $_SESSION['mensaje'] = "Por favor, completa los campos obligatorios.";
        $_SESSION['tipo_mensaje'] = "error";
    }
    
    // Redirigir de vuelta al formulario
    header("Location: formulario_tarea.php");
    exit();
} else {
    header("Location: formulario_tarea.php");
    exit();
}
?>