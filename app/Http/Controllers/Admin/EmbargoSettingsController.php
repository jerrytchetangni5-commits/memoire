<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmbargoSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.embargo.edit', [
            'settings' => ApplicationSetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'embargo_duration_days' => ['required', 'integer', 'min:0', 'max:36500'],
        ]);

        ApplicationSetting::current()->update($validated);

        return redirect()->route('admin.embargo.edit')
            ->with('status', 'La durée globale de l’embargo a été mise à jour.');
    }
}
