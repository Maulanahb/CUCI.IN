<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationTamperingTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUserA;

    private User $customerUserB;

    private Customer $customerA;

    private Customer $customerB;

    private User $staff;

    private User $admin;

    private Service $service;

    private Transaction $transactionA;

    private Complaint $complaintA;

    private Payment $paymentA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerUserA = User::factory()->customer()->create();
        $this->customerA = Customer::factory()->create(['user_id' => $this->customerUserA->id]);

        $this->customerUserB = User::factory()->customer()->create();
        $this->customerB = Customer::factory()->create(['user_id' => $this->customerUserB->id]);

        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();

        $this->service = Service::factory()->create([
            'name' => 'TEST Service Reguler',
            'price' => 10000,
            'estimated_duration' => 24,
            'is_active' => true,
        ]);

        $this->transactionA = Transaction::factory()->create([
            'customer_id' => $this->customerA->id,
            'created_by' => $this->staff->id,
            'status' => TransactionStatus::Diterima,
            'total_amount' => 5000,
        ]);

        $this->complaintA = Complaint::factory()->create([
            'transaction_id' => $this->transactionA->id,
            'subject' => 'TEST complaint A',
            'description' => 'Keluhan awal pelanggan A yang tidak boleh diubah pihak lain.',
            'status' => 'Menunggu',
        ]);

        $this->paymentA = Payment::factory()->pendingProof('Transfer')->create([
            'transaction_id' => $this->transactionA->id,
            'amount' => 5000,
            'created_by' => $this->customerUserA->id,
        ]);
    }

    public function test_customer_cannot_create_complaint_for_another_customers_transaction(): void
    {
        $response = $this->actingAs($this->customerUserB)
            ->post(route('customer.complaints.store'), [
                'transaction_id' => $this->transactionA->id,
                'subject' => 'TEST tampering complaint',
                'description' => 'Mencoba membuat pengaduan pada transaksi milik pelanggan lain.',
            ]);

        $response->assertSessionHasErrors('transaction_id');

        $this->assertDatabaseMissing('complaints', [
            'transaction_id' => $this->transactionA->id,
            'subject' => 'TEST tampering complaint',
        ]);
    }

    public function test_customer_cannot_upload_payment_proof_for_another_customers_transaction(): void
    {
        Storage::fake(Payment::PROOF_DISK);

        $this->actingAs($this->customerUserB)
            ->post(route('customer.transactions.payment-proofs.store', $this->transactionA), [
                'method' => 'Transfer',
                'amount' => 5000,
                'proof_file' => UploadedFile::fake()->image('test-proof.jpg', 300, 300),
            ])
            ->assertForbidden();

        $this->assertSame(1, Payment::where('transaction_id', $this->transactionA->id)->count());
        $this->assertSame('Belum Bayar', $this->transactionA->fresh()->payment_status);
    }

    public function test_customer_cannot_approve_reject_or_record_payment(): void
    {
        $this->actingAs($this->customerUserB)
            ->patch(route('staff.payments.verify', $this->paymentA), [
                'action' => 'approve',
            ])
            ->assertForbidden();

        $this->actingAs($this->customerUserB)
            ->patch(route('staff.payments.verify', $this->paymentA), [
                'action' => 'reject',
                'rejection_reason' => 'TEST tampering reject',
            ])
            ->assertForbidden();

        $this->actingAs($this->customerUserB)
            ->patch(route('admin.payments.verify', $this->paymentA), [
                'action' => 'approve',
            ])
            ->assertForbidden();

        $this->actingAs($this->customerUserB)
            ->post(route('staff.transactions.payments.store', $this->transactionA), [
                'amount' => 5000,
                'payment_type' => 'Pembayaran Penuh',
                'method' => 'Tunai',
            ])
            ->assertForbidden();

        $this->assertSame('Menunggu Verifikasi', $this->paymentA->fresh()->verification_status);
        $this->assertSame(1, Payment::where('transaction_id', $this->transactionA->id)->count());
    }

    public function test_customer_cannot_change_or_cancel_transaction_status(): void
    {
        $this->actingAs($this->customerUserB)
            ->patch(route('staff.transactions.status', $this->transactionA), [
                'status' => TransactionStatus::Selesai->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->customerUserB)
            ->patch(route('admin.transactions.status', $this->transactionA), [
                'status' => TransactionStatus::Dibatalkan->value,
                'cancellation_reason' => 'TEST tampering cancel',
            ])
            ->assertForbidden();

        $this->assertSame(TransactionStatus::Diterima, $this->transactionA->fresh()->status);
    }

    public function test_customer_cannot_reply_to_or_close_complaint_as_staff(): void
    {
        $this->actingAs($this->customerUserB)
            ->patch(route('staff.complaints.update', $this->complaintA), [
                'response' => 'TEST tampering reply',
                'status' => 'Selesai',
            ])
            ->assertForbidden();

        $this->actingAs($this->customerUserB)
            ->patch(route('admin.complaints.update', $this->complaintA), [
                'response' => 'TEST tampering admin reply',
                'status' => 'Selesai',
            ])
            ->assertForbidden();

        $freshComplaint = $this->complaintA->fresh();
        $this->assertSame('Menunggu', $freshComplaint->status);
        $this->assertNull($freshComplaint->response);
    }

    public function test_staff_cannot_create_update_toggle_or_delete_admin_users(): void
    {
        $this->actingAs($this->staff)
            ->post(route('admin.users.store'), [
                'name' => 'TEST Tampering User',
                'email' => 'test-tampering@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'admin',
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->put(route('admin.users.update', $this->admin), [
                'name' => 'Hacked Admin',
                'email' => $this->admin->email,
                'role' => 'staff',
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.users.toggle-status', $this->admin))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'email' => 'test-tampering@example.com',
        ]);
        $this->assertTrue((bool) $this->admin->fresh()->is_active);
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_staff_cannot_create_update_toggle_or_delete_admin_service(): void
    {
        $this->actingAs($this->staff)
            ->post(route('admin.services.store'), [
                'name' => 'TEST Tampering Service',
                'price' => 1000,
                'unit' => 'kg',
                'estimated_duration' => 24,
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->put(route('admin.services.update', $this->service), [
                'name' => 'TEST Tampering Service Updated',
                'price' => 99999,
                'unit' => 'kg',
                'estimated_duration' => 12,
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.services.toggle', $this->service))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->delete(route('admin.services.destroy', $this->service))
            ->assertForbidden();

        $freshService = $this->service->fresh();
        $this->assertSame('TEST Service Reguler', $freshService->name);
        $this->assertTrue((bool) $freshService->is_active);
        $this->assertDatabaseMissing('services', [
            'name' => 'TEST Tampering Service',
        ]);
    }

    public function test_staff_cannot_use_admin_transaction_or_payment_write_routes(): void
    {
        $this->actingAs($this->staff)
            ->post(route('admin.transactions.store'), [
                'customer_id' => $this->customerA->id,
                'items' => [
                    ['service_id' => $this->service->id, 'weight' => 2],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.transactions.status', $this->transactionA), [
                'status' => TransactionStatus::Selesai->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.transactions.status', $this->transactionA), [
                'status' => TransactionStatus::Dibatalkan->value,
                'cancellation_reason' => 'TEST tampering staff cancel',
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('admin.transactions.payments.store', $this->transactionA), [
                'amount' => 5000,
                'payment_type' => 'Pembayaran Penuh',
                'method' => 'Tunai',
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.payments.verify', $this->paymentA), [
                'action' => 'approve',
            ])
            ->assertForbidden();

        $this->assertSame(TransactionStatus::Diterima, $this->transactionA->fresh()->status);
        $this->assertSame('Menunggu Verifikasi', $this->paymentA->fresh()->verification_status);
        $this->assertSame(1, Transaction::count());
    }

    public function test_guest_cannot_write_to_private_routes(): void
    {
        $privateWrites = [
            ['post', route('customer.complaints.store'), [
                'transaction_id' => $this->transactionA->id,
                'subject' => 'TEST guest tampering',
                'description' => 'Mencoba kirim komplain tanpa login sama sekali.',
            ]],
            ['post', route('customer.transactions.payment-proofs.store', $this->transactionA), []],
            ['post', route('staff.customers.store'), ['name' => 'TEST Guest Customer', 'phone' => '081234567890']],
            ['put', route('staff.customers.update', $this->customerA), ['name' => 'Guest Edited', 'phone' => '081234567890']],
            ['delete', route('staff.customers.destroy', $this->customerA), []],
            ['post', route('staff.transactions.store'), []],
            ['patch', route('staff.transactions.status', $this->transactionA), ['status' => TransactionStatus::Selesai->value]],
            ['post', route('staff.transactions.payments.store', $this->transactionA), []],
            ['patch', route('staff.payments.verify', $this->paymentA), ['action' => 'approve']],
            ['patch', route('staff.complaints.update', $this->complaintA), ['status' => 'Selesai']],
            ['post', route('admin.users.store'), ['name' => 'Guest Admin', 'email' => 'guest@example.com']],
            ['put', route('admin.users.update', $this->admin), []],
            ['patch', route('admin.users.toggle-status', $this->admin), []],
            ['delete', route('admin.users.destroy', $this->admin), []],
            ['post', route('admin.services.store'), ['name' => 'Guest Service', 'price' => 5000]],
            ['put', route('admin.services.update', $this->service), []],
            ['patch', route('admin.services.toggle', $this->service), []],
            ['delete', route('admin.services.destroy', $this->service), []],
            ['post', route('admin.transactions.store'), []],
            ['patch', route('admin.transactions.status', $this->transactionA), ['status' => TransactionStatus::Selesai->value]],
            ['post', route('admin.transactions.payments.store', $this->transactionA), []],
            ['patch', route('admin.payments.verify', $this->paymentA), ['action' => 'approve']],
            ['patch', route('admin.complaints.update', $this->complaintA), ['status' => 'Selesai']],
            ['post', route('auth.google.complete-profile.store'), ['phone' => '081234567890']],
        ];

        foreach ($privateWrites as [$method, $url, $payload]) {
            $this->{$method}($url, $payload)
                ->assertRedirect(route('login'));
        }

        $this->assertDatabaseMissing('complaints', [
            'subject' => 'TEST guest tampering',
        ]);
        $this->assertDatabaseMissing('customers', [
            'name' => 'TEST Guest Customer',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'guest@example.com',
        ]);
        $this->assertDatabaseMissing('services', [
            'name' => 'Guest Service',
        ]);
        $this->assertSame(TransactionStatus::Diterima, $this->transactionA->fresh()->status);
        $this->assertSame('Menunggu Verifikasi', $this->paymentA->fresh()->verification_status);
        $this->assertSame('Menunggu', $this->complaintA->fresh()->status);
    }
}
