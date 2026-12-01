<?php
declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Exceptions\Incident\CancellationDeadlineExceededException;
use App\Exceptions\Incident\IncidentNotCancellableException;
use App\Exceptions\Incident\IncompatibleTechnicianException;
use App\Exceptions\Incident\InvalidStatusTransitionException;
use App\Exceptions\Incident\InvalidServiceDateException;
use App\Models\Incident;
use App\Models\IncidentComment;
use App\Models\User;
use App\Models\Technician;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class IncidentService
{
    public const MIN_HOURS_ADVANCE = 48;

    /**
     * Crea una nueva incidencia para el cliente y registra su entrada inicial en el historial.
     *
     * @param array<string, mixed> $data
     */
    public function createForClient(User $client, array $data): Incident
    {
        $serviceDate = Carbon::parse($data['service_date']);
        $urgency = $data['urgency'] instanceof Urgency
            ? $data['urgency']
            : Urgency::from($data['urgency']);

        if ($urgency === Urgency::Urgent) {
            if ($serviceDate->isPast()) {
                throw InvalidServiceDateException::notInFuture();
            }
        } elseif ($serviceDate->lt(now()->addHours(self::MIN_HOURS_ADVANCE))) {
            throw InvalidServiceDateException::tooSoon(self::MIN_HOURS_ADVANCE);
        }

        return DB::transaction(function () use ($client, $data, $serviceDate, $urgency): Incident {
            $incident = new Incident([
                'speciality_id' => $data['speciality_id'],
                'community_id' => $data['community_id'] ?? null,
                'description' => trim($data['description']),
                'address' => trim($data['address']),
                'service_date' => $serviceDate,
                'urgency' => $urgency,
            ]);

            // Campos protegidos que no van en #[Fillable]
            $incident->client_id = $client->id;
            $incident->reference = $this->generateUniqueReference();
            $incident->status = IncidentStatus::Pending;
            $incident->save();

            // Registro inicial en incident_status_logs
            $incident->statusLogs()->create([
                'user_id' => $client->id,
                'previous_status' => null,
                'new_status' => IncidentStatus::Pending,
                'note' => 'Incidencia registrada.',
            ]);

            return $incident;
        });
    }

    /**
     * Cancela una incidencia del cliente si es suya y su estado y antelación lo permiten.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException si el cliente no es el propietario
     * @throws IncidentNotCancellableException si el estado no permite cancelar
     * @throws CancellationDeadlineExceededException si no queda más de la antelación mínima
     */
    public function cancelByClient(Incident $incident, User $client): void
    {
        DB::transaction(function () use ($incident, $client): void {
            $lockedIncident = Incident::lockForUpdate()->findOrFail($incident->id);

            Gate::forUser($client)->authorize('cancel', $lockedIncident);

            if (!in_array($lockedIncident->status, [IncidentStatus::Pending, IncidentStatus::Assigned], true)) {
                throw IncidentNotCancellableException::forStatus($lockedIncident->status);
            }

            if ($lockedIncident->service_date->lte(now()->addHours(self::MIN_HOURS_ADVANCE))) {
                throw CancellationDeadlineExceededException::withinHours(self::MIN_HOURS_ADVANCE);
            }

            $previousStatus = $lockedIncident->status;

            $lockedIncident->status = IncidentStatus::Cancelled;
            $lockedIncident->save();

            $lockedIncident->statusLogs()->create([
                'user_id' => $client->id,
                'previous_status' => $previousStatus,
                'new_status' => IncidentStatus::Cancelled,
                'note' => 'Incidencia cancelada por el cliente.',
            ]);
        });
    }

    /**
     * Avanza el estado de una incidencia asignada al técnico: Asignada -> En curso -> Finalizada.
     * Si pasa a Finalizada y pertenece a una comunidad con empresa gestora, registra su comisión.
     */
    public function advanceByTechnician(Incident $incident, User $technicianUser, IncidentStatus $newStatus): void
    {
        DB::transaction(function () use ($incident, $technicianUser, $newStatus): void {
            $lockedIncident = Incident::with(['community.managementCompany', 'speciality'])
                ->lockForUpdate()
                ->findOrFail($incident->id);

            Gate::forUser($technicianUser)->authorize('advanceStatus', $lockedIncident);

            $allowedTransition = match ($lockedIncident->status) {
                IncidentStatus::Assigned => $newStatus === IncidentStatus::InProgress,
                IncidentStatus::InProgress => $newStatus === IncidentStatus::Finished,
                default => false,
            };

            if (!$allowedTransition) {
                throw InvalidStatusTransitionException::forTechnician($lockedIncident->status, $newStatus);
            }

            $previousStatus = $lockedIncident->status;

            $this->applyStatusTransition($lockedIncident, $newStatus);
            $lockedIncident->save();

            $lockedIncident->statusLogs()->create([
                'user_id' => $technicianUser->id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'note' => 'Estado actualizado por el técnico.',
            ]);
        });
    }

    /**
     * Asigna un técnico compatible y disponible a una incidencia desde Administración.
     */
    public function assignTechnicianByAdmin(Incident $incident, int $technicianId, User $admin): void
    {
        DB::transaction(function () use ($incident, $technicianId, $admin): void {
            $lockedIncident = Incident::lockForUpdate()->findOrFail($incident->id);

            if (!in_array($lockedIncident->status, [IncidentStatus::Pending, IncidentStatus::Assigned], true)) {
                throw InvalidStatusTransitionException::notAssignable($lockedIncident->status);
            }

            $technician = $this->resolveCompatibleTechnician($technicianId, $lockedIncident->speciality_id);

            if ($lockedIncident->technician_id === $technician->id && $lockedIncident->status === IncidentStatus::Assigned) {
                return;
            }

            $previousStatus = $lockedIncident->status;

            $lockedIncident->technician_id = $technician->id;
            $lockedIncident->status = IncidentStatus::Assigned;
            $lockedIncident->save();

            $lockedIncident->statusLogs()->create([
                'user_id' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => IncidentStatus::Assigned,
                'note' => "Técnico {$technician->full_name} asignado por el Administrador.",
            ]);
        });
    }

    /**
     * Modifica los datos de una incidencia desde Administración (solo si está Pendiente o Asignada).
     *
     * @param array<string, mixed> $data
     */
    public function updateByAdmin(Incident $incident, array $data, User $admin): void
    {
        DB::transaction(function () use ($incident, $data, $admin): void {
            $lockedIncident = Incident::with(['community.managementCompany', 'speciality'])
                ->lockForUpdate()
                ->findOrFail($incident->id);

            if (!in_array($lockedIncident->status, [IncidentStatus::Pending, IncidentStatus::Assigned], true)) {
                throw InvalidStatusTransitionException::notModifiableByAdmin($lockedIncident->status);
            }

            $specialityId = isset($data['speciality_id']) ? (int) $data['speciality_id'] : $lockedIncident->speciality_id;
            $urgency = isset($data['urgency'])
                ? ($data['urgency'] instanceof Urgency ? $data['urgency'] : Urgency::from($data['urgency']))
                : $lockedIncident->urgency;

            $serviceDate = isset($data['service_date'])
                ? Carbon::parse($data['service_date'])
                : $lockedIncident->service_date;

            if (!$serviceDate->equalTo($lockedIncident->service_date) && $serviceDate->isPast()) {
                throw InvalidServiceDateException::notInFuture();
            }

            $technicianId = array_key_exists('technician_id', $data)
                ? ($data['technician_id'] !== null && $data['technician_id'] !== '' ? (int) $data['technician_id'] : null)
                : $lockedIncident->technician_id;

            $targetStatus = isset($data['status'])
                ? ($data['status'] instanceof IncidentStatus ? $data['status'] : IncidentStatus::from($data['status']))
                : $lockedIncident->status;

            if ($technicianId !== null && $targetStatus === IncidentStatus::Pending) {
                $targetStatus = IncidentStatus::Assigned;
            } elseif ($technicianId === null && $targetStatus === IncidentStatus::Assigned) {
                $targetStatus = IncidentStatus::Pending;
            }

            if ($targetStatus === IncidentStatus::Pending) {
                $technicianId = null;
            } elseif ($targetStatus === IncidentStatus::Assigned) {
                $this->resolveCompatibleTechnician((int) $technicianId, $specialityId);
            } elseif ($targetStatus === IncidentStatus::Finished) {
                // 1. No permitir saltar directamente de Pendiente a Finalizada
                if ($lockedIncident->status === IncidentStatus::Pending) {
                    throw InvalidStatusTransitionException::forAdmin($lockedIncident->status, $targetStatus);
                }

                // 2. Exigir técnico y validar que sea compatible y disponible
                if ($technicianId === null) {
                    throw IncompatibleTechnicianException::notFound();
                }

                $this->resolveCompatibleTechnician((int) $technicianId, $specialityId);
            }

            $previousStatus = $lockedIncident->status;

            $lockedIncident->speciality_id = $specialityId;
            $lockedIncident->urgency = $urgency;
            $lockedIncident->service_date = $serviceDate;
            $lockedIncident->address = isset($data['address']) ? trim((string) $data['address']) : $lockedIncident->address;
            $lockedIncident->description = isset($data['description']) ? trim((string) $data['description']) : $lockedIncident->description;
            $lockedIncident->technician_id = $technicianId;

            $this->applyStatusTransition($lockedIncident, $targetStatus);

            if (!$lockedIncident->isDirty()) {
                return;
            }

            $lockedIncident->save();

            $note = !empty($data['note'])
                ? trim((string) $data['note'])
                : 'Incidencia modificada manualmente por el Administrador.';

            $lockedIncident->statusLogs()->create([
                'user_id' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus,
                'note' => $note,
            ]);
        });
    }

    /**
     * Cancela una incidencia desde Administración si está en estado Pendiente o Asignada.
     */
    public function cancelByAdmin(Incident $incident, User $admin, string $reason = ''): void
    {
        DB::transaction(function () use ($incident, $admin, $reason): void {
            $lockedIncident = Incident::lockForUpdate()->findOrFail($incident->id);

            if (!in_array($lockedIncident->status, [IncidentStatus::Pending, IncidentStatus::Assigned], true)) {
                throw IncidentNotCancellableException::forStatus($lockedIncident->status);
            }

            $previousStatus = $lockedIncident->status;

            $lockedIncident->status = IncidentStatus::Cancelled;
            $lockedIncident->save();

            $lockedIncident->statusLogs()->create([
                'user_id' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => IncidentStatus::Cancelled,
                'note' => trim($reason) !== '' ? trim($reason) : 'Cancelada por el Administrador.',
            ]);
        });
    }

    /**
     * Añade un mensaje en el foro de comunicación de la incidencia.
     */
    public function addComment(Incident $incident, User $author, string $body): IncidentComment
    {
        Gate::forUser($author)->authorize('comment', $incident);

        return $incident->comments()->create([
            'user_id' => $author->id,
            'body' => trim($body),
        ]);
    }

    /**
     * Verifica que el técnico exista, tenga la especialidad de la incidencia y esté disponible.
     */
    private function resolveCompatibleTechnician(int $technicianId, int $specialityId): Technician
    {
        $technician = Technician::find($technicianId);

        if ($technician === null) {
            throw IncompatibleTechnicianException::notFound();
        }

        if ($technician->speciality_id !== $specialityId) {
            throw IncompatibleTechnicianException::specialityMismatch();
        }

        if (!$technician->is_available) {
            throw IncompatibleTechnicianException::unavailable();
        }

        return $technician;
    }

    /**
     * Genera y congela el registro de comisión si la incidencia pertenece a una comunidad
     * vinculada a una empresa gestora y aún no tiene comisión registrada.
     */
    private function recordCommissionIfApplicable(Incident $incident): void
    {
        $managementCompany = $incident->community?->managementCompany;

        if ($managementCompany === null || $incident->commission()->exists()) {
            return;
        }

        $basePrice = (float) ($incident->speciality?->base_price ?? 0);
        $commissionRate = (float) $managementCompany->commission_rate;
        $amount = round($basePrice * ($commissionRate / 100), 2);

        $incident->commission()->create([
            'management_company_id' => $managementCompany->id,
            'base_price' => $basePrice,
            'commission_rate' => $commissionRate,
            'amount' => $amount,
            'finished_at' => $incident->finished_at ?? now(),
        ]);
    }

    /**
     * Aplica el cambio de estado y, si pasa a Finalizada, sella finished_at y genera comisión si aplica.
     */
    private function applyStatusTransition(Incident $incident, IncidentStatus $newStatus): void
    {
        $wasFinished = $incident->status === IncidentStatus::Finished;
        $incident->status = $newStatus;

        if ($newStatus === IncidentStatus::Finished && !$wasFinished) {
            $incident->finished_at = Carbon::now();
            $this->recordCommissionIfApplicable($incident);
        }
    }

    /**
     * Genera un localizador único siguiendo el formato REP-YYYYMMDD-XXXXXX.
     */
    private function generateUniqueReference(): string
    {
        $datePrefix = now()->format('Ymd');

        do {
            $suffix = Str::upper(Str::random(6));
            $reference = "REP-{$datePrefix}-{$suffix}";
        } while (Incident::where('reference', $reference)->exists());

        return $reference;
    }
}