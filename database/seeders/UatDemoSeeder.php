<?php

namespace Database\Seeders;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Database\Seeder;

class UatDemoSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'UatCuciin2026!';

    public const UAT_TRANSACTION_CODE = 'TRX-UAT-0001';

    public const UAT_CUSTOMER_PHONE = '081234567890';

    /**
     * Seed akun demo UAT (Admin, Staff, Customer) dan 1 transaksi aktif untuk uji /lookup.
     */
    public function run(): void
    {
        if (Service::active()->doesntExist()) {
            $this->call(ServiceSeeder::class);
        }

        $admin = User::updateOrCreate(
            ['email' => 'uat.admin@cuci.in'],
            [
                'name' => 'Admin Demo UAT',
                'role' => 'admin',
                'is_active' => true,
                'password' => self::DEFAULT_PASSWORD,
            ],
        );

        $staff = User::updateOrCreate(
            ['email' => 'uat.staff@cuci.in'],
            [
                'name' => 'Staff Demo UAT',
                'role' => 'staff',
                'is_active' => true,
                'password' => self::DEFAULT_PASSWORD,
            ],
        );

        $customerUser = User::updateOrCreate(
            ['email' => 'uat.customer@cuci.in'],
            [
                'name' => 'Pelanggan Demo UAT',
                'role' => 'customer',
                'is_active' => true,
                'password' => self::DEFAULT_PASSWORD,
            ],
        );

        $customer = Customer::updateOrCreate(
            ['phone' => self::UAT_CUSTOMER_PHONE],
            [
                'user_id' => $customerUser->id,
                'name' => 'Pelanggan Demo UAT',
                'address' => 'Jl. Soekarno Hatta No. 9, Malang',
            ],
        );

        $service = Service::active()
            ->orderBy('is_express')
            ->orderBy('price')
            ->firstOrFail();

        $weight = max((float) $service->minimum_order, 3.0);
        $unitPrice = (float) $service->price;
        $subtotal = round($weight * $unitPrice, 2);

        $transaction = Transaction::updateOrCreate(
            ['transaction_code' => self::UAT_TRANSACTION_CODE],
            [
                'customer_id' => $customer->id,
                'created_by' => $staff->id,
                'total_amount' => $subtotal,
                'status' => TransactionStatus::Diterima,
                'estimated_completed_at' => now()->addHours((int) ($service->estimated_duration ?: 24)),
            ],
        );

        TransactionDetail::updateOrCreate(
            [
                'transaction_id' => $transaction->id,
                'service_id' => $service->id,
            ],
            [
                'weight' => $weight,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ],
        );

        if ($this->command !== null) {
            $phoneLast4 = substr(self::UAT_CUSTOMER_PHONE, -4);

            $this->command->info('Data demo UAT CUCI.IN siap digunakan:');
            $this->command->line("- Admin    : {$admin->email} | Password: ".self::DEFAULT_PASSWORD);
            $this->command->line("- Staff    : {$staff->email} | Password: ".self::DEFAULT_PASSWORD);
            $this->command->line("- Customer : {$customerUser->email} | Password: ".self::DEFAULT_PASSWORD);
            $this->command->line("- Kode Nota: {$transaction->transaction_code} | 4 Digit Akhir HP: {$phoneLast4}");
            $this->command->line("- Public Token: {$transaction->public_token}");
        }
    }
}
