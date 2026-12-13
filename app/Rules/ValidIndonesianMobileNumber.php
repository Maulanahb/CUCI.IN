<?php

namespace App\Rules;

use App\Support\IndonesianMobileNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidIndonesianMobileNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Nomor WhatsApp / HP harus berupa teks angka yang valid.');

            return;
        }

        $error = IndonesianMobileNumber::validationError($value);
        if ($error !== null) {
            $fail($error);
        }
    }
}
