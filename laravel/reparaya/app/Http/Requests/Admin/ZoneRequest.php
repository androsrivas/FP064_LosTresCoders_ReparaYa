<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ZoneRequest extends FormRequest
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
        $zoneId = $this->route('zone')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('zones', 'name')->ignore($zoneId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la zona es obligatorio.',
            'name.max'      => 'El nombre de la zona no puede superar los 100 caracteres.',
            'name.unique'   => 'Ya existe una zona con ese nombre.',
        ];
    }
}