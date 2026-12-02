<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Exceptions\Incident\IncidentException;
use App\Models\Incident;
use App\Models\Speciality;
use App\Services\IncidentService;
use App\Http\Requests\Incident\AdvanceIncidentStatusRequest;
use App\Http\Requests\Incident\AssignTechnicianRequest;
use App\Http\Requests\Incident\StoreIncidentCommentRequest;
use App\Http\Requests\Incident\UpdateAdminIncidentRequest;
use App\Http\Requests\Incident\StoreIncidentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class IncidentController extends Controller
{
    // Inyección de dependencias por constructor (igual que en Spring)
    public function __construct(
        private readonly IncidentService $incidentService
    ) {
    }

    /**
     * Formulario de alta de nueva incidencia.
     */
    public function create(): View
    {
        $specialities = Speciality::orderBy('name')->get();
        $urgencies = Urgency::cases();

        return view('incidents.create', compact('specialities', 'urgencies'));
    }

    /**
     * Guarda una nueva incidencia validando los datos y delegando en IncidentService.
     */
    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        try {
            $authUser = Auth::user();
            $validated = $request->validated();

            $targetClient = ($authUser->hasRole(\App\Enums\UserRole::Admin) && ! empty($validated['client_id']))
                ? \App\Models\User::findOrFail((int) $validated['client_id'])
                : $authUser;

            $this->incidentService->createForClient($targetClient, $validated);

            $targetRoute = $validated['redirect_to'] ?? $authUser->role->homeRoute();

            return redirect()
                ->route($targetRoute)
                ->with('success', 'Incidencia registrada correctamente.');
        } catch (IncidentException $e) {
            return back()
                ->withInput()
                ->withErrors(['service_date' => $e->getMessage()]);
        }
    }

    /**
     * Detalle de una incidencia (cargado por AJAX en el modal reutilizable).
     */
    public function show(Incident $incident): View
    {
        Gate::authorize('view', $incident);

        $incident->load([
            'client',
            'speciality',
            'community',
            'technician.user',
            'statusLogs.user',
            'comments.user',
        ]);

        $user = Auth::user();
        $isAdmin = $user->hasRole(\App\Enums\UserRole::Admin);
        $isTechnician = $user->hasRole(\App\Enums\UserRole::Technician);
        $isOwner = $incident->client_id === $user->id;

        $isCancellableStatus = in_array(
            $incident->status,
            [IncidentStatus::Pending, IncidentStatus::Assigned],
            true
        );

        $hasEnoughAdvance = $incident->service_date !== null
            && $incident->service_date->gt(now()->addHours(IncidentService::MIN_HOURS_ADVANCE));

        $canClientCancel = $isOwner && $isCancellableStatus && $hasEnoughAdvance;
        $canComment = Gate::allows('comment', $incident);
        $canAdvanceStatus = Gate::allows('advanceStatus', $incident)
            && in_array($incident->status, [IncidentStatus::Assigned, IncidentStatus::InProgress], true);

        $compatibleTechnicians = collect();
        if ($isAdmin && $isCancellableStatus) {
            $compatibleTechnicians = \App\Models\Technician::with('user')
                ->where('speciality_id', $incident->speciality_id)
                ->where('is_available', true)
                ->get()
                ->sortBy(fn ($tech) => $tech->user?->name ?? '');
        }

        return view('incidents.partials.detail', compact(
            'incident',
            'isAdmin',
            'isTechnician',
            'isOwner',
            'isCancellableStatus',
            'canClientCancel',
            'canComment',
            'canAdvanceStatus',
            'compatibleTechnicians'
        ));
    }

    /**
     * Cancela una incidencia propia si su estado y antelación lo permiten.
     */
    public function cancel(Incident $incident): RedirectResponse
    {
        Gate::authorize('cancel', $incident);

        try {
            $this->incidentService->cancelByClient($incident, Auth::user());

            return back()->with('success', 'Incidencia cancelada correctamente.');
        } catch (IncidentException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /**
     * Avanza el estado de una incidencia desde la agenda del técnico (Asignada -> En curso -> Finalizada).
     */
    public function advanceStatus(AdvanceIncidentStatusRequest $request, Incident $incident): RedirectResponse
    {
        try {
            $newStatus = IncidentStatus::from((string) $request->validated('status'));

            $this->incidentService->advanceByTechnician(
                $incident,
                $request->user(),
                $newStatus
            );

            return back()->with('success', 'Estado de la incidencia actualizado.');
        } catch (IncidentException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /**
     * Guarda un nuevo mensaje en el foro de comunicación de la incidencia (AJAX).
     */
    public function storeComment(StoreIncidentCommentRequest $request, Incident $incident): JsonResponse
    {
        $comment = $this->incidentService->addComment(
            $incident,
            $request->user(),
            (string) $request->validated('body')
        );

        $comment->load('user');

        return response()->json([
            'ok' => true,
            'message' => 'Mensaje enviado.',
            'comment' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'author' => $comment->user?->name ?? 'Usuario',
                'role' => $comment->user?->role?->label() ?? '',
                'created_at' => $comment->created_at?->format('d/m/Y H:i'),
            ],
        ], 201);
    }

    /**
     * Asignación rápida de técnico desde Administración.
     */
    public function assignTechnician(AssignTechnicianRequest $request, Incident $incident): RedirectResponse
    {
        try {
            $this->incidentService->assignTechnicianByAdmin(
                $incident,
                (int) $request->validated('technician_id'),
                $request->user()
            );

            return back()->with('success', 'Técnico asignado correctamente.');
        } catch (IncidentException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /**
     * Modificación completa de una incidencia desde Administración.
     */
    public function updateByAdmin(UpdateAdminIncidentRequest $request, Incident $incident): RedirectResponse
    {
        try {
            $this->incidentService->updateByAdmin($incident, $request->validated(), $request->user());

            return back()->with('success', 'Incidencia actualizada correctamente.');
        } catch (IncidentException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /**
     * Cancelación de una incidencia desde Administración.
     */
    public function cancelByAdmin(Request $request, Incident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->incidentService->cancelByAdmin(
                $incident,
                $request->user(),
                (string) ($validated['reason'] ?? '')
            );

            return back()->with('success', 'Incidencia cancelada por el administrador.');
        } catch (IncidentException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }
}