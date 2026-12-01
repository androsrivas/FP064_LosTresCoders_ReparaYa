@php
    /** @var iterable<int, \App\Models\Community> $communities */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="comunidades">
        <thead>
            <tr>
                <th>Comunidad</th>
                <th>Dirección</th>
                <th>Empresa Gestora</th>
                <th>Zona</th>
                <th class="text-center">Incidencias</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($communities as $community)
                @php
                    /** @var \App\Models\Community $community */
                @endphp
                <tr data-filter-row>
                    <td class="fw-bold text-white">{{ $community->name }}</td>
                    <td class="text-white-50 small">{{ $community->address }}</td>
                    <td>{{ $community->managementCompany?->name ?? 'Sin gestora' }}</td>
                    <td>
                        <span class="badge-status d-inline-block badge-urgencia-estandar">
                            {{ $community->zone?->name ?? 'Sin zona' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $community->incidents_count }}</span>
                    </td>
                    <td class="text-end">
                        <button type="button"
                            class="btn btn-sm btn-outline-yellow me-1"
                            data-edit-community
                            data-action="{{ route('admin.communities.update', $community) }}"
                            data-name="{{ $community->name }}"
                            data-address="{{ $community->address }}"
                            data-management-company-id="{{ $community->management_company_id }}"
                            data-zone-id="{{ $community->zone_id }}">
                            Editar
                        </button>

                        <form method="POST" action="{{ route('admin.communities.destroy', $community) }}"
                            class="d-inline"
                            onsubmit="return confirm('¿Seguro que deseas eliminar esta comunidad?');">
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
                    <td colspan="6" class="text-center py-4 text-muted">No hay comunidades registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="comunidades"></div>