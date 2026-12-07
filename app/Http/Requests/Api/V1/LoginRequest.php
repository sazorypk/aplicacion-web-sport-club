<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The user signs in with the username (same as the web) or with the email.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:username', 'nullable', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required_without' => 'El nombre de usuario es obligatorio.',
            'email.required_without' => 'El nombre de usuario es obligatorio.',
        ];
    }

    /**
     * The credential field the client sent: "username" or "email".
     */
    public function loginField(): string
    {
        return $this->filled('username') ? 'username' : 'email';
    }
}
