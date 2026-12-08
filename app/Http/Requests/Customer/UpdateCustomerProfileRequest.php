<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerProfileRequest extends FormRequest
{
    /**
     * Pastikan hanya pengguna terautentikasi dengan role customer yang dapat memperbarui profil ini.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'customer';
    }

    /**
     * Rapikan whitespace input sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('name') && is_string($this->input('name'))) {
            $normalized['name'] = trim($this->input('name'));
        }

        if ($this->has('phone') && is_string($this->input('phone'))) {
            $normalized['phone'] = trim($this->input('phone'));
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
     * Bangun seluruh variasi format nomor HP Indonesia yang ekuivalen (08..., 628..., +628..., 8...).
     *
     * @return list<string>
     */
    public static function phoneVariants(string $phone): array
    {
        $trimmed = trim($phone);
        $normalized = CustomerRequest::normalizePhoneNumber($trimmed);
        $variants = [$trimmed];

        if (is_string($normalized) && $normalized !== '') {
            $variants[] = $normalized;

            if (str_starts_with($normalized, '0')) {
                $withoutZero = substr($normalized, 1);
                $variants[] = $withoutZero;
                $variants[] = '62'.$withoutZero;
                $variants[] = '+62'.$withoutZero;
            }
        }

        return array_values(array_unique(array_filter($variants, fn (string $value): bool => $value !== '')));
    }

    /**
     * Aturan validasi pembaruan data diri dan alamat pelanggan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $currentCustomer = $user?->customer;

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/',
                function (string $attribute, mixed $value, Closure $fail) use ($user, $currentCustomer): void {
                    $variants = self::phoneVariants((string) $value);

                    if ($currentCustomer !== null) {
                        $duplicateExists = Customer::query()
                            ->whereIn('phone', $variants)
                            ->where('id', '!=', $currentCustomer->id)
                            ->exists();

                        if ($duplicateExists) {
                            $fail('Nomor WhatsApp / HP sudah digunakan pelanggan lain.');
                        }

                        return;
                    }

                    $alreadyOwned = Customer::query()
                        ->whereIn('phone', $variants)
                        ->whereNotNull('user_id')
                        ->where('user_id', '!=', $user?->id)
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
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP harus berupa nomor seluler Indonesia yang valid (contoh: 081234567890).',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
