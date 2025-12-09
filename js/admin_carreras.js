$(document).ready(function() {
    loadCarreras();
});
//Acá se controla la parte dinamica de la vista carreras
function loadCarreras() {
    $.ajax({
        url: 'funcionalidades/carrera_abml.php',
        type: 'GET',
        data: { action: 'list' },
        dataType: 'json',
        success: function(response) {
            let rows = '';
            response.forEach(function(carrera) {
                rows += `
                    <tr>
                        <td>${carrera.id}</td>
                        <td>${carrera.nombre}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editCarrera(${carrera.id}, '${carrera.nombre}')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteCarrera(${carrera.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            $('#carrerasTable tbody').html(rows);
        },
        error: function(xhr, status, error) {
            console.error("Error loading carreras:", error);
        }
    });
}

function resetForm() {
    $('#carreraForm')[0].reset();
    $('#carreraId').val('');
    $('#action').val('create');
    $('#modalTitle').text('Nueva Carrera');
}

function editCarrera(id, nombre) {
    $('#carreraId').val(id);
    $('#nombre').val(nombre);
    $('#action').val('update');
    $('#modalTitle').text('Editar Carrera');
    var modal = new bootstrap.Modal(document.getElementById('carreraModal'));
    modal.show();
}

function saveCarrera() {
    const formData = $('#carreraForm').serialize();
    
    $.ajax({
        url: 'funcionalidades/carrera_abml.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                $('#carreraModal').modal('hide'); 
                const modalEl = document.getElementById('carreraModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                
                loadCarreras();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            alert('Error de conexión');
        }
    });
}

function deleteCarrera(id) {
    if (confirm('¿Está seguro de eliminar esta carrera?')) {
        $.ajax({
            url: 'funcionalidades/carrera_abml.php',
            type: 'POST',
            data: { action: 'delete', id: id },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    loadCarreras();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('Error de conexión');
            }
        });
    }
}
