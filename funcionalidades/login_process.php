<?php
require_once 'db.php';
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        header("Location: ../login.php?error=Por favor complete todos los campos");
        exit();
    }

    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.password_hash, r.nombre as role_name 
            FROM usuarios u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.username = :username AND u.activo = 1
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role_name'];

            header("Location: ../index.php");
            exit();
        } else {
            header("Location: ../login.php?error=Credenciales incorrectas");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: ../login.php?error=Error del sistema");
        exit();
    }
} else {
    header("Location: ../login.php");
    exit();
}
