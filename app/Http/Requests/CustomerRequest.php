<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Rules\ValidIndonesianMobileNumber;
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

    /**
     * @return array{name: list<string>, address: list<string>}
     */
    public static function baseFieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function rules(): array
    {
        $customer = $this->route('customer');
        $baseRules = self::baseFieldRules();

        return [
            'name' => $baseRules['name'],

            'phone' => [
                'bail',
                'required',
                'string',
                new ValidIndonesianMobileNumber,
                function (string $attribute, string $value, Closure $fail) use ($customer): void {
                    $duplicate = Customer::query()
                        ->withMobileNumber($value)
                        ->when($customer !== null, fn ($query) => $query->whereKeyNot($customer->id))
                        ->exists();

                    if ($duplicate) {
                        $fail('Nomor telepon sudah terdaftar. Gunakan nomor telepon lain.');
                    }
                },
            ],

            'address' => $baseRules['address'],
        ];
    }

    public function messages(): array
    {
        return self::fieldMessages();
    }

    /**
     * @return array<string, string>
     */
    public static function fieldMessages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama pelanggan maksimal 100 karakter.',

            'phone.required' => 'Nomor telepon wajib diisi.',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ];
    }
}
