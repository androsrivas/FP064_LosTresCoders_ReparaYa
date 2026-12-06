<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminCommunityRequest;
use App\Models\Community;
use Illuminate\Http\RedirectResponse;

final class CommunityController extends Controller
{
    public function store(AdminCommunityRequest $request): RedirectResponse
    {
        Community::create($request->validated());

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'comunidades')
            ->with('success', 'Comunidad registrada correctamente.');
    }

    public function update(AdminCommunityRequest $request, Community $community): RedirectResponse
    {
        $community->update($request->validated());

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'comunidades')
            ->with('success', 'Comunidad actualizada correctamente.');
    }

    public function destroy(Community $community): RedirectResponse
    {
        if ($community->incidents()->exists()) {
            return redirect()
                ->route('admin.home')
                ->with('active_tab', 'comunidades')
                ->withErrors(['general' => 'No se puede eliminar la comunidad porque tiene incidencias asociadas.']);
        }

        $community->delete();

        return redirect()
            ->route('admin.home')
            ->with('active_tab', 'comunidades')
            ->with('success', 'Comunidad eliminada correctamente.');
    }
}