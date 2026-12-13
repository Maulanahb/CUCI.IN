<?php

namespace Tests\Unit;

use App\Support\IndonesianMobileNumber;
use PHPUnit\Framework\TestCase;

class IndonesianMobileNumberTest extends TestCase
{
    public function test_valid_local_and_international_numbers_use_local_length(): void
    {
        foreach (['0812345678', '812345678', '08123456789012', '+62 (812) 3456-789301', '62812.345.678'] as $phone) {
            $this->assertNull(IndonesianMobileNumber::validationError($phone), $phone);
            $this->assertMatchesRegularExpression(IndonesianMobileNumber::LocalPattern, IndonesianMobileNumber::normalize($phone));
        }
    }

    public function test_invalid_numbers_explain_the_first_format_problem(): void
    {
        $cases = [
            'terlalu pendek (minimal 10 digit' => ['081234567', '+6281234567'],
            'terlalu panjang (maksimal 14 digit' => ['081234567890123', '+6281234567890123'],
            'diawali 08 atau +628' => ['0217654321', '+62217654321', '0681', '08012345678'],
            'hanya boleh berisi angka' => ['0812abcd1234', '0812+3456789', '++6281234567890', '0812#123456'],
        ];

        foreach ($cases as $message => $phones) {
            foreach ($phones as $phone) {
                $this->assertStringContainsString($message, IndonesianMobileNumber::validationError($phone) ?? '', $phone);
            }
        }
    }
}
