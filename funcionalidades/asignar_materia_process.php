<?php
require_once 'db.php';
require_once 'auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $docente_id = $_POST['docente_id'];
    $asignatura_id = $_POST['asignatura_id'];

    try {
        if ($action === 'assign') {

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM docente_asignatura WHERE docente_id = :did AND asignatura_id = :aid");
            $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id]);
            if ($stmt->fetchColumn() > 0) {
                header("Location: ../admin/asignar_materias.php?docente_id=$docente_id&error=La materia ya está asignada a este docente");
                exit();
            }


            $stmt = $pdo->prepare("SELECT COUNT(*) FROM docente_asignatura WHERE asignatura_id = :aid");
            $stmt->execute(['aid' => $asignatura_id]);
            if ($stmt->fetchColumn() > 0) {
                header("Location: ../admin/asignar_materias.php?docente_id=$docente_id&error=La materia ya tiene un docente asignado");
                exit();
            }

            $stmt = $pdo->prepare("INSERT INTO docente_asignatura (docente_id, asignatura_id) VALUES (:did, :aid)");
            $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id]);
            
            header("Location: ../admin/asignar_materias.php?docente_id=$docente_id&msg=Materia asignada exitosamente");

        } elseif ($action === 'unassign') {
            $stmt = $pdo->prepare("DELETE FROM docente_asignatura WHERE docente_id = :did AND asignatura_id = :aid");
            $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id]);
            
            header("Location: ../admin/asignar_materias.php?docente_id=$docente_id&msg=Materia quitada exitosamente");
        }
    } catch (PDOException $e) {
        header("Location: ../admin/asignar_materias.php?docente_id=$docente_id&error=Error: " . $e->getMessage());
    }
} else {
    header("Location: ../admin.php");
}
?>
