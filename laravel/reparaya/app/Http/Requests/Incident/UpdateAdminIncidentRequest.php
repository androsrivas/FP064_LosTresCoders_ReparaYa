<?php
declare(strict_types=1);

namespace App\Http\Requests\Incident;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateAdminIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasRole(UserRole::Admin);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'technician_id' => ['nullable', 'integer', 'exists:technicians,id'],
            'speciality_id' => ['sometimes', 'integer', 'exists:specialities,id'],
            'urgency' => ['sometimes', Rule::enum(Urgency::class)],
            'status' => [
                'sometimes',
                Rule::enum(IncidentStatus::class)->only([
                    IncidentStatus::Pending,
                    IncidentStatus::Assigned,
                    IncidentStatus::Finished,
                ]),
            ],
            'service_date' => ['sometimes', 'date'],
            'address' => ['sometimes', 'string', 'min:5', 'max:255'],
            'description' => ['sometimes', 'string', 'min:5', 'max:2000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'technician_id.exists' => 'El técnico seleccionado no es válido.',
            'speciality_id.exists' => 'La especialidad seleccionada no es válida.',
            'address.min' => 'La dirección debe tener al menos 5 caracteres.',
            'description.min' => 'La descripción debe tener al menos 5 caracteres.',
        ];
    }
}