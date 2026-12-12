<?php

namespace App\Http\Requests\Auth;

use App\Models\Customer;
use App\Support\IndonesianMobileNumber;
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
        $normalized = [];

        if ($this->has('phone') && is_string($this->input('phone'))) {
            $normalized['phone'] = IndonesianMobileNumber::normalize($this->input('phone'));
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
     * Aturan validasi pelengkapan nomor HP untuk customer Google OAuth baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => [
                'bail',
                'required',
                'string',
                'regex:'.IndonesianMobileNumber::LocalPattern,
                function (string $attribute, mixed $value, Closure $fail): void {
                    $alreadyOwned = Customer::query()
                        ->whereIn('phone', IndonesianMobileNumber::variants((string) $value))
                        ->whereNotNull('user_id')
                        ->where('user_id', '!=', $this->user()?->id)
                        ->exists();

                    if ($alreadyOwned) {
                        $fail('Nomor WhatsApp / HP ini sudah terhubung dengan akun pelanggan lain.');
                    }
                },
            ],
            'address' => ['nullable', 'string', 'max:500'],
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
            'address.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
