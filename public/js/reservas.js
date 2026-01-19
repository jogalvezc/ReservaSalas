/**
 * Sistema de Reserva de Salas
 */

// Configuración
const CONFIG = {
    HORA_INICIO: '08:00',
    HORA_FIN: '19:00',
    HORA_INICIO_MINUTES: 480,
    HORA_FIN_MINUTES: 1140,
    DURACION_MINIMA: 30,
    DURACION_MAXIMA: 330,
    INTERVALO: 10,
    API: { reservas: '/api/reservas', salas: '/api/salas' }
};

const SALA_COLORS = ['#3182ce', '#38a169', '#d69e2e', '#e53e3e', '#805ad5', '#00b5d8', '#ed8936', '#667eea'];

// Utilidades
const Utils = {
    horaAMinutos: (h) => h ? h.split(':').reduce((a, b) => a * 60 + +b, 0) : 0,
    minutosAHora: (m) => {
        const horas = Math.floor(m / 60);
        const mins = m % 60;
        return `${String(horas).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
    },
    formatearDuracion: (m) => m < 60 ? `${m} min` : `${Math.floor(m/60)}h ${m%60 ? m%60 + 'min' : ''}`,
    $(id) { return document.getElementById(id); },

    generarOpcionesHora() {
        const opciones = [];
        for (let minutos = CONFIG.HORA_INICIO_MINUTES; minutos <= CONFIG.HORA_FIN_MINUTES; minutos += CONFIG.INTERVALO) {
            const hora = this.minutosAHora(minutos);
            opciones.push({ valor: hora, texto: hora });
        }
        return opciones;
    },

    toast(msg, tipo = 'info') {
        const container = this.$('toast-container');
        const tpl = this.$('tpl-toast');
        if (!container || !tpl) return;

        const icons = { success: 'check-circle', danger: 'exclamation-triangle', info: 'info-circle' };
        const clone = tpl.content.cloneNode(true);
        const toast = clone.querySelector('.toast');

        toast.classList.add('text-white', `bg-${tipo}`);
        toast.querySelector('.bi').classList.add(`bi-${icons[tipo]}`);
        toast.querySelector('.msg').textContent = msg;

        container.appendChild(clone);
        new bootstrap.Toast(toast, { delay: 4000 }).show();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    }
};

// API
const API = {
    async request(method, url, data) {
        const opts = { method, headers: { 'Content-Type': 'application/json' } };
        if (data) opts.body = JSON.stringify(data);
        return (await fetch(url, opts)).json();
    },
    get: (url) => API.request('GET', url),
    post: (url, data) => API.request('POST', url, data),
    put: (url, data) => API.request('PUT', url, data),
    delete: (url) => API.request('DELETE', url)
};

// Validador
const Validador = {
    horarioValido: (h) => Utils.horaAMinutos(h) >= CONFIG.HORA_INICIO_MINUTES && Utils.horaAMinutos(h) <= CONFIG.HORA_FIN_MINUTES,
    ordenValido: (i, f) => Utils.horaAMinutos(f) > Utils.horaAMinutos(i),
    fechaValida: (f) => {
        const fechaSeleccionada = new Date(f + 'T00:00:00');
        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);
        return fechaSeleccionada >= hoy;
    },

    duracion(i, f) {
        const d = Utils.horaAMinutos(f) - Utils.horaAMinutos(i);
        return { valido: d >= CONFIG.DURACION_MINIMA && d <= CONFIG.DURACION_MAXIMA, duracion: d };
    },

    validar(datos) {
        const e = [];
        if (!datos.id_sala) e.push('Seleccione sala');
        if (!datos.fecha) e.push('Seleccione fecha');
        else if (!this.fechaValida(datos.fecha)) e.push('Fecha pasada');

        // Validar horas (aceptar formato HH:MM o HH:MM:SS)
        const horaInicioSinSegundos = datos.hora_inicio ? datos.hora_inicio.substring(0, 5) : '';
        const horaFinSinSegundos = datos.hora_fin ? datos.hora_fin.substring(0, 5) : '';

        if (!horaInicioSinSegundos || !this.horarioValido(horaInicioSinSegundos)) e.push('Hora inicio inválida');
        if (!horaFinSinSegundos || !this.horarioValido(horaFinSinSegundos)) e.push('Hora fin inválida');
        if (horaInicioSinSegundos && horaFinSinSegundos) {
            if (!this.ordenValido(horaInicioSinSegundos, horaFinSinSegundos)) e.push('Hora fin debe ser posterior');
            else if (!this.duracion(horaInicioSinSegundos, horaFinSinSegundos).valido) e.push('Duración inválida (30min - 5.5h)');
        }
        return { valido: !e.length, errores: e };
    }
};

// Módulo Salas
const Salas = {
    cache: [],

    msg(container, texto) {
        const tpl = Utils.$('tpl-msg');
        if (!tpl) return;
        const clone = tpl.content.cloneNode(true);
        clone.querySelector('p').textContent = texto;
        container.innerHTML = '';
        container.appendChild(clone);
    },

    init() {
        this.cargar();
        this.initFormulario();
    },

    async cargar() {
        const container = Utils.$('lista-salas');
        if (!container) return;

        try {
            const res = await API.get(CONFIG.API.salas);
            if (!res.success) throw new Error();

            this.cache = res.data;
            this.render(container, res.data.filter(s => s.activa));
            this.llenarSelect(res.data.filter(s => s.activa));
        } catch {
            this.msg(container, 'Error cargando');
        }
    },

    render(container, salas) {
        const tpl = Utils.$('tpl-sala');
        if (!tpl) return;

        container.innerHTML = '';

        if (!salas.length) {
            this.msg(container, 'Sin salas');
            return;
        }

        salas.forEach((s, i) => {
            const clone = tpl.content.cloneNode(true);
            const item = clone.querySelector('.sala-item');

            item.dataset.id = s.id_sala;
            item.querySelector('.sala-icon').style.background = SALA_COLORS[i % SALA_COLORS.length];
            item.querySelector('.sala-name').textContent = s.nombre;
            item.querySelector('.sala-capacity').textContent = `${s.capacidad} pers.`;

            // Agregar evento al botón de editar si existe
            const editBtn = clone.querySelector('.sala-edit-btn');
            if (editBtn) {
                editBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.abrirModalEditar(s);
                });
            }

            container.appendChild(clone);
        });
    },

    llenarSelect(salas) {
        const sel = Utils.$('sala'), tpl = Utils.$('tpl-option');
        if (!sel || !tpl) return;

        // Mantener primera opción del HTML
        while (sel.options.length > 1) sel.remove(1);

        salas.forEach(s => {
            const clone = tpl.content.cloneNode(true);
            const opt = clone.querySelector('option');
            opt.value = s.id_sala;
            opt.textContent = `${s.nombre} (${s.capacidad})`;
            sel.appendChild(clone);
        });
    },

    initFormulario() {
        const formNueva = Utils.$('formNuevaSala');
        const formEditar = Utils.$('formEditarSala');

        // Formulario de nueva sala
        if (formNueva) {
            formNueva.addEventListener('submit', async (e) => {
                e.preventDefault();

                const datos = {
                    nombre: Utils.$('nombre_sala')?.value.trim(),
                    capacidad: +Utils.$('capacidad_sala')?.value
                };

                // Validación básica del lado del cliente
                if (!datos.nombre || datos.nombre.length < 3) {
                    return Utils.toast('El nombre debe tener al menos 3 caracteres', 'danger');
                }
                if (!datos.capacidad || datos.capacidad < 1 || datos.capacidad > 1000) {
                    return Utils.toast('La capacidad debe estar entre 1 y 1000', 'danger');
                }

                const res = await API.post(CONFIG.API.salas, datos);

                if (res.success) {
                    bootstrap.Modal.getInstance(Utils.$('modalNuevaSala'))?.hide();
                    Utils.toast('Sala creada correctamente', 'success');
                    this.cargar();
                    formNueva.reset();
                } else {
                    const mensaje = res.errores ? Object.values(res.errores).join('. ') : res.message || 'Error al crear sala';
                    Utils.toast(mensaje, 'danger');
                }
            });
        }

        // Formulario de editar sala
        if (formEditar) {
            formEditar.addEventListener('submit', async (e) => {
                e.preventDefault();

                const idSala = +Utils.$('edit_id_sala')?.value;
                const datos = {
                    nombre: Utils.$('edit_nombre_sala')?.value.trim(),
                    capacidad: +Utils.$('edit_capacidad_sala')?.value,
                    activa: Utils.$('edit_activa_sala')?.checked
                };

                // Validación básica del lado del cliente
                if (!datos.nombre || datos.nombre.length < 3) {
                    return Utils.toast('El nombre debe tener al menos 3 caracteres', 'danger');
                }
                if (!datos.capacidad || datos.capacidad < 1 || datos.capacidad > 1000) {
                    return Utils.toast('La capacidad debe estar entre 1 y 1000', 'danger');
                }

                const res = await API.request('PUT', `${CONFIG.API.salas}/${idSala}`, datos);

                if (res.success) {
                    bootstrap.Modal.getInstance(Utils.$('modalEditarSala'))?.hide();
                    Utils.toast('Sala actualizada correctamente', 'success');
                    this.cargar();
                    formEditar.reset();
                } else {
                    const mensaje = res.errores ? Object.values(res.errores).join('. ') : res.message || 'Error al actualizar sala';
                    Utils.toast(mensaje, 'danger');
                }
            });
        }
    },

    abrirModalEditar(sala) {
        Utils.$('edit_id_sala').value = sala.id_sala;
        Utils.$('edit_nombre_sala').value = sala.nombre;
        Utils.$('edit_capacidad_sala').value = sala.capacidad;
        Utils.$('edit_activa_sala').checked = sala.activa;

        new bootstrap.Modal(Utils.$('modalEditarSala')).show();
    }
};

// Módulo Reservas
const Reservas = {
    calendar: null,
    seleccionada: null,

    init() {
        this.initCalendario();
        this.initFormulario();
        this.initEventos();
    },

    initCalendario() {
        const el = Utils.$('calendar');
        if (!el || typeof FullCalendar === 'undefined') return;

        this.calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            locale: 'es',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', day: 'Día' },
            slotMinTime: CONFIG.HORA_INICIO,
            slotMaxTime: CONFIG.HORA_FIN,
            slotDuration: '00:30:00',
            allDaySlot: false,
            eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            events: (_, ok, fail) => this.cargarEventos(ok, fail),
            dateClick: (i) => this.abrirModal(i.dateStr),
            eventClick: (i) => this.verDetalle(i.event)
        });
        this.calendar.render();
    },

    async cargarEventos(ok, fail) {
        try {
            const res = await API.get(CONFIG.API.reservas);
            if (!res.success) return fail();
            ok(res.data.map((r, i) => ({
                id: r.id_reserva,
                title: `${r.sala?.nombre} - ${r.usuario?.username}`,
                start: `${r.fecha}T${r.hora_inicio}`,
                end: `${r.fecha}T${r.hora_fin}`,
                backgroundColor: SALA_COLORS[(r.sala?.id_sala || i) % SALA_COLORS.length],
                extendedProps: { id: r.id_reserva, sala: r.sala, usuario: r.usuario }
            })));
        } catch { fail(); }
    },

    abrirModal(fecha) {
        const modal = Utils.$('modalReserva');
        if (!modal) return;
        const f = Utils.$('fecha');
        if (f) f.value = fecha || new Date().toISOString().split('T')[0];
        new bootstrap.Modal(modal).show();
    },

    verDetalle(ev) {
        const p = ev.extendedProps;
        this.seleccionada = p.id;
        Utils.$('detalle-sala').textContent = p.sala?.nombre || '-';
        Utils.$('detalle-usuario').textContent = p.usuario?.username || '-';
        Utils.$('detalle-fecha').textContent = ev.startStr.split('T')[0];
        Utils.$('detalle-horario').textContent = `${ev.startStr.split('T')[1]?.slice(0,5)} - ${ev.endStr.split('T')[1]?.slice(0,5)}`;
        new bootstrap.Modal(Utils.$('modalDetallesReserva')).show();
    },

    initFormulario() {
        const form = Utils.$('formReserva');
        if (!form) return;

        const fecha = Utils.$('fecha');
        if (fecha) fecha.min = fecha.value = new Date().toISOString().split('T')[0];

        // Llenar selectores de hora
        const horaInicio = Utils.$('hora_inicio');
        const horaFin = Utils.$('hora_fin');

        if (horaInicio && horaFin) {
            const opciones = Utils.generarOpcionesHora();

            opciones.forEach(opt => {
                const optInicio = document.createElement('option');
                optInicio.value = opt.valor;
                optInicio.textContent = opt.texto;
                horaInicio.appendChild(optInicio);

                const optFin = document.createElement('option');
                optFin.value = opt.valor;
                optFin.textContent = opt.texto;
                horaFin.appendChild(optFin);
            });

            // Event listeners para mostrar duración
            ['hora_inicio', 'hora_fin'].forEach(id => {
                Utils.$(id)?.addEventListener('change', () => {
                    const hi = Utils.$('hora_inicio')?.value, hf = Utils.$('hora_fin')?.value;
                    const info = Utils.$('info-duracion'), txt = Utils.$('duracion-texto');
                    if (hi && hf && Validador.ordenValido(hi, hf)) {
                        const d = Validador.duracion(hi, hf);
                        if (d.valido && info && txt) {
                            txt.textContent = `Duración: ${Utils.formatearDuracion(d.duracion)}`;
                            info.style.display = 'block';
                        }
                    }
                });
            });
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Obtener el ID del usuario actual desde el servidor (esto puede necesitar ajustes según tu implementación)
            // Por ahora, usaremos una llamada a la API para obtener los datos del usuario actual
            let userId = 1; // Valor por defecto temporal

            try {
                const userResponse = await fetch('/api/auth/me');
                const userData = await userResponse.json();

                if (userData.success) {
                    userId = userData.data.id_usuario;
                } else {
                    Utils.toast('Error obteniendo datos de usuario', 'danger');
                    return;
                }
            } catch (error) {
                Utils.toast('Error de conexión al obtener datos de usuario', 'danger');
                return;
            }

            const datos = {
                id_sala: +Utils.$('sala')?.value,
                id_usuario: userId,
                fecha: Utils.$('fecha')?.value,
                hora_inicio: Utils.$('hora_inicio')?.value + ':00',
                hora_fin: Utils.$('hora_fin')?.value + ':00'
            };

            const v = Validador.validar(datos);
            if (!v.valido) return Utils.toast(v.errores.join('. '), 'danger');

            const res = await API.post(CONFIG.API.reservas, datos);
            if (res.success) {
                bootstrap.Modal.getInstance(Utils.$('modalReserva'))?.hide();
                Utils.toast('Reserva creada', 'success');
                this.calendar?.refetchEvents();
                form.reset();
                // Restaurar opciones por defecto
                if (horaInicio) horaInicio.selectedIndex = 0;
                if (horaFin) horaFin.selectedIndex = 0;
            } else {
                Utils.toast(res.message || 'Error', 'danger');
            }
        });
    },

    initEventos() {
        Utils.$('btnEliminarReserva')?.addEventListener('click', async () => {
            if (!this.seleccionada || !confirm('¿Eliminar reserva?')) return;
            const res = await API.delete(`${CONFIG.API.reservas}/${this.seleccionada}`);
            if (res.success) {
                bootstrap.Modal.getInstance(Utils.$('modalDetallesReserva'))?.hide();
                Utils.toast('Reserva eliminada', 'success');
                this.calendar?.refetchEvents();
            } else {
                Utils.toast('Error al eliminar', 'danger');
            }
        });

        Utils.$('btn-refresh')?.addEventListener('click', () => {
            this.calendar?.refetchEvents();
            Salas.cargar();
            Utils.toast('Actualizado', 'success');
        });

        Utils.$('btn-today')?.addEventListener('click', () => this.calendar?.today());
    }
};

// Inicialización
document.addEventListener('DOMContentLoaded', () => {
    Salas.init();
    Reservas.init();
});
