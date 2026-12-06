<?php
declare(strict_types=1);

namespace App\Exceptions\Incident;

use App\Enums\IncidentStatus;

/**
 * La transición de estado solicitada no está permitida por la máquina de estados.
 */
final class InvalidStatusTransitionException extends IncidentException
{
    public static function forTechnician(IncidentStatus $from, IncidentStatus $to): self
    {
        return new self("No se puede pasar de {$from->value} a {$to->value}.");
    }

    public static function notModifiableByAdmin(IncidentStatus $status): self
    {
        return new self(
            "No se puede modificar una incidencia en estado {$status->value}."
            . ' Solo se permiten cambios en incidencias en estado Pendiente o Asignada.'
        );
    }

    public static function notAssignable(IncidentStatus $status): self
    {
        return new self(
            "No se puede asignar un técnico a una incidencia en estado {$status->value}."
            . ' Solo se pueden asignar incidencias en estado Pendiente o Asignada.'
        );
    }

    public static function forAdmin(IncidentStatus $from, IncidentStatus $to): self
    {
        return new self("El administrador no puede cambiar el estado directamente de «{$from->value}» a «{$to->value}».");
    }
}