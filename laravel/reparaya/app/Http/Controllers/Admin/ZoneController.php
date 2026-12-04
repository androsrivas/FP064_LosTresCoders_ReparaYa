<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ZoneRequest;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;

final class ZoneController extends Controller
{
    public function store(ZoneRequest $request): RedirectResponse
    {
        Zone::create($request->validated());

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'zonas')
            ->with('success', 'Zona creada correctamente.');
    }

    public function update(ZoneRequest $request, Zone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'zonas')
            ->with('success', 'Zona actualizada correctamente.');
    }

    public function destroy(Zone $zone): RedirectResponse
    {
        if ($zone->communities()->exists()) {
            return redirect()
                ->route('admin.home')
                ->with('active_tab', 'zonas')
                ->withErrors(['general' => 'No se puede eliminar la zona porque tiene comunidades asignadas.']);
        }

        $zone->delete();

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'zonas')
            ->with('success', 'Zona eliminada correctamente.');
    }
}