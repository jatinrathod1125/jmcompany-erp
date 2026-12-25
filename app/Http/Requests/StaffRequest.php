<?php

namespace App\Http\Requests;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        // a manager cannot open the edit form of an owner at all
        $staff = $this->route('staff');

        return ! ($staff && $staff->role === 'owner'
            && ! $this->user()->hasRole('owner'));
    }

    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email',
                Rule::unique('users', 'email')->ignore($staff?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            // manager can assign manager/cashier/kitchen, never owner
            'role' => ['required',
                Rule::in(Permissions::assignableRoles($this->user()->role))],
            'password' => [$staff ? 'nullable' : 'required', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return ['role.in' => 'Your role cannot assign that role.'];
    }
}
