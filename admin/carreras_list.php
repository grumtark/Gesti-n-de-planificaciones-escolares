<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Gestión de Carreras</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#carreraModal" onclick="resetForm()">
        <i class="bi bi-plus-circle"></i> Nueva Carrera
    </button>
</div>
<!-- Vista de carreras -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="carrerasTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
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
<div class="modal fade" id="carreraModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Nueva Carrera</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="carreraForm">
                    <input type="hidden" id="carreraId" name="id">
                    <input type="hidden" id="action" name="action" value="create">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre de la Carrera</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="saveCarrera()">Guardar</button>
            </div>
        </div>
    </div>
</div>
