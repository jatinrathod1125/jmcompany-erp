<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\SetupRequest;
use App\Models\Tenant;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show(Tenant $tenant)
    {
        return view('tenant.settings', ['tenant' => $tenant]);
    }

    public function update(SetupRequest $request, Tenant $tenant)
    {
        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            // public disk (storage/app/public/logos), served through
            // the public/storage symlink like product images
            if ($tenant->logo && ! str_starts_with($tenant->logo, 'uploads/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($tenant->logo);
            }
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        // invoice design settings live in the settings json for now,
        // the Invoice Designer module (28) will use them later
        $settings = $tenant->settings ?? [];
        $settings['invoice'] = $request->validate([
            'invoice_template' => ['nullable', 'in:classic,modern,thermal'],
            'invoice_footer' => ['nullable', 'string', 'max:150'],
            'show_gst' => ['nullable', 'boolean'],
        ]);
        $data['settings'] = $settings;

        $tenant->update($data);
        $tenant->logActivity('settings', 'Business settings updated');

        return back()->with('success', 'Settings saved.');
    }
}
