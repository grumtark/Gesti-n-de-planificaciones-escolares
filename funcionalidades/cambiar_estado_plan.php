<?php
require_once 'db.php';
require_once 'auth.php';
require_role('admin');
 //Esto procesa los cambios de estado de las planificaciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $estado = $_POST['estado'];
    $descripcion_estado = $_POST['descripcion_estado'] ?? null;

    if (empty($id) || empty($estado)) {
        header("Location: ../admin.php?section=planificaciones&error=Datos incompletos");
        exit();
    }

    if (!in_array($estado, ['aprobada', 'rechazada', 'pendiente'])) {
        header("Location: ../admin.php?section=planificaciones&error=Estado inválido");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE planificaciones SET estado = :estado, descripcion_estado = :descripcion WHERE id = :id");
        $stmt->execute([
            'estado' => $estado, 
            'descripcion' => $descripcion_estado,
            'id' => $id
        ]);

        header("Location: ../admin.php?section=planificaciones&msg=Estado actualizado correctamente");
    } catch (PDOException $e) {
        header("Location: ../admin.php?section=planificaciones&error=Error de base de datos: " . $e->getMessage());
    }
} else {
    header("Location: ../admin.php?section=planificaciones");
}
?>
