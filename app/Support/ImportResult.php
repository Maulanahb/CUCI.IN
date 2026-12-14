<?php

namespace App\Support;

final readonly class ImportResult
{
    public const int MAX_REPORTED_ERRORS = 20;

    /**
     * @param  list<array{row: int, field: string, message: string}>  $errors
     */
    public function __construct(
        public int $imported,
        public int $skipped,
        public int $failed,
        public array $errors = [],
        public int $totalErrors = 0,
    ) {}

    public function summaryMessage(string $entityLabel): string
    {
        $parts = ["{$this->imported} {$entityLabel} berhasil diimpor"];

        if ($this->skipped > 0) {
            $parts[] = "{$this->skipped} duplikat dilewati";
        }

        if ($this->failed > 0) {
            $parts[] = "{$this->failed} baris gagal validasi";
        }

        return implode(', ', $parts).'.';
    }

    /**
     * @return array{
     *     entity: string,
     *     message: string,
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     total_errors: int,
     *     errors: list<array{row: int, field: string, message: string}>
     * }
     */
    public function toSessionArray(string $entityLabel): array
    {
        return [
            'entity' => $entityLabel,
            'message' => $this->summaryMessage($entityLabel),
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'failed' => $this->failed,
            'total_errors' => $this->totalErrors > 0 ? $this->totalErrors : count($this->errors),
            'errors' => array_slice($this->errors, 0, self::MAX_REPORTED_ERRORS),
        ];
    }
}
