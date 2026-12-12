<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\IndonesianMobileNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()
            && in_array($this->user()->role, ['admin', 'staff'], true);
    }

    /**
     * Normalisasi nomor telepon sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => IndonesianMobileNumber::normalize($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        // Mendapatkan pelanggan saat proses update.
        $customer = $this->route('customer');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'phone' => [
                'bail',
                'required',
                'string',
                'regex:'.IndonesianMobileNumber::LocalPattern,
                function (string $attribute, string $value, Closure $fail) use ($customer): void {
                    $duplicate = Customer::query()
                        ->whereIn('phone', IndonesianMobileNumber::variants($value))
                        ->when($customer !== null, fn ($query) => $query->whereKeyNot($customer->id))
                        ->exists();

                    if ($duplicate) {
                        $fail('Nomor telepon sudah terdaftar. Gunakan nomor telepon lain.');
                    }
                },
            ],

            'address' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama pelanggan maksimal 100 karakter.',

            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon harus berupa nomor seluler Indonesia yang valid (contoh: 081234567890).',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
