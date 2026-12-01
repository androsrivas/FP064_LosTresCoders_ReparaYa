<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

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
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class PanelController extends Controller
{
    public function __invoke(): View
    {
        $incidents = Incident::with(['client', 'speciality', 'community.managementCompany', 'technician.user'])
            ->latest()
            ->get();

        $companies = ManagementCompany::with('user')
            ->withCount(['communities', 'commissions'])
            ->orderBy('name')
            ->get();

        $commissions = Commission::with([
            'managementCompany',
            'incident.community',
            'incident.speciality',
        ])
            ->orderByDesc('finished_at')
            ->get();

        // Misma agrupación mensual (referencia: finished_at) que en ProfileController::show()
        $monthlySettlements = $commissions
            ->filter(fn ($commission) => $commission->finished_at !== null)
            ->groupBy(fn ($commission) => $commission->finished_at->format('Y-m'))
            ->map(function ($items, string $yearMonth) {
                $date = Carbon::createFromFormat('Y-m', $yearMonth)->locale('es');

                $byCompany = $items
                    ->groupBy('management_company_id')
                    ->map(function ($companyItems) {
                        $company = $companyItems->first()?->managementCompany;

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

        $communities = Community::with(['managementCompany', 'zone'])
            ->withCount('incidents')
            ->orderBy('name')
            ->get();

        $zones = Zone::withCount('communities')
            ->orderBy('name')
            ->get();

        $technicians = Technician::with(['user', 'speciality'])
            ->withCount('incidents')
            ->orderBy('full_name')
            ->get();

        $specialities = Speciality::withCount(['technicians', 'incidents'])
            ->orderBy('name')
            ->get();

        $users = User::withTrashed()
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('name')
            ->get();

        $clients = User::with('managementCompany.communities')
            ->whereIn('role', [UserRole::Customer, UserRole::PropertyManager])
            ->orderBy('name')
            ->get();

        return view('admin.panel', compact(
            'incidents',
            'companies',
            'commissions',
            'monthlySettlements',
            'communities',
            'zones',
            'technicians',
            'specialities',
            'users',
            'clients'
        ));
    }
}