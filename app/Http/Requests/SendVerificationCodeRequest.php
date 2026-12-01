<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendVerificationCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => 'required|string|min:10',
            'name' => 'nullable|string|max:255',
            'pin' => 'nullable|string|max:6',
            'pin_confirmation' => 'nullable|string|max:6',
        ];
    }
}
