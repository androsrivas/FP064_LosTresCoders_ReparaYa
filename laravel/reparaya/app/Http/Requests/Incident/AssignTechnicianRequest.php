<?php
declare(strict_types=1);

namespace App\Http\Requests\Incident;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

final class AssignTechnicianRequest extends FormRequest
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
            'technician_id' => ['required', 'integer', 'exists:technicians,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'technician_id.required' => 'Debes seleccionar un técnico.',
            'technician_id.exists' => 'El técnico seleccionado no es válido.',
        ];
    }
}