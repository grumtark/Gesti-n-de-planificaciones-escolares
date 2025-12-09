<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $carrera_id = $_POST['carrera_id'];
    $docente_id = $_POST['docente_id'];
    $asignatura_id = $_POST['asignatura_id'];

    $redirect_base_url = "../carrera_detalle.php?id=$carrera_id";
    if (isset($_POST['source']) && $_POST['source'] === 'docente_panel') {
        $redirect_base_url = "../docente.php?view=list";
    }
    

    $user_role = $_SESSION['role'];
    if ($user_role === 'docente') {

        $current_user_id = current_user();
        $stmt = $pdo->prepare("SELECT id FROM docentes WHERE usuario_id = :uid");
        $stmt->execute(['uid' => $current_user_id]);
        $current_docente_id = $stmt->fetchColumn();
        

        if ($current_docente_id != $docente_id) {
            header("Location: $redirect_base_url&error=No tiene permiso para cargar planificaciones de esta materia");
            exit();
        }
        

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM docente_asignatura WHERE docente_id = :did AND asignatura_id = :aid");
        $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id]);
        if ($stmt->fetchColumn() == 0) {
            header("Location: $redirect_base_url&error=Usted no está asignado a esta materia");
            exit();
        }
    }

    

    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        header("Location: $redirect_base_url&error=Error al subir el archivo");
        exit();
    }

    $file = $_FILES['archivo'];
    $allowed_types = ['application/pdf'];
    
    if (!in_array($file['type'], $allowed_types)) {
        header("Location: $redirect_base_url&error=Solo se permiten archivos PDF");
        exit();
    }

    $max_size = 5 * 1024 * 1024; // 5 MB
    if ($file['size'] > $max_size) {
        header("Location: $redirect_base_url&error=El archivo excede el tamaño máximo permitido (5MB)");
        exit();
    }


    $upload_dir = '../uploads/planificaciones/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }


    $filename = 'plan_' . $docente_id . '_' . $asignatura_id . '_' . time() . '.pdf';
    $filepath = $upload_dir . $filename;
    $db_path = 'uploads/planificaciones/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        try {

            $stmt = $pdo->prepare("SELECT id FROM planificaciones WHERE docente_id = :did AND asignatura_id = :aid");
            $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id]);
            $existing_plan = $stmt->fetch();

            if ($existing_plan) {

                $stmt = $pdo->prepare("UPDATE planificaciones SET archivo_ruta = :path, fecha_subida = NOW(), estado = 'pendiente' WHERE id = :id");
                $stmt->execute(['path' => $db_path, 'id' => $existing_plan['id']]);
            } else {

                $stmt = $pdo->prepare("INSERT INTO planificaciones (docente_id, asignatura_id, archivo_ruta, estado) VALUES (:did, :aid, :path, 'pendiente')");
                $stmt->execute(['did' => $docente_id, 'aid' => $asignatura_id, 'path' => $db_path]);
            }

            header("Location: $redirect_base_url&msg=Planificación subida exitosamente");

        } catch (PDOException $e) {
            header("Location: $redirect_base_url&error=Error de base de datos: " . $e->getMessage());
        }
    } else {
        header("Location: $redirect_base_url&error=Error al guardar el archivo");
    }
} else {
    header("Location: ../dashboard.php");
}
?>
