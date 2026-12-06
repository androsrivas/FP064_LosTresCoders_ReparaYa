<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SpecialityRequest;
use App\Models\Speciality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SpecialityController extends Controller
{
    public function store(SpecialityRequest $request): RedirectResponse
    {
        Speciality::create($request->validated());

        return $this->redirectAfterAction($request, 'Especialidad creada correctamente.');
    }

    public function update(SpecialityRequest $request, Speciality $speciality): RedirectResponse
    {
        $speciality->update($request->validated());

        return $this->redirectAfterAction($request, 'Especialidad actualizada correctamente.');
    }

    public function destroy(Request $request, Speciality $speciality): RedirectResponse
    {
        if ($speciality->technicians()->exists() || $speciality->incidents()->exists()) {
            return $this->redirectAfterAction(
                $request,
                'No se puede eliminar la especialidad porque tiene técnicos o incidencias asociadas.',
                isError: true
            );
        }

        $speciality->delete();

        return $this->redirectAfterAction($request, 'Especialidad eliminada correctamente.');
    }

    private function redirectAfterAction(Request $request, string $message, bool $isError = false): RedirectResponse
    {
        $redirect = redirect()
            ->route('admin.home')
            ->with('active_tab', 'especialidades');

        return $isError
            ? $redirect->withErrors(['general' => $message])
            : $redirect->with('success', $message);
    }
}