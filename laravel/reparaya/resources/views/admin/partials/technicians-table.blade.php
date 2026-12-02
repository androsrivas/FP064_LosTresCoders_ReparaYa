@php
    /** @var iterable<int, \App\Models\Technician> $technicians */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="tecnicos">
        <thead>
            <tr>
                <th>Nombre completo</th>
                <th>Especialidad</th>
                <th>Contacto</th>
                <th class="text-center">Incidencias</th>
                <th class="text-center">Disponibilidad</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($technicians as $technician)
                @php
                    /** @var \App\Models\Technician $technician */
                    $isTrashed = $technician->trashed();
                @endphp
                <tr data-filter-row @class(['opacity-50' => $isTrashed])>
                    <td class="fw-bold text-white">{{ $technician->full_name }}</td>
                    <td>
                        <span class="badge badge-status badge-status-asignada">
                            {{ $technician->speciality?->name ?? 'Sin especialidad' }}
                        </span>
                    </td>
                    <td>
                        <div class="small text-white">{{ $technician->user?->email ?? 'Sin cuenta vinculada' }}</div>
                        <div class="small text-white">{{ $technician->user?->phone ?: 'Sin teléfono' }}</div>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $technician->incidents_count }}</span>
                    </td>
                    <td class="text-center">
                        @if ($isTrashed)
                            <span class="badge badge-status badge-status-cancelada">Baja</span>
                        @elseif ($technician->is_available)
                            <span class="badge badge-status badge-status-finalizada">Disponible</span>
                        @else
                            <span class="badge badge-status badge-status-cancelada">No disponible</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($isTrashed)
                            <form method="POST" action="{{ route('admin.technicians.restore', $technician) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="_from_panel" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-success">
                                    Restaurar
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-yellow me-1" data-edit-technician
                                data-action="{{ route('admin.technicians.update', $technician) }}"
                                data-full-name="{{ $technician->full_name }}" data-email="{{ $technician->user?->email }}"
                                data-phone="{{ $technician->user?->phone }}"
                                data-speciality-id="{{ $technician->speciality_id }}"
                                data-is-available="{{ $technician->is_available ? '1' : '0' }}">
                                Editar
                            </button>

                            <form method="POST" action="{{ route('admin.technicians.destroy', $technician) }}" class="d-inline"
                                onsubmit="return confirm('¿Seguro que deseas eliminar este técnico?');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_from_panel" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="6" class="text-center py-4 text-muted">No hay técnicos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="tecnicos">
</div>