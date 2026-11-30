@extends('layouts.app')

@section('title', $isAdmin ? 'Agenda Global' : 'Mi Agenda')

@php
    $statusBadgeClasses = [
        \App\Enums\IncidentStatus::Finished->value => 'badge-status-finalizada',
        \App\Enums\IncidentStatus::Assigned->value => 'badge-status-asignada',
        \App\Enums\IncidentStatus::InProgress->value => 'badge-status-en-curso',
        \App\Enums\IncidentStatus::Cancelled->value => 'badge-status-cancelada',
        \App\Enums\IncidentStatus::Pending->value => 'badge-status-pendiente',
    ];
@endphp

@section('content')
    <div class="container-fluid px-0">
        {{-- CABECERA Y CONMUTADOR DE VISTAS --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom border-secondary">
            <div>
                <h1 class="h3 fw-bold text-light mb-1">
                    Agenda de <span class="text-yellow">Servicios</span>
                </h1>
                <p class="text-muted small mb-0">
                    {{ $isAdmin ? 'Panel global de agenda de administración' : 'Gestión y seguimiento de tus incidencias asignadas' }}
                </p>
            </div>

            <div class="btn-group" role="group" aria-label="Cambiar vista de agenda" id="agendaViewSwitcher">
                <button type="button" class="btn btn-yellow btn-sm fw-bold active" data-agenda-view="mensual">
                    Mensual
                </button>
                <button type="button" class="btn btn-outline-yellow btn-sm fw-bold" data-agenda-view="semanal">
                    Semanal
                </button>
                <button type="button" class="btn btn-outline-yellow btn-sm fw-bold" data-agenda-view="diaria">
                    Diario
                </button>
            </div>
        </div>

        {{-- GRID PRINCIPAL: IZQUIERDA (ESTADÍSTICAS + INCIDENCIAS) | DERECHA (CALENDARIO) --}}
        <div class="row g-4 align-items-start">

            {{-- COLUMNA IZQUIERDA: ESTADÍSTICAS + LISTA DE INCIDENCIAS PAGINADA --}}
            <div class="col-lg-4 d-flex flex-column gap-4">

                {{-- BLOQUE SUPERIOR: DESGLOSE DE ESTADÍSTICAS --}}
                <div class="perfil-panel perfil-panel-accent p-3">
                    <div class="perfil-panel-header d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold mb-0">
                            <span class="text-yellow">{{ $isAdmin ? 'Resumen Global' : 'Mis Estadísticas' }}</span>
                        </h2>
                        <span class="badge badge-yellow small">Hoy: {{ $stats['today'] }}</span>
                    </div>

                    <div class="row g-2">
                        @if ($isAdmin)
                            <div class="col-6">
                                <div class="agenda-subcard p-2 rounded border border-secondary border-opacity-50">
                                    <span class="d-block text-white-50 extra-small">Pendientes</span>
                                    <span class="fs-5 fw-bold text-warning">{{ $stats['pending'] ?? 0 }}</span>
                                </div>
                            </div>
                        @endif
                        <div class="col-6">
                            <div class="agenda-subcard p-2 rounded border border-secondary border-opacity-50">
                                <span class="d-block text-white-50 extra-small">Asignadas</span>
                                <span class="fs-5 fw-bold stat-value-assigned">{{ $stats['assigned'] }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="agenda-subcard p-2 rounded border border-secondary border-opacity-50">
                                <span class="d-block text-white-50 extra-small">En curso</span>
                                <span class="fs-5 fw-bold stat-value-in-progress">{{ $stats['in_progress'] }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="agenda-subcard p-2 rounded border border-secondary border-opacity-50">
                                <span class="d-block text-white-50 extra-small">Finalizadas</span>
                                <span class="fs-5 fw-bold stat-value-finished">{{ $stats['finished'] }}</span>
                            </div>
                        </div>
                        @unless ($isAdmin)
                            <div class="col-6">
                                <div class="agenda-subcard p-2 rounded border border-secondary border-opacity-50">
                                    <span class="d-block text-white-50 extra-small">Previstas hoy</span>
                                    <span class="fs-5 fw-bold text-yellow">{{ $stats['today'] }}</span>
                                </div>
                            </div>
                        @endunless
                    </div>
                </div>

                {{-- BLOQUE INFERIOR: TARJETAS DE INCIDENCIAS (PAGINACIÓN 10 EN 10) --}}
                <div class="perfil-panel perfil-panel-accent p-3">
                    <div class="perfil-panel-header d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold mb-0">
                            <span class="text-yellow">{{ $isAdmin ? 'Incidencias Registradas' : 'Mis Incidencias' }}</span>
                        </h2>
                        <span class="badge badge-yellow rounded-pill">{{ $allIncidents->count() }}</span>
                    </div>

                    @if ($allIncidents->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <p class="mb-0 small">No hay incidencias registradas en la agenda.</p>
                        </div>
                    @else
                        <div id="agendaIncidentsList" class="d-flex flex-column gap-3">
                            @foreach ($allIncidents as $inc)
                                @php
                                    $isUrgent = $inc->urgency === \App\Enums\Urgency::Urgent;
                                    $statusClass = $statusBadgeClasses[$inc->status->value] ?? 'badge-status-pendiente';
                                @endphp
                                <article class="agenda-subcard agenda-incident-card p-3 rounded border {{ $isUrgent ? 'border-danger border-opacity-75' : 'border-secondary border-opacity-50' }}"
                                    data-incident-card>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge badge-yellow fw-bold">#{{ $inc->reference }}</span>
                                            @if ($isUrgent)
                                                <span class="badge badge-status badge-urgencia-urgente">Urgente</span>
                                            @endif
                                        </div>
                                        <span class="badge badge-status {{ $statusClass }}">{{ $inc->status->value }}</span>
                                    </div>

                                    <h3 class="h6 fw-bold text-yellow mb-1 text-truncate">
                                        {{ $inc->speciality?->name ?? 'Servicio General' }}
                                    </h3>

                                    <p class="small text-light mb-2 agenda-line-clamp">
                                        {{ $inc->description ?? 'Sin descripción disponible.' }}
                                    </p>

                                    <div class="d-flex flex-column gap-1 text-white-50 extra-small mb-3">
                                        <span><strong>Fecha:</strong> {{ $inc->service_date?->format('d/m/Y H:i') ?? 'Sin fecha' }}</span>
                                        <span class="text-truncate"><strong>Dirección:</strong> {{ $inc->address }}</span>
                                        @if ($isAdmin)
                                            <span class="text-truncate"><strong>Técnico:</strong> {{ $inc->technician?->user?->name ?? 'Sin asignar' }}</span>
                                        @endif
                                    </div>

                                    <button type="button"
                                        class="btn btn-yellow btn-sm fw-bold w-100 js-open-incident-detail"
                                        data-incident-id="{{ $inc->id }}">
                                        Ver Detalle
                                    </button>
                                </article>
                            @endforeach
                        </div>

                        {{-- Controles de paginación (10 por página) --}}
                        <div id="agendaIncidentsPagination"
                            class="d-flex align-items-center justify-content-between gap-2 pt-3 mt-3 border-top border-secondary border-opacity-50">
                            <span class="extra-small text-white-50" id="agendaPaginationInfo"></span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Paginación de incidencias">
                                <button type="button" class="btn btn-outline-yellow fw-bold" id="agendaPrevPage" title="Anterior">‹</button>
                                <button type="button" class="btn btn-outline-yellow fw-bold" id="agendaNextPage" title="Siguiente">›</button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- COLUMNA DERECHA: CALENDARIO DINÁMICO --}}
            <div class="col-lg-8">
                <div class="perfil-panel perfil-panel-accent p-4">
                    <div class="perfil-panel-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0 text-yellow" id="tituloCalendario"></h2>

                        <div class="btn-group btn-group-sm" role="group" aria-label="Navegar periodo">
                            <button type="button" class="btn btn-outline-yellow fw-bold px-2" data-period-nav="-1" title="Periodo anterior">
                                ‹
                            </button>
                            <button type="button" class="btn btn-yellow fw-bold px-3" data-period-nav="0">
                                Hoy
                            </button>
                            <button type="button" class="btn btn-outline-yellow fw-bold px-2" data-period-nav="1" title="Periodo siguiente">
                                ›
                            </button>
                        </div>
                    </div>

                    {{-- VISTA MENSUAL --}}
                    <div id="contenedorMensual">
                        <div class="row g-0 text-center fw-bold text-yellow border-bottom border-secondary mb-2 pb-2 extra-small text-uppercase">
                            <div class="col">Lun</div>
                            <div class="col">Mar</div>
                            <div class="col">Mié</div>
                            <div class="col">Jue</div>
                            <div class="col">Vie</div>
                            <div class="col">Sáb</div>
                            <div class="col">Dom</div>
                        </div>
                        <div id="gridCalendarioMensual"></div>
                    </div>

                    {{-- VISTA SEMANAL --}}
                    <div id="contenedorSemanal" class="d-none">
                        <div id="gridCalendarioSemanal" class="d-flex flex-column gap-3"></div>
                    </div>

                    {{-- VISTA DIARIA --}}
                    <div id="contenedorDiario" class="d-none">
                        <div id="gridCalendarioDiario" class="d-flex flex-column gap-3"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL PROVISIONAL DE DETALLE DE INCIDENCIA --}}
    <div class="modal fade" id="detalleIncidenciaModal" tabindex="-1" aria-labelledby="detalleIncidenciaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="detalleIncidenciaModalLabel">
                        Detalle de la <span class="text-yellow">Incidencia</span>
                    </h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="contenidoDetalleIncidencia">
                    <p class="text-muted small mb-0">Selecciona una incidencia para ver su información.</p>
                </div>
            </div>
        </div>
    </div>

    <script id="agendaIncidentsData" type="application/json">@json($incidentsPayload)</script>

    @push('scripts')
        <script src="{{ asset('js/agenda.js') }}"></script>
    @endpush
@endsection