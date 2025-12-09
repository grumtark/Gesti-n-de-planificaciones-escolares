<?php
require_once 'funcionalidades/auth.php';
require_once 'funcionalidades/db.php';
require_role('docente');

$usuario_id = current_user();


$stmt = $pdo->prepare("SELECT id FROM docentes WHERE usuario_id = :uid");
$stmt->execute(['uid' => $usuario_id]);
$docente_id = $stmt->fetchColumn();

if (!$docente_id) {
    $docente_id = 0;
}


$stmt = $pdo->prepare("
    SELECT 
        a.id as asignatura_id, 
        a.nombre as asignatura_nombre, 
        c.id as carrera_id,
        c.nombre as carrera_nombre,
        p.id as plan_id,
        p.estado as plan_estado,
        p.descripcion_estado,
        p.archivo_ruta,
        p.fecha_subida
    FROM docente_asignatura da
    JOIN asignaturas a ON da.asignatura_id = a.id
    JOIN carreras c ON a.carrera_id = c.id
    LEFT JOIN planificaciones p ON p.docente_id = da.docente_id AND p.asignatura_id = a.id
    WHERE da.docente_id = :docente_id
    ORDER BY c.nombre, a.nombre
");
$stmt->execute(['docente_id' => $docente_id]);
$asignaturas = $stmt->fetchAll();


$notifications = [];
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
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Docente - Mis Materias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/custom.css" rel="stylesheet">
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand">Panel Docente</a>
            <div class="d-flex">
                <span class="navbar-text me-3 text-white">
                    Bienvenido/a <?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-grid-3x3-gap"></i> Vista de Carreras
                </a>
                <button onclick="location.href='funcionalidades/logout.php'" type="button" class="btn btn-outline-light btn-sm">Cerrar Sesión</button>
            </div>
        </div>
    </nav>


    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 10000; margin-top: 60px;">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $index => $notif): ?>
                <?php
                $isApproved = $notif['estado'] === 'aprobada';
                
                // El anuncio de aprobado reaparecia, con las cookies se evita esto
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

    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h4 class="mb-0 text-primary"><i class="bi bi-journal-bookmark"></i> Mis Materias Asignadas</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['msg'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($_GET['msg']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($_GET['error']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($asignaturas)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-emoji-frown display-4"></i>
                                <p class="mt-3">No tienes materias asignadas todavía.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Carrera</th>
                                            <th>Materia</th>
                                            <th>Estado Planificación</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($asignaturas as $asignatura): ?>
                                            <tr>
                                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($asignatura['carrera_nombre']); ?></span></td>
                                                <td class="fw-bold"><?php echo htmlspecialchars($asignatura['asignatura_nombre']); ?></td>
                                                <td>
                                                    <?php if ($asignatura['plan_estado']): ?>
                                                        <?php
                                                        $badgeClass = 'bg-secondary';
                                                        $statusText = ucfirst($asignatura['plan_estado']);
                                                        if ($asignatura['plan_estado'] === 'aprobado') {
                                                            $badgeClass = 'bg-success';
                                                        } elseif ($asignatura['plan_estado'] === 'pendiente') {
                                                            $badgeClass = 'bg-warning text-dark';
                                                        } elseif ($asignatura['plan_estado'] === 'rechazado') {
                                                            $badgeClass = 'bg-danger';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span>
                                                        <?php if ($asignatura['fecha_subida']): ?>
                                                            <br><small class="text-muted" style="font-size: 0.75rem;">Subido: <?php echo date('d/m/Y', strtotime($asignatura['fecha_subida'])); ?></small>
                                                        <?php endif; ?>
                                                        <?php if (!empty($asignatura['descripcion_estado'])): ?>
                                                            <br><small class="text-muted" style="font-size: 0.75rem;"><strong>Comentario:</strong> <?php echo htmlspecialchars($asignatura['descripcion_estado']); ?></small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-dark border">No entregado</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal<?php echo $asignatura['asignatura_id']; ?>">
                                                        <i class="bi bi-upload"></i> <?php echo $asignatura['plan_estado'] ? 'Resubir' : 'Subir'; ?>
                                                    </button>

                                                    <?php if ($asignatura['archivo_ruta']): ?>
                                                        <a href="<?php echo htmlspecialchars($asignatura['archivo_ruta']); ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Ver archivo actual">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    <?php endif; ?>


                                                    <div class="modal fade" id="uploadModal<?php echo $asignatura['asignatura_id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Subir Planificación - <?php echo htmlspecialchars($asignatura['asignatura_nombre']); ?></h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <form action="funcionalidades/subir_planificacion.php" method="POST" enctype="multipart/form-data">
                                                                    <div class="modal-body">
                                                                        <input type="hidden" name="carrera_id" value="<?php echo $asignatura['carrera_id']; ?>">
                                                                        <input type="hidden" name="docente_id" value="<?php echo $docente_id; ?>">
                                                                        <input type="hidden" name="asignatura_id" value="<?php echo $asignatura['asignatura_id']; ?>">
                                                                        <input type="hidden" name="source" value="docente_panel">

                                                                        <div class="mb-3">
                                                                            <label class="form-label">Seleccionar archivo PDF</label>
                                                                            <input type="file" class="form-control" name="archivo" accept=".pdf" required>
                                                                            <div class="form-text">Solo se permiten archivos PDF.</div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                                        <button type="submit" class="btn btn-primary">Subir Archivo</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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