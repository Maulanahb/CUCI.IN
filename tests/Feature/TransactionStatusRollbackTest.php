<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionStatusRollbackTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->customer = Customer::factory()->create();
    }

    public function test_cannot_update_status_if_already_terminal_diambil(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diambil,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Selesai',
                'notes' => 'Mencoba rollback cucian diambil',
            ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame(TransactionStatus::Diambil, $transaction->fresh()->status);
    }

    public function test_cannot_update_status_if_already_terminal_dibatalkan(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Dibatalkan,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => 'Mencoba mengaktifkan kembali',
            ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame(TransactionStatus::Dibatalkan, $transaction->fresh()->status);
    }

    public function test_cannot_update_to_same_status(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diproses,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
            ]);

        $response->assertSessionHasErrors('status');
    }

    public function test_rollback_requires_reason_notes(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Selesai,
        ]);

        // Rollback dari Selesai ke Diproses tanpa notes
        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => '',
            ]);

        $response->assertSessionHasErrors('notes');
        $this->assertSame(TransactionStatus::Selesai, $transaction->fresh()->status);
    }

    public function test_rollback_with_valid_reason_succeeds_and_saves_notes_in_history(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Selesai,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => 'Pakaian ada noda minyak perlu dicuci ulang',
            ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(TransactionStatus::Diproses, $transaction->fresh()->status);

        $this->assertDatabaseHas('laundry_status_histories', [
            'transaction_id' => $transaction->id,
            'status' => 'Diproses',
            'notes' => 'Pakaian ada noda minyak perlu dicuci ulang',
            'changed_by' => $this->staff->id,
        ]);
    }

    public function test_forward_progression_does_not_require_notes(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diproses,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Selesai',
            ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(TransactionStatus::Selesai, $transaction->fresh()->status);

        $this->assertDatabaseHas('laundry_status_histories', [
            'transaction_id' => $transaction->id,
            'status' => 'Selesai',
            'notes' => null,
            'changed_by' => $this->staff->id,
        ]);
    }

    public function test_cancelling_requires_cancellation_reason(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diterima,
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Dibatalkan',
                'notes' => '',
            ]);

        $response->assertSessionHasErrors('notes');
        $this->assertSame(TransactionStatus::Diterima, $transaction->fresh()->status);
    }

    public function test_admin_can_view_transaction_and_update_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diterima,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.transactions.show', $transaction));

        $response->assertOk();

        $patchResponse = $this->actingAs($admin)
            ->patch(route('admin.transactions.status', $transaction), [
                'status' => 'Diproses',
            ]);

        $patchResponse->assertSessionHasNoErrors();
        $this->assertSame(TransactionStatus::Diproses, $transaction->fresh()->status);
    }

    /**
     * Test BUG-34 (FR-17): transaksi berstatus Diproses atau Selesai dilarang dibatalkan
     * meski alasan pembatalan diisi, baik melalui web PATCH maupun JSON PATCH.
     */
    public function test_cannot_cancel_transaction_when_status_is_diproses_or_selesai(): void
    {
        foreach ([TransactionStatus::Diproses, TransactionStatus::Selesai] as $activeStatus) {
            $transaction = Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->staff->id,
                'status' => $activeStatus,
            ]);

            $webResponse = $this->actingAs($this->staff)
                ->patch(route('staff.transactions.status', $transaction), [
                    'status' => 'Dibatalkan',
                    'notes' => 'Mencoba batalkan transaksi yang sudah diproses.',
                ]);

            $webResponse->assertSessionHasErrors('status');
            $this->assertSame($activeStatus, $transaction->fresh()->status);

            $jsonResponse = $this->actingAs($this->staff)
                ->patchJson(route('staff.transactions.status', $transaction), [
                    'status' => 'Dibatalkan',
                    'notes' => 'Mencoba batalkan via JSON.',
                ]);

            $jsonResponse->assertStatus(422)
                ->assertJsonValidationErrors('status');

            $this->assertSame($activeStatus, $transaction->fresh()->status);
            $this->assertDatabaseMissing('laundry_status_histories', [
                'transaction_id' => $transaction->id,
                'status' => 'Dibatalkan',
            ]);

            // Halaman detail tidak merender form pembatalan saat status bukan Diterima
            $showResponse = $this->actingAs($this->staff)
                ->get(route('staff.transactions.show', $transaction));

            $showResponse->assertOk();
            $showResponse->assertDontSee('id="cancel-notes"', false);
            $showResponse->assertSee('Pembatalan transaksi hanya diizinkan saat status cucian masih');
        }
    }

    /**
     * Test BUG-34 (FR-17): transaksi berstatus Diterima tetap menampilkan form pembatalan
     * dan dapat dibatalkan secara sah dengan alasan wajib.
     */
    public function test_can_cancel_transaction_when_status_is_diterima_with_reason(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diterima,
        ]);

        $showResponse = $this->actingAs($this->staff)
            ->get(route('staff.transactions.show', $transaction));

        $showResponse->assertOk();
        $showResponse->assertSee('id="cancel-notes"', false);

        $patchResponse = $this->actingAs($this->staff)
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Dibatalkan',
                'notes' => 'Pelanggan membatalkan sebelum dicuci.',
            ]);

        $patchResponse->assertSessionHasNoErrors();
        $this->assertSame(TransactionStatus::Dibatalkan, $transaction->fresh()->status);
        $this->assertDatabaseHas('laundry_status_histories', [
            'transaction_id' => $transaction->id,
            'status' => 'Dibatalkan',
            'notes' => 'Pelanggan membatalkan sebelum dicuci.',
        ]);
    }
}
