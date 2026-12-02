{{-- Alta de incidencia (dashboard de particular, gestora y administrador) --}}
@php
    /** @var \App\Models\User $authUser */
    $authUser = auth()->user();
    /** @var iterable<int, \App\Models\User> $clientOptions */
    $clientOptions = $clients ?? [];
    $isAdminForm = $authUser->hasRole(\App\Enums\UserRole::Admin) && count($clientOptions) > 0;
    $isManagerForm = $authUser->hasRole(\App\Enums\UserRole::PropertyManager);
    
@endphp

<form method="POST" action="{{ route('incidents.store') }}" novalidate>
    @csrf
    @if ($redirectTo ?? old('redirect_to'))
        <input type="hidden" name="redirect_to" value="{{ old('redirect_to', $redirectTo) }}">
    @endif

    {{-- El administrador elige en nombre de qué cliente (particular o gestora) registra la incidencia --}}
    @if ($isAdminForm)
        <div class="mb-3">
            <label for="client_id" class="form-label">Cliente solicitante</label>
            <select name="client_id" id="client_id" required @class(['form-select', 'is-invalid' => $errors->has('client_id')])>
                <option value="">-- Selecciona un cliente --</option>
                @foreach ($clientOptions as $clientOption)
                    @php
                        /** @var \App\Models\User $clientOption */
                        $isClientManager = $clientOption->hasRole(\App\Enums\UserRole::PropertyManager);
                        $companyCommunities = $isClientManager ? $clientOption->managementCompany?->communities : null;
                        $clientCommunities = $companyCommunities
                            ? $companyCommunities->map(fn (\App\Models\Community $c) => ['id' => $c->id, 'name' => $c->name])->values()->all()
                            : [];
                    @endphp
                    <option value="{{ $clientOption->id }}"
                        data-role="{{ $clientOption->role->value }}"
                        data-communities='@json($clientCommunities)'
                        @selected((string) old('client_id') === (string) $clientOption->id)>
                        {{ $clientOption->name }} ({{ $clientOption->role->label() }} · {{ $clientOption->email }})
                    </option>
                @endforeach
            </select>
            @error('client_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3 d-none" id="adminCommunityWrapper">
            <label for="admin_community_id" class="form-label">Comunidad (obligatorio para gestora)</label>
            <select name="community_id" id="admin_community_id" disabled data-selected-value="{{ old('community_id') }}" @class(['form-select', 'is-invalid' => $errors->has('community_id')])>
                <option value="">-- Selecciona una comunidad --</option>
            </select>
            @error('community_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    @endif

    <div class="mb-3">
        <label for="speciality_id" class="form-label">Especialidad</label>
        <select name="speciality_id" id="speciality_id" required @class(['form-select', 'is-invalid' => $errors->has('speciality_id')])>
            <option value="">-- Selecciona --</option>
            @foreach ($specialities as $speciality)
                <option value="{{ $speciality->id }}" @selected((string) old('speciality_id') === (string) $speciality->id)>
                    {{ $speciality->name }}
                </option>
            @endforeach
        </select>
        @error('speciality_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Solo la gestora asocia directamente la incidencia a una de sus comunidades --}}
    @if ($isManagerForm)
        <div class="mb-3">
            <label for="community_id" class="form-label">Comunidad</label>
            <select name="community_id" id="community_id" required @class(['form-select', 'is-invalid' => $errors->has('community_id')])>
                <option value="">-- Selecciona --</option>
                @foreach ($communities as $community)
                    <option value="{{ $community->id }}" @selected((string) old('community_id') === (string) $community->id)>
                        {{ $community->name }}
                    </option>
                @endforeach
            </select>
            @error('community_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    @endif

    <div class="row">
        <div class="col-sm-6 mb-3">
            <label for="urgency" class="form-label">Urgencia</label>
            <select name="urgency" id="urgency" required @class(['form-select', 'is-invalid' => $errors->has('urgency')])>
                @foreach(\App\Enums\Urgency::cases() as $urgency)
                    <option value="{{ $urgency->value }}" @selected(old('urgency') === $urgency->value)>
                        {{ $urgency->value }}
                    </option>
                @endforeach
            </select>
            @error('urgency')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-sm-6 mb-3">
            <label for="service_date" class="form-label">Fecha y hora del servicio</label>
            <input type="datetime-local" id="service_date" name="service_date" required
                value="{{ old('service_date') }}"
                @class(['form-control', 'is-invalid' => $errors->has('service_date')])>
            @error('service_date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="address" class="form-label">Dirección</label>
        <input type="text" id="address" name="address" required maxlength="255"
            value="{{ old('address') }}" autocomplete="street-address"
            placeholder="Calle, número, piso"
            @class(['form-control', 'is-invalid' => $errors->has('address')])>
        @error('address')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Descripción</label>
        <textarea name="description" id="description" rows="3" required maxlength="1000" placeholder="Describe la avería (mínimo 10 caracteres)"
            @class(['form-control', 'is-invalid' => $errors->has('description')])>{{ old('description') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-yellow w-100">Enviar solicitud</button>
</form>