<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Otorisasi role ditangani oleh middleware pada rute.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input berat berkoma (misal "2,55") dan abaikan baris item kosong pada POS.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        $filteredItems = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawWeight = $item['weight'] ?? null;

            if (is_string($rawWeight)) {
                $raw = trim($rawWeight);

                if ($raw !== '') {
                    if (str_contains($raw, ',') && ! str_contains($raw, '.')) {
                        $raw = str_replace(',', '.', $raw);
                    } elseif (str_contains($raw, ',') && str_contains($raw, '.') && strrpos($raw, ',') > strrpos($raw, '.')) {
                        $raw = str_replace(['.', ','], ['', '.'], $raw);
                    }
                }

                $item['weight'] = $raw;
            }

            $serviceId = $item['service_id'] ?? null;
            $weightValue = $item['weight'] ?? null;
            $isServiceEmpty = $serviceId === null || trim((string) $serviceId) === '';
            $isWeightEmptyOrZero = $weightValue === null
                || trim((string) $weightValue) === ''
                || (is_numeric($weightValue) && (float) $weightValue <= 0);

            if ($isServiceEmpty && $isWeightEmptyOrZero) {
                continue;
            }

            $filteredItems[] = $item;
        }

        $this->merge(['items' => array_values($filteredItems)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id'),
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
            ],
            'items.*.weight' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
            'pay_now' => [
                'nullable',
                'boolean',
            ],
            'payment_method' => [
                'nullable',
                'required_if:pay_now,true',
                'string',
                'in:Tunai,Transfer,QRIS',
            ],
            'payment_choice' => [
                'nullable',
                'string',
                'in:unpaid,full,dp',
            ],
            'payment_amount' => [
                'nullable',
                'required_if:payment_choice,dp',
                'numeric',
                'min:1',
            ],
            'is_confirmed' => [
                'nullable',
                'boolean',
            ],
            'payment_proof' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                Rule::dimensions()->maxWidth(4096)->maxHeight(4096),
            ],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $items = $this->input('items');
            $units = Service::query()->whereIn('id', array_column($items, 'service_id'))->pluck('unit', 'id');

            foreach ($items as $index => $item) {
                if ($units->get($item['service_id']) === 'pcs' && fmod((float) $item['weight'], 1.0) !== 0.0) {
                    $validator->errors()->add("items.{$index}.weight", 'Kuantitas Pcs harus bilangan bulat.');
                }
            }
        }];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'customer_id.integer' => 'ID pelanggan tidak valid.',
            'customer_id.exists' => 'Pelanggan yang dipilih tidak ditemukan.',
            'items.required' => 'Daftar item cucian wajib diisi.',
            'items.array' => 'Daftar item cucian harus berupa array.',
            'items.min' => 'Daftar item cucian minimal berisi 1 item.',
            'items.*.service_id.required' => 'Layanan cucian wajib dipilih.',
            'items.*.service_id.integer' => 'ID layanan tidak valid.',
            'items.*.service_id.exists' => 'Layanan tidak valid atau sedang tidak aktif.',
            'items.*.weight.required' => 'Kuantitas wajib diisi.',
            'items.*.weight.numeric' => 'Kuantitas harus berupa angka.',
            'items.*.weight.decimal' => 'Kuantitas maksimal dua angka desimal.',
            'items.*.weight.gt' => 'Kuantitas harus lebih dari 0.',
            'payment_proof.file' => 'Bukti pembayaran harus berupa berkas.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
            'payment_proof.dimensions' => 'Dimensi gambar bukti pembayaran maksimal 4096×4096 piksel.',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'pelanggan',
            'items' => 'item transaksi',
            'items.*.service_id' => 'layanan',
            'items.*.weight' => 'berat cucian',
            'payment_proof' => 'bukti pembayaran',
        ];
    }
}
