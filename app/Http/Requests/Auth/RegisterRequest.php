<?php

namespace App\Http\Requests\Auth;

use App\Rules\ValidTurnstileToken;
use App\Services\TurnstileVerifier;
use App\Support\IndonesianMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input teks dan huruf kecil email sebelum validasi unik.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('name'))) {
            $normalized['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('phone'))) {
            $normalized['phone'] = IndonesianMobileNumber::normalize($this->input('phone'));
        }

        if (is_string($this->input('email'))) {
            $normalized['email'] = mb_strtolower(trim($this->input('email')));
        }

        if ($this->has('address') && is_string($this->input('address'))) {
            $trimmedAddress = trim($this->input('address'));
            $normalized['address'] = $trimmedAddress !== '' ? $trimmedAddress : null;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $emailRule = app()->isProduction() ? 'email:rfc,dns' : 'email:rfc';

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:'.IndonesianMobileNumber::LocalPattern,
            ],
            'email' => ['required', 'string', $emailRule, 'max:150', 'unique:users,email'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Honeypot fields:
            '_hp_website' => ['nullable', 'string', 'max:0'],
            '_hp_timestamp' => ['nullable', 'integer'],
        ];

        if (app(TurnstileVerifier::class)->isEnabled()) {
            $rules['cf-turnstile-response'] = [
                'bail',
                'required',
                'string',
                'max:2048',
                new ValidTurnstileToken($this->ip(), 'register'),
            ];
        }

        return $rules;
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP harus berupa nomor seluler Indonesia yang valid (contoh: 081234567890).',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format atau domain email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            '_hp_website.max' => 'Spam terdeteksi.',
            'cf-turnstile-response.required' => 'Mohon selesaikan verifikasi keamanan terlebih dahulu.',
        ];
    }

    /**
     * Handle extra honeypot security verification.
     *
     * @throws ValidationException
     */
    protected function passedValidation(): void
    {
        // 1. Kolom jebakan honeypot harus selalu kosong
        if (! empty($this->input('_hp_website'))) {
            throw ValidationException::withMessages([
                'email' => 'Terdeteksi aktivitas bot yang tidak wajar.',
            ]);
        }

        // 2. Proteksi timestamp wajib hadir & tidak dimanipulasi ke masa depan
        $timestamp = (int) $this->input('_hp_timestamp', 0);
        $now = time();

        if ($timestamp <= 0 || $timestamp > ($now + 60)) {
            throw ValidationException::withMessages([
                'email' => 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.',
            ]);
        }

        // 3. Proteksi kecepatan submit: manusia butuh minimal 2 detik untuk mengisi form
        if (($now - $timestamp) < 2) {
            throw ValidationException::withMessages([
                'email' => 'Formulir dikirim terlalu cepat. Mohon coba kembali.',
            ]);
        }
    }
}
