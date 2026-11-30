<?php

declare(strict_types=1);

namespace App\Http\Controllers\Technician;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Incident;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;

final class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->hasRole(UserRole::Admin);
        $technician = $isAdmin ? null : $user->technician;

        abort_if(! $isAdmin && $technician === null, 403, 'El usuario no tiene una ficha de técnico vinculada.');

        $baseQuery = Incident::with([
            'client',
            'community.zone',
            'speciality',
            'technician.user',
            'comments.user',
            'statusLogs.user',
        ]);

        if (! $isAdmin) {
            $baseQuery->where('technician_id', $technician->id);
        }

        /** @var Collection<int, Incident> $activeIncidents */
        $activeIncidents = (clone $baseQuery)
            ->whereIn('status', [
                IncidentStatus::Pending,
                IncidentStatus::Assigned,
                IncidentStatus::InProgress,
            ])
            ->orderByRaw('CASE WHEN urgency = ? THEN 0 ELSE 1 END', [Urgency::Urgent->value])
            ->orderBy('service_date')
            ->get();

        /** @var Collection<int, Incident> $completedIncidents */
        $completedIncidents = (clone $baseQuery)
            ->whereIn('status', [IncidentStatus::Finished, IncidentStatus::Cancelled])
            ->latest('finished_at')
            ->latest('updated_at')
            ->get();

        $stats = [
            'pending' => $activeIncidents->where('status', IncidentStatus::Pending)->count(),
            'assigned' => $activeIncidents->where('status', IncidentStatus::Assigned)->count(),
            'in_progress' => $activeIncidents->where('status', IncidentStatus::InProgress)->count(),
            'today' => $activeIncidents->filter(
                fn (Incident $incident): bool => $incident->service_date?->isToday() ?? false
            )->count(),
            'finished' => $completedIncidents->where('status', IncidentStatus::Finished)->count(),
        ];

        $allIncidents = $activeIncidents
            ->concat($completedIncidents)
            ->sortByDesc(fn (Incident $inc): int => $inc->service_date?->timestamp ?? 0)
            ->values();

        $incidentsPayload = $this->buildIncidentsPayload($allIncidents);

        return view('technician.agenda', compact(
            'technician',
            'activeIncidents',
            'completedIncidents',
            'allIncidents',
            'incidentsPayload',
            'stats',
            'isAdmin'
        ));
    }

    /**
     * @param SupportCollection<int, Incident> $incidents
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function buildIncidentsPayload(SupportCollection $incidents): SupportCollection
    {
        return $incidents->map(fn (Incident $inc): array => [
            'id' => $inc->id,
            'reference' => $inc->reference,
            'status' => $inc->status->value,
            'urgency' => $inc->urgency->value,
            'is_urgent' => $inc->urgency === Urgency::Urgent,
            'speciality' => $inc->speciality?->name ?? 'Servicio General',
            'description' => $inc->description ?? 'Sin descripción disponible.',
            'address' => $inc->address ?? 'Dirección no especificada',
            'community' => $inc->community?->name,
            'zone' => $inc->community?->zone?->name,
            'client_name' => $inc->client?->name ?? 'Cliente',
            'technician_name' => $inc->technician?->user?->name ?? 'Sin asignar',
            'date_key' => $inc->service_date?->format('Y-m-d'),
            'date_formatted' => $inc->service_date?->format('d/m/Y H:i') ?? 'Sin fecha',
            'time_formatted' => $inc->service_date?->format('H:i') ?? '--:--',
            'status_logs' => $inc->statusLogs->map(fn ($log): array => [
                'status' => $log->new_status->value,
                'date' => $log->created_at?->format('d/m/Y H:i') ?? '',
                'note' => $log->note,
                'user' => $log->user?->name,
            ])->values()->all(),
        ])->values();
    }
}