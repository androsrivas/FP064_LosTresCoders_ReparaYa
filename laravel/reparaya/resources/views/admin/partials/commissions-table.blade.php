@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Commission> $commissions */
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $monthlySettlements */
@endphp

@if ($commissions->isEmpty())
    <div class="text-center py-4 text-muted">
        <p class="mb-0">Aún no hay servicios finalizados con comisión registrada.</p>
    </div>
@else
    {{-- Carrusel de acumulado mensual (bloques de 3 meses, referencia: fecha de finalización) --}}
    @if ($monthlySettlements->isNotEmpty())
        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h3 class="h6 fw-bold text-uppercase text-white-50 mb-0">Acumulado mensual a liquidar</h3>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="adminClearPeriodFilter" class="btn btn-sm btn-outline-warning py-0 px-2 d-none">
                        Ver todos los meses
                    </button>

                    @if ($monthlySettlements->count() > 3)
                        <div class="btn-group btn-group-sm" role="group" aria-label="Navegación de meses">
                            <button type="button" class="btn btn-outline-secondary text-light"
                                data-bs-target="#adminMonthlySettlementsCarousel" data-bs-slide="prev" title="Meses más recientes">
                                ‹
                            </button>
                            <button type="button" class="btn btn-outline-secondary text-light"
                                data-bs-target="#adminMonthlySettlementsCarousel" data-bs-slide="next" title="Meses anteriores">
                                ›
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div id="adminMonthlySettlementsCarousel" class="carousel slide" data-bs-ride="false" data-bs-wrap="false">
                <div class="carousel-inner">
                    @foreach ($monthlySettlements->chunk(3) as $chunkIndex => $monthChunk)
                        <div class="carousel-item {{ $chunkIndex === 0 ? 'active' : '' }}">
                            <div class="row g-3">
                                @foreach ($monthChunk as $month)
                                    <div class="col-12 col-md-4">
                                        <div role="button" tabindex="0" data-admin-period-card="{{ $month['period'] }}"
                                            class="p-3 rounded border border-secondary bg-dark bg-opacity-50 h-100 period-summary-card"
                                            title="Pulsa para filtrar los servicios de {{ $month['label'] }}">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="fw-bold text-light">{{ $month['label'] }}</span>
                                                <span class="badge bg-success text-white bg-opacity-75">
                                                    {{ $month['count'] }} {{ $month['count'] === 1 ? 'Servicio' : 'Servicios' }}
                                                </span>
                                            </div>
                                            <div class="fs-5 fw-bold text-yellow mb-2">
                                                {{ number_format((float) $month['total'], 2, ',', '.') }} €
                                            </div>
                                            <div class="border-top border-secondary pt-2 small">
                                                @foreach ($month['by_company'] as $companySummary)
                                                    <div class="d-flex justify-content-between text-white-50">
                                                        <span class="text-truncate me-2">{{ $companySummary['company_name'] }} ({{ $companySummary['count'] }})</span>
                                                        <span class="text-light fw-semibold">{{ number_format((float) $companySummary['total'], 2, ',', '.') }} €</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Detalle paginado de servicios finalizados con comisión --}}
    <div class="table-responsive">
        <table class="table table-dark table-hover align-middle mb-0" data-paginated-table="liquidaciones">
            <thead>
                <tr>
                    <th>Fecha finalización</th>
                    <th>Empresa Gestora</th>
                    <th>Comunidad</th>
                    <th>Tipo de servicio</th>
                    <th class="text-end">Precio base</th>
                    <th class="text-end">% Comisión</th>
                    <th class="text-end">Importe comisión</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($commissions as $commission)
                    @php
                        /** @var \App\Models\Commission $commission */
                    @endphp
                    <tr data-filter-row data-period="{{ $commission->finished_at?->format('Y-m') }}">
                        <td>{{ $commission->finished_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="fw-semibold text-white">
                            {{ $commission->managementCompany?->name ?? 'Gestora eliminada' }}
                        </td>
                        <td>{{ $commission->incident?->community?->name ?? 'Comunidad eliminada' }}</td>
                        <td>{{ $commission->incident?->speciality?->name ?? 'Servicio' }}</td>
                        <td class="text-end">{{ number_format((float) $commission->base_price, 2, ',', '.') }} €</td>
                        <td class="text-end">{{ number_format((float) $commission->commission_rate, 2, ',', '.') }} %</td>
                        <td class="text-end fw-bold text-yellow">
                            {{ number_format((float) $commission->amount, 2, ',', '.') }} €
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" data-pagination-controls="liquidaciones"></div>
@endif