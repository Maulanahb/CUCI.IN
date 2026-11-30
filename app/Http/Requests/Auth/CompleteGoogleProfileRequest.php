<?php

namespace App\Http\Requests\Auth;

use App\Models\Customer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteGoogleProfileRequest extends FormRequest
{
    /**
     * Pastikan hanya pengguna terautentikasi dengan role customer yang dapat melengkapi profil ini.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'customer';
    }

    /**
     * Rapikan whitespace input nomor telepon sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => trim((string) $this->input('phone')),
            ]);
        }
    }

    /**
     * Aturan validasi pelengkapan nomor HP untuk customer Google OAuth baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $alreadyOwned = Customer::query()
                        ->where('phone', (string) $value)
                        ->whereNotNull('user_id')
                        ->where('user_id', '!=', $this->user()?->id)
                        ->exists();

                    if ($alreadyOwned) {
                        $fail('Nomor WhatsApp / HP ini sudah terhubung dengan akun pelanggan lain.');
                    }
                },
            ],
        ];
    }

    /**
     * Pesan kesalahan kustom berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP harus berupa nomor seluler Indonesia yang valid (contoh: 081234567890).',
        ];
    }
}
