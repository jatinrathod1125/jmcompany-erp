<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\SetupRequest;
use App\Models\Tenant;
use App\Support\SampleData;

class SetupController extends Controller
{
    public function show(Tenant $tenant)
    {
        return view('tenant.setup', ['tenant' => $tenant]);
    }

    public function store(SetupRequest $request, Tenant $tenant)
    {
        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $name = $tenant->slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/logos'), $name);
            $data['logo'] = 'uploads/logos/'.$name;
        }

        $tenant->update($data + ['setup_completed_at' => now()]);

        // sample menu + demo sales so dashboard is not empty
        SampleData::seedFor($tenant);
        $tenant->logActivity('setup', 'Business setup completed');

        return redirect()->route('tenant.dashboard', $tenant)
            ->with('success', 'Setup complete! Sample data added for your business type.');
    }
}
