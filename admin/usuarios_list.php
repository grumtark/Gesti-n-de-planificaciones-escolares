<?php
require_once 'funcionalidades/db.php';


try {
    $stmt = $pdo->query("
        SELECT u.id, u.username, r.nombre as role_name, u.activo 
        FROM usuarios u 
        JOIN roles r ON u.role_id = r.id 
        ORDER BY u.id ASC
    ");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error al cargar usuarios: " . $e->getMessage() . "</div>";
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Gestión de Usuarios</h2>
    <a href="admin/usuario_form.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo Usuario</a>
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
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $user['role_name'] === 'admin' ? 'danger' : 'info'; ?>">
                                <?php echo ucfirst($user['role_name']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['activo']): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="admin/usuario_form.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <form action="funcionalidades/usuario_abml.php" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de cambiar el estado de este usuario?');">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="current_status" value="<?php echo $user['activo']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-<?php echo $user['activo'] ? 'danger' : 'success'; ?>" title="<?php echo $user['activo'] ? 'Desactivar' : 'Activar'; ?>">
                                        <i class="bi bi-<?php echo $user['activo'] ? 'slash-circle' : 'check-circle'; ?>"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
