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
            $stmt = $pdo->query("SELECT * FROM carreras WHERE deleted_at IS NULL ORDER BY nombre ASC");
            $carreras = $stmt->fetchAll();
            echo json_encode($carreras);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
} elseif ($method === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $nombre = trim($_POST['nombre']);
            if (empty($nombre)) {
                echo json_encode(['status' => 'error', 'message' => 'El nombre es obligatorio']);
                exit();
            }
            
            $stmt = $pdo->prepare("INSERT INTO carreras (nombre) VALUES (:nombre)");
            $stmt->execute(['nombre' => $nombre]);
            echo json_encode(['status' => 'success']);

        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $nombre = trim($_POST['nombre']);
            
            $stmt = $pdo->prepare("UPDATE carreras SET nombre = :nombre WHERE id = :id");
            $stmt->execute(['nombre' => $nombre, 'id' => $id]);
            echo json_encode(['status' => 'success']);

        } elseif ($action === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("UPDATE carreras SET deleted_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'success']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>
