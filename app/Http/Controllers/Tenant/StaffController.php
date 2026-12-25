<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Permissions;

class StaffController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.staff.index', [
            'tenant' => $tenant,
            'staff' => $tenant->users()->orderBy('role')->get(),
        ]);
    }

    // Module 5: roles & permissions matrix page
    public function roles(Tenant $tenant)
    {
        return view('tenant.staff.roles', [
            'tenant' => $tenant,
            'roles' => Permissions::roles(),
            'groups' => Permissions::groups(),
            'counts' => $tenant->users()->selectRaw('role, count(*) as total')
                ->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.staff.form', [
            'tenant' => $tenant, 'staff' => null,
            'assignableRoles' => Permissions::assignableRoles(auth()->user()->role),
        ]);
    }

    public function store(StaffRequest $request, Tenant $tenant)
    {
        // a manager can never create an owner (also checked in StaffRequest)
        abort_if($request->role === 'owner' && ! auth()->user()->hasRole('owner'),
            403, 'Only an owner can create another owner.');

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
        $this->guardOwnerRecord($staff);

        return view('tenant.staff.form', [
            'tenant' => $tenant, 'staff' => $staff,
            'assignableRoles' => Permissions::assignableRoles(auth()->user()->role),
        ]);
    }

    public function update(StaffRequest $request, Tenant $tenant, User $staff)
    {
        abort_unless($staff->tenant_id === $tenant->id, 404);
        $this->guardOwnerRecord($staff);

        $data = $request->validated();

        // nobody can promote to owner except an owner, and nobody
        // changes their own role (avoids locking yourself out)
        abort_if(($data['role'] ?? null) === 'owner' && ! auth()->user()->hasRole('owner'),
            403, 'Only an owner can promote someone to owner.');
        abort_if($staff->id === auth()->id() && ($data['role'] ?? $staff->role) !== $staff->role,
            403, 'You cannot change your own role.');
        // the business must always keep at least one owner
        abort_if($staff->role === 'owner' && ($data['role'] ?? 'owner') !== 'owner'
            && $tenant->users()->where('role', 'owner')->count() <= 1,
            403, 'This is the only owner. Add another owner first.');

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
        $this->guardOwnerRecord($staff);
        abort_if($staff->role === 'owner'
            && $tenant->users()->where('role', 'owner')->count() <= 1,
            403, 'This is the only owner and cannot be removed.');

        $name = $staff->name;
        $staff->delete();
        $tenant->logActivity('staff', "Staff removed: {$name}");

        return back()->with('success', 'Staff member removed.');
    }

    // manager cannot edit / reset password / delete an owner account
    private function guardOwnerRecord(User $staff): void
    {
        abort_if($staff->role === 'owner' && ! auth()->user()->hasRole('owner'),
            403, 'Only an owner can manage an owner account.');
    }
}
