$(document).ready(function () {
    loadCarrerasForSelect();
    loadAsignaturas();
});
//Acá se controla la interfaz dinamica del modulo "Asignaturas" del admin
function loadCarrerasForSelect() {
    $.ajax({
        url: 'funcionalidades/carrera_abml.php',
        type: 'GET',
        data: { action: 'list' },
        dataType: 'json',
        success: function (response) {
            let options = '<option value="">Todas las Carreras</option>';
            let modalOptions = '<option value="">Seleccione una Carrera</option>';
            response.forEach(function (carrera) {
                options += `<option value="${carrera.id}">${carrera.nombre}</option>`;
                modalOptions += `<option value="${carrera.id}">${carrera.nombre}</option>`;
            });
            $('#filterCarrera').html(options);
            $('#asignaturaCarrera').html(modalOptions);
        }
    });
}

function loadAsignaturas() {
    const carreraId = $('#filterCarrera').val();
    $.ajax({
        url: 'funcionalidades/asignatura_abml.php',
        type: 'GET',
        data: { action: 'list', carrera_id: carreraId },
        dataType: 'json',
        success: function (response) {
            let rows = '';
            response.forEach(function (asignatura) {
                const hasTeacher = asignatura.docentes_asignados > 0;
                const hasPlan = asignatura.planificaciones_cargadas > 0;
                let statusHtml = '';

                if (!hasTeacher) {
                    statusHtml = '<span class="text-muted"><i class="bi bi-dash-circle"></i> Sin docente</span>';
                } else if (hasPlan) {
                    statusHtml = '<span class="text-success"><i class="bi bi-check-circle-fill"></i> Cargada</span>';
                } else {
                    statusHtml = '<span class="text-danger"><i class="bi bi-x-circle-fill"></i> Falta</span>';
                }

                rows += `
                    <tr>
                        <td>${asignatura.id}</td>
                        <td>${asignatura.nombre}</td>
                        <td>${asignatura.carrera_nombre}</td>
                        <td>${statusHtml}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editAsignatura(${asignatura.id}, '${asignatura.nombre}', ${asignatura.carrera_id}, ${asignatura.anio}, '${asignatura.carga_horaria_semanal || ''}', '${asignatura.carga_horaria_total || ''}')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteAsignatura(${asignatura.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            $('#asignaturasTable tbody').html(rows);
        }
    });
}

function resetAsignaturaForm() {
    $('#asignaturaForm')[0].reset();
    $('#asignaturaId').val('');
    $('#asignaturaAction').val('create');
    $('#asignaturaAnio').val('1');
    $('#asignaturaModalTitle').text('Nueva Asignatura');
}

function editAsignatura(id, nombre, carreraId, anio, horasSemanal, horasTotal) {
    $('#asignaturaId').val(id);
    $('#asignaturaNombre').val(nombre);
    $('#asignaturaCarrera').val(carreraId);
    $('#asignaturaAnio').val(anio);
    $('#asignaturaHorasSemanal').val(horasSemanal);
    $('#asignaturaHorasTotal').val(horasTotal);
    $('#asignaturaAction').val('update');
    $('#asignaturaModalTitle').text('Editar Asignatura');
    var modal = new bootstrap.Modal(document.getElementById('asignaturaModal'));
    modal.show();
}

function saveAsignatura() {
    const formData = $('#asignaturaForm').serialize();

    $.ajax({
        url: 'funcionalidades/asignatura_abml.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                const modalEl = document.getElementById('asignaturaModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                loadAsignaturas();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function () {
            alert('Error de conexión');
        }
    });
}

function deleteAsignatura(id) {
    if (confirm('¿Está seguro de eliminar esta asignatura?')) {
        $.ajax({
            url: 'funcionalidades/asignatura_abml.php',
            type: 'POST',
            data: { action: 'delete', id: id },
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    loadAsignaturas();
                } else {
                    alert('Error: ' + response.message);
                }
            }
        });
    }
}
