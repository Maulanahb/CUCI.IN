<?php

namespace App\Services;

use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Support\ImportResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ImportServices
{
    public const array HEADERS = [
        'name', 'price', 'unit', 'service_type', 'is_express', 'minimum_order', 'estimated_duration', 'description', 'is_active',
    ];

    public const string TEMPLATE_FILENAME = 'template-layanan.csv';

    public const array SAMPLE_ROWS = [
        ['Cuci Reguler', '8000', 'kg', 'reguler', '0', '2', '48', 'Cuci kering dan setrika', '1'],
        ['Cuci Kilat', '15000', 'kg', 'express', '1', '1', '6', 'Layanan kilat', '1'],
        ['Cuci Sepatu', '25000', 'pcs', 'khusus', '0', '1', '72', 'Perawatan sepatu', '1'],
        ['Cuci Karpet', '12000', 'meter', 'khusus', '0', '1.5', '96', '', '0'],
    ];

    public function __construct(private MasterDataCsv $csv) {}

    public function template(): StreamedResponse
    {
        return $this->csv->streamTemplate(self::TEMPLATE_FILENAME, self::HEADERS, self::SAMPLE_ROWS);
    }

    public function import(UploadedFile $file): ImportResult
    {
        $rows = $this->csv->parse($file, self::HEADERS);
        $rules = $this->fieldRules();
        $messages = $this->fieldMessages();
        $candidates = [];
        $errors = [];
        $failed = 0;
        $totalErrors = 0;

        foreach ($rows as ['row' => $row, 'data' => $data]) {
            $data = $this->normalize($data);
            $rowErrors = Validator::make($data, $rules, $messages)->errors();

            foreach (['name', 'description'] as $field) {
                if ($this->csv->hasFormulaPrefix($data[$field] ?? '')) {
                    $rowErrors->add($field, 'Teks tidak boleh diawali karakter formula spreadsheet.');
                }
            }

            if ($data['service_type'] === 'express' && $data['is_express'] === '0') {
                $rowErrors->add('is_express', 'Layanan express harus memiliki is_express bernilai 1.');
            }

            if ($rowErrors->isEmpty()) {
                $candidates[] = $data;

                continue;
            }

            $failed++;
            $totalErrors += $rowErrors->count();
            foreach ($rowErrors->messages() as $field => $fieldMessages) {
                foreach ($fieldMessages as $message) {
                    if (count($errors) >= ImportResult::MAX_REPORTED_ERRORS) {
                        break 2;
                    }

                    $errors[] = compact('row', 'field', 'message');
                }
            }
        }

        if ($candidates === []) {
            return new ImportResult(0, 0, $failed, $errors, $totalErrors);
        }

        $imported = $this->insertNewServices($candidates);

        return new ImportResult($imported, count($candidates) - $imported, $failed, $errors, $totalErrors);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function fieldRules(): array
    {
        $rules = ServiceRequest::baseFieldRules();
        $decimal = 'regex:/^\d+(?:[.,]\d{1,2})?\z/';
        $rules['price'] = ['bail', $decimal, ...$rules['price'], 'max:9999999999.99'];
        $rules['minimum_order'] = ['bail', $decimal, ...$rules['minimum_order'], 'max:999999.99'];
        $rules['estimated_duration'] = ['bail', 'regex:/^\d+\z/', ...$rules['estimated_duration']];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function fieldMessages(): array
    {
        return [
            ...ServiceRequest::fieldMessages(),
            'price.regex' => 'Gunakan angka tanpa pemisah ribuan dengan maksimal 2 angka desimal.',
            'price.max' => 'Harga maksimal 9999999999,99.',
            'minimum_order.regex' => 'Gunakan angka tanpa pemisah ribuan dengan maksimal 2 angka desimal.',
            'minimum_order.max' => 'Order minimum maksimal 999999,99.',
            'estimated_duration.regex' => 'Estimasi durasi harus berupa angka bulat dalam jam.',
            'unit.in' => 'Satuan harus kg, pcs, atau meter.',
            'service_type.in' => 'Jenis layanan harus reguler, express, atau khusus.',
            'is_express.boolean' => 'Nilai is_express harus 0 atau 1.',
            'is_active.boolean' => 'Nilai is_active harus 0 atau 1.',
        ];
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, string|null>
     */
    private function normalize(array $data): array
    {
        $data['price'] = str_replace(',', '.', $data['price']);
        $data['unit'] = $data['unit'] === '' ? 'kg' : strtolower($data['unit']);
        $data['service_type'] = $data['service_type'] === '' ? 'reguler' : strtolower($data['service_type']);
        if ($data['is_express'] === '') {
            $data['is_express'] = $data['service_type'] === 'express' ? '1' : '0';
        }
        $data['minimum_order'] = $data['minimum_order'] === '' ? '1.00' : str_replace(',', '.', $data['minimum_order']);
        $data['estimated_duration'] = preg_replace('/^0+(?=\d)/', '', $data['estimated_duration']);
        $data['description'] = $data['description'] === '' ? null : $data['description'];
        $data['is_active'] = $data['is_active'] === '' ? '1' : $data['is_active'];

        return $data;
    }

    /**
     * @param  list<array<string, string|null>>  $candidates
     */
    private function insertNewServices(array $candidates): int
    {
        return DB::transaction(function () use ($candidates): int {
            $this->csv->advisoryLock('services');
            $existingNames = [];
            foreach (Service::query()->select(['id', 'name'])->lazyById(500) as $service) {
                $existingNames[mb_strtolower(trim($service->name))] = true;
            }

            $now = now();
            $inserts = [];
            foreach ($candidates as $candidate) {
                $key = mb_strtolower(trim($candidate['name']));
                if (isset($existingNames[$key])) {
                    continue;
                }

                $existingNames[$key] = true;
                $inserts[] = [...$candidate, 'created_at' => $now, 'updated_at' => $now];
            }

            foreach (array_chunk($inserts, MasterDataCsv::INSERT_CHUNK_SIZE) as $chunk) {
                Service::insert($chunk);
            }

            return count($inserts);
        });
    }
}
