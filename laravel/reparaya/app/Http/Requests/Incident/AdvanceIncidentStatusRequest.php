<?php
declare(strict_types=1);

namespace App\Http\Requests\Incident;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdvanceIncidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Incident|null $incident */
        $incident = $this->route('incident');

        return $user !== null
            && $incident !== null
            && $user->can('advanceStatus', $incident);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(IncidentStatus::class)->only([
                    IncidentStatus::InProgress,
                    IncidentStatus::Finished,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Debes indicar el nuevo estado de la incidencia.',
            'status.Illuminate\Validation\Rules\Enum' => 'El estado seleccionado no es válido para un técnico.',
        ];
    }
}