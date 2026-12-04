<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(strip_tags((string) $this->input('name'))),
            'phone' => $this->filled('phone') ? trim(strip_tags((string) $this->input('phone'))) : null,
            'occupation' => $this->filled('occupation') ? trim(strip_tags((string) $this->input('occupation'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\s\'\-]+$/u', 'regex:/\pL/u'],
            // Obligatorio para las cuentas que ya tienen teléfono; las cuentas antiguas sin él pueden seguir guardando su perfil
            'phone' => [Rule::requiredIf(fn () => filled($this->user()?->phone)), 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s()\-]{7,20}$/'],
            'occupation' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'El nombre solo puede contener letras, espacios, guion o apóstrofo.',
            'phone.required' => 'El teléfono es obligatorio.',
            'phone.regex' => 'Ingresa un teléfono válido (solo números, mínimo 7 dígitos).',
        ];
    }
}
