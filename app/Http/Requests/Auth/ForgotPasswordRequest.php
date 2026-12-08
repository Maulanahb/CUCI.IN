<?php

namespace App\Http\Requests\Auth;

use App\Rules\ValidTurnstileToken;
use App\Services\TurnstileVerifier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'email' => ['required', 'string', 'email'],
        ];

        if (app(TurnstileVerifier::class)->isEnabled()) {
            $rules['cf-turnstile-response'] = [
                'bail',
                'required',
                'string',
                'max:2048',
                new ValidTurnstileToken($this->ip(), 'forgot-password'),
            ];
        }

        return $rules;
    }

    /**
     * Dapatkan pesan kesalahan validasi kustom.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'cf-turnstile-response.required' => 'Mohon selesaikan verifikasi keamanan terlebih dahulu.',
        ];
    }
}
