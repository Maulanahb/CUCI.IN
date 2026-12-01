<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionStatusPickupPaymentProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Customer $customer;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->customer = Customer::factory()->create();

        $this->transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Selesai',
        ]);
    }

    public function test_cannot_set_status_to_diambil_if_unpaid(): void
    {
        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $this->transaction), [
                'status' => 'Diambil',
            ]);

        $response->assertSessionHasErrors('status');
        $freshStatus = $this->transaction->fresh()->status;
        $this->assertEquals('Selesai', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_cannot_set_status_to_diambil_if_only_dp_paid(): void
    {
        Payment::create([
            'transaction_id' => $this->transaction->id,
            'amount' => 20000,
            'payment_type' => 'DP',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $this->transaction), [
                'status' => 'Diambil',
            ]);

        $response->assertSessionHasErrors('status');
        $freshStatus = $this->transaction->fresh()->status;
        $this->assertEquals('Selesai', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_can_set_status_to_other_stages_even_if_unpaid(): void
    {
        $unpaid = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Diterima',
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $unpaid), [
                'status' => 'Diproses',
            ]);

        $response->assertSessionHasNoErrors();
        $freshStatus = $unpaid->fresh()->status;
        $this->assertEquals('Diproses', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_can_set_status_to_diambil_when_fully_paid(): void
    {
        Payment::create([
            'transaction_id' => $this->transaction->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $this->transaction), [
                'status' => 'Diambil',
            ]);

        $response->assertSessionHasNoErrors();
        $freshStatus = $this->transaction->fresh()->status;
        $this->assertEquals('Diambil', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_cannot_set_status_to_diambil_directly_from_diterima_even_when_paid_off(): void
    {
        $paidReceived = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Diterima',
        ]);

        Payment::create([
            'transaction_id' => $paidReceived->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $paidReceived), [
                'status' => 'Diambil',
            ]);

        $response->assertSessionHasErrors('status');
        $freshStatus = $paidReceived->fresh()->status;
        $this->assertEquals('Diterima', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_cannot_set_status_to_diambil_directly_from_diproses_even_when_paid_off(): void
    {
        $paidProcessing = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Diproses',
        ]);

        Payment::create([
            'transaction_id' => $paidProcessing->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $response = $this->actingAs($this->staff)
            ->patchJson(route('staff.transactions.status', $paidProcessing), [
                'status' => 'Diambil',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $freshStatus = $paidProcessing->fresh()->status;
        $this->assertEquals('Diproses', $freshStatus instanceof \BackedEnum ? $freshStatus->value : (string) $freshStatus);
    }

    public function test_show_page_requires_selesai_before_offering_tandai_diambil(): void
    {
        $this->withoutVite();

        $paidReceived = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Diterima',
        ]);

        Payment::create([
            'transaction_id' => $paidReceived->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $this->actingAs($this->staff)
            ->get(route('staff.transactions.show', $paidReceived))
            ->assertOk()
            ->assertDontSee('Tandai Diambil')
            ->assertSee('Mulai Cuci');

        $paidReady = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 50000,
            'status' => 'Selesai',
        ]);

        Payment::create([
            'transaction_id' => $paidReady->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->staff->id,
        ]);

        $this->actingAs($this->staff)
            ->get(route('staff.transactions.show', $paidReady))
            ->assertOk()
            ->assertSee('Tandai Diambil');
    }
}
