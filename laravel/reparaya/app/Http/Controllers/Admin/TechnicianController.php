<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TechnicianRequest;
use App\Models\Speciality;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class TechnicianController extends Controller
{
    public function index(): View
    {
        $technicians = Technician::with(['user', 'speciality'])
            ->withCount('incidents')
            ->orderBy('full_name')
            ->get();

        return view('admin.technicians.index', compact('technicians'));
    }

    public function create(): View
    {
        $specialities = Speciality::orderBy('name')->get();

        return view('admin.technicians.create', compact('specialities'));
    }

    public function store(TechnicianRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = new User([
                'name'     => $data['full_name'],
                'email'    => $data['email'],
                'phone'    => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);
            $user->role = UserRole::Technician;
            $user->save();

            Technician::create([
                'user_id'       => $user->id,
                'full_name'     => $data['full_name'],
                'speciality_id' => $data['speciality_id'],
                'is_available'  => (bool) ($data['is_available'] ?? false),
            ]);
        });

        return $this->redirectAfterAction($request, 'Técnico creado correctamente.');
    }

    public function edit(Technician $technician): View
    {
        $technician->load('user');
        $specialities = Speciality::orderBy('name')->get();

        return view('admin.technicians.edit', compact('technician', 'specialities'));
    }

    public function update(TechnicianRequest $request, Technician $technician): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $technician): void {
            $userUpdates = [
                'name'  => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ];

            if (!empty($data['password'])) {
                $userUpdates['password'] = $data['password'];
            }

            $userId = $technician->user_id;

            if ($technician->user !== null) {
                $technician->user->update($userUpdates);
            } elseif (!empty($data['password'])) {
                $user = new User($userUpdates);
                $user->role = UserRole::Technician;
                $user->save();
                $userId = $user->id;
            }

            $technician->update([
                'user_id'       => $userId,
                'full_name'     => $data['full_name'],
                'speciality_id' => $data['speciality_id'],
                'is_available'  => (bool) ($data['is_available'] ?? false),
            ]);
        });

        return $this->redirectAfterAction($request, 'Técnico actualizado correctamente.');
    }

    public function destroy(Request $request, Technician $technician): RedirectResponse
    {
        if ($technician->incidents()->exists()) {
            return $this->redirectAfterAction(
                $request,
                'No se puede dar de baja el técnico porque tiene incidencias asignadas.',
                isError: true
            );
        }

        DB::transaction(function () use ($technician): void {
            $user = $technician->user;
            $technician->update(['is_available' => false]);
            $technician->delete();
            $user?->delete();
        });

        return $this->redirectAfterAction($request, "Técnico {$technician->full_name} dado de baja correctamente.");
    }

    public function restore(Request $request, Technician $technician): RedirectResponse
    {
        DB::transaction(function () use ($technician): void {
            $technician->restore();
            $technician->user()->withTrashed()->first()?->restore();
        });

        return $this->redirectAfterAction($request, "Técnico {$technician->full_name} restaurado correctamente.");
    }

    private function redirectAfterAction(Request $request, string $message, bool $isError = false): RedirectResponse
    {
        if ($request->boolean('_from_panel')) {
            $redirect = redirect()
                ->route('admin.home')
                ->with('active_tab', 'tecnicos');

            return $isError
                ? $redirect->withErrors(['general' => $message])
                : $redirect->with('success', $message);
        }

        return redirect()
            ->route('admin.technicians.index')
            ->with($isError ? 'error' : 'success', $message);
    }
}