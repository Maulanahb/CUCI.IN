<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Support\IndonesianMobileNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('customers:normalize-phones {--apply : Simpan perubahan saat penulisan data pelanggan dihentikan}')]
#[Description('Audit format nomor HP pelanggan dan rapikan nomor valid yang tidak bentrok')]
class NormalizeCustomerPhones extends Command
{
    public function handle(): int
    {
        return $this->option('apply')
            ? DB::transaction(fn (): int => $this->auditPhones(true))
            : $this->auditPhones(false);
    }

    private function auditPhones(bool $apply): int
    {
        $customers = Customer::query()->select('id', 'phone');

        if ($apply) {
            $customers->lockForUpdate();
        }

        $groups = [];
        $invalid = 0;

        foreach ($customers->lazyById() as $customer) {
            $local = IndonesianMobileNumber::normalize($customer->phone);

            if (! preg_match(IndonesianMobileNumber::LocalPattern, $local)) {
                $invalid++;
                $this->line("Nomor tidak valid: {$customer->id}");

                continue;
            }

            $groups[$local][$customer->id] = $customer->phone;
        }

        $conflicts = 0;
        $candidates = 0;
        $updated = 0;

        foreach ($groups as $local => $customersWithNumber) {
            if (count($customersWithNumber) > 1) {
                $conflicts++;
                $this->line('Nomor bentrok: '.implode(', ', array_keys($customersWithNumber)));

                continue;
            }

            $customerId = array_key_first($customersWithNumber);
            $original = $customersWithNumber[$customerId];

            if ($original === $local) {
                continue;
            }

            $candidates++;
            $this->line("Kandidat perubahan: {$customerId}");

            if ($apply) {
                $updated += Customer::query()
                    ->whereKey($customerId)
                    ->where('phone', $original)
                    ->update(['phone' => $local]);
            }
        }

        $this->info("Kandidat: {$candidates}. Diubah: {$updated}. Grup benturan: {$conflicts}. Tidak valid: {$invalid}.");

        return self::SUCCESS;
    }
}
