<?php
require_once 'db.php';
require_once 'auth.php';

if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'list') {
        try {
            $sql = "SELECT a.*, c.nombre as carrera_nombre,
                    COUNT(DISTINCT da.docente_id) as docentes_asignados,
                    COUNT(DISTINCT p.id) as planificaciones_cargadas
                    FROM asignaturas a 
                    JOIN carreras c ON a.carrera_id = c.id
                    LEFT JOIN docente_asignatura da ON a.id = da.asignatura_id
                    LEFT JOIN planificaciones p ON a.id = p.asignatura_id
                    WHERE a.deleted_at IS NULL";
            
            if (!empty($_GET['carrera_id'])) {
                $sql .= " AND a.carrera_id = :carrera_id";
            }
            
            $sql .= " GROUP BY a.id, c.nombre ORDER BY c.nombre ASC, a.nombre ASC";
            
            $stmt = $pdo->prepare($sql);
            if (!empty($_GET['carrera_id'])) {
                $stmt->execute(['carrera_id' => $_GET['carrera_id']]);
            } else {
                $stmt->execute();
            }
            
            $asignaturas = $stmt->fetchAll();
            echo json_encode($asignaturas);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
} elseif ($method === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $nombre = trim($_POST['nombre']);
            $carrera_id = $_POST['carrera_id'];
            $anio = $_POST['anio'] ?? 1;
            $carga_horaria_semanal = !empty($_POST['carga_horaria_semanal']) ? $_POST['carga_horaria_semanal'] : null;
            $carga_horaria_total = !empty($_POST['carga_horaria_total']) ? $_POST['carga_horaria_total'] : null;
            
            if (empty($nombre) || empty($carrera_id)) {
                echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios']);
                exit();
            }
            
            $stmt = $pdo->prepare("INSERT INTO asignaturas (nombre, carrera_id, anio, carga_horaria_semanal, carga_horaria_total) VALUES (:nombre, :carrera_id, :anio, :carga_horaria_semanal, :carga_horaria_total)");
            $stmt->execute([
                'nombre' => $nombre, 
                'carrera_id' => $carrera_id,
                'anio' => $anio,
                'carga_horaria_semanal' => $carga_horaria_semanal,
                'carga_horaria_total' => $carga_horaria_total
            ]);
            echo json_encode(['status' => 'success']);

        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $nombre = trim($_POST['nombre']);
            $carrera_id = $_POST['carrera_id'];
            $anio = $_POST['anio'] ?? 1;
            $carga_horaria_semanal = !empty($_POST['carga_horaria_semanal']) ? $_POST['carga_horaria_semanal'] : null;
            $carga_horaria_total = !empty($_POST['carga_horaria_total']) ? $_POST['carga_horaria_total'] : null;
            
            $stmt = $pdo->prepare("UPDATE asignaturas SET nombre = :nombre, carrera_id = :carrera_id, anio = :anio, carga_horaria_semanal = :carga_horaria_semanal, carga_horaria_total = :carga_horaria_total WHERE id = :id");
            $stmt->execute([
                'nombre' => $nombre, 
                'carrera_id' => $carrera_id, 
                'anio' => $anio,
                'carga_horaria_semanal' => $carga_horaria_semanal,
                'carga_horaria_total' => $carga_horaria_total,
                'id' => $id
            ]);
            echo json_encode(['status' => 'success']);

        } elseif ($action === 'delete') {
            $id = $_POST['id'];
            

            try {
                $stmt = $pdo->prepare("UPDATE asignaturas SET deleted_at = NOW() WHERE id = :id");
                $stmt->execute(['id' => $id]);
                echo json_encode(['status' => 'success', 'message' => 'Asignatura eliminada exitosamente']);
            } catch (PDOException $e) {
                echo json_encode(['status' => 'error', 'message' => 'Error al eliminar la asignatura: ' . $e->getMessage()]);
            }
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>
