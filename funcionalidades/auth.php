<?php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

function require_role($role_name) {
    require_login();
    if ($_SESSION['role'] !== $role_name) {
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin.php");
        } else {
            header("Location: docente.php");
        }
        exit();
    }
}

function current_user() {
    return $_SESSION['user_id'] ?? null;
}
?>
