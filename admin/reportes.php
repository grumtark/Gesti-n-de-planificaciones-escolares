<?php
require_once 'funcionalidades/db.php';

$carrera_id = $_GET['carrera_id'] ?? '';
$estado = $_GET['estado'] ?? '';

$planificaciones = [];
$isMissingPlanning = ($estado === 'sin_planificacion');

if ($isMissingPlanning) {
    
    $sql = "
        SELECT 
            d.nombre as docente_nombre, 
            d.apellido as docente_apellido,
            a.nombre as asignatura_nombre,
            c.nombre as carrera_nombre
        FROM asignaturas a
        JOIN carreras c ON a.carrera_id = c.id AND c.deleted_at IS NULL
        LEFT JOIN docente_asignatura da ON a.id = da.asignatura_id
        LEFT JOIN docentes d ON da.docente_id = d.id AND d.deleted_at IS NULL
        LEFT JOIN planificaciones p ON a.id = p.asignatura_id
        WHERE p.id IS NULL AND a.deleted_at IS NULL
    ";

    $params = [];
    if (!empty($carrera_id)) {
        $sql .= " AND c.id = :carrera_id";
        $params['carrera_id'] = $carrera_id;
    }
    
    $sql .= " ORDER BY c.nombre, a.nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $planificaciones = $stmt->fetchAll();

} else {
    $sql = "
        SELECT 
            p.id, 
            p.estado, 
            p.descripcion_estado,
            p.fecha_subida, 
            p.archivo_ruta,
            d.nombre as docente_nombre, 
            d.apellido as docente_apellido,
            a.nombre as asignatura_nombre,
            c.nombre as carrera_nombre
        FROM planificaciones p
        JOIN docentes d ON p.docente_id = d.id AND d.deleted_at IS NULL
        JOIN asignaturas a ON p.asignatura_id = a.id AND a.deleted_at IS NULL
        JOIN carreras c ON a.carrera_id = c.id AND c.deleted_at IS NULL
        WHERE 1=1
    ";

    $params = [];

    if (!empty($carrera_id)) {
        $sql .= " AND c.id = :carrera_id";
        $params['carrera_id'] = $carrera_id;
    }

    if (!empty($estado)) {
        $sql .= " AND p.estado = :estado";
        $params['estado'] = $estado;
    }

    $sql .= " ORDER BY p.fecha_subida DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $planificaciones = $stmt->fetchAll();
}

$stmt = $pdo->query("SELECT * FROM carreras WHERE deleted_at IS NULL ORDER BY nombre");
$carreras = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Gestión de Planificaciones</h4>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3 mb-4 align-items-end">
                    <input type="hidden" name="section" value="planificaciones">
                    <div class="col-md-3">
                        <label class="form-label">Filtrar por Carrera</label>
                        <select name="carrera_id" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($carreras as $carrera): ?>
                                <option value="<?php echo $carrera['id']; ?>" <?php echo $carrera_id == $carrera['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($carrera['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Filtrar por Estado</label>
                        <select name="estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="pendiente" <?php echo $estado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="aprobada" <?php echo $estado === 'aprobada' ? 'selected' : ''; ?>>Aprobada</option>
                            <option value="rechazada" <?php echo $estado === 'rechazada' ? 'selected' : ''; ?>>Rechazada</option>
                            <option value="sin_planificacion" <?php echo $estado === 'sin_planificacion' ? 'selected' : ''; ?>>Sin Planificación</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-secondary w-100">
                            <i class="bi bi-filter"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-md-3">
                        <a href="admin/generar_reporte_pdf.php?carrera_id=<?php echo $carrera_id; ?>&estado=<?php echo $estado; ?>" target="_blank" class="btn btn-danger w-100">
                            <i class="bi bi-file-earmark-pdf"></i> Generar PDF
                        </a>
                    </div>
                </form>

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <?php if ($isMissingPlanning): ?>
                                    <th>Docente</th>
                                    <th>Carrera</th>
                                    <th>Materia</th>
                                    <th>Estado</th>
                                <?php else: ?>
                                    <th>Fecha</th>
                                    <th>Docente</th>
                                    <th>Carrera / Materia</th>
                                    <th>Archivo</th>
                                    <th>Estado</th>
                                    <th>Descripción</th>
                                    <th>Acciones</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($planificaciones)): ?>
                                <tr>
                                    <td colspan="<?php echo $isMissingPlanning ? '4' : '7'; ?>" class="text-center text-muted py-4">No se encontraron resultados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($planificaciones as $plan): ?>
                                    <tr>
                                        <?php if ($isMissingPlanning): ?>
                                            <td>
                                                <?php 
                                                if (!empty($plan['docente_nombre'])) {
                                                    echo htmlspecialchars($plan['docente_apellido'] . ', ' . $plan['docente_nombre']); 
                                                } else {
                                                    echo '<span class="text-muted fst-italic">Sin Docente Asignado</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($plan['carrera_nombre']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($plan['asignatura_nombre']); ?></strong></td>
                                            <td><span class="badge bg-secondary">Sin Planificación Cargada</span></td>
                                        <?php else: ?>
                                            <td><?php echo date('d/m/Y H:i', strtotime($plan['fecha_subida'])); ?></td>
                                            <td><?php echo htmlspecialchars($plan['docente_apellido'] . ', ' . $plan['docente_nombre']); ?></td>
                                            <td>
                                                <small class="text-muted"><?php echo htmlspecialchars($plan['carrera_nombre']); ?></small><br>
                                                <strong><?php echo htmlspecialchars($plan['asignatura_nombre']); ?></strong>
                                            </td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($plan['archivo_ruta']); ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                                    <i class="bi bi-file-earmark-pdf"></i> Ver PDF
                                                </a>
                                            </td>
                                            <td>
                                                <?php 
                                                    $badgeClass = 'bg-secondary';
                                                    $estadoTexto = '';
                                                    if ($plan['estado'] === 'aprobada') {
                                                        $badgeClass = 'bg-success';
                                                        $estadoTexto = 'Aprobada';
                                                    } elseif ($plan['estado'] === 'pendiente') {
                                                        $badgeClass = 'bg-warning text-dark';
                                                        $estadoTexto = 'Pendiente';
                                                    } elseif ($plan['estado'] === 'rechazada') {
                                                        $badgeClass = 'bg-danger';
                                                        $estadoTexto = 'Rechazada';
                                                    }
                                                ?>
                                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $estadoTexto; ?></span>
                                            </td>
                                            <td>
                                                <?php if (!empty($plan['descripcion_estado'])): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($plan['descripcion_estado']); ?></small>
                                                <?php else: ?>
                                                    <small class="text-muted fst-italic">Sin descripción</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <?php if ($plan['estado'] !== 'aprobada'): ?>
                                                        <button type="button" class="btn btn-success btn-sm" title="Aprobar" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#statusModal<?php echo $plan['id']; ?>"
                                                            data-status="aprobada"
                                                            data-plan-id="<?php echo $plan['id']; ?>">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($plan['estado'] !== 'rechazada'): ?>
                                                        <button type="button" class="btn btn-danger btn-sm ms-1" title="Rechazar" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#statusModal<?php echo $plan['id']; ?>"
                                                            data-status="rechazada"
                                                            data-plan-id="<?php echo $plan['id']; ?>">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($plan['estado'] !== 'pendiente'): ?>
                                                        <button type="button" class="btn btn-warning btn-sm ms-1" title="Marcar como Pendiente" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#statusModal<?php echo $plan['id']; ?>"
                                                            data-status="pendiente"
                                                            data-plan-id="<?php echo $plan['id']; ?>">
                                                            <i class="bi bi-clock"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="modal fade" id="statusModal<?php echo $plan['id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Cambiar Estado de Planificación</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="funcionalidades/cambiar_estado_plan.php" method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="id" value="<?php echo $plan['id']; ?>">
                                                                    <input type="hidden" name="estado" id="modalEstado<?php echo $plan['id']; ?>" value="">
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">Planificación:</label>
                                                                        <p class="mb-1"><?php echo htmlspecialchars($plan['asignatura_nombre']); ?></p>
                                                                        <small class="text-muted"><?php echo htmlspecialchars($plan['carrera_nombre']); ?></small>
                                                                    </div>
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">Nuevo Estado:</label>
                                                                        <p id="modalEstadoText<?php echo $plan['id']; ?>" class="mb-0"></p>
                                                                    </div>
                                                                    
                                                                    <div class="mb-3">
                                                                        <label for="descripcion<?php echo $plan['id']; ?>" class="form-label">Descripción/Comentario <small class="text-muted">(opcional)</small></label>
                                                                        <textarea class="form-control" name="descripcion_estado" id="descripcion<?php echo $plan['id']; ?>" rows="3" placeholder="Ingrese un comentario o razón del cambio de estado..."></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                                    <button type="submit" class="btn btn-primary">Confirmar Cambio</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modals = document.querySelectorAll('[id^="statusModal"]');
    
    modals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const status = button.getAttribute('data-status');
            const planId = button.getAttribute('data-plan-id');
            
            const hiddenInput = modal.querySelector('#modalEstado' + planId);
            hiddenInput.value = status;
            
            const statusText = modal.querySelector('#modalEstadoText' + planId);
            let statusLabel = '';
            let badgeClass = '';
            
            if (status === 'aprobada') {
                statusLabel = 'Aprobada';
                badgeClass = 'bg-success';
            } else if (status === 'rechazada') {
                statusLabel = 'Rechazada';
                badgeClass = 'bg-danger';
            } else if (status === 'pendiente') {
                statusLabel = 'Pendiente';
                badgeClass = 'bg-warning text-dark';
            }
            
            statusText.innerHTML = '<span class="badge ' + badgeClass + '">' + statusLabel + '</span>';
        });
    });
});
</script>
