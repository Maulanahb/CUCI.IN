<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MasterDataCsv
{
    public const int MAX_ROWS = 1000;

    public const int INSERT_CHUNK_SIZE = 100;

    /**
     * Baca berkas CSV secara streaming dan validasi struktur dasar (UTF-8, BOM, delimiter, header, batas baris).
     *
     * @param  list<string>  $expectedHeaders
     * @return list<array{row: int, data: array<string, string>}>
     */
    public function parse(UploadedFile $file, array $expectedHeaders): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_readable($path)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas CSV tidak dapat dibaca. Silakan unggah ulang.',
            ]);
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'Berkas CSV tidak dapat dibuka. Silakan unggah ulang.',
            ]);
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw ValidationException::withMessages([
                    'file' => 'Berkas CSV kosong. Unduh template lalu isi minimal 1 baris data.',
                ]);
            }

            if (str_starts_with($firstLine, "\xEF\xBB\xBF")) {
                $firstLine = substr($firstLine, 3);
            }

            if (str_contains($firstLine, "\0") || ! mb_check_encoding($firstLine, 'UTF-8')) {
                throw ValidationException::withMessages([
                    'file' => 'Berkas CSV tidak valid atau tidak menggunakan encoding UTF-8.',
                ]);
            }

            $trimmedHeaderLine = trim($firstLine);
            if ($trimmedHeaderLine === '') {
                throw ValidationException::withMessages([
                    'file' => 'Baris header CSV kosong. Gunakan template resmi yang tersedia.',
                ]);
            }

            $delimiter = $this->detectDelimiter($firstLine, $expectedHeaders);
            if ($delimiter === null) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak sesuai template. Kolom wajib berurutan: '.implode(', ', $expectedHeaders).'.',
                ]);
            }

            $expectedCount = count($expectedHeaders);
            $rows = [];
            $rowNumber = 1;

            while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $rowNumber++;

                if ($this->isEmptyRow($cells)) {
                    continue;
                }

                if (count($cells) !== $expectedCount) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$rowNumber}: jumlah kolom tidak sesuai template (ditemukan ".count($cells).", seharusnya {$expectedCount}).",
                    ]);
                }

                $mapped = [];
                foreach ($expectedHeaders as $index => $header) {
                    $cell = (string) ($cells[$index] ?? '');
                    if (str_contains($cell, "\0") || ! mb_check_encoding($cell, 'UTF-8')) {
                        throw ValidationException::withMessages([
                            'file' => "Baris {$rowNumber}: teks pada kolom {$header} tidak menggunakan encoding UTF-8 yang valid.",
                        ]);
                    }

                    $mapped[$header] = trim($cell);
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw ValidationException::withMessages([
                        'file' => 'Jumlah data melebihi batas maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per impor.',
                    ]);
                }

                $rows[] = [
                    'row' => $rowNumber,
                    'data' => $mapped,
                ];
            }

            if ($rows === []) {
                throw ValidationException::withMessages([
                    'file' => 'Berkas CSV hanya berisi header tanpa baris data.',
                ]);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Periksa apakah teks memiliki awalan karakter formula spreadsheet berbahaya.
     */
    public function hasFormulaPrefix(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if (str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return true;
        }

        $trimmed = ltrim($value, " \t\r\n");

        return $trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true);
    }

    /**
     * Terapkan advisory transaction lock di PostgreSQL untuk mencegah impor sejenis berjalan bersamaan.
     */
    public function advisoryLock(string $lockKey): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('SELECT pg_advisory_xact_lock(hashtext(?))', ['master-data-import:'.$lockKey]);
        }
    }

    /**
     * Unduh template CSV UTF-8 (dengan BOM & delimiter titik koma) secara streaming.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $sampleRows
     */
    public function streamTemplate(string $filename, array $headers, array $sampleRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $sampleRows): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';', '"', '');

            foreach ($sampleRows as $row) {
                fputcsv($output, $row, ';', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @param  list<string>  $expectedHeaders
     */
    private function detectDelimiter(string $headerLine, array $expectedHeaders): ?string
    {
        foreach ([';', ','] as $candidate) {
            $parsed = array_map(
                static fn (?string $cell): string => trim((string) $cell),
                str_getcsv($headerLine, $candidate, '"', '')
            );

            if ($parsed === $expectedHeaders) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  list<string|null>  $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
