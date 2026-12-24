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
            $file = $request->file('logo');
            $name = $tenant->slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/logos'), $name);
            $data['logo'] = 'uploads/logos/'.$name;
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
