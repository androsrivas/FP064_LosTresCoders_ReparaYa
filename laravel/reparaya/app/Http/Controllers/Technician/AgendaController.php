<?php

declare(strict_types=1);

namespace App\Http\Controllers\Technician;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Http\Controllers\Controller;
use App\Models\Incident;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $technician = $request->user()->technician;

        abort_if($technician === null, 403, 'El usuario no tiene una ficha de técnico vinculada.');

        /** @var Collection<int, Incident> $activeIncidents */
        $activeIncidents = Incident::with(['client', 'community.zone', 'speciality', 'comments.user', 'statusLogs.user'])
            ->where('technician_id', $technician->id)
            ->whereIn('status', [IncidentStatus::Assigned, IncidentStatus::InProgress])
            ->orderByRaw('CASE WHEN urgency = ? THEN 0 ELSE 1 END', [Urgency::Urgent->value])
            ->orderBy('service_date')
            ->get();

        /** @var Collection<int, Incident> $completedIncidents */
        $completedIncidents = Incident::with(['client', 'community.zone', 'speciality', 'comments.user', 'statusLogs.user'])
            ->where('technician_id', $technician->id)
            ->whereIn('status', [IncidentStatus::Finished, IncidentStatus::Cancelled])
            ->latest('finished_at')
            ->latest('updated_at')
            ->get();

        $stats = [
            'assigned' => $activeIncidents->where('status', IncidentStatus::Assigned)->count(),
            'in_progress' => $activeIncidents->where('status', IncidentStatus::InProgress)->count(),
            'today' => $activeIncidents->filter(
                fn ($incident): bool => $incident->service_date?->isToday() ?? false
            )->count(),
            'finished' => $completedIncidents->where('status', IncidentStatus::Finished)->count(),
        ];

        return view('technician.agenda', compact('technician', 'activeIncidents', 'completedIncidents', 'stats'));
    }
}