<?php

namespace App\Services;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Support\ImportResult;
use App\Support\IndonesianMobileNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ImportCustomers
{
    public const array HEADERS = ['name', 'phone', 'address'];

    public const string TEMPLATE_FILENAME = 'template-pelanggan.csv';

    public const array SAMPLE_ROWS = [
        ['Siti Aminah', '081234567890', 'Jl. Mawar No. 10'],
        ['Budi Santoso', '+6281356789012', 'Jl. Melati, Malang'],
        ['Dewi Lestari', '085712345678', ''],
    ];

    public function __construct(private MasterDataCsv $csv) {}

    public function template(): StreamedResponse
    {
        return $this->csv->streamTemplate(self::TEMPLATE_FILENAME, self::HEADERS, self::SAMPLE_ROWS);
    }

    public function import(UploadedFile $file): ImportResult
    {
        $rows = $this->csv->parse($file, self::HEADERS);
        $candidates = [];
        $errors = [];
        $failed = 0;
        $totalErrors = 0;

        foreach ($rows as ['row' => $row, 'data' => $data]) {
            $rowErrors = $this->validationErrors($data);
            if ($rowErrors->isEmpty()) {
                $candidates[] = [
                    'name' => $data['name'],
                    'phone' => IndonesianMobileNumber::normalize($data['phone']),
                    'address' => $data['address'] === '' ? null : $data['address'],
                ];

                continue;
            }

            $failed++;
            $totalErrors += $rowErrors->count();
            foreach ($rowErrors->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    if (count($errors) >= ImportResult::MAX_REPORTED_ERRORS) {
                        break 2;
                    }

                    $errors[] = compact('row', 'field', 'message');
                }
            }
        }

        [$imported, $skipped] = $this->insertNewCustomers($candidates);

        return new ImportResult($imported, $skipped, $failed, $errors, $totalErrors);
    }

    /**
     * @param  list<array{name: string, phone: string, address: string|null}>  $candidates
     * @return array{int, int}
     */
    private function insertNewCustomers(array $candidates): array
    {
        if ($candidates === []) {
            return [0, 0];
        }

        return DB::transaction(function () use ($candidates): array {
            $this->csv->advisoryLock('customers');

            $existingPhones = [];
            foreach (Customer::query()->select(['id', 'phone'])->lazyById(500) as $customer) {
                $existingPhones[IndonesianMobileNumber::normalize((string) $customer->phone)] = true;
            }

            $now = now();
            $inserts = [];
            $skipped = 0;
            foreach ($candidates as $candidate) {
                $phone = $candidate['phone'];
                if (isset($existingPhones[$phone])) {
                    $skipped++;

                    continue;
                }

                $existingPhones[$phone] = true;
                $inserts[] = [
                    ...$candidate,
                    'user_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($inserts, MasterDataCsv::INSERT_CHUNK_SIZE) as $chunk) {
                Customer::insert($chunk);
            }

            return [count($inserts), $skipped];
        });
    }

    /**
     * @param  array{name: string, phone: string, address: string}  $data
     */
    private function validationErrors(array $data): MessageBag
    {
        $errors = Validator::make($data, [
            ...CustomerRequest::baseFieldRules(),
            'phone' => ['required'],
        ], CustomerRequest::fieldMessages())->errors();

        foreach (['name', 'address'] as $field) {
            if ($this->csv->hasFormulaPrefix($data[$field])) {
                $errors->add($field, 'Teks tidak boleh diawali karakter formula spreadsheet.');
            }
        }

        $rawPhone = $data['phone'];
        if ($rawPhone !== '' && IndonesianMobileNumber::validationError($rawPhone) !== null) {
            $errors->add('phone', $this->csv->hasFormulaPrefix($rawPhone)
                ? 'Formula spreadsheet tidak diizinkan pada nomor HP.'
                : 'Gunakan nomor HP Indonesia yang valid dengan 10–14 digit dalam format lokal.');
        }

        return $errors;
    }
}
