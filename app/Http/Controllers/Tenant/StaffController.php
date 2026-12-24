<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffRequest;
use App\Models\Tenant;
use App\Models\User;

class StaffController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.staff.index', [
            'tenant' => $tenant,
            'staff' => $tenant->users()->orderBy('role')->get(),
        ]);
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.staff.form', ['tenant' => $tenant, 'staff' => null]);
    }

    public function store(StaffRequest $request, Tenant $tenant)
    {
        // plan limit check, simple and clear
        if ($tenant->plan && $tenant->users()->count() >= $tenant->plan->max_users) {
            return back()->with('error', 'User limit reached for your plan. Please upgrade.');
        }

        $user = $tenant->users()->create($request->validated());
        $tenant->logActivity('staff', "Staff added: {$user->name} ({$user->role})");

        return redirect()->route('tenant.staff.index', $tenant)
            ->with('success', 'Staff member added.');
    }

    public function edit(Tenant $tenant, User $staff)
    {
        abort_unless($staff->tenant_id === $tenant->id, 404);

        return view('tenant.staff.form', ['tenant' => $tenant, 'staff' => $staff]);
    }

    public function update(StaffRequest $request, Tenant $tenant, User $staff)
    {
        abort_unless($staff->tenant_id === $tenant->id, 404);

        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']); // keep old password
        }

        $staff->update($data);
        $tenant->logActivity('staff', "Staff updated: {$staff->name}");

        return redirect()->route('tenant.staff.index', $tenant)
            ->with('success', 'Staff member updated.');
    }

    public function destroy(Tenant $tenant, User $staff)
    {
        abort_unless($staff->tenant_id === $tenant->id, 404);
        abort_if($staff->id === auth()->id(), 403, 'You cannot delete yourself.');

        $name = $staff->name;
        $staff->delete();
        $tenant->logActivity('staff', "Staff removed: {$name}");

        return back()->with('success', 'Staff member removed.');
    }
}
