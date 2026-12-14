<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Bug51To54VerificationTest extends TestCase
{
    use RefreshDatabase;

    public static function operatorRoles(): array
    {
        return [['admin'], ['staff']];
    }

    #[DataProvider('operatorRoles')]
    public function test_linked_customer_cannot_be_deleted_directly(string $role): void
    {
        $customer = Customer::factory()->withAccount()->create();

        $this->actingAs(User::factory()->create(['role' => $role]))
            ->delete(route("{$role}.customers.destroy", $customer))
            ->assertRedirect()
            ->assertSessionHasErrors('error');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'user_id' => $customer->user_id]);
        $this->assertDatabaseHas('users', ['id' => $customer->user_id]);
    }

    public static function accountActions(): array
    {
        return [['toggle-status'], ['destroy']];
    }

    #[DataProvider('accountActions')]
    public function test_admin_revokes_all_sessions_and_tokens_only_for_the_target_account(string $action): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->staff()->create();
        foreach ([$admin, $target, $target] as $index => $user) {
            DB::table('sessions')->insert([
                'id' => "session-{$index}",
                'user_id' => $user->id,
                'payload' => base64_encode(serialize([])),
                'last_activity' => now()->timestamp,
            ]);
            $user->createToken("device-{$index}");
        }

        $this->actingAs($admin);
        if ($action === 'toggle-status') {
            $this->patch(route('admin.users.toggle-status', $target))->assertRedirect()->assertSessionHas('success');
            $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => false]);
        } else {
            $this->delete(route('admin.users.destroy', $target))->assertRedirect()->assertSessionHas('success');
            $this->assertModelMissing($target);
        }

        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->id]);
    }

    public static function exportFormats(): array
    {
        return [['csv'], ['excel'], ['pdf']];
    }

    #[DataProvider('exportFormats')]
    public function test_historical_month_export_returns_the_requested_report(string $format): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15));
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $transactions = Transaction::factory()->for($customer)->state(['created_by' => $admin->id]);
        $november = $transactions->create(['created_at' => '2026-11-15 12:00:00']);
        $december = $transactions->create(['created_at' => '2026-12-10 12:00:00']);

        $response = $this->actingAs($admin)
            ->get(route("admin.reports.export.{$format}", ['month' => '2026-11']))
            ->assertOk();

        if ($format === 'pdf') {
            $response->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());

            return;
        }

        $content = $format === 'csv' ? $response->streamedContent() : $response->getContent();
        $this->assertStringContainsString($november->transaction_code, $content);
        $this->assertStringNotContainsString($december->transaction_code, $content);
    }

    public function test_invalid_month_shows_a_validation_error_on_the_report(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index', ['month' => '2026-13']))
            ->assertOk()
            ->assertSeeText('Bulan tidak valid');
    }

    public function test_invalid_month_redirects_csv_export_with_a_month_error(): void
    {
        $query = ['month' => '2026-13'];
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.export.csv', $query))
            ->assertRedirect(route('admin.reports.index', $query))
            ->assertSessionHasErrors('month');
    }

    #[DataProvider('operatorRoles')]
    public function test_default_payment_search_has_no_reset_button(string $role): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route("{$role}.payments.index"))
            ->assertOk()
            ->assertViewHas('statusFilter', 'Menunggu Verifikasi')
            ->assertDontSee('Reset semua filter');

        $input = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR)->querySelector('input[name="search"]');
        $this->assertNotNull($input);
        $this->assertSame('Cari kode nota atau nama...', $input->getAttribute('placeholder'));
        $this->assertTrue($input->closest('form')->classList->contains('sm:min-w-[340px]'));
    }

    public function test_admin_payment_search_preserves_the_query_and_shows_reset(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.payments.index', ['search' => 'TRX-0025']))
            ->assertOk()
            ->assertSee('Reset semua filter');

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertSame('TRX-0025', $document->querySelector('input[name="search"]')?->getAttribute('value'));
    }

    public function test_complaint_form_disables_native_validation_and_button_tooltips(): void
    {
        $customer = Customer::factory()->withAccount()->create();
        Transaction::factory()->for($customer)->create(['created_by' => User::factory()->staff()]);

        $response = $this->actingAs($customer->user)->get(route('customer.complaints.create'))->assertOk();

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $form = $document->querySelector('form[action="'.route('customer.complaints.store').'"]');
        $this->assertNotNull($form);
        $this->assertTrue($form->hasAttribute('novalidate'));
        $this->assertNotNull($form->querySelector('button[type="submit"]'));
        $this->assertNull($form->querySelector('button[title], a[title]'));
    }

    public function test_guest_payment_proof_displays_one_success_toast_after_redirect(): void
    {
        Storage::fake(Payment::PROOF_DISK);
        Queue::fake();
        $customer = Customer::factory()->create(['phone' => '081234567890']);
        $transaction = Transaction::factory()->for($customer)->create([
            'created_by' => User::factory()->staff(),
            'total_amount' => 100000,
        ]);
        $lookup = route('transactions.lookup', ['t' => $transaction->public_token]);
        $message = 'Bukti transfer sebesar Rp 50.000 berhasil dikirim! Kasir kami akan segera memverifikasinya.';

        $this->post(route('transactions.lookup.payment-proof'), [
            'transaction_code' => $transaction->transaction_code,
            'phone_last_4' => '7890',
            'method' => 'Transfer',
            'amount' => 50000,
            'proof_file' => UploadedFile::fake()->image('bukti.jpg', 600, 800),
        ])->assertRedirect($lookup)->assertSessionHas('payment_proof_success', $message);

        $payment = Payment::where('transaction_id', $transaction->id)->sole();
        Storage::disk(Payment::PROOF_DISK)->assertExists($payment->proof_file);
        $html = $this->get($lookup)->assertOk()->getContent();
        $title = 'Bukti Pembayaran Terkirim!';
        $toast = HTMLDocument::createFromString($html, LIBXML_NOERROR)->getElementById('cuciin-toast-stack');
        $this->assertNotNull($toast);
        foreach ([$title, $message] as $text) {
            $this->assertStringContainsString($text, $toast->textContent);
            $this->assertSame(1, substr_count($html, $text));
        }
        $this->get($lookup)->assertOk()->assertDontSeeText($title)->assertDontSeeText($message);
    }
}
