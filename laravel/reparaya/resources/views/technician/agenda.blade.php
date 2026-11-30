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
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3 border-bottom border-secondary">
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

        {{-- FILA 1: BARRA COMPACTA DE ESTADÍSTICAS --}}
        <div class="row g-2 mb-4">
            <div class="col-6 col-md">
                <div class="agenda-subcard p-2 px-3 rounded border border-secondary border-opacity-50 d-flex align-items-center justify-content-between">
                    <span class="text-light extra-small">Previstas hoy</span>
                    <span class="fs-5 fw-bold text-yellow">{{ $stats['today'] }}</span>
                </div>
            </div>
            @if ($isAdmin)
                <div class="col-6 col-md">
                    <div class="agenda-subcard p-2 px-3 rounded border border-secondary border-opacity-50 d-flex align-items-center justify-content-between">
                        <span class="text-light extra-small">Pendientes</span>
                        <span class="fs-5 fw-bold text-warning">{{ $stats['pending'] ?? 0 }}</span>
                    </div>
                </div>
            @endif
            <div class="col-6 col-md">
                <div class="agenda-subcard p-2 px-3 rounded border border-secondary border-opacity-50 d-flex align-items-center justify-content-between">
                    <span class="text-light extra-small">Asignadas</span>
                    <span class="fs-5 fw-bold stat-value-assigned">{{ $stats['assigned'] }}</span>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="agenda-subcard p-2 px-3 rounded border border-secondary border-opacity-50 d-flex align-items-center justify-content-between">
                    <span class="text-light extra-small">En curso</span>
                    <span class="fs-5 fw-bold stat-value-in-progress">{{ $stats['in_progress'] }}</span>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="agenda-subcard p-2 px-3 rounded border border-secondary border-opacity-50 d-flex align-items-center justify-content-between">
                    <span class="text-light extra-small">Finalizadas</span>
                    <span class="fs-5 fw-bold stat-value-finished">{{ $stats['finished'] }}</span>
                </div>
            </div>
        </div>

        {{-- FILA 2: CALENDARIO DINÁMICO A ANCHO COMPLETO --}}
        <div class="perfil-panel perfil-panel-accent p-4 mb-4">
            <div class="perfil-panel-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0 text-yellow" id="tituloCalendario"></h2>

                <div class="btn-group btn-group-sm" role="group" aria-label="Navegar periodo">
                    <button type="button" class="btn btn-outline-yellow fw-bold px-2" data-period-nav="-1" title="Periodo anterior">
                        ‹
                    </button>
                    <button type="button" class="btn btn-outline-yellow fw-bold px-3" data-period-nav="0">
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

        {{-- FILA 3: LISTADO HORIZONTAL DE INCIDENCIAS (REJILLA COMPACTA + PAGINACIÓN) --}}
        <div class="perfil-panel perfil-panel-accent p-4">
            <div class="perfil-panel-header d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h5 fw-bold mb-0">
                        <span class="text-yellow">{{ $isAdmin ? 'Incidencias Registradas' : 'Mis Incidencias' }}</span>
                    </h2>
                    <span class="badge badge-yellow rounded-pill">{{ $allIncidents->count() }}</span>
                </div>

                @if ($allIncidents->isNotEmpty())
                    <div id="agendaIncidentsPagination" class="d-flex align-items-center gap-3">
                        <span class="extra-small text-light" id="agendaPaginationInfo"></span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Paginación de incidencias">
                            <button type="button" class="btn btn-outline-yellow fw-bold px-2" id="agendaPrevPage" title="Anterior">‹</button>
                            <button type="button" class="btn btn-outline-yellow fw-bold px-2" id="agendaNextPage" title="Siguiente">›</button>
                        </div>
                    </div>
                @endif
            </div>

            @if ($allIncidents->isEmpty())
                <div class="text-center py-4 text-muted">
                    <p class="mb-0 small">No hay incidencias registradas en la agenda.</p>
                </div>
            @else
                <div id="agendaIncidentsList" class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                    @foreach ($allIncidents as $inc)
                        @php
                            $isUrgent = $inc->urgency === \App\Enums\Urgency::Urgent;
                            $statusClass = $statusBadgeClasses[$inc->status->value] ?? 'badge-status-pendiente';
                        @endphp
                        <div class="col" data-incident-card>
                            <article class="agenda-subcard agenda-incident-card h-100 p-3 rounded border d-flex flex-column justify-content-between {{ $isUrgent ? 'border-danger border-opacity-75' : 'border-secondary border-opacity-50' }}">
                                <div>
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

                                    <p class="small text-light mb-2 text-truncate">
                                        {{ $inc->description ?? 'Sin descripción disponible.' }}
                                    </p>
                                </div>

                                <div class="pt-2 border-top border-secondary border-opacity-25 d-flex align-items-end justify-content-between gap-2">
                                    <div class="d-flex flex-column gap-1 text-light extra-small overflow-hidden">
                                        <span><strong>Fecha:</strong> {{ $inc->service_date?->format('d/m/Y H:i') ?? 'Sin fecha' }}</span>
                                        <span class="text-truncate"><strong>Dir.:</strong> {{ $inc->address }}</span>
                                        @if ($isAdmin)
                                            <span class="text-truncate"><strong>Técnico:</strong> {{ $inc->technician?->user?->name ?? 'Sin asignar' }}</span>
                                        @endif
                                    </div>

                                    <button type="button"
                                        class="btn btn-yellow btn-sm fw-bold flex-shrink-0 js-open-incident-detail"
                                        data-incident-id="{{ $inc->id }}">
                                        Ver Detalle
                                    </button>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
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