<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true; // Ajustar según políticas later
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'min:8', function ($attribute, $value, $fail) {
                $confirmed = $this->input('password_confirmation');

                if ($confirmed !== null && $confirmed !== '' && $value !== $confirmed) {
                    $fail('La confirmación de la contraseña no coincide.');
                }
            }],
            'status' => 'nullable|in:active,inactive,blocked',
        ];
    }
}
