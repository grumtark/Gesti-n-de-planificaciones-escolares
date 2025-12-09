<?php
require_once 'funcionalidades/auth.php';
require_role('admin');

$section = $_GET['section'] ?? 'usuarios';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Planificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
       h2 {
           font-weight: bold;
        }
        
    </style>

</head>

<body style="background: linear-gradient(135deg, #7497c3db 0%, #5a4ba2 100%); height:100vh" >
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <div>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <a href="admin/papelera.php" class="btn btn-outline-warning btn-sm me-2" title="Ver registros eliminados">
                        <i class="bi bi-trash"></i> Papelera
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                        <i class="bi bi-grid-3x3-gap"></i> Vista de Carreras
                    </a>
                </div>
                <div>
                    <a class="navbar-brand">Panel Administrador</a>
                </div>
                <div>

                    <span class="navbar-text me-3">
                        Hola, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
                    </span>
                    <a href="funcionalidades/logout.php" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
                </div>
            </div>

        </nav>
        <nav class="navbar navbar-expand-lg navbar-dark bg-secondary mb-4">
            <div class="container">

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $section === 'usuarios' ? 'active' : ''; ?>" href="?section=usuarios">Usuarios</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $section === 'carreras' ? 'active' : ''; ?>" href="?section=carreras">Carreras</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $section === 'asignaturas' ? 'active' : ''; ?>" href="?section=asignaturas">Asignaturas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $section === 'docentes' ? 'active' : ''; ?>" href="?section=docentes">Docentes</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $section === 'planificaciones' ? 'active' : ''; ?>" href="?section=planificaciones">Planificaciones</a>
                        </li>
                    </ul>

                </div>
            </div>
        </nav>
    </header>


    <div class="container">
        <?php
        switch ($section) {
            case 'usuarios':
                include 'admin/usuarios_list.php';
                break;
            case 'carreras':
                include 'admin/carreras_list.php';
                break;
            case 'asignaturas':
                include 'admin/asignaturas_list.php';
                break;
            case 'docentes':
                include 'admin/docentes_list.php';
                break;
            case 'planificaciones':
                include 'admin/reportes.php';
                break;
            default:
                echo "<h2>Sección no encontrada</h2>";
                break;
        }
        ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($section === 'carreras'): ?>
        <script src="js/admin_carreras.js"></script>
    <?php elseif ($section === 'asignaturas'): ?>
        <script src="js/admin_asignaturas.js"></script>
    <?php endif; ?>
</body>

</html>