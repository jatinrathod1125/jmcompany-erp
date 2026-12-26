<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'business_name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'alpha_dash', 'min:3', 'max:40',
                Rule::unique('tenants', 'slug'),
                Rule::notIn(['login', 'register', 'admin', 'logout', 'up', 'dashboard', 'home',
                    'forgot-password', 'reset-password', 'email', 'demo-login'])],
            'business_type' => ['required', Rule::in(
                ['bakery', 'cafe', 'restaurant', 'salon', 'kirana', 'pharmacy'])],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'password' => ['required', 'min:6', 'confirmed'],
        ];
    }
}
