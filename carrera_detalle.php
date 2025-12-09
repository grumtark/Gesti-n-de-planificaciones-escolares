<?php
require_once 'funcionalidades/auth.php';
require_once 'funcionalidades/db.php';
require_login();

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$carrera_id = $_GET['id'];
$user_role = $_SESSION['role'];
$current_user_id = current_user();


$current_docente_id = null;
if ($user_role === 'docente') {
    $stmt = $pdo->prepare("SELECT id FROM docentes WHERE usuario_id = :uid");
    $stmt->execute(['uid' => $current_user_id]);
    $current_docente_id = $stmt->fetchColumn();
}


$stmt = $pdo->prepare("SELECT * FROM carreras WHERE id = :id AND deleted_at IS NULL");
$stmt->execute(['id' => $carrera_id]);
$carrera = $stmt->fetch();

if (!$carrera) {
    header("Location: dashboard.php");
    exit();
}


$sql = "
    SELECT 
        a.id as asignatura_id, 
        a.nombre as asignatura_nombre,
        a.anio,
        a.carga_horaria_semanal,
        a.carga_horaria_total,
        d.id as docente_id,
        d.nombre as docente_nombre, 
        d.apellido as docente_apellido,
        p.id as plan_id,
        p.estado as plan_estado,
        p.descripcion_estado,
        p.archivo_ruta
    FROM asignaturas a
    LEFT JOIN docente_asignatura da ON a.id = da.asignatura_id
    LEFT JOIN docentes d ON da.docente_id = d.id AND d.deleted_at IS NULL
    LEFT JOIN planificaciones p ON p.asignatura_id = a.id AND p.docente_id = d.id
    WHERE a.carrera_id = :carrera_id AND a.deleted_at IS NULL
    ORDER BY a.nombre ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute(['carrera_id' => $carrera_id]);
$asignaturas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($carrera['nombre']); ?> - Materias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/custom.css" rel="stylesheet">

</head>

<body class="bg-light" style="display: block; padding-top: 0; height: auto;">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">

        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-arrow-left"></i> Volver al Dashboard</a>
            <span class="navbar-text text-white">
                <?php echo htmlspecialchars($carrera['nombre']); ?>
            </span>
        </div>
    </nav>

    <div class="container" style="padding-top: 150px;">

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

        <?php

        $asignaturas_by_year = [
            1 => [],
            2 => [],
            3 => []
        ];
        foreach ($asignaturas as $asignatura) {
            $anio = $asignatura['anio'] ?? 1;
            $asignaturas_by_year[$anio][] = $asignatura;
        }
        ?>


        <div class="row mb-4">
            <div class="col-md-4">
                <label for="yearFilter" class="form-label fw-bold">Filtrar por año:</label>
                <select id="yearFilter" class="form-select">
                    <option value="all">Todos los años</option>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <?php if (!empty($asignaturas_by_year[$i])): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?>º Año</option>
                        <?php endif; ?>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <?php for ($anio = 1; $anio <= 3; $anio++): ?>
            <?php if (!empty($asignaturas_by_year[$anio])): ?>
                <div class="year-section" data-year="<?php echo $anio; ?>">
                    <h3 class="mb-4 border-bottom pb-2 text-dark">
                        <?php echo $anio; ?>º Año
                    </h3>
                    <div class="row g-4 mb-5">
                        <?php foreach ($asignaturas_by_year[$anio] as $asignatura): ?>
                            <?php
                            $has_plan = !empty($asignatura['plan_id']);
                            $is_assigned_teacher = ($user_role === 'docente' && $current_docente_id == $asignatura['docente_id']);
                            $can_upload = ($user_role === 'admin') || $is_assigned_teacher;
                            ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 shadow-sm rounded-4 border-0">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h5 class="card-title fw-bold text-primary mb-0">
                                                <?php echo htmlspecialchars($asignatura['asignatura_nombre']); ?>
                                            </h5>
                                            <?php if ($has_plan): ?>
                                                <i class="bi bi-check-circle-fill text-success fs-4" title="Planificación Cargada"></i>
                                            <?php else: ?>
                                                <i class="bi bi-exclamation-circle text-muted fs-4" title="Sin Planificación"></i>
                                            <?php endif; ?>
                                        </div>

                                        <p class="card-text text-muted mb-2">
                                            <i class="bi bi-person-badge"></i>
                                            <?php
                                            if ($asignatura['docente_nombre']) {
                                                echo htmlspecialchars($asignatura['docente_apellido'] . ', ' . $asignatura['docente_nombre']);
                                            } else {
                                                echo '<span class="text-danger">Sin Docente Asignado</span>';
                                            }
                                            ?>
                                        </p>

                                        <?php if ($asignatura['carga_horaria_semanal'] || $asignatura['carga_horaria_total']): ?>
                                            <div class="mb-2 small text-muted">
                                                <?php if ($asignatura['carga_horaria_semanal']): ?>
                                                    <span class="me-2"><i class="bi bi-clock"></i> <?php echo $asignatura['carga_horaria_semanal']; ?> hs/sem</span>
                                                <?php endif; ?>
                                                <?php if ($asignatura['carga_horaria_total']): ?>
                                                    <span><i class="bi bi-calendar-check"></i> <?php echo $asignatura['carga_horaria_total']; ?> hs total</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($has_plan): ?>
                                            <div class="mb-3">
                                                <span class="badge <?php echo $asignatura['plan_estado'] === 'aprobada' ? 'bg-success' : ($asignatura['plan_estado'] === 'rechazada' ? 'bg-danger' : 'bg-warning text-dark'); ?>">
                                                    <?php echo ucfirst($asignatura['plan_estado']); ?>
                                                </span>
                                                <?php if (!empty($asignatura['descripcion_estado'])): ?>
                                                    <div class="mt-2 small">
                                                        <strong>Comentario:</strong><br>
                                                        <span class="text-muted"><?php echo htmlspecialchars($asignatura['descripcion_estado']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="d-grid gap-2">
                                            <?php if ($has_plan): ?>
                                                <a href="<?php echo htmlspecialchars($asignatura['archivo_ruta']); ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill">
                                                    <i class="bi bi-eye"></i> Ver Planificación
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($can_upload): ?>
                                                <button type="button" class="btn btn-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#uploadModal<?php echo $asignatura['asignatura_id']; ?>">
                                                    <i class="bi bi-upload"></i> <?php echo $has_plan ? 'Actualizar Plan' : 'Cargar Plan'; ?>
                                                </button>


                                                <div class="modal fade" id="uploadModal<?php echo $asignatura['asignatura_id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Cargar Planificación</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="funcionalidades/subir_planificacion.php" method="POST" enctype="multipart/form-data">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="carrera_id" value="<?php echo $carrera_id; ?>">
                                                                    <input type="hidden" name="asignatura_id" value="<?php echo $asignatura['asignatura_id']; ?>">
                                                                    <input type="hidden" name="docente_id" value="<?php echo $asignatura['docente_id']; ?>">

                                                                    <?php if (!$asignatura['docente_id']): ?>
                                                                        <div class="alert alert-warning">
                                                                            No hay docente asignado a esta materia. Primero asigne un docente desde el panel de administrador.
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <div class="mb-3">
                                                                            <label class="form-label">Seleccionar archivo PDF</label>
                                                                            <input type="file" class="form-control" name="archivo" accept=".pdf" required>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                                    <?php if ($asignatura['docente_id']): ?>
                                                                        <button type="submit" class="btn btn-primary">Subir</button>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('yearFilter').addEventListener('change', function() {
            const selectedYear = this.value;
            const yearSections = document.querySelectorAll('.year-section');

            yearSections.forEach(function(section) {
                if (selectedYear === 'all') {
                    section.style.display = 'block';
                } else {
                    if (section.getAttribute('data-year') === selectedYear) {
                        section.style.display = 'block';
                    } else {
                        section.style.display = 'none';
                    }
                }
            });
        });
    </script>
</body>

</html>