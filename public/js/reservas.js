document.getElementById('btnReservas').addEventListener('click', async () => {
    try {
        console.log('Botón "Obtener reservas" clickeado');

        const response = await fetch('/api/reservas', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            },
        });

        console.log('Estado de la respuesta:', response.status);

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        // Antes de parsear como JSON, vamos a ver qué tipo de contenido recibimos
        const contentType = response.headers.get('content-type');
        console.log('Tipo de contenido:', contentType);

        if (!contentType || !contentType.includes('application/json')) {
            const textResponse = await response.text();
            console.error('Respuesta recibida (no JSON):', textResponse);
            throw new Error('La respuesta no es JSON válido');
        }

        const resp = await response.json();
        console.log('Datos recibidos:', resp);

        if (resp.success) {
            renderCalendar(resp.data);
        } else {
            console.error('Error en la respuesta:', resp.message);
            alert('Error al cargar reservas: ' + (resp.message || ''));
        }
    } catch (error) {
        console.error('Error al obtener reservas:', error);
        alert('Error al conectar con el servidor. Revisa la consola para más detalles.');
    }
});

function renderCalendar(reservas) {
    const calendar = document.getElementById('calendar');
    calendar.innerHTML = '';

    if (!reservas || !Array.isArray(reservas) || reservas.length === 0) {
        calendar.innerHTML = '<p>No hay reservas disponibles</p>';
        return;
    }

    // Obtener el mes y año actual o usar el primer registro como referencia
    const today = new Date();
    const currentMonth = today.getMonth();
    const currentYear = today.getFullYear();

    // Crear el calendario
    const calendarHtml = createCalendar(currentMonth, currentYear, reservas);
    calendar.innerHTML = calendarHtml;
}

function createCalendar(month, year, reservas) {
    const monthNames = [
        "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
        "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
    ];

    // Crear el encabezado del calendario
    let html = `
        <div class="calendar-container">
            <h3>${monthNames[month]} ${year}</h3>
            <div class="weekdays">
                <div class="weekday">Dom</div>
                <div class="weekday">Lun</div>
                <div class="weekday">Mar</div>
                <div class="weekday">Mié</div>
                <div class="weekday">Jue</div>
                <div class="weekday">Vie</div>
                <div class="weekday">Sáb</div>
            </div>
            <div class="days-grid">
    `;

    // Obtener el primer día del mes y el número de días en el mes
    const firstDay = new Date(year, month, 1).getDay(); // 0 = Domingo, 1 = Lunes, etc.
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    // Rellenar los días vacíos antes del primer día del mes
    for (let i = 0; i < firstDay; i++) {
        html += '<div class="day empty"></div>';
    }

    // Agregar cada día del mes
    for (let day = 1; day <= daysInMonth; day++) {
        const currentDate = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

        // Buscar reservas para esta fecha
        const dayReservas = reservas.filter(reserva => {
            // Comparar la fecha de la reserva con la fecha actual
            const reservaDate = reserva.fecha_inicio || reserva.fecha || null;
            // Convertir a formato YYYY-MM-DD si es necesario
            if (reservaDate) {
                const dateObj = new Date(reservaDate);
                const formattedDate = dateObj.toISOString().split('T')[0];
                return formattedDate === currentDate;
            }
            return false;
        });

        // Determinar si hay reservas en este día
        const hasReservas = dayReservas.length > 0;
        const dayClass = hasReservas ? 'day has-reservas' : 'day';

        html += `<div class="${dayClass}" data-date="${currentDate}">
                    <div class="day-number">${day}</div>`;

        if (hasReservas) {
            html += '<div class="reservas-list">';
            dayReservas.forEach(reserva => {
                html += `<div class="reserva-item">
                            <div class="reserva-sala">${reserva.sala?.nombre || 'Sala N/A'}</div>
                            <div class="reserva-hora">${reserva.hora_inicio || 'N/A'} - ${reserva.hora_fin || 'N/A'}</div>
                            <div class="reserva-usuario">${reserva.usuario?.username || 'Usuario N/A'}</div>
                         </div>`;
            });
            html += '</div>';
        }

        html += '</div>';
    }

    html += `
            </div>
        </div>
    `;

    return html;
}
