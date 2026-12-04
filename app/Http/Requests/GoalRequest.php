<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear (POST) y editar (PUT) metas. Al editar, el ahorro ("saved") no se modifica:
 * solo cambia mediante abonos/retiros (misma regla que metaModel.js).
 */
class GoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(strip_tags((string) $this->input('name'))),
            'icon' => $this->filled('icon') ? trim(strip_tags((string) $this->input('icon'))) : '🎯',
            'deadline' => $this->filled('deadline') ? $this->input('deadline') : null,
        ]);
    }

    public function rules(): array
    {
        $isCreate = $this->isMethod('post');

        return [
            'name' => ['required', 'string', 'min:1', 'max:70'],
            'icon' => ['nullable', 'string', 'max:16', 'not_regex:/[\pL\pN<>]/u'],
            'target' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            // El ahorro inicial no puede superar el objetivo (no tendría sentido una meta ya pasada)
            'saved' => $isCreate ? ['nullable', 'numeric', 'min:0', 'max:9999999999999', 'lte:target'] : ['prohibited'],
            // Una fecha nueva no puede estar en el pasado (al editar se respeta la que ya tenía)
            'deadline' => ['nullable', 'date_format:Y-m-d', Rule::when($this->deadlineChanged(), 'after_or_equal:today')],
        ];
    }

    public function messages(): array
    {
        return [
            'saved.prohibited' => 'El ahorro solo puede modificarse mediante abonos o retiros.',
            'deadline.after_or_equal' => 'La fecha límite no puede estar en el pasado.',
            'saved.lte' => 'El ahorro actual no puede ser mayor que el monto objetivo.',
            'icon.not_regex' => 'El ícono debe ser un emoji.',
        ];
    }

    private function deadlineChanged(): bool
    {
        $current = $this->route('goal');

        return ! $current || $this->input('deadline') !== $current->deadline?->format('Y-m-d');
    }
}
