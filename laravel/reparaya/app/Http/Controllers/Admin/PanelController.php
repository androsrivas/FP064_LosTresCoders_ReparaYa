<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Community;
use App\Models\Incident;
use App\Models\ManagementCompany;
use App\Models\Speciality;
use App\Models\Technician;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class PanelController extends Controller
{
    private const ALLOWED_TABS = [
        'incidencias',
        'gestoras',
        'liquidaciones',
        'comunidades',
        'zonas',
        'tecnicos',
        'especialidades',
        'usuarios',
    ];

    public function __invoke(Request $request): View
    {
        $activeTab = $this->resolveActiveTab($request);

        /** @var EloquentCollection<int, Incident> $incidents */
        $incidents = Incident::with(['client', 'speciality', 'community.managementCompany', 'technician.user'])
            ->latest()
            ->get();

        /** @var EloquentCollection<int, ManagementCompany> $companies */
        $companies = ManagementCompany::withTrashed()
            ->with(['user' => fn ($q) => $q->withTrashed()])
            ->withCount(['communities', 'commissions'])
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('name')
            ->get();

        /** @var EloquentCollection<int, Commission> $commissions */
        $commissions = Commission::with([
            'managementCompany',
            'incident.community',
            'incident.speciality',
        ])
            ->orderByDesc('finished_at')
            ->get();

        /** @var EloquentCollection<int, Community> $communities */
        $communities = Community::with(['managementCompany', 'zone'])
            ->withCount('incidents')
            ->orderBy('name')
            ->get();

        /** @var EloquentCollection<int, Zone> $zones */
        $zones = Zone::withCount('communities')
            ->orderBy('name')
            ->get();

        /** @var EloquentCollection<int, Technician> $technicians */
        $technicians = Technician::withTrashed()
            ->with([
                'user' => fn ($q) => $q->withTrashed(),
                'speciality',
            ])
            ->withCount('incidents')
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('full_name')
            ->get();

        /** @var EloquentCollection<int, Speciality> $specialities */
        $specialities = Speciality::withCount(['technicians', 'incidents'])
            ->orderBy('name')
            ->get();

        /** @var EloquentCollection<int, User> $users */
        $users = User::withTrashed()
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('name')
            ->get();

        /** @var EloquentCollection<int, User> $clients */
        $clients = User::with('managementCompany.communities')
            ->whereIn('role', [UserRole::Customer, UserRole::PropertyManager])
            ->orderBy('name')
            ->get();

        return view('admin.panel', [
            'activeTab'          => $activeTab,
            'kpis'               => $this->buildKpis($incidents, $technicians, $companies, $communities, $commissions),
            'incidents'          => $incidents,
            'companies'          => $companies,
            'commissions'        => $commissions,
            'monthlySettlements' => $this->buildMonthlySettlements($commissions),
            'communities'        => $communities,
            'zones'              => $zones,
            'technicians'        => $technicians,
            'specialities'       => $specialities,
            'users'              => $users,
            'clients'            => $clients,
        ]);
    }

    private function resolveActiveTab(Request $request): string
    {
        // Prioridad: ?tab= explícito > pestaña flasheada por el CRUD tras redirigir
        $tab = $request->query('tab') ?? $request->session()->get('active_tab');

        return is_string($tab) && in_array($tab, self::ALLOWED_TABS, true)
            ? $tab
            : 'incidencias';
    }

    /**
     * @param EloquentCollection<int, Incident> $incidents
     * @param EloquentCollection<int, Technician> $technicians
     * @param EloquentCollection<int, ManagementCompany> $companies
     * @param EloquentCollection<int, Community> $communities
     * @param EloquentCollection<int, Commission> $commissions
     * @return array<string, int|float|string>
     */
    private function buildKpis(
        EloquentCollection $incidents,
        EloquentCollection $technicians,
        EloquentCollection $companies,
        EloquentCollection $communities,
        EloquentCollection $commissions
    ): array {
        $openStatuses = [
            IncidentStatus::Pending,
            IncidentStatus::Assigned,
            IncidentStatus::InProgress,
        ];

        $openIncidents = $incidents->whereIn('status', $openStatuses);

        return [
            'open_incidents'        => $openIncidents->count(),
            'urgent_incidents'      => $openIncidents->where('urgency', Urgency::Urgent)->count(),
            'available_technicians' => $technicians ->whereNull('deleted_at')->where('is_available', true)->count(),
            'companies_count'       => $companies->whereNull('deleted_at')->count(),
            'communities_count'     => $communities->count(),
            'total_commissions'     => $commissions->sum('amount'),
        ];
    }

    /**
     * Misma agrupación mensual (referencia: finished_at) que en ProfileController::show().
     *
     * @param EloquentCollection<int, Commission> $commissions
     * @return Collection<int, array<string, mixed>>
     */
    private function buildMonthlySettlements(EloquentCollection $commissions): Collection
    {
        return $commissions
            ->filter(fn (Commission $commission): bool => $commission->finished_at !== null)
            ->groupBy(fn (Commission $commission): string => $commission->finished_at->format('Y-m'))
            ->map(function (Collection $items, string $yearMonth): array {
                $date = Carbon::createFromFormat('!Y-m', $yearMonth)->locale('es');

                $byCompany = $items
                    ->groupBy('management_company_id')
                    ->map(function (Collection $companyItems): array {
                        /** @var Commission|null $first */
                        $first = $companyItems->first();
                        $company = $first?->managementCompany;

                        return [
                            'company_id'   => $company?->id,
                            'company_name' => $company?->name ?? 'Gestora eliminada',
                            'tax_id'       => $company?->tax_id ?? '—',
                            'rate'         => $company?->commission_rate ?? '0.00',
                            'count'        => $companyItems->count(),
                            'total'        => $companyItems->sum('amount'),
                        ];
                    })
                    ->sortBy('company_name')
                    ->values();

                return [
                    'period'     => $yearMonth,
                    'label'      => ucfirst($date->translatedFormat('F Y')),
                    'count'      => $items->count(),
                    'total'      => $items->sum('amount'),
                    'by_company' => $byCompany,
                ];
            })
            ->values();
    }
}
