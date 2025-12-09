<?php
require_once '../funcionalidades/auth.php';
require_once '../funcionalidades/db.php';
require_role('admin');

$user = null;
$is_edit = false;

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();
    
    if ($user) {
        $is_edit = true;
    }
}


$roles = $pdo->query("SELECT * FROM roles")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Editar' : 'Nuevo'; ?> Usuario - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><?php echo $is_edit ? 'Editar Usuario' : 'Nuevo Usuario'; ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                        <?php endif; ?>

                        <form action="../funcionalidades/usuario_abml.php" method="POST">
                            <input type="hidden" name="action" value="<?php echo $is_edit ? 'update' : 'create'; ?>">
                            <?php if ($is_edit): ?>
                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="username" class="form-label">Nombre de Usuario</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo $is_edit ? htmlspecialchars($user['username']) : ''; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    Contraseña 
                                    <?php if ($is_edit): ?>
                                        <small class="text-muted">(Dejar en blanco para mantener la actual)</small>
                                    <?php endif; ?>
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       <?php echo $is_edit ? '' : 'required'; ?>>
                            </div>

                            <div class="mb-3">
                                <label for="role_id" class="form-label">Rol</label>
                                <select class="form-select" id="role_id" name="role_id" required>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>" 
                                            <?php echo ($is_edit && $user['role_id'] == $role['id']) ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($role['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="../admin.php?section=usuarios" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Guardar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
