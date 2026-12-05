@extends('layouts.app')

@section('title', 'Panel de Administración')

@php
    /** @var array<string, mixed> $kpis */
    /** @var string $activeTab */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Incident> $incidents */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ManagementCompany> $companies */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Commission> $commissions */
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $monthlySettlements */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Community> $communities */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Zone> $zones */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Technician> $technicians */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Speciality> $specialities */
    /** @var \Illuminate\Support\Collection<int, \App\Models\User> $users */
    /** @var \Illuminate\Support\Collection<int, \App\Models\User> $clients */

    $tabs = [
        'incidencias'    => ['label' => 'Incidencias', 'count' => $incidents->count()],
        'gestoras'       => ['label' => 'Empresas Gestoras', 'count' => $companies->count()],
        'liquidaciones'  => ['label' => 'Comisiones', 'count' => $commissions->count()],
        'comunidades'    => ['label' => 'Comunidades', 'count' => $communities->count()],
        'zonas'          => ['label' => 'Zonas', 'count' => $zones->count()],
        'tecnicos'       => ['label' => 'Técnicos', 'count' => $technicians->count()],
        'especialidades' => ['label' => 'Especialidades', 'count' => $specialities->count()],
        'usuarios'       => ['label' => 'Usuarios', 'count' => $users->count()],
    ];

    $reopenModal = old('_modal');
@endphp

@section('content')
<div class="container py-4">
    {{-- Cabecera --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold text-white mb-1">Panel de <span class="text-yellow">Administración</span></h1>
            <p class="text-white-50 mb-0">Gestión centralizada de incidencias, gestoras, comisiones, estructura y usuarios.</p>
        </div>
    </div>

    {{-- Errores de dominio --}}
    @error('general')
        <div class="alert alert-danger alert-flash mb-4" role="alert">{{ $message }}</div>
    @enderror

    {{-- Tarjetas KPI --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Incidencias abiertas</div>
                <div class="fs-4 fw-bold text-white mt-1">{{ $kpis['open_incidents'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Urgentes activas</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $kpis['urgent_incidents'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Técnicos activos</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $kpis['available_technicians'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Empresas gestoras</div>
                <div class="fs-4 fw-bold text-white mt-1">{{ $kpis['companies_count'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Comunidades</div>
                <div class="fs-4 fw-bold text-white mt-1">{{ $kpis['communities_count'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="p-3 rounded border border-secondary bg-dark bg-opacity-75 h-100">
                <div class="small text-light text-uppercase fw-semibold">Comisiones totales</div>
                <div class="fs-4 fw-bold text-yellow mt-1">
                    {{ number_format((float) ($kpis['total_commissions'] ?? 0), 2, ',', '.') }} €
                </div>
            </div>
        </div>
    </div>

    {{-- Navegación de pestañas --}}
    <div class="perfil-panel perfil-panel-accent p-4">
            <ul class="nav nav-tabs flex-wrap border-secondary mb-3" id="adminPanelTabs" role="tablist">
                @foreach ($tabs as $tabKey => $tabData)
                    <li class="nav-item" role="presentation">
                        <button
                            type="button"
                            role="tab"
                            data-admin-tab="{{ $tabKey }}"
                            @class(['nav-link text-nowrap', 'active' => $activeTab === $tabKey])>
                            {{ $tabData['label'] }}
                            <span class="badge bg-secondary bg-opacity-50 ms-1">{{ $tabData['count'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>


        <div class="card-body">
            {{-- Barra de búsqueda + botón de alta contextual --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="input-group" style="max-width: 380px;">
                    <span class="input-group-text bg-dark border-secondary text-light">Buscar</span>
                    <input type="search" id="adminTableSearch" class="form-control bg-dark text-white border-secondary"
                        placeholder="Filtrar registros de esta pestaña...">
                </div>

                <div>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'incidencias' ? '' : 'd-none' }}"
                        data-tab-action="incidencias" data-bs-toggle="modal" data-bs-target="#newIncidentModal">
                        + Nueva incidencia
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'gestoras' ? '' : 'd-none' }}"
                        data-tab-action="gestoras" data-open-create-company>
                        + Nueva gestora
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'comunidades' ? '' : 'd-none' }}"
                        data-tab-action="comunidades" data-open-create-community>
                        + Nueva comunidad
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'zonas' ? '' : 'd-none' }}"
                        data-tab-action="zonas" data-open-create-zone>
                        + Nueva zona
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'tecnicos' ? '' : 'd-none' }}"
                        data-tab-action="tecnicos" data-open-create-technician>
                        + Nuevo técnico
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'especialidades' ? '' : 'd-none' }}"
                        data-tab-action="especialidades" data-open-create-speciality>
                        + Nueva especialidad
                    </button>
                    <button type="button" class="btn btn-yellow btn-sm fw-bold {{ $activeTab === 'usuarios' ? '' : 'd-none' }}"
                        data-tab-action="usuarios" data-open-create-admin>
                        + Nuevo administrador
                    </button>
                </div>
            </div>

            {{-- Paneles de cada pestaña --}}
            <div data-admin-pane="incidencias" @class(['d-none' => $activeTab !== 'incidencias'])>
                @include('admin.partials.incidents-table', ['incidents' => $incidents])
            </div>

            <div data-admin-pane="gestoras" @class(['d-none' => $activeTab !== 'gestoras'])>
                @include('admin.partials.companies-table', ['companies' => $companies])
            </div>

            <div data-admin-pane="liquidaciones" @class(['d-none' => $activeTab !== 'liquidaciones'])>
                @include('admin.partials.commissions-table', [
                    'commissions' => $commissions,
                    'monthlySettlements' => $monthlySettlements,
                ])
            </div>

            <div data-admin-pane="comunidades" @class(['d-none' => $activeTab !== 'comunidades'])>
                @include('admin.partials.communities-table', ['communities' => $communities])
            </div>

            <div data-admin-pane="zonas" @class(['d-none' => $activeTab !== 'zonas'])>
                @include('admin.partials.zones-table', ['zones' => $zones])
            </div>

            <div data-admin-pane="tecnicos" @class(['d-none' => $activeTab !== 'tecnicos'])>
                @include('admin.partials.technicians-table', ['technicians' => $technicians])
            </div>

            <div data-admin-pane="especialidades" @class(['d-none' => $activeTab !== 'especialidades'])>
                @include('admin.partials.specialities-table', ['specialities' => $specialities])
            </div>

            <div data-admin-pane="usuarios" @class(['d-none' => $activeTab !== 'usuarios'])>
                @include('admin.partials.users-table', ['users' => $users])
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODALES                                                               --}}
{{-- ===================================================================== --}}


{{-- 2. Modal Nueva Incidencia (como admin en nombre de cliente/gestora) --}}
<div class="modal fade" id="newIncidentModal" tabindex="-1" aria-labelledby="newIncidentModalLabel" aria-hidden="true"
    data-reopen="{{ $errors->hasAny(['client_id', 'speciality_id', 'community_id', 'urgency', 'service_date', 'address', 'description']) ? '1' : '0' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h2 class="modal-title h5 fw-bold" id="newIncidentModalLabel">Registrar <span class="text-yellow">Nueva incidencia</span></h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @include('incidents.partials.form', [
                    'clients'      => $clients,
                    'specialities' => $specialities,
                    'redirectTo'   => 'admin.home',
                ])
            </div>
        </div>
    </div>
</div>

{{-- 3. Modal Empresa Gestora (Crear / Editar) --}}
<div class="modal fade" id="companyModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'company' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="companyForm" action="{{ old('_form_action', route('admin.companies.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="companyFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="company">
                <input type="hidden" name="_form_action" id="companyFormAction" value="{{ old('_form_action', route('admin.companies.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="companyModalTitle">Nueva <span class="text-yellow">Empresa gestora</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="company_name" class="form-label">Nombre de la empresa</label>
                        <input type="text" id="company_name" name="name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('name')])
                            required maxlength="150"
                            value="{{ $reopenModal === 'company' ? old('name') : '' }}">
                        @if ($reopenModal === 'company')
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="company_tax_id" class="form-label">CIF / NIF</label>
                        <input type="text" id="company_tax_id" name="tax_id"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('tax_id')])
                            required maxlength="20"
                            value="{{ $reopenModal === 'company' ? old('tax_id') : '' }}">
                        @if ($reopenModal === 'company')
                            @error('tax_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="company_contact_email" class="form-label">Email de contacto</label>
                        <input type="email" id="company_contact_email" name="contact_email"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('contact_email')])
                            required maxlength="255"
                            value="{{ $reopenModal === 'company' ? old('contact_email') : '' }}">
                        @if ($reopenModal === 'company')
                            @error('contact_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="company_contact_phone" class="form-label">Teléfono de contacto</label>
                        <input type="text" id="company_contact_phone" name="contact_phone"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('contact_phone')])
                            maxlength="25"
                            value="{{ $reopenModal === 'company' ? old('contact_phone') : '' }}">
                        @if ($reopenModal === 'company')
                            @error('contact_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="company_commission_rate" class="form-label">Porcentaje de comisión (%)</label>
                        <input type="number" step="0.01" min="0" max="100" id="company_commission_rate" name="commission_rate"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('commission_rate')])
                            required
                            value="{{ $reopenModal === 'company' ? old('commission_rate') : '10.00' }}">
                        @if ($reopenModal === 'company')
                            @error('commission_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="company_password" class="form-label" id="companyPasswordLabel">
                            {{ old('_method', 'POST') === 'PUT' ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
                        </label>
                        <input type="password" id="company_password" name="password"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('password')])
                            minlength="8" maxlength="72"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'company')
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-0">
                        <label for="company_password_confirmation" class="form-label">Confirmar contraseña</label>
                        <input type="password" id="company_password_confirmation" name="password_confirmation"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'company' && $errors->has('password_confirmation')])
                            minlength="8" maxlength="72"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'company')
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 4. Modal Comunidad (Crear / Editar) --}}
<div class="modal fade" id="communityModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'community' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="communityForm" action="{{ old('_form_action', route('admin.communities.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="communityFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="community">
                <input type="hidden" name="_form_action" id="communityFormAction" value="{{ old('_form_action', route('admin.communities.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="communityModalTitle">Nueva <span class="text-yellow">Comunidad</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="community_name" class="form-label">Nombre de la comunidad</label>
                        <input type="text" id="community_name" name="name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'community' && $errors->has('name')])
                            required maxlength="150"
                            value="{{ $reopenModal === 'community' ? old('name') : '' }}">
                        @if ($reopenModal === 'community')
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="community_address" class="form-label">Dirección</label>
                        <input type="text" id="community_address" name="address"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'community' && $errors->has('address')])
                            required maxlength="255"
                            value="{{ $reopenModal === 'community' ? old('address') : '' }}">
                        @if ($reopenModal === 'community')
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="community_management_company_id" class="form-label">Empresa gestora</label>
                        <select id="community_management_company_id" name="management_company_id"
                            @class(['form-select', 'is-invalid' => $reopenModal === 'community' && $errors->has('management_company_id')])
                            required>
                            <option value="">-- Selecciona gestora --</option>
                            @foreach ($companies as $companyOption)
                                @php /** @var \App\Models\ManagementCompany $companyOption */ @endphp
                                <option value="{{ $companyOption->id }}"
                                    @selected($reopenModal === 'community' && (string) old('management_company_id') === (string) $companyOption->id)>
                                    {{ $companyOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($reopenModal === 'community')
                            @error('management_company_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-0">
                        <label for="community_zone_id" class="form-label">Zona</label>
                        <select id="community_zone_id" name="zone_id"
                            @class(['form-select', 'is-invalid' => $reopenModal === 'community' && $errors->has('zone_id')])
                            required>
                            <option value="">-- Selecciona zona --</option>
                            @foreach ($zones as $zoneOption)
                                @php /** @var \App\Models\Zone $zoneOption */ @endphp
                                <option value="{{ $zoneOption->id }}"
                                    @selected($reopenModal === 'community' && (string) old('zone_id') === (string) $zoneOption->id)>
                                    {{ $zoneOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($reopenModal === 'community')
                            @error('zone_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 5. Modal Zona (Crear / Editar) --}}
<div class="modal fade" id="zoneModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'zone' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="zoneForm" action="{{ old('_form_action', route('admin.zones.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="zoneFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="zone">
                <input type="hidden" name="_form_action" id="zoneFormAction" value="{{ old('_form_action', route('admin.zones.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="zoneModalTitle">Nueva <span class="text-yellow">Zona</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="zone_name" class="form-label">Nombre de la zona</label>
                        <input type="text" id="zone_name" name="name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'zone' && $errors->has('name')])
                            required maxlength="100"
                            value="{{ $reopenModal === 'zone' ? old('name') : '' }}">
                        @if ($reopenModal === 'zone')
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 6. Modal Técnico (Crear / Editar) --}}
<div class="modal fade" id="technicianModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'technician' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="technicianForm" action="{{ old('_form_action', route('admin.technicians.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="technicianFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="technician">
                <input type="hidden" name="_from_panel" value="1">
                <input type="hidden" name="_form_action" id="technicianFormAction" value="{{ old('_form_action', route('admin.technicians.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="technicianModalTitle">Nuevo <span class="text-yellow">Técnico</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tech_full_name" class="form-label">Nombre completo</label>
                        <input type="text" id="tech_full_name" name="full_name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'technician' && $errors->has('full_name')])
                            required maxlength="150"
                            value="{{ $reopenModal === 'technician' ? old('full_name') : '' }}">
                        @if ($reopenModal === 'technician')
                            @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="tech_email" class="form-label">Email de acceso</label>
                        <input type="email" id="tech_email" name="email"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'technician' && $errors->has('email')])
                            required maxlength="255"
                            value="{{ $reopenModal === 'technician' ? old('email') : '' }}">
                        @if ($reopenModal === 'technician')
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="tech_phone" class="form-label">Teléfono</label>
                        <input type="text" id="tech_phone" name="phone"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'technician' && $errors->has('phone')])
                            maxlength="25"
                            value="{{ $reopenModal === 'technician' ? old('phone') : '' }}">
                        @if ($reopenModal === 'technician')
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="tech_speciality_id" class="form-label">Especialidad</label>
                        <select id="tech_speciality_id" name="speciality_id"
                            @class(['form-select', 'is-invalid' => $reopenModal === 'technician' && $errors->has('speciality_id')])
                            required>
                            <option value="">-- Selecciona especialidad --</option>
                            @foreach ($specialities as $specOption)
                                @php /** @var \App\Models\Speciality $specOption */ @endphp
                                <option value="{{ $specOption->id }}"
                                    @selected($reopenModal === 'technician' && (string) old('speciality_id') === (string) $specOption->id)>
                                    {{ $specOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($reopenModal === 'technician')
                            @error('speciality_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="tech_password" class="form-label" id="techPasswordLabel">
                            {{ old('_method', 'POST') === 'PUT' ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
                        </label>
                        <input type="password" id="tech_password" name="password"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'technician' && $errors->has('password')])
                            minlength="8"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'technician')
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="tech_password_confirmation" class="form-label">Confirmar contraseña</label>
                        <input type="password" id="tech_password_confirmation" name="password_confirmation"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'technician' && $errors->has('password_confirmation')])
                            minlength="8"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'technician')
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="form-check">
                        <input type="checkbox"
                            @class(['form-check-input', 'is-invalid' => $reopenModal === 'technician' && $errors->has('is_available')])
                            id="tech_is_available" name="is_available" value="1"
                            @checked($reopenModal === 'technician' ? (bool) old('is_available') : true)>
                        <label class="form-check-label" for="tech_is_available">Disponible para asignación de servicios</label>
                        @if ($reopenModal === 'technician')
                            @error('is_available')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 7. Modal Especialidad (Crear / Editar) --}}
<div class="modal fade" id="specialityModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'speciality' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="specialityForm" action="{{ old('_form_action', route('admin.specialities.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="specialityFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="speciality">
                <input type="hidden" name="_from_panel" value="1">
                <input type="hidden" name="_form_action" id="specialityFormAction" value="{{ old('_form_action', route('admin.specialities.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="specialityModalTitle">Nueva <span class="text-yellow">Especialidad</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="spec_name" class="form-label">Nombre de la especialidad</label>
                        <input type="text" id="spec_name" name="name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'speciality' && $errors->has('name')])
                            required maxlength="50"
                            value="{{ $reopenModal === 'speciality' ? old('name') : '' }}">
                        @if ($reopenModal === 'speciality')
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="spec_base_salary" class="form-label">Salario base (€)</label>
                            <input type="number" step="0.01" min="0" max="99999999.99" id="spec_base_salary" name="base_salary"
                                @class(['form-control', 'is-invalid' => $reopenModal === 'speciality' && $errors->has('base_salary')])
                                required
                                value="{{ $reopenModal === 'speciality' ? old('base_salary') : '' }}">
                            @if ($reopenModal === 'speciality')
                                @error('base_salary')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label for="spec_base_price" class="form-label">Precio base (€)</label>
                            <input type="number" step="0.01" min="0" max="99999999.99" id="spec_base_price" name="base_price"
                                @class(['form-control', 'is-invalid' => $reopenModal === 'speciality' && $errors->has('base_price')])
                                required
                                value="{{ $reopenModal === 'speciality' ? old('base_price') : '' }}">
                            @if ($reopenModal === 'speciality')
                                @error('base_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="spec_description" class="form-label">Descripción (opcional)</label>
                        <textarea id="spec_description" name="description" rows="2"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'speciality' && $errors->has('description')])>{{ $reopenModal === 'speciality' ? old('description') : '' }}</textarea>
                        @if ($reopenModal === 'speciality')
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-0">
                        <label for="spec_responsibilities" class="form-label">Responsabilidades (opcional)</label>
                        <textarea id="spec_responsibilities" name="responsibilities" rows="2"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'speciality' && $errors->has('responsibilities')])>{{ $reopenModal === 'speciality' ? old('responsibilities') : '' }}</textarea>
                        @if ($reopenModal === 'speciality')
                            @error('responsibilities')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 8. Modal Administrador (Crear / Editar) --}}
<div class="modal fade" id="adminUserModal" tabindex="-1" aria-hidden="true"
    data-reopen="{{ $reopenModal === 'admin_user' ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="POST" id="adminUserForm" action="{{ old('_form_action', route('admin.users.store')) }}">
                @csrf
                <input type="hidden" name="_method" id="adminUserFormMethod" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="admin_user">
                <input type="hidden" name="_from_panel" value="1">
                <input type="hidden" name="_form_action" id="adminUserFormAction" value="{{ old('_form_action', route('admin.users.store')) }}">

                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 fw-bold" id="adminUserModalTitle">Nuevo <span class="text-yellow">Administrador</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="admin_user_name" class="form-label">Nombre completo</label>
                        <input type="text" id="admin_user_name" name="name"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'admin_user' && $errors->has('name')])
                            required maxlength="150"
                            value="{{ $reopenModal === 'admin_user' ? old('name') : '' }}">
                        @if ($reopenModal === 'admin_user')
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="admin_user_email" class="form-label">Email de acceso</label>
                        <input type="email" id="admin_user_email" name="email"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'admin_user' && $errors->has('email')])
                            required maxlength="255"
                            value="{{ $reopenModal === 'admin_user' ? old('email') : '' }}">
                        @if ($reopenModal === 'admin_user')
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="admin_user_phone" class="form-label">Teléfono</label>
                        <input type="text" id="admin_user_phone" name="phone"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'admin_user' && $errors->has('phone')])
                            maxlength="25"
                            value="{{ $reopenModal === 'admin_user' ? old('phone') : '' }}">
                        @if ($reopenModal === 'admin_user')
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="admin_user_password" class="form-label" id="adminUserPasswordLabel">
                            {{ old('_method', 'POST') === 'PUT' ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
                        </label>
                        <input type="password" id="admin_user_password" name="password"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'admin_user' && $errors->has('password')])
                            minlength="8"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'admin_user')
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                    <div class="mb-0">
                        <label for="admin_user_password_confirmation" class="form-label">Confirmar contraseña</label>
                        <input type="password" id="admin_user_password_confirmation" name="password_confirmation"
                            @class(['form-control', 'is-invalid' => $reopenModal === 'admin_user' && $errors->has('password_confirmation')])
                            minlength="8"
                            @required(old('_method', 'POST') !== 'PUT')>
                        @if ($reopenModal === 'admin_user')
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-yellow fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    {{-- Inyecta las rutas dinámicas de creación (POST) generadas por Blade para que adminPanel.js restaure los formularios modales al pasar de edición a alta --}}
    <script>
        window.adminPanelConfig = {
            routes: {
                companiesStore: @json(route('admin.companies.store')),
                communitiesStore: @json(route('admin.communities.store')),
                zonesStore: @json(route('admin.zones.store')),
                techniciansStore: @json(route('admin.technicians.store')),
                specialitiesStore: @json(route('admin.specialities.store')),
                usersStore: @json(route('admin.users.store')),
            }
        };
    </script>
    <script src="{{ asset('js/adminPanel.js') }}"></script>
@endpush