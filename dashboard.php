<?php
require_once 'funcionalidades/auth.php';
require_once 'funcionalidades/db.php';



$stmt = $pdo->query("SELECT * FROM carreras WHERE deleted_at IS NULL ORDER BY nombre ASC");
$carreras = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Carreras</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/custom.css" rel="stylesheet">
    <style>
        .career-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            height: 100%;
        }

        .career-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
        }

        .card-icon {
            font-size: 3rem;
            color: #0d6efd;
        }
    </style>
</head>

<body class="bg-light">

    <header>

        <nav class="navbar navbar-expand-lg navbar-dark bg-dark  mb-4 fixed-top">
            <div class="container">
                <div>

                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="admin.php" class="btn btn-outline-light btn-sm me-2">
                            <i class="bi bi-gear-fill"></i> Panel Administrador
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['role'] === 'docente'): ?>
                        <a href="docente.php" class="btn btn-outline-light btn-sm me-2">
                            <i class="bi bi-mortarboard-fill"></i></i> Panel Docente
                        </a>
                    <?php endif; ?>
                </div>

                <div>
                    <a class="navbar-brand">Sistema de Planificaciones</a>
                </div>
                <div>

                    <span class="navbar-text me-3">
                        Hola, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
                    </span>
                    <a href="funcionalidades/logout.php" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
                </div>
            </div>

        </nav>


    </header>


    <div class="container">
        <?php 

        if ($_SESSION['role'] === 'docente') {
            $user_id = current_user();

            $stmt = $pdo->prepare("SELECT id FROM docentes WHERE usuario_id = :uid");
            $stmt->execute(['uid' => $user_id]);
            $docente_id = $stmt->fetchColumn();

            if ($docente_id) {

                $stmt = $pdo->prepare("
                    SELECT 
                        p.id, 
                        p.estado,
                        p.descripcion_estado,
                        a.nombre as asignatura_nombre, 
                        c.nombre as carrera_nombre, 
                        c.id as carrera_id
                    FROM planificaciones p
                    JOIN asignaturas a ON p.asignatura_id = a.id
                    JOIN carreras c ON a.carrera_id = c.id
                    WHERE p.docente_id = :did 
                    AND p.estado IN ('aprobada', 'rechazada')
                    AND a.deleted_at IS NULL 
                    AND c.deleted_at IS NULL
                    ORDER BY p.fecha_subida DESC
                ");
                $stmt->execute(['did' => $docente_id]);
                $notifications = $stmt->fetchAll();
            }
        }
        ?>


        <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 10000; margin-top: 60px;">
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $index => $notif): ?>
                    <?php
                    $isApproved = $notif['estado'] === 'aprobada';
                    
                    if ($isApproved && isset($_COOKIE['seen_plan_' . $notif['id']])) {
                        continue;
                    }

                    $bgClass = $isApproved ? 'bg-success' : 'bg-danger';
                    $icon = $isApproved ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
                    $title = $isApproved ? 'Planificación Aprobada' : 'Planificación Rechazada';
                    $autoHide = $isApproved ? 'true' : 'false';
                    $delay = $isApproved ? '10000' : '0';
                    ?>
                    <div class="toast" role="alert" aria-live="assertive" aria-atomic="true"
                        data-bs-autohide="<?php echo $autoHide; ?>" data-bs-delay="<?php echo $delay; ?>"
                        id="toast<?php echo $index; ?>">
                        <div class="toast-header <?php echo $bgClass; ?> text-white">
                            <i class="bi <?php echo $icon; ?> me-2"></i>
                            <strong class="me-auto"><?php echo $title; ?></strong>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                        <div class="toast-body">
                            <strong><?php echo htmlspecialchars($notif['asignatura_nombre']); ?></strong>
                            <br>
                            <small class="text-muted"><?php echo htmlspecialchars($notif['carrera_nombre']); ?></small>
                            <?php if (!empty($notif['descripcion_estado'])): ?>
                                <hr class="my-2">
                                <div class="mt-2">
                                    <strong>Comentario:</strong><br>
                                    <span><?php echo htmlspecialchars($notif['descripcion_estado']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!$isApproved): ?>
                                <hr class="my-2">
                                <a href="docente.php" class="btn btn-sm btn-primary w-100">
                                    <i class="bi bi-pencil"></i> Ir a corregir
                                </a>
                            <?php else: ?>
                                <script>
                                    document.cookie = "seen_plan_<?php echo $notif['id']; ?>=1; max-age=31536000; path=/";
                                </script>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>


        <div class="row g-4">
            <?php foreach ($carreras as $carrera): ?>
                <div class="col-md-6 col-lg-4">
                    <a href="carrera_detalle.php?id=<?php echo $carrera['id']; ?>" class="text-decoration-none">
                        <div class="card h-100 shadow-sm rounded-4 career-card border-0">
                            <div class="card-body text-center p-5">
                                <div class="mb-3">
                                    <i class="bi bi-mortarboard card-icon"></i>
                                </div>
                                <h4 class="card-title text-dark fw-bold"><?php echo htmlspecialchars($carrera['nombre']); ?></h4>
                                <p class="card-text text-muted mt-3">
                                    Ver materias y planificaciones
                                </p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toastElements = document.querySelectorAll('.toast');
            toastElements.forEach(function(toastEl) {
                const toast = new bootstrap.Toast(toastEl);
                toast.show();
            });
        });
    </script>
</body>

</html>