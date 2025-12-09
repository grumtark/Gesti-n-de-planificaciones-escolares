<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Gestión de Asignaturas</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#asignaturaModal" onclick="resetAsignaturaForm()">
        <i class="bi bi-plus-circle"></i> Nueva Asignatura
    </button>
</div>
<!-- Vista de asignatura, se carga todo desde el js -->
<div class="row mb-3">
    <div class="col-md-4">
        <select class="form-select" id="filterCarrera" onchange="loadAsignaturas()">
            <option value="">Todas las Carreras</option>
        </select>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="asignaturasTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Carrera</th>
                        <th>Estado Planificación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="asignaturaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="asignaturaModalTitle">Nueva Asignatura</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="asignaturaForm">
                    <input type="hidden" id="asignaturaId" name="id">
                    <input type="hidden" id="asignaturaAction" name="action" value="create">
                    <div class="mb-3">
                        <label for="asignaturaNombre" class="form-label">Nombre de la Asignatura</label>
                        <input type="text" class="form-control" id="asignaturaNombre" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="asignaturaCarrera" class="form-label">Carrera</label>
                        <select class="form-select" id="asignaturaCarrera" name="carrera_id" required>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="asignaturaAnio" class="form-label">Año</label>
                        <select class="form-select" id="asignaturaAnio" name="anio" required>
                            <option value="1">1º Año</option>
                            <option value="2">2º Año</option>
                            <option value="3">3º Año</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="asignaturaHorasSemanal" class="form-label">Horas Semanales</label>
                            <input type="number" class="form-control" id="asignaturaHorasSemanal" name="carga_horaria_semanal" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="asignaturaHorasTotal" class="form-label">Horas Totales</label>
                            <input type="number" class="form-control" id="asignaturaHorasTotal" name="carga_horaria_total" min="0">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="saveAsignatura()">Guardar</button>
            </div>
        </div>
    </div>
</div>
