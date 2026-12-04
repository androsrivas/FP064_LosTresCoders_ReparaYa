@php
    /** @var iterable<int, \App\Models\Speciality> $specialities */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="especialidades">
        <thead>
            <tr>
                <th>Especialidad</th>
                <th>Descripción</th>
                <th>Responsabilidades</th>
                <th class="text-end">Salario base</th>
                <th class="text-end">Precio base</th>
                <th class="text-center">Técnicos</th>
                <th class="text-center">Incidencias</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($specialities as $speciality)
                @php
                    /** @var \App\Models\Speciality $speciality */
                @endphp
                <tr data-filter-row>
                    <td class="fw-bold text-white">{{ $speciality->name }}</td>
                    <td class="text-light small" style="max-width: 240px;">
                        {{ \Illuminate\Support\Str::limit($speciality->description, 70) ?: '—' }}
                    </td>
                    <td class="text-light small" style="max-width: 240px;">
                        {{ \Illuminate\Support\Str::limit($speciality->responsibilities, 70) ?: '—' }}
                    </td>
                    <td class="text-end fw-semibold text-light">
                        {{ number_format((float) $speciality->base_salary, 2, ',', '.') }} €
                    </td>
                    <td class="text-end fw-bold text-yellow">
                        {{ number_format((float) $speciality->base_price, 2, ',', '.') }} €
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $speciality->technicians_count }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary bg-opacity-50">{{ $speciality->incidents_count }}</span>
                    </td>
                    <td class="text-end">
                        <button type="button"
                            class="btn btn-sm btn-outline-yellow me-1"
                            data-edit-speciality
                            data-action="{{ route('admin.specialities.update', $speciality) }}"
                            data-name="{{ $speciality->name }}"
                            data-base-salary="{{ $speciality->base_salary }}"
                            data-base-price="{{ $speciality->base_price }}"
                            data-description="{{ $speciality->description }}"
                            data-responsibilities="{{ $speciality->responsibilities }}">
                            Editar
                        </button>

                        <form method="POST" action="{{ route('admin.specialities.destroy', $speciality) }}"
                            class="d-inline"
                            onsubmit="return confirm('¿Seguro que deseas eliminar esta especialidad?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="_from_panel" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                Eliminar
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="8" class="text-center py-4 text-light">No hay especialidades registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="especialidades"></div>