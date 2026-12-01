@php
    /** @var iterable<int, \App\Models\User> $users */
@endphp

<div class="table-responsive">
    <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="usuarios">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Rol</th>
                <th class="text-center">Estado</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $userItem)
                @php
                    /** @var \App\Models\User $userItem */
                    $isTrashed = $userItem->trashed();
                    $isAdminUser = $userItem->hasRole(\App\Enums\UserRole::Admin);
                @endphp
                <tr data-filter-row @class(['opacity-50' => $isTrashed])>
                    <td class="fw-bold text-white">{{ $userItem->name }}</td>
                    <td class="text-white-50 small">{{ $userItem->email }}</td>
                    <td class="text-white-50 small">{{ $userItem->phone ?: 'Sin teléfono' }}</td>
                    <td>
                        <span class="badge-status d-inline-block badge-urgencia-estandar">
                            {{ $userItem->role->label() }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if ($isTrashed)
                            <span class="badge-status d-inline-block badge-status-cancelada">Baja</span>
                        @else
                            <span class="badge-status d-inline-block badge-status-finalizada">Activo</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($isTrashed)
                            @can('restore', $userItem)
                                <form method="POST" action="{{ route('admin.users.restore', $userItem) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="_from_panel" value="1">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        Restaurar
                                    </button>
                                </form>
                            @endcan
                        @else
                            @if ($isAdminUser)
                                @can('update', $userItem)
                                    <button type="button"
                                        class="btn btn-sm btn-outline-yellow me-1"
                                        data-edit-admin
                                        data-action="{{ route('admin.users.update', $userItem) }}"
                                        data-name="{{ $userItem->name }}"
                                        data-email="{{ $userItem->email }}"
                                        data-phone="{{ $userItem->phone }}">
                                        Editar
                                    </button>
                                @endcan
                            @endif

                            @can('delete', $userItem)
                                <form method="POST" action="{{ route('admin.users.destroy', $userItem) }}"
                                    class="d-inline"
                                    onsubmit="return confirm('¿Seguro que deseas dar de baja a este usuario?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="_from_panel" value="1">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Dar de baja
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-empty-row>
                    <td colspan="6" class="text-center py-4 text-muted">No hay usuarios registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="usuarios"></div>