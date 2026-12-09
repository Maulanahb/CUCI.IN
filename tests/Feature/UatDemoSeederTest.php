<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Database\Seeders\UatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UatDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_uat_demo_seeder_creates_demo_accounts_and_unpaid_lookup_transaction(): void
    {
        $this->seed(UatDemoSeeder::class);

        $admin = User::query()->where('email', 'uat.admin@cuci.in')->first();
        $staff = User::query()->where('email', 'uat.staff@cuci.in')->first();
        $customerUser = User::query()->where('email', 'uat.customer@cuci.in')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($staff);
        $this->assertNotNull($customerUser);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('staff', $staff->role);
        $this->assertSame('customer', $customerUser->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($staff->is_active);
        $this->assertTrue($customerUser->is_active);
        $this->assertTrue(Hash::check(UatDemoSeeder::DEFAULT_PASSWORD, $admin->password));

        $customer = Customer::query()->where('phone', UatDemoSeeder::UAT_CUSTOMER_PHONE)->first();
        $this->assertNotNull($customer);
        $this->assertSame($customerUser->id, $customer->user_id);

        $transaction = Transaction::query()
            ->where('transaction_code', UatDemoSeeder::UAT_TRANSACTION_CODE)
            ->first();

        $this->assertNotNull($transaction);
        $this->assertSame($customer->id, $transaction->customer_id);
        $this->assertSame($staff->id, $transaction->created_by);
        $this->assertSame(TransactionStatus::Diterima, $transaction->status);
        $this->assertSame(1, $transaction->details()->count());
        $this->assertSame('Belum Bayar', $transaction->payment_status);

        $response = $this->get(route('transactions.lookup', [
            'code' => UatDemoSeeder::UAT_TRANSACTION_CODE,
            'phone_last_4' => '7890',
        ]));

        $response->assertOk();
        $response->assertSee(UatDemoSeeder::UAT_TRANSACTION_CODE);
    }

    public function test_uat_demo_seeder_is_idempotent_when_run_twice(): void
    {
        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'uat.admin@cuci.in')->count());
        $this->assertSame(1, User::query()->where('email', 'uat.staff@cuci.in')->count());
        $this->assertSame(1, User::query()->where('email', 'uat.customer@cuci.in')->count());
        $this->assertSame(1, Customer::query()->where('phone', UatDemoSeeder::UAT_CUSTOMER_PHONE)->count());
        $this->assertSame(1, Transaction::query()->where('transaction_code', UatDemoSeeder::UAT_TRANSACTION_CODE)->count());
        $this->assertSame(1, TransactionDetail::query()->count());
    }
}
