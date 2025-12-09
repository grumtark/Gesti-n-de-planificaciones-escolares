<?php
require_once 'db.php';
require_once 'auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $type = $_POST['type'];
    
    try {
        $table = '';
        if ($type === 'carrera') {
            $table = 'carreras';
        } elseif ($type === 'asignatura') {
            $table = 'asignaturas';
            // Borrado en cascada
            $pdo->prepare("DELETE FROM planificaciones WHERE asignatura_id = :id")->execute(['id' => $id]);
            $pdo->prepare("DELETE FROM docente_asignatura WHERE asignatura_id = :id")->execute(['id' => $id]);
        } elseif ($type === 'docente') {
            $table = 'docentes';
        } else {
            throw new Exception('Tipo de entidad inválido');
        }
        

        $stmt = $pdo->prepare("DELETE FROM $table WHERE id = :id AND deleted_at IS NOT NULL");
        $stmt->execute(['id' => $id]);
        
        if ($stmt->rowCount() > 0) {
            header("Location: ../admin/papelera.php?msg=Registro eliminado permanentemente");
        } else {
            header("Location: ../admin/papelera.php?error=No se pudo eliminar el registro");
        }
    } catch (PDOException $e) {

        if ($e->getCode() == '23000') {
            header("Location: ../admin/papelera.php?error=No se puede eliminar porque tiene dependencias asociadas");
        } else {
            header("Location: ../admin/papelera.php?error=" . urlencode($e->getMessage()));
        }
    } catch (Exception $e) {
        header("Location: ../admin/papelera.php?error=" . urlencode($e->getMessage()));
    }
} else {
    header("Location: ../admin/papelera.php");
}
?>
