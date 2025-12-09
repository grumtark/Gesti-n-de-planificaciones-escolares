<?php
require_once 'db.php';
require_once 'auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];

    try {
        if ($action === 'create') {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $role_id = $_POST['role_id'];


            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username");
            $stmt->execute(['username' => $username]);
            if ($stmt->fetchColumn() > 0) {
                header("Location: ../admin/usuario_form.php?error=El nombre de usuario ya existe");
                exit();
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role_id) VALUES (:username, :pass, :role)");
            $stmt->execute(['username' => $username, 'pass' => $password_hash, 'role' => $role_id]);
            
            header("Location: ../admin.php?section=usuarios&msg=Usuario creado exitosamente");

        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $role_id = $_POST['role_id'];


            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE username = :username AND id != :id");
            $stmt->execute(['username' => $username, 'id' => $id]);
            if ($stmt->fetchColumn() > 0) {
                header("Location: ../admin/usuario_form.php?id=$id&error=El nombre de usuario ya existe");
                exit();
            }

            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET username = :username, password_hash = :pass, role_id = :role WHERE id = :id");
                $stmt->execute(['username' => $username, 'pass' => $password_hash, 'role' => $role_id, 'id' => $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET username = :username, role_id = :role WHERE id = :id");
                $stmt->execute(['username' => $username, 'role' => $role_id, 'id' => $id]);
            }

            header("Location: ../admin.php?section=usuarios&msg=Usuario actualizado exitosamente");

        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $current_status = $_POST['current_status'];
            $new_status = $current_status ? 0 : 1;

            if ($id == $_SESSION['user_id']) {
                header("Location: ../admin.php?section=usuarios&error=No puedes desactivar tu propia cuenta");
                exit();
            }

            $stmt = $pdo->prepare("UPDATE usuarios SET activo = :status WHERE id = :id");
            $stmt->execute(['status' => $new_status, 'id' => $id]);
            
            $msg = $new_status ? "Usuario activado" : "Usuario desactivado";
            header("Location: ../admin.php?section=usuarios&msg=$msg");
        }

    } catch (PDOException $e) {
        header("Location: ../admin.php?section=usuarios&error=Error de base de datos: " . $e->getMessage());
    }
} else {
    header("Location: ../admin.php");
}
?>
