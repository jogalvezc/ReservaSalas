/**
 * Sistema de Reserva de Salas - JavaScript Principal
 * Validaciones de cliente y lógica del calendario
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // ==========================================================================
    // Configuración y Constantes
    // ==========================================================================
    
    const CONFIG = {
        HORA_INICIO: '08:00',
        HORA_FIN: '19:00',
        HORA_INICIO_MINUTES: 8 * 60,    // 480 minutos
        HORA_FIN_MINUTES: 19 * 60,      // 1140 minutos
        DURACION_MINIMA: 30,            // minutos
        DURACION_MAXIMA: 330,           // 5.5 horas = 330 minutos
        INTERVALO: 30,                   // minutos
        API_ENDPOINTS: {
            reservas: '/api/reservas',
            salas: '/api/salas',
            disponibilidad: '/api/disponibilidad'
        }
    };

    // Colores para las salas
    const SALA_COLORS = [
        '#3182ce', '#38a169', '#d69e2e', '#e53e3e', '#805ad5',
        '#00b5d8', '#ed8936', '#667eea', '#48bb78', '#f56565'
    ];

    // ==========================================================================
    // Utilidades
    // ==========================================================================

    /**
     * Convierte hora HH:MM a minutos desde medianoche
     */
    function horaAMinutos(hora) {
        if (!hora) return 0;
        const [h, m] = hora.split(':').map(Number);
        return h * 60 + m;
    }

    /**
     * Convierte minutos a formato HH:MM
     */
    function minutosAHora(minutos) {
        const h = Math.floor(minutos / 60);
        const m = minutos % 60;
        return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`;
    }

    /**
     * Formatea duración en texto legible
     */
    function formatearDuracion(minutos) {
        if (minutos < 60) {
            return `${minutos} minutos`;
        }
        const horas = Math.floor(minutos / 60);
        const mins = minutos % 60;
        if (mins === 0) {
            return `${horas} hora${horas > 1 ? 's' : ''}`;
        }
        return `${horas} hora${horas > 1 ? 's' : ''} y ${mins} minutos`;
    }

    /**
     * Muestra notificación toast
     */
    function mostrarNotificacion(mensaje, tipo = 'info') {
        const toastContainer = document.getElementById('toast-container') || crearToastContainer();
        
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${tipo} border-0`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-${tipo === 'success' ? 'check-circle' : tipo === 'danger' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                    ${mensaje}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        toastContainer.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast, { delay: 5000 });
        bsToast.show();
        
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    }

    function crearToastContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        container.style.zIndex = '1100';
        document.body.appendChild(container);
        return container;
    }

    // ==========================================================================
    // Validaciones de Reglas de Negocio
    // ==========================================================================

    const Validador = {
        /**
         * Valida que la hora esté dentro del horario permitido
         */
        validarHorario(hora) {
            const minutos = horaAMinutos(hora);
            return minutos >= CONFIG.HORA_INICIO_MINUTES && minutos <= CONFIG.HORA_FIN_MINUTES;
        },

        /**
         * Valida que la hora sea múltiplo de 30 minutos
         */
        validarIntervalo(hora) {
            const minutos = horaAMinutos(hora);
            return minutos % CONFIG.INTERVALO === 0;
        },

        /**
         * Valida la duración de la reserva
         */
        validarDuracion(horaInicio, horaFin) {
            const inicio = horaAMinutos(horaInicio);
            const fin = horaAMinutos(horaFin);
            const duracion = fin - inicio;
            
            return {
                valido: duracion >= CONFIG.DURACION_MINIMA && duracion <= CONFIG.DURACION_MAXIMA,
                duracion: duracion,
                mensaje: duracion < CONFIG.DURACION_MINIMA 
                    ? `La duración mínima es ${CONFIG.DURACION_MINIMA} minutos`
                    : duracion > CONFIG.DURACION_MAXIMA
                    ? `La duración máxima es ${formatearDuracion(CONFIG.DURACION_MAXIMA)}`
                    : null
            };
        },

        /**
         * Valida que hora fin sea mayor que hora inicio
         */
        validarOrdenHoras(horaInicio, horaFin) {
            return horaAMinutos(horaFin) > horaAMinutos(horaInicio);
        },

        /**
         * Valida que la fecha no sea en el pasado
         */
        validarFecha(fecha) {
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            const fechaReserva = new Date(fecha);
            return fechaReserva >= hoy;
        },

        /**
         * Ejecuta todas las validaciones del formulario de reserva
         */
        validarReserva(datos) {
            const errores = [];

            // Validar sala seleccionada
            if (!datos.id_sala) {
                errores.push('Debe seleccionar una sala');
            }

            // Validar fecha
            if (!datos.fecha) {
                errores.push('Debe seleccionar una fecha');
            } else if (!this.validarFecha(datos.fecha)) {
                errores.push('No se pueden hacer reservas en fechas pasadas');
            }

            // Validar hora inicio
            if (!datos.hora_inicio) {
                errores.push('Debe seleccionar hora de inicio');
            } else {
                if (!this.validarHorario(datos.hora_inicio)) {
                    errores.push(`La hora de inicio debe estar entre ${CONFIG.HORA_INICIO} y ${CONFIG.HORA_FIN}`);
                }
                if (!this.validarIntervalo(datos.hora_inicio)) {
                    errores.push('La hora de inicio debe ser en intervalos de 30 minutos');
                }
            }

            // Validar hora fin
            if (!datos.hora_fin) {
                errores.push('Debe seleccionar hora de fin');
            } else {
                if (!this.validarHorario(datos.hora_fin)) {
                    errores.push(`La hora de fin debe estar entre ${CONFIG.HORA_INICIO} y ${CONFIG.HORA_FIN}`);
                }
                if (!this.validarIntervalo(datos.hora_fin)) {
                    errores.push('La hora de fin debe ser en intervalos de 30 minutos');
                }
            }

            // Validar orden de horas
            if (datos.hora_inicio && datos.hora_fin) {
                if (!this.validarOrdenHoras(datos.hora_inicio, datos.hora_fin)) {
                    errores.push('La hora de fin debe ser posterior a la hora de inicio');
                } else {
                    // Validar duración
                    const validacionDuracion = this.validarDuracion(datos.hora_inicio, datos.hora_fin);
                    if (!validacionDuracion.valido) {
                        errores.push(validacionDuracion.mensaje);
                    }
                }
            }

            return {
                valido: errores.length === 0,
                errores: errores
            };
        }
    };

    // ==========================================================================
    // Formulario de Reserva
    // ==========================================================================

    const FormReserva = {
        form: document.getElementById('formReserva'),
        selectSala: document.getElementById('sala'),
        inputFecha: document.getElementById('fecha'),
        inputHoraInicio: document.getElementById('hora_inicio'),
        inputHoraFin: document.getElementById('hora_fin'),
        infoDuracion: document.getElementById('info-duracion'),
        duracionTexto: document.getElementById('duracion-texto'),
        errorReserva: document.getElementById('error-reserva'),
        errorTexto: document.getElementById('error-texto'),

        init() {
            if (!this.form) return;

            // Configurar fecha mínima (hoy)
            const hoy = new Date().toISOString().split('T')[0];
            if (this.inputFecha) {
                this.inputFecha.min = hoy;
                this.inputFecha.value = hoy;
            }

            // Eventos de validación en tiempo real
            this.inputHoraInicio?.addEventListener('change', () => this.actualizarDuracion());
            this.inputHoraFin?.addEventListener('change', () => this.actualizarDuracion());

            // Evento de submit
            this.form.addEventListener('submit', (e) => this.handleSubmit(e));

            // Resetear formulario al cerrar modal
            const modal = document.getElementById('modalReserva');
            modal?.addEventListener('hidden.bs.modal', () => this.resetForm());
        },

        actualizarDuracion() {
            const horaInicio = this.inputHoraInicio?.value;
            const horaFin = this.inputHoraFin?.value;

            if (!horaInicio || !horaFin) {
                this.infoDuracion.style.display = 'none';
                this.errorReserva.style.display = 'none';
                return;
            }

            // Validar orden de horas
            if (!Validador.validarOrdenHoras(horaInicio, horaFin)) {
                this.mostrarError('La hora de fin debe ser posterior a la hora de inicio');
                this.infoDuracion.style.display = 'none';
                return;
            }

            // Validar duración
            const validacion = Validador.validarDuracion(horaInicio, horaFin);
            
            if (!validacion.valido) {
                this.mostrarError(validacion.mensaje);
                this.infoDuracion.style.display = 'none';
            } else {
                this.errorReserva.style.display = 'none';
                this.duracionTexto.textContent = `Duración: ${formatearDuracion(validacion.duracion)}`;
                this.infoDuracion.style.display = 'block';
            }
        },

        mostrarError(mensaje) {
            this.errorTexto.textContent = mensaje;
            this.errorReserva.style.display = 'block';
        },

        handleSubmit(e) {
            const datos = {
                id_sala: this.selectSala?.value,
                fecha: this.inputFecha?.value,
                hora_inicio: this.inputHoraInicio?.value,
                hora_fin: this.inputHoraFin?.value
            };

            const validacion = Validador.validarReserva(datos);

            if (!validacion.valido) {
                e.preventDefault();
                this.mostrarError(validacion.errores.join('. '));
                return false;
            }

            // Si pasa validación, el formulario se envía normalmente
            return true;
        },

        resetForm() {
            this.form?.reset();
            this.infoDuracion.style.display = 'none';
            this.errorReserva.style.display = 'none';
            
            // Restaurar fecha mínima
            const hoy = new Date().toISOString().split('T')[0];
            if (this.inputFecha) {
                this.inputFecha.value = hoy;
            }
        }
    };

    // ==========================================================================
    // Formulario de Sala
    // ==========================================================================

    const FormSala = {
        form: document.getElementById('formSala'),

        init() {
            if (!this.form) return;

            this.form.addEventListener('submit', (e) => this.handleSubmit(e));

            // Resetear al cerrar modal
            const modal = document.getElementById('modalNuevaSala');
            modal?.addEventListener('hidden.bs.modal', () => this.form.reset());
        },

        handleSubmit(e) {
            const nombre = document.getElementById('nombre_sala')?.value.trim();
            const capacidad = parseInt(document.getElementById('capacidad')?.value) || 0;

            if (!nombre) {
                e.preventDefault();
                mostrarNotificacion('El nombre de la sala es obligatorio', 'danger');
                return false;
            }

            if (capacidad < 1) {
                e.preventDefault();
                mostrarNotificacion('La capacidad debe ser al menos 1 persona', 'danger');
                return false;
            }

            return true;
        }
    };

    // ==========================================================================
    // Calendario
    // ==========================================================================

    const Calendario = {
        calendar: null,
        container: document.getElementById('calendar'),

        init() {
            if (!this.container) return;

            // Verificar que FullCalendar esté disponible
            if (typeof FullCalendar === 'undefined') {
                console.error('FullCalendar no está cargado');
                this.container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-exclamation-triangle"></i>
                        <h6>Error al cargar el calendario</h6>
                        <p>Por favor recargue la página</p>
                    </div>
                `;
                return;
            }

            this.calendar = new FullCalendar.Calendar(this.container, {
                initialView: 'dayGridMonth',
                locale: 'es',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                buttonText: {
                    today: 'Hoy',
                    month: 'Mes',
                    week: 'Semana',
                    day: 'Día'
                },
                slotMinTime: CONFIG.HORA_INICIO,
                slotMaxTime: CONFIG.HORA_FIN,
                slotDuration: '00:30:00',
                allDaySlot: false,
                weekends: false, // Solo días laborales
                selectable: true,
                selectMirror: true,
                editable: false,
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                },
                
                // Eventos (se cargarán desde el backend)
                events: this.cargarEventos.bind(this),
                
                // Click en fecha (para admin)
                dateClick: this.handleDateClick.bind(this),
                
                // Click en evento
                eventClick: this.handleEventClick.bind(this),
                
                // Hover en evento
                eventMouseEnter: this.handleEventHover.bind(this),
                eventMouseLeave: this.handleEventLeave.bind(this)
            });

            this.calendar.render();
        },

        async cargarEventos(fetchInfo, successCallback, failureCallback) {
            try {
                // Por ahora retornamos eventos de ejemplo
                // En producción, esto se conectará al backend
                const eventos = await this.fetchReservas(fetchInfo.start, fetchInfo.end);
                successCallback(eventos);
            } catch (error) {
                console.error('Error cargando eventos:', error);
                failureCallback(error);
            }
        },

        async fetchReservas(start, end) {
            // TODO: Conectar con API real del backend
            // Por ahora retornamos datos de ejemplo
            return [
                // Ejemplo de eventos
                /*
                {
                    id: '1',
                    title: 'Sala A - Reunión',
                    start: '2024-01-15T09:00:00',
                    end: '2024-01-15T10:30:00',
                    backgroundColor: SALA_COLORS[0],
                    extendedProps: {
                        sala: 'Sala A',
                        usuario: 'Admin'
                    }
                }
                */
            ];
        },

        handleDateClick(info) {
            // Solo para administradores
            const modalReserva = document.getElementById('modalReserva');
            if (!modalReserva) return;

            // Pre-llenar fecha
            const inputFecha = document.getElementById('fecha');
            if (inputFecha) {
                inputFecha.value = info.dateStr;
            }

            // Abrir modal
            const modal = new bootstrap.Modal(modalReserva);
            modal.show();
        },

        handleEventClick(info) {
            // Mostrar detalles de la reserva
            const evento = info.event;
            const props = evento.extendedProps;
            
            // TODO: Mostrar modal con detalles y opciones de editar/eliminar
            console.log('Reserva:', evento.title, props);
        },

        handleEventHover(info) {
            // Mostrar tooltip con información
            info.el.setAttribute('title', 
                `${info.event.title}\n` +
                `Hora: ${info.event.start.toLocaleTimeString('es', {hour: '2-digit', minute: '2-digit'})} - ` +
                `${info.event.end.toLocaleTimeString('es', {hour: '2-digit', minute: '2-digit'})}`
            );
        },

        handleEventLeave(info) {
            info.el.removeAttribute('title');
        },

        refrescar() {
            if (this.calendar) {
                this.calendar.refetchEvents();
            }
        }
    };

    // ==========================================================================
    // Lista de Salas
    // ==========================================================================

    const ListaSalas = {
        container: document.getElementById('lista-salas'),
        containerAdmin: document.getElementById('lista-salas-admin'),

        init() {
            this.cargarSalas();
        },

        async cargarSalas() {
            // TODO: Conectar con API real
            // Por ahora mostramos ejemplo estático
            const salas = await this.fetchSalas();
            this.renderSalas(salas);
            this.renderSalasAdmin(salas);
            this.llenarSelectSalas(salas);
        },

        async fetchSalas() {
            // TODO: Conectar con API real del backend
            // Ejemplo estático
            return [
                { id: 1, nombre: 'Sala A', capacidad: 10, activa: true },
                { id: 2, nombre: 'Sala B', capacidad: 6, activa: true },
                { id: 3, nombre: 'Sala C', capacidad: 4, activa: true }
            ];
        },

        renderSalas(salas) {
            if (!this.container) return;

            if (salas.length === 0) {
                this.container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-building"></i>
                        <p class="small">No hay salas disponibles</p>
                    </div>
                `;
                return;
            }

            this.container.innerHTML = salas
                .filter(s => s.activa)
                .map((sala, index) => `
                    <div class="sala-item" data-sala-id="${sala.id}">
                        <div class="sala-icon" style="background-color: ${SALA_COLORS[index % SALA_COLORS.length]}">
                            <i class="bi bi-building"></i>
                        </div>
                        <div class="sala-info">
                            <p class="sala-name">${this.escapeHtml(sala.nombre)}</p>
                            <p class="sala-capacity">${sala.capacidad} personas</p>
                        </div>
                        <div class="sala-status ${sala.activa ? '' : 'inactive'}"></div>
                    </div>
                `).join('');

            // Eventos de click para filtrar calendario
            this.container.querySelectorAll('.sala-item').forEach(item => {
                item.addEventListener('click', () => this.filtrarPorSala(item.dataset.salaId));
            });
        },

        renderSalasAdmin(salas) {
            if (!this.containerAdmin) return;

            if (salas.length === 0) {
                this.containerAdmin.innerHTML = `
                    <div class="alert alert-info">
                        No hay salas registradas
                    </div>
                `;
                return;
            }

            this.containerAdmin.innerHTML = `
                <table class="table table-admin table-hover">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Capacidad</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${salas.map(sala => `
                            <tr>
                                <td><strong>${this.escapeHtml(sala.nombre)}</strong></td>
                                <td>${sala.capacidad} personas</td>
                                <td>
                                    <span class="badge-status ${sala.activa ? 'badge-active' : 'badge-inactive'}">
                                        ${sala.activa ? 'Activa' : 'Inactiva'}
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                            onclick="ListaSalas.editarSala(${sala.id})"
                                            title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-${sala.activa ? 'warning' : 'success'}" 
                                            onclick="ListaSalas.toggleSala(${sala.id}, ${!sala.activa})"
                                            title="${sala.activa ? 'Desactivar' : 'Activar'}">
                                        <i class="bi bi-${sala.activa ? 'pause' : 'play'}"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        },

        llenarSelectSalas(salas) {
            const select = document.getElementById('sala');
            if (!select) return;

            select.innerHTML = '<option value="">Seleccione una sala</option>';
            
            salas.filter(s => s.activa).forEach(sala => {
                const option = document.createElement('option');
                option.value = sala.id;
                option.textContent = `${sala.nombre} (${sala.capacidad} personas)`;
                select.appendChild(option);
            });
        },

        filtrarPorSala(salaId) {
            // TODO: Implementar filtrado del calendario por sala
            console.log('Filtrar por sala:', salaId);
            
            // Toggle clase active
            this.container.querySelectorAll('.sala-item').forEach(item => {
                item.classList.toggle('active', item.dataset.salaId === salaId);
            });
        },

        editarSala(id) {
            // TODO: Implementar edición de sala
            console.log('Editar sala:', id);
        },

        toggleSala(id, activar) {
            // TODO: Implementar activar/desactivar sala
            console.log('Toggle sala:', id, activar);
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    // Exponer para eventos onclick en HTML
    window.ListaSalas = ListaSalas;

    // ==========================================================================
    // Inicialización
    // ==========================================================================

    function init() {
        FormReserva.init();
        FormSala.init();
        Calendario.init();
        ListaSalas.init();

        console.log('Sistema de Reservas inicializado');
    }

    init();
});

