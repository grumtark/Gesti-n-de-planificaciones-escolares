<?php
require_once 'funcionalidades/auth.php';

if (is_logged_in()) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
    } elseif($_SESSION['role'] === 'docente') {
        header("Location: docente.php");
    }
} else {
    header("Location: login.php");
}
exit();
?>
