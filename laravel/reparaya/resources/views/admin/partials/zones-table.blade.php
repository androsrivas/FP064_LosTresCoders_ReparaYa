@php
    /** @var iterable<int, \App\Models\Zone> $zones */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="zonas">
        <thead>
            <tr>
                <th>Zona</th>
                <th>Descripción</th>
                <th class="text-center">Comunidades</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($zones as $zone)
                @php
                    /** @var \App\Models\Zone $zone */
                @endphp
                <tr data-filter-row>
                    <td class="fw-bold text-white">{{ $zone->name }}</td>
                    <td class="text-white-50 small">{{ $zone->description ?: 'Sin descripción' }}</td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $zone->communities_count }}</span>
                    </td>
                    <td class="text-end">
                        <button type="button"
                            class="btn btn-sm btn-outline-yellow me-1"
                            data-edit-zone
                            data-action="{{ route('admin.zones.update', $zone) }}"
                            data-name="{{ $zone->name }}"
                            data-description="{{ $zone->description }}">
                            Editar
                        </button>

                        <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}"
                            class="d-inline"
                            onsubmit="return confirm('¿Seguro que deseas eliminar esta zona?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                Eliminar
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="4" class="text-center py-4 text-muted">No hay zonas registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="zonas"></div>