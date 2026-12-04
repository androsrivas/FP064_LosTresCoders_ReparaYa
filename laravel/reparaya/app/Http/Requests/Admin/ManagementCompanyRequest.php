<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\ManagementCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ManagementCompanyRequest extends FormRequest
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
        /** @var ManagementCompany|null $company */
        $company = $this->route('company');
        $companyId = $company?->id;
        $userId = $company?->user_id;

        return [
            'name'            => ['required', 'string', 'max:150'],
            'tax_id'          => [
                'required',
                'string',
                'max:20',
                Rule::unique('management_companies', 'tax_id')->ignore($companyId),
            ],
            'contact_email'   => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'contact_phone'   => ['nullable', 'string', 'max:20'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'password'        => [
                $company ? 'nullable' : 'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'            => 'El nombre de la empresa gestora es obligatorio.',
            'tax_id.required'          => 'El CIF/NIF es obligatorio.',
            'tax_id.unique'            => 'Ya existe una empresa gestora con ese CIF/NIF.',
            'contact_email.required'   => 'El correo electrónico es obligatorio.',
            'contact_email.email'      => 'Introduce un correo electrónico válido.',
            'contact_email.lowercase'  => 'El correo electrónico debe estar en minúsculas.',
            'contact_email.unique'     => 'Ya existe un usuario registrado con ese correo.',
            'commission_rate.required' => 'El porcentaje de comisión es obligatorio.',
            'commission_rate.numeric'  => 'El porcentaje de comisión debe ser numérico.',
            'commission_rate.min'      => 'El porcentaje de comisión no puede ser negativo.',
            'commission_rate.max'      => 'El porcentaje de comisión no puede superar el 100%.',
            'password.required'        => 'La contraseña inicial es obligatoria al dar de alta una gestora.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'La confirmación de contraseña no coincide.',
        ];
    }
}