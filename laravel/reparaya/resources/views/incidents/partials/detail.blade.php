@php
    $statusBadgeClasses = [
        \App\Enums\IncidentStatus::Finished->value => 'badge-status-finalizada',
        \App\Enums\IncidentStatus::Assigned->value => 'badge-status-asignada',
        \App\Enums\IncidentStatus::InProgress->value => 'badge-status-en-curso',
        \App\Enums\IncidentStatus::Cancelled->value => 'badge-status-cancelada',
        \App\Enums\IncidentStatus::Pending->value => 'badge-status-pendiente',
    ];
    $badgeEstadoClass = $statusBadgeClasses[$incident->status->value] ?? 'badge-status-pendiente';
    $isUrgent = $incident->urgency === \App\Enums\Urgency::Urgent;
    $badgeUrgenciaClass = $isUrgent ? 'badge-urgencia-urgente' : 'badge-urgencia-estandar';
    $detailUrl = route('incidents.show', $incident);
@endphp

<div id="incidentDetailContainer" data-detail-url="{{ $detailUrl }}">
    {{-- ========================================== --}}
    {{-- 1. BLOQUE SUPERIOR: Información + Acciones + Historial --}}
    {{-- ========================================== --}}
    <div class="perfil-panel perfil-panel-accent p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom border-secondary">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge badge-yellow fw-bold">#{{ $incident->reference }}</span>
                <span class="badge badge-status {{ $badgeUrgenciaClass }}">
                    @if ($isUrgent)
                        <i class="bi bi-fire me-1" aria-hidden="true"></i>
                    @endif
                    {{ $incident->urgency->value }}
                </span>
            </div>
            <span class="badge badge-status {{ $badgeEstadoClass }}">
                {{ $incident->status->value }}
            </span>
        </div>

        <div class="row g-3 small">
            <div class="col-md-6">
                <span class="text-yellow fw-semibold d-block">Especialidad:</span>
                <span class="text-light fw-bold">{{ $incident->speciality?->name ?? 'Servicio General' }}</span>
            </div>
            <div class="col-md-6">
                <span class="text-yellow fw-semibold d-block">Fecha del servicio:</span>
                <span class="text-light fw-bold">{{ $incident->service_date?->format('d/m/Y H:i') ?? 'Sin fecha' }}</span>
            </div>
            <div class="col-md-6">
                <span class="text-yellow fw-semibold d-block">Solicitante:</span>
                <span class="text-light">{{ $incident->client?->name ?? 'Usuario eliminado' }}</span>
            </div>
            <div class="col-md-6">
                <span class="text-yellow fw-semibold d-block">Técnico asignado:</span>
                <span class="text-light">{{ $incident->technician?->user?->name ?? 'Sin asignar' }}</span>
            </div>
            @if ($incident->community)
                <div class="col-md-6">
                    <span class="text-yellow fw-semibold d-block">Comunidad:</span>
                    <span class="text-light">{{ $incident->community->name }}</span>
                </div>
            @endif
            <div class="{{ $incident->community ? 'col-md-6' : 'col-12' }}">
                <span class="text-yellow fw-semibold d-block">Dirección:</span>
                <span class="text-light">{{ $incident->address }}</span>
            </div>
            <div class="col-12">
                <span class="text-yellow fw-semibold d-block mb-1">Descripción del problema:</span>
                <p class="mb-0 text-light bg-black bg-opacity-50 p-2 rounded border border-secondary">
                    {{ $incident->description ?: 'Sin descripción disponible.' }}
                </p>
            </div>
        </div>

        {{-- ACCIONES SEGÚN ROL --}}

        {{-- A) Cliente propietario: Cancelar solicitud (> 48h) --}}
        @if ($isOwner && $isCancellableStatus)
            <hr class="border-secondary">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="extra-small text-light">
                    <i class="bi bi-info-circle text-yellow me-1"></i>
                    Las cancelaciones requieren más de {{ \App\Services\IncidentService::MIN_HOURS_ADVANCE }}h de antelación.
                </span>

                <form action="{{ route('incidents.cancel', $incident) }}" method="POST"
                    data-confirm="¿Estás seguro de que deseas cancelar la incidencia #{{ $incident->reference }}?">
                    @csrf
                    @method('PATCH')

                    @if ($canClientCancel)
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                            <i class="bi bi-x-circle me-1"></i>Cancelar Solicitud
                        </button>
                    @else
                        <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top"
                            title="No es posible cancelar con menos de {{ \App\Services\IncidentService::MIN_HOURS_ADVANCE }} horas de antelación.">
                            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" disabled>
                                <i class="bi bi-x-circle me-1"></i>Cancelar Solicitud
                            </button>
                        </span>
                    @endif
                </form>
            </div>
        @endif

        {{-- B) Técnico asignado: Avanzar estado operativo --}}
        @if ($canAdvanceStatus)
            <hr class="border-secondary">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="small text-light">Acciones operativas en obra:</span>

                <form action="{{ route('incidents.advance-status', $incident) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    @if ($incident->status === \App\Enums\IncidentStatus::Assigned)
                        <input type="hidden" name="status" value="{{ \App\Enums\IncidentStatus::InProgress->value }}">
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="bi bi-play-fill me-1"></i>Pasar a "En curso"
                        </button>
                    @elseif ($incident->status === \App\Enums\IncidentStatus::InProgress)
                        <input type="hidden" name="status" value="{{ \App\Enums\IncidentStatus::Finished->value }}">
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Finalizar servicio
                        </button>
                    @endif
                </form>
            </div>
        @endif

        {{-- C) Administrador: Asignar técnico (panel desplegable inline) + Cancelar incidencia --}}
        @if ($isAdmin && $isCancellableStatus)
            <hr class="border-secondary">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <button type="button" class="btn btn-yellow btn-sm fw-bold"
                    data-bs-toggle="collapse" data-bs-target="#adminAssignTechnicianCollapse"
                    aria-expanded="false" aria-controls="adminAssignTechnicianCollapse">
                    <i class="bi bi-person-gear me-1"></i>{{ $incident->technician_id ? 'Reasignar Técnico' : 'Asignar Técnico' }}
                </button>

                <form action="{{ route('admin.incidents.cancel', $incident) }}" method="POST"
                    data-confirm="¿Estás seguro de que deseas cancelar administrativamente la incidencia #{{ $incident->reference }}?">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="reason" value="Cancelada por el Administrador desde la ficha de detalle.">
                    <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                        <i class="bi bi-x-circle me-1"></i>Cancelar Incidencia
                    </button>
                </form>
            </div>

            {{-- Sección desplegable inline para seleccionar técnico compatible y disponible --}}
            <div class="collapse mt-3" id="adminAssignTechnicianCollapse">
                <div class="agenda-subcard p-3 rounded border border-warning border-opacity-50">
                    @if ($compatibleTechnicians->isEmpty())
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <p class="small text-warning mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                No hay técnicos disponibles de la especialidad <strong>{{ $incident->speciality?->name }}</strong>.
                            </p>
                            <button type="button" class="btn btn-outline-light btn-sm fw-semibold"
                                data-bs-toggle="collapse" data-bs-target="#adminAssignTechnicianCollapse">
                                Cerrar
                            </button>
                        </div>
                    @else
                        <form action="{{ route('admin.incidents.assign-technician', $incident) }}" method="POST"
                            class="row g-2 align-items-end">
                            @csrf
                            @method('PATCH')
                            <div class="col-md-8">
                                <label for="assign_technician_id" class="form-label extra-small text-yellow fw-bold mb-1">
                                    Seleccionar técnico disponible ({{ $incident->speciality?->name }})
                                </label>
                                <select name="technician_id" id="assign_technician_id" class="form-select form-select-sm" required>
                                    <option value="">Elige un técnico...</option>
                                    @foreach ($compatibleTechnicians as $tech)
                                        <option value="{{ $tech->id }}" @selected($incident->technician_id === $tech->id)>
                                            {{ $tech->user?->name ?? 'Técnico #' . $tech->id }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-yellow btn-sm fw-bold flex-grow-1">
                                    Confirmar
                                </button>
                                <button type="button" class="btn btn-outline-light btn-sm fw-semibold"
                                    data-bs-toggle="collapse" data-bs-target="#adminAssignTechnicianCollapse">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- HISTORIAL DE ESTADOS --}}
        <hr class="border-secondary">
        <h3 class="h6 text-yellow fw-bold mb-2">
            <i class="bi bi-clock-history me-1"></i>Historial de Modificaciones ({{ $incident->statusLogs->count() }})
        </h3>
        @if ($incident->statusLogs->isNotEmpty())
            <ul class="list-group list-group-flush small rounded border border-secondary">
                @foreach ($incident->statusLogs as $log)
                    <li class="list-group-item agenda-subcard text-light border-secondary py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-dark border border-secondary text-yellow me-1">{{ $log->new_status->value }}</span>
                            <span>{{ $log->note ?: 'Cambio de estado registrado.' }}</span>
                            <span class="text-light opacity-75 extra-small ms-1">
                                (por {{ $log->user?->name ?? 'Sistema' }})
                            </span>
                        </div>
                        <span class="text-light opacity-75 extra-small">
                            {{ $log->created_at?->format('d/m/Y H:i') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-light opacity-75 small fst-italic mb-0">Sin modificaciones registradas.</p>
        @endif
    </div>

    {{-- ========================================== --}}
    {{-- 2. BLOQUE INFERIOR: Mensajería / Foro      --}}
    {{-- ========================================== --}}
    <div class="perfil-panel perfil-panel-accent p-3">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom border-secondary">
            <h3 class="h6 mb-0 text-yellow fw-bold">
                <i class="bi bi-chat-dots me-2"></i>Mensajería de Seguimiento
            </h3>
            <span class="extra-small text-light opacity-75">{{ $incident->comments->count() }} mensajes</span>
        </div>

        <div class="mensajes-contenedor overflow-auto p-3 bg-black bg-opacity-25 rounded border border-secondary mb-3"
            style="max-height: 260px;">
            @if ($incident->comments->isNotEmpty())
                @foreach ($incident->comments as $comment)
                    @php
                        $isMine = $comment->user_id === auth()->id();
                        $authorRole = $comment->user?->role?->label() ?? 'Usuario';
                    @endphp
                    <div class="d-flex mb-2 {{ $isMine ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="p-2 px-3 rounded {{ $isMine ? 'bg-warning text-dark fw-semibold' : 'bg-secondary bg-opacity-50 text-light border border-secondary' }}"
                            style="max-width: 80%;">
                            <div class="extra-small fw-bold border-bottom {{ $isMine ? 'border-dark border-opacity-25' : 'border-secondary' }} pb-1 mb-1">
                                {{ $comment->user?->name ?? 'Usuario eliminado' }}
                                <span class="badge bg-dark text-yellow ms-1">{{ $authorRole }}</span>
                                <span class="fw-normal opacity-75 ms-1">
                                    ({{ $comment->created_at?->format('H:i d/m') }})
                                </span>
                            </div>
                            <div class="small">{!! nl2br(e($comment->body)) !!}</div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="text-center py-4 text-light">
                    <i class="bi bi-chat-left-dots fs-3 text-yellow d-block mb-1"></i>
                    <p class="mb-0 fw-bold small">
                        @if ($isTechnician)
                            Comunícate con el cliente
                        @elseif ($isAdmin)
                            Foro de seguimiento de la incidencia
                        @else
                            Comunícate con tu técnico
                        @endif
                    </p>
                    <small class="opacity-75">Usa el formulario inferior para enviar dudas o aclaraciones.</small>
                </div>
            @endif
        </div>

        @if ($canComment)
            <form class="js-incident-comment-form"
                action="{{ route('incidents.comments.store', $incident) }}"
                method="POST"
                data-reload-url="{{ $detailUrl }}">
                @csrf
                <div class="input-group">
                    <input type="text" name="body"
                        class="form-control bg-dark border-secondary text-light"
                        placeholder="Escribe un mensaje..."
                        maxlength="2000"
                        required
                        autocomplete="off">
                    <button type="submit" class="btn btn-yellow btn-sm fw-bold px-3">
                        <i class="bi bi-send-fill me-1"></i>Enviar
                    </button>
                </div>
            </form>
        @else
            <div class="text-center py-2 px-3 rounded bg-black bg-opacity-25 border border-secondary extra-small text-light opacity-75">
                <i class="bi bi-lock me-1 text-yellow"></i>
                El foro está cerrado porque la incidencia está {{ mb_strtolower($incident->status->value) }}.
            </div>
        @endif
    </div>
</div>