@php
    /** @var iterable<int, \App\Models\ManagementCompany> $companies */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="gestoras">
        <thead>
            <tr>
                <th>Empresa Gestora</th>
                <th>CIF / NIF</th>
                <th>Contacto</th>
                <th class="text-center">Comunidades</th>
                <th class="text-end">% Comisión</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($companies as $company)
                @php
                    /** @var \App\Models\ManagementCompany $company */
                    $isTrashed = $company->trashed();
                @endphp
                <tr data-filter-row @class(['opacity-50' => $isTrashed])>
                    <td class="fw-bold text-white">
                        {{ $company->name }}
                        @if ($isTrashed)
                            <span class="badge badge-status badge-status-cancelada ms-2">Baja</span>
                        @endif
                    </td>
                    <td><span class="badge badge-yellow">{{ $company->tax_id }}</span></td>
                    <td>
                        <div class="small text-white">{{ $company->contact_email }}</div>
                        <div class="small text-white">{{ $company->contact_phone ?: 'Sin teléfono' }}</div>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $company->communities_count }}</span>
                    </td>
                    <td class="text-end fw-bold text-yellow">
                        {{ number_format((float) $company->commission_rate, 2, ',', '.') }} %
                    </td>
                    <td class="text-end">
                        @if ($isTrashed)
                            <form method="POST" action="{{ route('admin.companies.restore', $company) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-success">
                                    Restaurar
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-yellow me-1" data-edit-company
                                data-action="{{ route('admin.companies.update', $company) }}" data-name="{{ $company->name }}"
                                data-tax-id="{{ $company->tax_id }}" data-contact-email="{{ $company->contact_email }}"
                                data-contact-phone="{{ $company->contact_phone }}"
                                data-commission-rate="{{ $company->commission_rate }}">
                                Editar
                            </button>

                            <form method="POST" action="{{ route('admin.companies.destroy', $company) }}" class="d-inline"
                                onsubmit="return confirm('¿Seguro que deseas eliminar esta empresa gestora?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="6" class="text-center py-4 text-muted">No hay empresas gestoras registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="gestoras">
</div>