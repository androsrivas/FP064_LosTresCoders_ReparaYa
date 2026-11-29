<?php
declare(strict_types=1);

namespace App\Http\Requests\Incident;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;

final class StoreIncidentCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Incident|null $incident */
        $incident = $this->route('incident');

        return $user !== null
            && $incident !== null
            && $user->can('comment', $incident);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'El mensaje no puede estar vacío.',
            'body.max' => 'El mensaje no puede superar los 2000 caracteres.',
        ];
    }
}