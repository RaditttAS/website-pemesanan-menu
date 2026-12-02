<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.',
            'username.max' => 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.',
            'password.max' => 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge([
                'username' => trim($this->input('username')),
            ]);
        }
    }
}
