<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NormalizeCustomerPhonesTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_and_apply_keep_duplicate_records_and_customer_relations_intact(): void
    {
        $owner = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $legacy = Customer::factory()->for($owner, 'user')->create(['phone' => '+62 (812) 3456-7890']);
        $duplicateLocal = Customer::factory()->create(['phone' => '081399998888']);
        $duplicateInternational = Customer::factory()->create(['phone' => '6281399998888']);
        $invalid = Customer::factory()->create(['phone' => '0681']);
        $transaction = Transaction::factory()->create([
            'customer_id' => $legacy->id,
            'created_by' => $staff->id,
        ]);

        $this->artisan('customers:normalize-phones')
            ->expectsOutput("Nomor tidak valid: {$invalid->id}")
            ->expectsOutput("Kandidat perubahan: {$legacy->id}")
            ->expectsOutput("Nomor bentrok: {$duplicateLocal->id}, {$duplicateInternational->id}")
            ->expectsOutput('Kandidat: 1. Diubah: 0. Grup benturan: 1. Tidak valid: 1.')
            ->assertSuccessful();
        $this->assertSame('+62 (812) 3456-7890', $legacy->fresh()->phone);

        $this->artisan('customers:normalize-phones', ['--apply' => true])
            ->expectsOutput('Kandidat: 1. Diubah: 1. Grup benturan: 1. Tidak valid: 1.')
            ->assertSuccessful();

        $this->assertSame('081234567890', $legacy->fresh()->phone);
        $this->assertSame($owner->id, $legacy->fresh()->user_id);
        $this->assertSame($legacy->id, $transaction->fresh()->customer_id);
        $this->assertSame('081399998888', $duplicateLocal->fresh()->phone);
        $this->assertSame('6281399998888', $duplicateInternational->fresh()->phone);
        $this->assertSame('0681', $invalid->fresh()->phone);

        $this->artisan('customers:normalize-phones', ['--apply' => true])
            ->expectsOutput('Kandidat: 0. Diubah: 0. Grup benturan: 1. Tidak valid: 1.')
            ->assertSuccessful();
    }
}
