<?php
require_once '../funcionalidades/auth.php';
require_once '../funcionalidades/db.php';
require_role('admin');

$entity_type = $_GET['type'] ?? 'all';

$stmt = $pdo->query("SELECT 'carrera' as type, id, nombre, deleted_at FROM carreras WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$deleted_carreras = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT 'asignatura' as type, a.id, a.nombre, c.nombre as carrera_nombre, a.deleted_at 
    FROM asignaturas a
    LEFT JOIN carreras c ON a.carrera_id = c.id
    WHERE a.deleted_at IS NOT NULL 
    ORDER BY a.deleted_at DESC
");
$deleted_asignaturas = $stmt->fetchAll();

$stmt = $pdo->query("SELECT 'docente' as type, id, nombre, apellido, deleted_at FROM docentes WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
$deleted_docentes = $stmt->fetchAll();
 
$all_deleted = [];
if ($entity_type === 'all' || $entity_type === 'carrera') {
    $all_deleted = array_merge($all_deleted, $deleted_carreras);
}
if ($entity_type === 'all' || $entity_type === 'asignatura') {
    $all_deleted = array_merge($all_deleted, $deleted_asignaturas);
}
if ($entity_type === 'all' || $entity_type === 'docente') {
    $all_deleted = array_merge($all_deleted, $deleted_docentes);
}

usort($all_deleted, function($a, $b) {
    return strtotime($b['deleted_at']) - strtotime($a['deleted_at']);
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papelera - Recuperar Registros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../admin.php"><i class="bi bi-arrow-left"></i> Volver al Panel Admin</a>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-warning text-dark">
                <h4 class="mb-0"><i class="bi bi-trash"></i> Papelera - Registros Eliminados</h4>
            </div>
            <div class="card-body">
                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($_GET['msg']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="GET" class="mb-4">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Filtrar por tipo:</label>
                            <select name="type" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?php echo $entity_type === 'all' ? 'selected' : ''; ?>>Todos</option>
                                <option value="carrera" <?php echo $entity_type === 'carrera' ? 'selected' : ''; ?>>Carreras</option>
                                <option value="asignatura" <?php echo $entity_type === 'asignatura' ? 'selected' : ''; ?>>Asignaturas</option>
                                <option value="docente" <?php echo $entity_type === 'docente' ? 'selected' : ''; ?>>Docentes</option>
                            </select>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tipo</th>
                                <th>Nombre</th>
                                <th>Fecha de Eliminación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($all_deleted)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                        No hay registros eliminados
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($all_deleted as $item): ?>
                                    <tr>
                                        <td>
                                            <?php
                                            $badge_class = 'bg-secondary';
                                            $type_label = '';
                                            if ($item['type'] === 'carrera') {
                                                $badge_class = 'bg-primary';
                                                $type_label = 'Carrera';
                                            } elseif ($item['type'] === 'asignatura') {
                                                $badge_class = 'bg-info';
                                                $type_label = 'Asignatura';
                                            } elseif ($item['type'] === 'docente') {
                                                $badge_class = 'bg-success';
                                                $type_label = 'Docente';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo $type_label; ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            if ($item['type'] === 'carrera') {
                                                echo htmlspecialchars($item['nombre']);
                                            } elseif ($item['type'] === 'asignatura') {
                                                echo '<strong>' . htmlspecialchars($item['nombre']) . '</strong>';
                                                if (!empty($item['carrera_nombre'])) {
                                                    echo '<br><small class="text-muted">' . htmlspecialchars($item['carrera_nombre']) . '</small>';
                                                }
                                            } elseif ($item['type'] === 'docente') {
                                                echo htmlspecialchars($item['apellido'] . ', ' . $item['nombre']);
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($item['deleted_at'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <form action="../funcionalidades/restore_entity.php" method="POST" class="d-inline" onsubmit="return confirm('¿Restaurar este registro?');">
                                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                    <input type="hidden" name="type" value="<?php echo $item['type']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success" title="Restaurar">
                                                        <i class="bi bi-arrow-counterclockwise"></i> Restaurar
                                                    </button>
                                                </form>
                                                
                                                <form action="../funcionalidades/permanent_delete.php" method="POST" class="d-inline ms-1" onsubmit="return confirm('⚠️ ADVERTENCIA: Esto eliminará el registro PERMANENTEMENTE. Esta acción NO se puede deshacer. ¿Estás seguro?');">
                                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                    <input type="hidden" name="type" value="<?php echo $item['type']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Eliminar Permanentemente">
                                                        <i class="bi bi-trash-fill"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-info mt-4">
                    <h6><i class="bi bi-info-circle"></i> Información</h6>
                    <ul class="mb-0 small">
                        <li><strong>Restaurar:</strong> Recupera el registro y lo vuelve a mostrar en el sistema</li>
                        <li><strong>Eliminar Permanentemente:</strong> Borra el registro de forma definitiva (no se puede recuperar)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
