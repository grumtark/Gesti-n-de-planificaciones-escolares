<?php
require_once 'db.php';
require_once 'auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];

    try {
        if ($action === 'create') {
            $nombre = trim($_POST['nombre']);
            $apellido = trim($_POST['apellido']);
            $email = trim($_POST['email']);
            $telefono = trim($_POST['telefono']);
            $user_option = $_POST['user_option'] ?? 'none';
            $existing_user_id = $_POST['existing_user_id'] ?? null;

            $pdo->beginTransaction();

            $usuario_id = null;
            
            if ($user_option === 'create') {

                $base_username = strtolower($nombre . '.' . $apellido);
                $username = $base_username;
                $counter = 1;


                while (true) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username");
                    $stmt->execute(['username' => $username]);
                    if ($stmt->fetchColumn() == 0) break;
                    $username = $base_username . $counter++;
                }

                $password_hash = password_hash('123456', PASSWORD_DEFAULT);
                

                $stmt = $pdo->prepare("SELECT id FROM roles WHERE nombre = 'docente'");
                $stmt->execute();
                $role_id = $stmt->fetchColumn();

                $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role_id) VALUES (:username, :pass, :role)");
                $stmt->execute(['username' => $username, 'pass' => $password_hash, 'role' => $role_id]);
                $usuario_id = $pdo->lastInsertId();
            
            } elseif ($user_option === 'existing' && !empty($existing_user_id)) {
                $usuario_id = $existing_user_id;
            }

            $stmt = $pdo->prepare("INSERT INTO docentes (nombre, apellido, email, telefono, usuario_id) VALUES (:nombre, :apellido, :email, :telefono, :usuario_id)");
            $stmt->execute([
                'nombre' => $nombre,
                'apellido' => $apellido,
                'email' => $email,
                'telefono' => $telefono,
                'usuario_id' => $usuario_id
            ]);

            $pdo->commit();
            header("Location: ../admin.php?section=docentes&msg=Docente creado exitosamente");

        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $nombre = trim($_POST['nombre']);
            $apellido = trim($_POST['apellido']);
            $email = trim($_POST['email']);
            $telefono = trim($_POST['telefono']);

            $stmt = $pdo->prepare("UPDATE docentes SET nombre = :nombre, apellido = :apellido, email = :email, telefono = :telefono WHERE id = :id");
            $stmt->execute([
                'nombre' => $nombre,
                'apellido' => $apellido,
                'email' => $email,
                'telefono' => $telefono,
                'id' => $id
            ]);

            header("Location: ../admin.php?section=docentes&msg=Docente actualizado exitosamente");

        } elseif ($action === 'delete') {
            $id = $_POST['id'];
            

            $stmt = $pdo->prepare("UPDATE docentes SET deleted_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $id]);

            header("Location: ../admin.php?section=docentes&msg=Docente eliminado exitosamente");
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: ../admin.php?section=docentes&error=Error: " . $e->getMessage());
    }
} else {
    header("Location: ../admin.php");
}
?>
