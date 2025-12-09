<?php
require_once 'funcionalidades/db.php';

try {
    $stmt = $pdo->query("
        SELECT d.*, u.username 
        FROM docentes d 
        LEFT JOIN usuarios u ON d.usuario_id = u.id 
        ORDER BY d.apellido ASC, d.nombre ASC
    ");
    $docentes = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error al cargar docentes: " . $e->getMessage() . "</div>";
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Gestión de Docentes</h2>
    <a href="admin/docente_form.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo Docente</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_GET['msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Apellido y Nombre</th>
                        <th>Usuario Asociado</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docentes as $docente): ?>
                    <tr>
                        <td><?php echo $docente['id']; ?></td>
                        <td><?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($docente['username'] ?? 'Sin usuario'); ?></td>
                        <td><?php echo htmlspecialchars($docente['email'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($docente['telefono'] ?? '-'); ?></td>
                        <td>
                            <a href="admin/docente_form.php?id=<?php echo $docente['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="admin/asignar_materias.php?docente_id=<?php echo $docente['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="Asignar Materias">
                                <i class="bi bi-book"></i>
                            </a>
                            <form action="funcionalidades/docente_abml.php" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de eliminar este docente?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $docente['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
