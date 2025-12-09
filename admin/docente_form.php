<?php
require_once '../funcionalidades/auth.php';
require_once '../funcionalidades/db.php';
require_role('admin');

$docente = null;
$is_edit = false;

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM docentes WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $docente = $stmt->fetch();
    
    if ($docente) {
        $is_edit = true;
    }
}
?>
<!DOCTYPE html> <!-- Form para crear/ editar docentes -->
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Editar' : 'Nuevo'; ?> Docente - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><?php echo $is_edit ? 'Editar Docente' : 'Nuevo Docente'; ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                        <?php endif; ?>

                        <form action="../funcionalidades/docente_abml.php" method="POST">
                            <input type="hidden" name="action" value="<?php echo $is_edit ? 'update' : 'create'; ?>">
                            <?php if ($is_edit): ?>
                                <input type="hidden" name="id" value="<?php echo $docente['id']; ?>">
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nombre" class="form-label">Nombre</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" 
                                           value="<?php echo $is_edit ? htmlspecialchars($docente['nombre']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="apellido" class="form-label">Apellido</label>
                                    <input type="text" class="form-control" id="apellido" name="apellido" 
                                           value="<?php echo $is_edit ? htmlspecialchars($docente['apellido']) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo $is_edit ? htmlspecialchars($docente['email']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="text" class="form-control" id="telefono" name="telefono" 
                                       value="<?php echo $is_edit ? htmlspecialchars($docente['telefono']) : ''; ?>">
                            </div>

                            <?php if (!$is_edit): 

                                $stmt = $pdo->query("
                                    SELECT u.id, u.username 
                                    FROM usuarios u 
                                    JOIN roles r ON u.role_id = r.id 
                                    LEFT JOIN docentes d ON u.id = d.usuario_id 
                                    WHERE r.nombre = 'docente' AND d.id IS NULL
                                ");
                                $available_users = $stmt->fetchAll();
                            ?>
                                <hr>
                                <h5>Usuario de Sistema</h5>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="user_option" id="option_create" value="create" checked onclick="toggleUserOptions()">
                                    <label class="form-check-label" for="option_create">
                                        Crear usuario automáticamente (Usuario: nombre.apellido, Contraseña: 123456)
                                    </label>
                                </div>

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="user_option" id="option_existing" value="existing" onclick="toggleUserOptions()">
                                    <label class="form-check-label" for="option_existing">
                                        Asociar usuario existente
                                    </label>
                                </div>

                                <div class="mb-3" id="existing_user_div" style="display: none;">
                                    <label for="existing_user_id" class="form-label">Seleccionar Usuario</label>
                                    <select class="form-select" id="existing_user_id" name="existing_user_id">
                                        <option value="">Seleccione...</option>
                                        <?php foreach ($available_users as $u): ?>
                                            <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['username']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <script>
                                    function toggleUserOptions() {
                                        const isExisting = document.getElementById('option_existing').checked;
                                        document.getElementById('existing_user_div').style.display = isExisting ? 'block' : 'none';
                                    }
                                </script>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between">
                                <a href="../admin.php?section=docentes" class="btn btn-secondary">Cancelar</a>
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
