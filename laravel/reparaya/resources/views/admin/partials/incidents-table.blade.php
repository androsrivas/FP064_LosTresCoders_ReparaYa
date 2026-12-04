@php
    /** @var iterable<int, \App\Models\Incident> $incidents */
    $statusBadgeClasses = [
        'Finalizada' => 'badge-status-finalizada',
        'Asignada' => 'badge-status-asignada',
        'En curso' => 'badge-status-en-curso',
        'Cancelada' => 'badge-status-cancelada',
        'Pendiente' => 'badge-status-pendiente',
    ];
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="incidencias">
        <thead>
            <tr>
                <th>Localizador</th>
                <th>Cliente / Comunidad</th>
                <th>Especialidad</th>
                <th>Fecha servicio</th>
                <th>Urgencia</th>
                <th>Estado</th>
                <th>Técnico</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($incidents as $incident)
                @php
                    /** @var \App\Models\Incident $incident */
                    $statusValue = $incident->status->value;
                    $urgencyValue = $incident->urgency->value;
                    $isUrgent = $incident->urgency === \App\Enums\Urgency::Urgent;
                @endphp
                <tr data-filter-row>
                    <td class="fw text-light">{{ $incident->reference }}</td>
                    <td>
                        <div class="fw-semibold text-white">
                            {{ $incident->client?->name ?? 'Cliente eliminado' }}
                        </div>
                        @if ($incident->community)
                            <div class="mt-1">
                                <span class="badge bg-dark border border-secondary text-light fw-normal">
                                    <i class="bi bi-building text-yellow me-1"
                                        aria-hidden="true"></i>{{ $incident->community->name }}
                                    @if ($incident->community->managementCompany && $incident->community->managementCompany->name !== $incident->client?->name)
                                        ({{ $incident->community->managementCompany->name }})
                                    @endif
                                </span>
                            </div>
                        @endif
                    </td>
                    <td>{{ $incident->speciality?->name ?? 'General' }}</td>
                    <td>{{ $incident->service_date?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>
                        <span
                            class="badge badge-status {{ $isUrgent ? 'badge-urgencia-urgente' : 'badge-urgencia-estandar' }}">
                            {{ $urgencyValue }}
                        </span>
                    </td>
                    <td>
                        <span
                            class="badge badge-status {{ $statusBadgeClasses[$statusValue] ?? 'badge-status-pendiente' }}">
                            {{ $statusValue }}
                        </span>
                    </td>
                    <td>{{ $incident->technician?->full_name ?? 'Sin asignar' }}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-outline-yellow btn-sm"
                            data-detail-url="{{ route('incidents.show', $incident) }}">
                            Ver
                        </button>
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="8" class="text-center py-4 text-muted">No hay incidencias registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3"
    data-pagination-controls="incidencias"></div>