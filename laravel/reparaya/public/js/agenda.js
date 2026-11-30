// Agenda de Servicios (technician/agenda.blade.php)
// Gestiona: paginación lateral (10/página), calendario mensual/semanal/diario y modal de detalle.

document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('agendaIncidentsData');
    const incidents = dataEl ? JSON.parse(dataEl.textContent || '[]') : [];

    // Agrupar incidencias por clave YYYY-MM-DD para consulta rápida
    const incidentsByDate = incidents.reduce((acc, inc) => {
        if (!inc.date_key) return acc;
        if (!acc[inc.date_key]) acc[inc.date_key] = [];
        acc[inc.date_key].push(inc);
        return acc;
    }, {});

    // Ordenar las incidencias de cada día por hora ascendente (08:00 -> 09:00 -> 12:00)
    Object.values(incidentsByDate).forEach((dayList) => {
        dayList.sort((a, b) => (a.time_formatted || '').localeCompare(b.time_formatted || ''));
    });

    const incidentsById = new Map(incidents.map((inc) => [String(inc.id), inc]));

    // =========================================================================
    // 1. PAGINACIÓN DE TARJETAS DE INCIDENCIAS (10 POR PÁGINA)
    // =========================================================================
    const CARDS_PER_PAGE = 12;
    const incidentCards = Array.from(document.querySelectorAll('[data-incident-card]'));
    const paginationBar = document.getElementById('agendaIncidentsPagination');
    const paginationInfo = document.getElementById('agendaPaginationInfo');
    const prevPageBtn = document.getElementById('agendaPrevPage');
    const nextPageBtn = document.getElementById('agendaNextPage');
    let currentCardPage = 1;

    function renderCardsPage() {
        const total = incidentCards.length;
        if (total === 0 || !paginationBar) return;

        const totalPages = Math.max(1, Math.ceil(total / CARDS_PER_PAGE));
        if (currentCardPage > totalPages) currentCardPage = totalPages;

        const start = (currentCardPage - 1) * CARDS_PER_PAGE;
        const end = start + CARDS_PER_PAGE;

        incidentCards.forEach((card, idx) => {
            card.classList.toggle('d-none', idx < start || idx >= end);
        });

        const from = start + 1;
        const to = Math.min(end, total);
        if (paginationInfo) {
            paginationInfo.innerHTML = `Mostrando <span class="text-light fw-semibold">${from}-${to}</span> de <span class="text-light fw-semibold">${total}</span>`;
        }
        if (prevPageBtn) prevPageBtn.disabled = currentCardPage <= 1;
        if (nextPageBtn) nextPageBtn.disabled = currentCardPage >= totalPages;
    }

    if (prevPageBtn) {
        prevPageBtn.addEventListener('click', () => {
            if (currentCardPage > 1) {
                currentCardPage -= 1;
                renderCardsPage();
            }
        });
    }

    if (nextPageBtn) {
        nextPageBtn.addEventListener('click', () => {
            const totalPages = Math.ceil(incidentCards.length / CARDS_PER_PAGE);
            if (currentCardPage < totalPages) {
                currentCardPage += 1;
                renderCardsPage();
            }
        });
    }

    renderCardsPage();

    // =========================================================================
    // 2. CALENDARIO DINÁMICO (MENSUAL, SEMANAL Y DIARIO)
    // =========================================================================
    let currentView = 'mensual';
    let referenceDate = new Date();

    const viewButtons = document.querySelectorAll('[data-agenda-view]');
    const navButtons = document.querySelectorAll('[data-period-nav]');
    const calendarTitle = document.getElementById('tituloCalendario');

    const viewContainers = {
        mensual: document.getElementById('contenedorMensual'),
        semanal: document.getElementById('contenedorSemanal'),
        diaria: document.getElementById('contenedorDiario'),
    };

    const formatDateKey = (date) => {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const todayKey = formatDateKey(new Date());

    const escapeHtml = (value) =>
        String(value ?? '')
            .replace(/\u0026/g, '\u0026amp;')
            .replace(/\u003C/g, '\u0026lt;')
            .replace(/\u003E/g, '\u0026gt;')
            .replace(/\u0022/g, '\u0026quot;')
            .replace(/\u0027/g, '\u0026#039;');

    function getStatusBadgeClass(status) {
        switch (status) {
            case 'Finalizada':
                return 'badge-status-finalizada';
            case 'Asignada':
                return 'badge-status-asignada';
            case 'En curso':
                return 'badge-status-en-curso';
            case 'Cancelada':
                return 'bg-secondary bg-opacity-50 border border-secondary text-light';
            default:
                return 'badge-status-pendiente';
        }
    }

    function getCalendarItemClasses(inc) {
        if (inc.is_urgent) {
            return 'bg-danger text-white fw-bold';
        }
        switch (inc.status) {
            case 'Finalizada':
                return 'bg-success bg-opacity-75 text-white';
            case 'Asignada':
                return 'bg-info text-dark fw-semibold';
            case 'En curso':
                return 'bg-primary text-white fw-semibold';
            case 'Cancelada':
                return 'bg-dark border border-secondary text-muted';
            default:
                return 'bg-warning text-dark fw-semibold';
        }
    }

    function setAgendaView(view) {
        if (!viewContainers[view]) return;
        currentView = view;

        viewButtons.forEach((btn) => {
            const active = btn.dataset.agendaView === view;
            btn.classList.toggle('btn-yellow', active);
            btn.classList.toggle('btn-outline-yellow', !active);
            btn.classList.toggle('active', active);
        });

        Object.entries(viewContainers).forEach(([key, el]) => {
            if (el) el.classList.toggle('d-none', key !== view);
        });

        renderCalendar();
    }

    viewButtons.forEach((btn) => {
        btn.addEventListener('click', () => setAgendaView(btn.dataset.agendaView));
    });

    navButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const delta = Number(btn.dataset.periodNav);
            if (delta === 0) {
                referenceDate = new Date();
            } else if (currentView === 'mensual') {
                referenceDate.setMonth(referenceDate.getMonth() + delta);
            } else if (currentView === 'semanal') {
                referenceDate.setDate(referenceDate.getDate() + delta * 7);
            } else if (currentView === 'diaria') {
                referenceDate.setDate(referenceDate.getDate() + delta);
            }
            renderCalendar();
        });
    });

    function renderCalendar() {
        if (!calendarTitle) return;

        if (currentView === 'mensual') {
            const monthLabel = referenceDate.toLocaleString('es-ES', { month: 'long', year: 'numeric' });
            calendarTitle.textContent = monthLabel.charAt(0).toUpperCase() + monthLabel.slice(1);
            renderMonthly();
        } else if (currentView === 'semanal') {
            const startOfWeek = getStartOfWeek(referenceDate);
            const endOfWeek = new Date(startOfWeek);
            endOfWeek.setDate(startOfWeek.getDate() + 6);
            const startStr = startOfWeek.toLocaleDateString('es-ES', { day: 'numeric', month: 'short' });
            const endStr = endOfWeek.toLocaleDateString('es-ES', { day: 'numeric', month: 'short', year: 'numeric' });
            calendarTitle.textContent = `Semana del ${startStr} al ${endStr}`;
            renderWeekly(startOfWeek);
        } else {
            const dayLabel = referenceDate.toLocaleDateString('es-ES', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
            calendarTitle.textContent = dayLabel.charAt(0).toUpperCase() + dayLabel.slice(1);
            renderDaily();
        }
    }

    function getStartOfWeek(date) {
        const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        const day = d.getDay();
        const diff = day === 0 ? -6 : 1 - day;
        d.setDate(d.getDate() + diff);
        return d;
    }

    function renderMonthly() {
        const grid = document.getElementById('gridCalendarioMensual');
        if (!grid) return;
        grid.innerHTML = '';

        const year = referenceDate.getFullYear();
        const month = referenceDate.getMonth();

        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);

        let startWeekday = firstDay.getDay() - 1;
        if (startWeekday === -1) startWeekday = 6;

        const prevMonthLastDate = new Date(year, month, 0).getDate();
        for (let i = startWeekday - 1; i >= 0; i--) {
            grid.appendChild(createDayCell(prevMonthLastDate - i, true, false, []));
        }

        for (let day = 1; day <= lastDay.getDate(); day++) {
            const dateKey = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            grid.appendChild(createDayCell(day, false, dateKey === todayKey, incidentsByDate[dateKey] || []));
        }
    }

    function createDayCell(dayNumber, isOutsideMonth, isToday, dayIncidents) {
        const cell = document.createElement('div');
        cell.className = `celda-dia ${isOutsideMonth ? 'fuera-mes' : ''} ${isToday ? 'hoy' : ''}`;

        const header = document.createElement('div');
        header.className = `d-flex justify-content-between align-items-center fw-bold mb-1 extra-small ${isToday ? 'text-yellow' : 'text-white-50'}`;
        header.innerHTML = `<span>${dayNumber}</span>${dayIncidents.length > 0 ? `<span class="badge bg-dark border border-secondary text-light">${dayIncidents.length}</span>` : ''}`;
        cell.appendChild(header);

        dayIncidents.forEach((inc) => {
            const item = document.createElement('div');
            item.className = `evento-item js-open-incident-detail ${getCalendarItemClasses(inc)}`;
            item.dataset.incidentId = inc.id;
            const hoverPrefix = inc.is_urgent ? '[URG] ' : '';
            const badgeIcon = inc.is_urgent ? '\u{1F525} ' : '';
            item.title = `${hoverPrefix}#${inc.reference} · ${inc.speciality} (${inc.status})`;
            item.textContent = `${badgeIcon}${inc.time_formatted} #${inc.reference}`;
            cell.appendChild(item);
        });

        return cell;
    }

    function renderWeekly(startOfWeek) {
        const grid = document.getElementById('gridCalendarioSemanal');
        if (!grid) return;
        grid.innerHTML = '';

        for (let i = 0; i < 7; i++) {
            const dayDate = new Date(startOfWeek);
            dayDate.setDate(startOfWeek.getDate() + i);
            const dateKey = formatDateKey(dayDate);
            const isToday = dateKey === todayKey;
            const dayIncidents = incidentsByDate[dateKey] || [];

            const dayName = dayDate.toLocaleDateString('es-ES', {
                weekday: 'long',
                day: 'numeric',
                month: 'short',
            });
            const formattedDayName = dayName.charAt(0).toUpperCase() + dayName.slice(1);

            const dayCard = document.createElement('div');
            dayCard.className = `agenda-subcard rounded border ${isToday ? 'border-warning' : 'border-secondary border-opacity-50'}`;

            const itemsHtml =
                dayIncidents.length > 0
                    ? dayIncidents
                          .map(
                              (inc) => `
                        <div class="agenda-subcard-inner d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded border ${inc.is_urgent ? 'border-danger border-opacity-75' : 'border-secondary border-opacity-50'} js-open-incident-detail"
                            data-incident-id="${inc.id}"
                            role="button">
                            <div class="d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge badge-yellow fw-bold">${escapeHtml(inc.time_formatted)}</span>
                                    <span class="fw-bold text-light small">#${escapeHtml(inc.reference)}</span>
                                    <span class="text-yellow small fw-semibold">${escapeHtml(inc.speciality)}</span>
                                    ${inc.is_urgent ? '<span class="badge badge-status badge-urgencia-urgente">Urgente</span>' : ''}
                                </div>
                                <span class="extra-small text-light mt-1">${escapeHtml(inc.address)}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-status ${getStatusBadgeClass(inc.status)}">${escapeHtml(inc.status)}</span>
                                <button type="button" class="btn btn-outline-yellow btn-sm fw-bold py-0 px-2">Ver</button>
                            </div>
                        </div>
                    `
                          )
                          .join('')
                    : '<p class="text-light opacity-75 extra-small mb-0 py-1">Sin servicios programados para este día.</p>';

            const servicesBadgeClass =
                dayIncidents.length > 0
                    ? 'bg-success text-dark fw-bold'
                    : 'bg-dark border border-secondary text-light opacity-75';

            dayCard.innerHTML = `
                <div class="px-3 py-2 border-bottom border-secondary border-opacity-50 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small ${isToday ? 'text-yellow' : 'text-light'}">
                        ${escapeHtml(formattedDayName)} ${isToday ? '<span class="badge badge-yellow ms-1">Hoy</span>' : ''}
                    </span>
                    <span class="badge ${servicesBadgeClass}">${dayIncidents.length} ${dayIncidents.length === 1 ? 'servicio' : 'servicios'}</span>
                </div>
                <div class="p-2 d-flex flex-column gap-2">
                    ${itemsHtml}
                </div>
            `;

            grid.appendChild(dayCard);
        }
    }

    function renderDaily() {
        const grid = document.getElementById('gridCalendarioDiario');
        if (!grid) return;
        grid.innerHTML = '';

        const dateKey = formatDateKey(referenceDate);
        const dayIncidents = incidentsByDate[dateKey] || [];

        if (dayIncidents.length === 0) {
            grid.innerHTML = `
                <div class="agenda-subcard text-center py-5 rounded border border-secondary border-opacity-50">
                    <p class="text-muted mb-0">No hay incidencias programadas para el día seleccionado.</p>
                </div>
            `;
            return;
        }

        dayIncidents.forEach((inc) => {
            const card = document.createElement('div');
            card.className = `agenda-subcard p-3 rounded border ${inc.is_urgent ? 'border-danger border-opacity-75' : 'border-secondary border-opacity-50'}`;

            card.innerHTML = `
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge badge-yellow fw-bold">${escapeHtml(inc.time_formatted)}</span>
                        <span class="fw-bold text-light">#${escapeHtml(inc.reference)}</span>
                        ${inc.is_urgent ? '<span class="badge badge-status badge-urgencia-urgente">Urgente</span>' : ''}
                    </div>
                    <span class="badge badge-status ${getStatusBadgeClass(inc.status)}">${escapeHtml(inc.status)}</span>
                </div>

                <h3 class="h6 fw-bold text-yellow mb-1">${escapeHtml(inc.speciality)}</h3>
                <p class="small text-light mb-2">${escapeHtml(inc.description)}</p>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-secondary border-opacity-50">
                    <div class="extra-small text-light">
                        <span><strong>Dirección:</strong> ${escapeHtml(inc.address)}</span>
                        ${inc.community ? `<span class="ms-2">· <strong>Comunidad:</strong> ${escapeHtml(inc.community)}</span>` : ''}
                    </div>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold js-open-incident-detail" data-incident-id="${inc.id}">
                        Ver Detalle
                    </button>
                </div>
            `;

            grid.appendChild(card);
        });
    }

    // =========================================================================
    // 3. MODAL PROVISIONAL DE DETALLE DE INCIDENCIA
    // =========================================================================
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.js-open-incident-detail');
        if (!trigger) return;

        const incidentId = trigger.dataset.incidentId;
        const inc = incidentsById.get(String(incidentId));
        const modalEl = document.getElementById('detalleIncidenciaModal');
        const bodyEl = document.getElementById('contenidoDetalleIncidencia');

        if (!inc || !modalEl || !bodyEl) return;

        const logsHtml =
            inc.status_logs.length > 0
                ? `<ul class="list-group">
                    ${inc.status_logs
                        .map(
                            (log) => `
                        <li class="list-group-item agenda-subcard px-3 py-2 small">
                            <div class="d-flex justify-content-between">
                                <strong class="text-yellow">${escapeHtml(log.status)}</strong>
                                <span class="text-white-50 extra-small">${escapeHtml(log.date)}</span>
                            </div>
                            ${log.note ? `<p class="mb-0 mt-1 text-light extra-small">${escapeHtml(log.note)}</p>` : ''}
                        </li>`
                        )
                        .join('')}
                   </ul>`
                : '<p class="text-muted small mb-0">Sin cambios de estado registrados.</p>';

        bodyEl.innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom border-secondary">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-yellow fw-bold">#${escapeHtml(inc.reference)}</span>
                    ${inc.is_urgent ? '<span class="badge badge-status badge-urgencia-urgente">Urgente</span>' : ''}
                </div>
                <span class="badge badge-status ${getStatusBadgeClass(inc.status)}">${escapeHtml(inc.status)}</span>
            </div>

            <div class="row g-2 mb-3 small">
                <div class="col-md-6"><strong class="text-white-50">Especialidad:</strong> <span class="text-light">${escapeHtml(inc.speciality)}</span></div>
                <div class="col-md-6"><strong class="text-white-50">Fecha servicio:</strong> <span class="text-light">${escapeHtml(inc.date_formatted)}</span></div>
                <div class="col-md-6"><strong class="text-white-50">Cliente:</strong> <span class="text-light">${escapeHtml(inc.client_name)}</span></div>
                <div class="col-md-6"><strong class="text-white-50">Técnico:</strong> <span class="text-light">${escapeHtml(inc.technician_name)}</span></div>
                <div class="col-12"><strong class="text-white-50">Dirección:</strong> <span class="text-light">${escapeHtml(inc.address)}</span></div>
            </div>

            <div class="agenda-subcard p-3 rounded border border-secondary border-opacity-50 mb-3">
                <span class="d-block text-yellow fw-bold small mb-1">Descripción</span>
                <p class="small text-light mb-0">${escapeHtml(inc.description)}</p>
            </div>

            <h3 class="h6 fw-bold text-yellow mb-2">Historial de estados (${inc.status_logs.length})</h3>
            ${logsHtml}
        `;

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    // Renderizado inicial del calendario
    renderCalendar();
});