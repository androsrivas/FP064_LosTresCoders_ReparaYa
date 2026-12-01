<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\IncidentStatus;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\User;

final class IncidentPolicy
{
    /**
     * Pueden ver el detalle el usuario propietario de la incidencia, el técnico asignado
     * y cualquier administrador.
     */
    public function view(User $user, Incident $incident): bool
    {
        if ($user->hasRole(UserRole::Admin)) {
            return true;
        }

        if ($user->id === $incident->client_id) {
            return true;
        }

        return $user->hasRole(UserRole::Technician)
            && $incident->technician_id !== null
            && $incident->technician_id === $user->technician?->id;
    }

    /**
     * El cliente solo puede cancelar sus propias incidencias.
     * El estado y las 48 h los valida IncidentService.
     */
    public function cancel(User $user, Incident $incident): bool
    {
        return $user->id === $incident->client_id;
    }

    /**
     * Pueden comentar el usuario propietario de la incidencia, el técnico asignado
     * y cualquier administrador, siempre que la incidencia siga abierta.
     */
    public function comment(User $user, Incident $incident): bool
    {
        if (in_array($incident->status, [IncidentStatus::Finished, IncidentStatus::Cancelled], true)) {
            return false;
        }

        if ($user->hasRole(UserRole::Admin)) {
            return true;
        }

        if ($incident->client_id === $user->id) {
            return true;
        }

        return $user->hasRole(UserRole::Technician)
            && $incident->technician_id !== null
            && $incident->technician_id === $user->technician?->id;
    }

    /**
     * Solo el técnico asignado a la incidencia puede avanzar su estado en obra.
     */
    public function advanceStatus(User $user, Incident $incident): bool
    {
        return $user->hasRole(UserRole::Technician)
            && $incident->technician_id !== null
            && $incident->technician_id === $user->technician?->id;
    }
}
