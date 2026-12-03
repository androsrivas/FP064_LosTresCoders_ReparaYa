<?php
declare(strict_types=1);

namespace App\Exceptions\Incident;

/**
 * El técnico seleccionado no existe, no está disponible o su especialidad no coincide.
 */
final class IncompatibleTechnicianException extends IncidentException
{
    public static function notFound(): self
    {
        return new self('El técnico seleccionado no existe.');
    }

    public static function specialityMismatch(): self
    {
        return new self('La especialidad del técnico no coincide con la de la incidencia.');
    }

    public static function unavailable(): self
    {
        return new self('El técnico seleccionado no está disponible actualmente.');
    }
}