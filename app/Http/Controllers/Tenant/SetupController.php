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
            // public disk (storage/app/public/logos), served through
            // the public/storage symlink like product images
            if ($tenant->logo && ! str_starts_with($tenant->logo, 'uploads/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($tenant->logo);
            }
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $tenant->update($data + ['setup_completed_at' => now()]);

        // sample menu + demo sales so dashboard is not empty
        SampleData::seedFor($tenant);
        $tenant->logActivity('setup', 'Business setup completed');

        return redirect()->route('tenant.dashboard', $tenant)
            ->with('success', 'Setup complete! Sample data added for your business type.');
    }
}
