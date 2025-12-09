<?php
require_once '../funcionalidades/auth.php';
require_once '../funcionalidades/db.php';
require_role('admin');
//vista para asignar materias
if (!isset($_GET['docente_id'])) {
    header("Location: ../admin.php?section=docentes");
    exit();
}

$docente_id = $_GET['docente_id'];

$stmt = $pdo->prepare("SELECT * FROM docentes WHERE id = :id AND deleted_at IS NULL");
$stmt->execute(['id' => $docente_id]);
$docente = $stmt->fetch();

if (!$docente) {
    header("Location: ../admin.php?section=docentes&error=Docente no encontrado");
    exit();
}

$stmt = $pdo->prepare("
    SELECT a.id, a.nombre, c.nombre as carrera_nombre 
    FROM docente_asignatura da
    JOIN asignaturas a ON da.asignatura_id = a.id AND a.deleted_at IS NULL
    JOIN carreras c ON a.carrera_id = c.id AND c.deleted_at IS NULL
    WHERE da.docente_id = :id
");
$stmt->execute(['id' => $docente_id]);
$assigned_subjects = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT a.id, a.nombre, c.nombre as carrera_nombre 
    FROM asignaturas a
    JOIN carreras c ON a.carrera_id = c.id
    WHERE a.deleted_at IS NULL AND c.deleted_at IS NULL
    ORDER BY c.nombre, a.nombre
");
$all_subjects = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Materias - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Asignar Materias a: <?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?></h4>
                        <a href="../admin.php?section=docentes" class="btn btn-sm btn-light">Volver</a>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Asignar Nueva Materia</h5>
                                <form action="../funcionalidades/asignar_materia_process.php" method="POST">
                                    <input type="hidden" name="docente_id" value="<?php echo $docente_id; ?>">
                                    <input type="hidden" name="action" value="assign">
                                    
                                    <div class="mb-3">
                                        <label for="asignatura_id" class="form-label">Seleccione Materia</label>
                                        <select class="form-select" id="asignatura_id" name="asignatura_id" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($all_subjects as $subject): ?>
                                                <option value="<?php echo $subject['id']; ?>">
                                                    <?php echo htmlspecialchars($subject['carrera_nombre'] . ' - ' . $subject['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-success">Asignar</button>
                                </form>
                            </div>

                            <div class="col-md-6">
                                <h5>Materias Asignadas</h5>
                                <?php if (isset($_GET['msg'])): ?>
                                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
                                <?php endif; ?>
                                <?php if (isset($_GET['error'])): ?>
                                    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                                <?php endif; ?>

                                <ul class="list-group">
                                    <?php if (empty($assigned_subjects)): ?>
                                        <li class="list-group-item text-muted">No tiene materias asignadas.</li>
                                    <?php else: ?>
                                        <?php foreach ($assigned_subjects as $subject): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($subject['nombre']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($subject['carrera_nombre']); ?></small>
                                                </div>
                                                <form action="../funcionalidades/asignar_materia_process.php" method="POST" onsubmit="return confirm('¿Quitar esta materia?');">
                                                    <input type="hidden" name="docente_id" value="<?php echo $docente_id; ?>">
                                                    <input type="hidden" name="asignatura_id" value="<?php echo $subject['id']; ?>">
                                                    <input type="hidden" name="action" value="unassign">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
