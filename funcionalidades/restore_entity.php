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
        } elseif ($type === 'docente') {
            $table = 'docentes';
        } else {
            throw new Exception('Tipo de entidad inválido');
        }
        

        $stmt = $pdo->prepare("UPDATE $table SET deleted_at = NULL WHERE id = :id");
        $stmt->execute(['id' => $id]);
        
        header("Location: ../admin/papelera.php?msg=Registro restaurado exitosamente");
    } catch (Exception $e) {
        header("Location: ../admin/papelera.php?error=" . urlencode($e->getMessage()));
    }
} else {
    header("Location: ../admin/papelera.php");
}
?>
