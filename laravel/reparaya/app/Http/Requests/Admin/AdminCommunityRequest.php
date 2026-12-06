<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdminCommunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'management_company_id' => [
                'required',
                'integer',
                Rule::exists('management_companies', 'id')->whereNull('deleted_at'),
            ],
            'zone_id'               => ['required', 'integer', 'exists:zones,id'],
            'name'                  => ['required', 'string', 'max:150'],
            'address'               => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'management_company_id.required' => 'Debes seleccionar una empresa gestora.',
            'management_company_id.exists'   => 'La empresa gestora seleccionada no es válida o está dada de baja.',
            'zone_id.required'               => 'Debes seleccionar una zona.',
            'zone_id.exists'                 => 'La zona seleccionada no es válida.',
            'name.required'                  => 'El nombre de la comunidad es obligatorio.',
            'address.required'               => 'La dirección de la comunidad es obligatoria.',
        ];
    }
}