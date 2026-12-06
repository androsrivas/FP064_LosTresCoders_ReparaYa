<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManagementCompanyRequest;
use App\Models\ManagementCompany;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

final class ManagementCompanyController extends Controller
{
    public function store(ManagementCompanyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['contact_email'],
                'phone'    => $data['contact_phone'] ?? null,
                'password' => $data['password'],
            ]);
            $user->role = UserRole::PropertyManager;
            $user->save();

            ManagementCompany::create([
                'user_id'         => $user->id,
                'name'            => $data['name'],
                'tax_id'          => strtoupper(trim($data['tax_id'])),
                'contact_email'   => $data['contact_email'],
                'contact_phone'   => $data['contact_phone'] ?? null,
                'commission_rate' => $data['commission_rate'],
            ]);
        });

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'gestoras')
            ->with('success', 'Empresa gestora registrada correctamente.');
    }

    public function update(ManagementCompanyRequest $request, ManagementCompany $company): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $company): void {
            if ($company->user !== null) {
                $userUpdates = [
                    'name'  => $data['name'],
                    'email' => $data['contact_email'],
                    'phone' => $data['contact_phone'] ?? null,
                ];

                if (!empty($data['password'])) {
                    $userUpdates['password'] = $data['password'];
                }

                $company->user->update($userUpdates);
            }

            $company->update([
                'name'            => $data['name'],
                'tax_id'          => strtoupper(trim($data['tax_id'])),
                'contact_email'   => $data['contact_email'],
                'contact_phone'   => $data['contact_phone'] ?? null,
                'commission_rate' => $data['commission_rate'],
            ]);
        });

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'gestoras')
            ->with('success', 'Empresa gestora actualizada correctamente.');
    }

    public function destroy(ManagementCompany $company): RedirectResponse
    {
        if ($company->communities()->exists() || $company->commissions()->exists()) {
            return redirect()
                ->route('admin.home')
                ->with('active_tab', 'gestoras')
                ->withErrors(['general' => 'No se puede eliminar la empresa gestora porque tiene comunidades o comisiones registradas.']);
        }

        DB::transaction(function () use ($company): void {
            $user = $company->user;
            $company->delete();
            $user?->delete();
        });

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'gestoras')
            ->with('success', 'Empresa gestora eliminada correctamente.');
    }

    public function restore(ManagementCompany $company): RedirectResponse
    {
        DB::transaction(function () use ($company): void {
            $company->restore();
            $company->user()->withTrashed()->first()?->restore();
        });

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'gestoras')
            ->with('success', "Empresa gestora {$company->name} restaurada correctamente.");
    }
}