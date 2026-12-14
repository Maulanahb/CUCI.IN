<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportMasterDataRequest extends FormRequest
{
    /**
     * Hanya Administrator aktif yang diizinkan melakukan impor master data.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'admin';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'extensions:csv',
                'mimetypes:text/csv,text/plain,application/csv',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas CSV terlebih dahulu.',
            'file.file' => 'Unggahan harus berupa berkas yang valid.',
            'file.extensions' => 'Berkas harus berekstensi .csv.',
            'file.mimetypes' => 'Format berkas harus CSV teks biasa (UTF-8).',
            'file.max' => 'Ukuran berkas CSV maksimal 2 MB.',
        ];
    }
}
