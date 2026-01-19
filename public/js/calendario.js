let calendar;
let reservaModalInstance = null;
let detalleModalInstance = null;

let reservas = [];
let salas = [];
let usuarios = [];

let reservaSeleccionada = null;
let usuarioActual = { id: 14, nombre: "Usuario Demo" }; // Temporal - obtener de sesión

// Colores para diferentes salas
const coloresSalas = [
    '#007bff', '#28a745', '#dc3545', '#ffc107', 
    '#17a2b8', '#6f42c1', '#e83e8c', '#fd7e14'
];

// Inicialización al cargar la página
document.addEventListener('DOMContentLoaded', async () => {
    await cargarSalas();
    await cargarUsuarios();
    await cargarReservas();

    inicializarCalendario();
    inicializarModales();
});

// Inicializar modales una sola vez
function inicializarModales() {
    const reservaModalEl = document.getElementById('reservaModal');
    const detalleModalEl = document.getElementById('detalleModal');

    // Crear instancias de los modales
    try {
        reservaModalInstance = new bootstrap.Modal(reservaModalEl);
        detalleModalInstance = new bootstrap.Modal(detalleModalEl);
        console.log('Modales inicializados correctamente');
    } catch (error) {
        console.error('Error al inicializar modales:', error);
    }

    // Evento cuando el modal se oculta completamente
    reservaModalEl.addEventListener('hidden.bs.modal', function () {
        limpiarBackdrops();
    });

    detalleModalEl.addEventListener('hidden.bs.modal', function () {
        limpiarBackdrops();
    });

    // Agregar event listeners para los botones de cerrar del modal de reserva
    const reservaCloseButtons = reservaModalEl.querySelectorAll('[data-bs-dismiss="modal"]');
    reservaCloseButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            if (reservaModalInstance) {
                reservaModalInstance.hide();
            }
        });
    });

    // Agregar event listeners para los botones de cerrar del modal de detalle
    const detalleCloseButtons = detalleModalEl.querySelectorAll('[data-bs-dismiss="modal"]');
    detalleCloseButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            if (detalleModalInstance) {
                detalleModalInstance.hide();
            }
        });
    });
}

// Inicializar FullCalendar
function inicializarCalendario() {
    const calendarEl = document.getElementById('calendar');
    
    calendar = new FullCalendar.Calendar(calendarEl, {
        locale: 'es',
        initialView: 'timeGridWeek',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        buttonText: {
            today: 'Hoy',
            month: 'Mes',
            week: 'Semana',
            day: 'Día',
            list: 'Lista'
        },
        slotMinTime: '07:00:00',
        slotMaxTime: '22:00:00',
        slotDuration: '00:30:00',
        expandRows: true,
        height: 'auto',
        editable: true,
        selectable: true,
        selectMirror: true,
        dayMaxEvents: true,
        weekends: true,
        allDaySlot: false,
        
        // Evento al seleccionar un rango de tiempo
        select: function(info) {
            nuevaReservaConFecha(info.start, info.end);
            calendar.unselect();
        },
        
        // Evento al hacer clic en una reserva
        eventClick: function(info) {
            mostrarDetalleReserva(info.event);
        },
        
        // Evento al mover/redimensionar una reserva
        eventDrop: function(info) {
            actualizarReservaCalendario(info.event);
        },
        
        eventResize: function(info) {
            actualizarReservaCalendario(info.event);
        },
        
        // Carga de eventos
        events: function(fetchInfo, successCallback, failureCallback) {
            cargarReservas(fetchInfo.start, fetchInfo.end)
                .then(events => successCallback(events))
                .catch(error => failureCallback(error));
        }
    });
    
    calendar.render();
}

// Cargar salas desde la API
async function cargarSalas() {
    try {
        const response = await fetch('/api/salas');
        const data = await response.json();
        salas = Array.isArray(data.data) ? data.data : [];
        
        actualizarSelectSalas();
        actualizarListaSalas();
    } catch (error) {
        console.error('Error al cargar salas:', error);
        mostrarError('No se pudieron cargar las salas');
    }
}

// Cargar usuarios desde la API
async function cargarUsuarios() {
    try {
        const response = await fetch('/api/usuarios');
        const data = await response.json();
        usuarios = Array.isArray(data.data) ? data.data : [];

        actualizarSelectUsuarios();
    } catch (error) {
        console.error('Error al cargar usuarios:', error);
    }
}

// Cargar reservas desde la API
async function cargarReservas(start, end) {
    try {
        const response = await fetch('/api/reservas');
        const data = await response.json();
        reservas = Array.isArray(data.data) ? data.data : [];
        
        // Filtrar por sala si hay filtro activo
        const salaFiltro = document.getElementById('salaFilter').value;
        let reservasFiltradas = reservas;

        if (salaFiltro) {
            reservasFiltradas = reservas.filter(r => {
                const idSala = r.sala ? r.sala.id_sala : 0;
                return idSala == salaFiltro;
            });
        }
        
        // Convertir reservas al formato de FullCalendar
        return reservasFiltradas.map(reserva => {
            // Extraer datos de objetos anidados
            const salaData = reserva.sala || {};
            const usuarioData = reserva.usuario || {};

            const idSala = salaData.id_sala || 0;
            const nombreSala = salaData.nombre || 'Desconocida';
            const capacidad = salaData.capacidad || 0;
            const nombreUsuario = usuarioData.username || 'Desconocido';
            const idUsuario = usuarioData.id_usuario || 0;

            return {
                id: reserva.id_reserva,
                title: nombreSala,
                start: `${reserva.fecha}T${reserva.hora_inicio}`,
                end: `${reserva.fecha}T${reserva.hora_fin}`,
                backgroundColor: idSala ? coloresSalas[idSala % coloresSalas.length] : '#6c757d',
                borderColor: idSala ? coloresSalas[idSala % coloresSalas.length] : '#6c757d',
                extendedProps: {
                    id_sala: idSala,
                    id_usuario: idUsuario,
                    nombreSala: nombreSala,
                    capacidad: capacidad,
                    nombreUsuario: nombreUsuario
                }
            };
        });
    } catch (error) {
        console.error('Error al cargar reservas:', error);
        mostrarError('No se pudieron cargar las reservas');
        return [];
    }
}

// Actualizar selects de salas
function actualizarSelectSalas() {
    const selectSala = document.getElementById('reservaSala');
    const selectFiltro = document.getElementById('salaFilter');

    // Limpiar opciones
    selectSala.innerHTML = '<option value="">Seleccione una sala</option>';
    selectFiltro.innerHTML = '<option value="">Todas las salas</option>';

    // Agregar salas activas
    salas.filter(s => s.activa).forEach(sala => {
        const option1 = new Option(
            `${sala.nombre} (Capacidad: ${sala.capacidad})`,
            sala.id_sala
        );
        const option2 = new Option(sala.nombre, sala.id_sala);

        selectSala.add(option1);
        selectFiltro.add(option2);
    });
}

// Actualizar select de usuarios
function actualizarSelectUsuarios() {
    const selectUsuario = document.getElementById('reservaUsuario');

    // Limpiar opciones
    selectUsuario.innerHTML = '<option value="">Seleccione un usuario</option>';

    // Agregar usuarios
    usuarios.forEach(usuario => {
        const option = new Option(
            usuario.username,
            usuario.id_usuario
        );
        selectUsuario.add(option);
    });
}

// Actualizar lista de salas en el panel lateral
function actualizarListaSalas() {
    const listaSalas = document.getElementById('listaSalas');
    
    if (salas.length === 0) {
        listaSalas.innerHTML = '<p class="text-muted">No hay salas disponibles</p>';
        return;
    }
    
    let html = '<div class="list-group">';
    salas.filter(s => s.activa).forEach((sala, index) => {
        const color = coloresSalas[sala.id_sala % coloresSalas.length];
        html += `
            <div class="list-group-item">
                <div class="d-flex align-items-center">
                    <div class="color-indicator" style="background-color: ${color}"></div>
                    <div class="flex-grow-1">
                        <h6 class="mb-0">${sala.nombre}</h6>
                        <small class="text-muted">
                            <i class="fas fa-users"></i> ${sala.capacidad} personas
                        </small>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    listaSalas.innerHTML = html;
}

// Abrir modal para nueva reserva
function nuevaReserva() {
    reservaSeleccionada = null;
    document.getElementById('reservaId').value = '';
    document.getElementById('reservaForm').reset();
    document.getElementById('reservaModalLabel').innerHTML =
        '<i class="fas fa-calendar-plus"></i> Nueva Reserva';

    // Establecer fecha actual
    const hoy = new Date().toISOString().split('T')[0];
    document.getElementById('reservaFecha').value = hoy;

    // Abrir modal
    if (reservaModalInstance) {
        reservaModalInstance.show();
    }
}

// Nueva reserva con fecha preseleccionada
function nuevaReservaConFecha(start, end) {
    reservaSeleccionada = null;
    document.getElementById('reservaId').value = '';
    document.getElementById('reservaForm').reset();

    // Establecer fecha y horas
    document.getElementById('reservaFecha').value = start.toISOString().split('T')[0];
    document.getElementById('reservaHoraInicio').value =
        start.toTimeString().split(' ')[0].substring(0, 5);
    document.getElementById('reservaHoraFin').value =
        end.toTimeString().split(' ')[0].substring(0, 5);

    // Abrir modal
    if (reservaModalInstance) {
        reservaModalInstance.show();
    }
}

// Guardar reserva (crear o actualizar)
async function guardarReserva() {
    const id = document.getElementById('reservaId').value;
    const idUsuario = document.getElementById('reservaUsuario').value;
    const idSala = document.getElementById('reservaSala').value;
    const fecha = document.getElementById('reservaFecha').value;
    const horaInicio = document.getElementById('reservaHoraInicio').value;
    const horaFin = document.getElementById('reservaHoraFin').value;

    // Validaciones
    if (!idUsuario || !idSala || !fecha || !horaInicio || !horaFin) {
        mostrarError('Todos los campos son obligatorios');
        return;
    }

    if (horaInicio >= horaFin) {
        mostrarError('La hora de inicio debe ser anterior a la hora de fin');
        return;
    }

    const reserva = {
        id_sala: parseInt(idSala),
        id_usuario: parseInt(idUsuario),
        fecha: fecha,
        hora_inicio: horaInicio + ':00',
        hora_fin: horaFin + ':00'
    };
    
    try {
        let response;
        if (id) {
            // Actualizar
            response = await fetch(`/api/reservas/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(reserva)
            });
        } else {
            // Crear
            response = await fetch('/api/reservas', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(reserva)
            });
        }
        
        if (response.ok) {
            mostrarExito(id ? 'Reserva actualizada' : 'Reserva creada exitosamente');
            if (reservaModalInstance) {
                reservaModalInstance.hide();
            }
            calendar.refetchEvents();
        } else {
            const error = await response.json();
            mostrarError(error.message || 'Error al guardar la reserva');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarError('Error al guardar la reserva');
    }
}

// Mostrar detalle de reserva
function mostrarDetalleReserva(event) {
    reservaSeleccionada = event;
    
    const inicio = new Date(event.start);
    const fin = new Date(event.end);
    
    const contenido = `
        <div class="row">
            <div class="col-md-12">
                <h5 class="text-primary">
                    <i class="fas fa-door-open"></i> ${event.extendedProps.nombreSala}
                </h5>
                <hr>
            </div>
        </div>
        <div class="row mb-2">
            <div class="col-md-4"><strong>Fecha:</strong></div>
            <div class="col-md-8">${inicio.toLocaleDateString('es-CL')}</div>
        </div>
        <div class="row mb-2">
            <div class="col-md-4"><strong>Hora Inicio:</strong></div>
            <div class="col-md-8">${inicio.toLocaleTimeString('es-CL', {hour: '2-digit', minute: '2-digit'})}</div>
        </div>
        <div class="row mb-2">
            <div class="col-md-4"><strong>Hora Fin:</strong></div>
            <div class="col-md-8">${fin.toLocaleTimeString('es-CL', {hour: '2-digit', minute: '2-digit'})}</div>
        </div>
        <div class="row mb-2">
            <div class="col-md-4"><strong>Capacidad:</strong></div>
            <div class="col-md-8">${event.extendedProps.capacidad} personas</div>
        </div>
        <div class="row mb-2">
            <div class="col-md-4"><strong>Reservado por:</strong></div>
            <div class="col-md-8">${event.extendedProps.nombreUsuario}</div>
        </div>
    `;
    
    document.getElementById('detalleContenido').innerHTML = contenido;

    // Abrir modal
    if (detalleModalInstance) {
        detalleModalInstance.show();
    }
}

// Editar reserva existente
function editarReserva() {
    if (!reservaSeleccionada) return;

    const inicio = new Date(reservaSeleccionada.start);
    const fin = new Date(reservaSeleccionada.end);

    document.getElementById('reservaId').value = reservaSeleccionada.id;
    document.getElementById('reservaUsuario').value = reservaSeleccionada.extendedProps.id_usuario;
    document.getElementById('reservaSala').value = reservaSeleccionada.extendedProps.id_sala;
    document.getElementById('reservaFecha').value = inicio.toISOString().split('T')[0];
    document.getElementById('reservaHoraInicio').value =
        inicio.toTimeString().split(' ')[0].substring(0, 5);
    document.getElementById('reservaHoraFin').value =
        fin.toTimeString().split(' ')[0].substring(0, 5);

    document.getElementById('reservaModalLabel').innerHTML =
        '<i class="fas fa-edit"></i> Editar Reserva';

    // Cerrar modal de detalle y abrir modal de reserva
    if (detalleModalInstance) {
        detalleModalInstance.hide();
    }

    setTimeout(() => {
        if (reservaModalInstance) {
            reservaModalInstance.show();
        }
    }, 300);
}

// Eliminar reserva
async function eliminarReserva() {
    if (!reservaSeleccionada) return;
    
    if (!confirm('¿Está seguro que desea eliminar esta reserva?')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/reservas/${reservaSeleccionada.id}`, {
            method: 'DELETE'
        });
        
        if (response.ok) {
            mostrarExito('Reserva eliminada exitosamente');
            if (detalleModalInstance) {
                detalleModalInstance.hide();
            }
            calendar.refetchEvents();
        } else {
            mostrarError('Error al eliminar la reserva');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarError('Error al eliminar la reserva');
    }
}

// Actualizar reserva desde el calendario (drag & drop)
async function actualizarReservaCalendario(event) {
    const inicio = new Date(event.start);
    const fin = new Date(event.end);
    
    const reserva = {
        id_sala: event.extendedProps.id_sala,
        id_usuario: event.extendedProps.id_usuario,
        fecha: inicio.toISOString().split('T')[0],
        hora_inicio: inicio.toTimeString().split(' ')[0],
        hora_fin: fin.toTimeString().split(' ')[0]
    };
    
    try {
        const response = await fetch(`/api/reservas/${event.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(reserva)
        });
        
        if (response.ok) {
            mostrarExito('Reserva actualizada');
        } else {
            mostrarError('Error al actualizar la reserva');
            calendar.refetchEvents();
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarError('Error al actualizar la reserva');
        calendar.refetchEvents();
    }
}

// Filtrar por sala
document.getElementById('salaFilter')?.addEventListener('change', function() {
    calendar.refetchEvents();
});

// Funciones de utilidad
function mostrarExito(mensaje) {
    // Puedes implementar una notificación más elegante con toast
    alert(mensaje);
}

function mostrarError(mensaje) {
    alert('Error: ' + mensaje);
}

function logout() {
    if (confirm('¿Está seguro que desea salir?')) {
        window.location.href = '/logout';
    }
}

// Limpiar backdrops residuales
function limpiarBackdrops() {
    const backdrops = document.querySelectorAll('.modal-backdrop');
    backdrops.forEach(backdrop => backdrop.remove());
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
}