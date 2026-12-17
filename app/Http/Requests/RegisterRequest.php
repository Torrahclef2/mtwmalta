<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->email))]);
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:80', 'email' => 'required|email|max:254|unique:registrations,email', 'phone' => 'required|string|max:40', 'prayer_request' => 'nullable|string|max:2000', 'website' => 'prohibited'];
    }
}
