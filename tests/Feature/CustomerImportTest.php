<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_import_normalizes_local_and_international_numbers_and_creates_only_guest_customers(): void
    {
        $this->upload(<<<'CSV'
            Siti;0812345678;
            Budi;62813-5678-901;Jl. Melati, Malang
            Dewi;+62 (857) 1234.5678;
            Bayu;812345678901;
            Rani;08123456789012;
            CSV)
            ->assertRedirectToRoute('admin.customers.index')
            ->assertSessionHas('import_result.entity', 'pelanggan')
            ->assertSessionHas('import_result.imported', 5)
            ->assertSessionHas('import_result.failed', 0);

        $this->assertSame([
            'Siti' => '0812345678',
            'Budi' => '08135678901',
            'Dewi' => '085712345678',
            'Bayu' => '0812345678901',
            'Rani' => '08123456789012',
        ], Customer::query()->orderBy('id')->pluck('phone', 'name')->all());
        $this->assertDatabaseHas(Customer::class, ['name' => 'Siti', 'address' => null]);
        $this->assertDatabaseHas(Customer::class, ['name' => 'Budi', 'address' => 'Jl. Melati, Malang']);
        $this->assertSame(0, Customer::query()->whereNotNull('user_id')->count());
    }

    public function test_import_preserves_existing_legacy_and_account_linked_customers_and_first_valid_occurrence(): void
    {
        $legacy = Customer::factory()->create(['phone' => '+62 (812) 345-6789']);
        $linked = Customer::factory()->withAccount()->create(['phone' => '081398765432']);

        $this->upload(<<<'CSV'
            Pengganti;08123456789;Malang
            Pengganti akun;6281398765432;Surabaya
            ;085712345678;
            Pertama;85712345678;Malang
            Kedua;+62 857-1234-5678;Semarang
            CSV)
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.skipped', 3)
            ->assertSessionHas('import_result.failed', 1);

        $this->assertDatabaseCount(Customer::class, 3);
        foreach ([$legacy, $linked] as $customer) {
            $this->assertDatabaseHas(Customer::class, $customer->only('id', 'name', 'phone', 'address', 'user_id'));
        }
        $this->assertDatabaseHas(Customer::class, ['name' => 'Pertama', 'phone' => '085712345678', 'user_id' => null]);
    }

    public function test_reimporting_the_downloaded_template_skips_all_three_customers(): void
    {
        $template = $this->get(route('admin.customers.import.template'))->assertDownload('template-pelanggan.csv');
        $csv = $template->streamedContent();
        $this->upload($csv, false)->assertSessionHas('import_result.imported', 3);

        $this->upload($csv, false)
            ->assertSessionHas('import_result.imported', 0)
            ->assertSessionHas('import_result.skipped', 3)
            ->assertSessionHas('import_result.failed', 0);

        $this->assertDatabaseCount(Customer::class, 3);
        $this->assertDatabaseHas(Customer::class, ['name' => 'Budi Santoso', 'phone' => '081356789012', 'address' => 'Jl. Melati, Malang']);
    }

    public function test_invalid_phone_lengths_required_fields_and_field_limits_are_reported_without_private_values(): void
    {
        $name = str_repeat('a', 100);
        $address = str_repeat('b', 500);

        $this->upload(<<<CSV
            {$name};081234567890;{$address}
            {$name}x;081234567891;{$address}y
            ;;Malang
            Pendek;081234567;
            Panjang;+6281234567890123;
            Operator;080123456789;
            CSV)
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.failed', 5)
            ->assertSessionHas('import_result.total_errors', 7);

        $errors = session('import_result.errors');
        $this->assertSame([3, 3, 4, 4, 5, 6, 7], array_column($errors, 'row'));
        $this->assertSame(['name' => 2, 'address' => 1, 'phone' => 4], array_count_values(array_column($errors, 'field')));
        $messages = implode(' ', array_column($errors, 'message'));
        $this->assertStringNotContainsString($address, $messages);
        $this->assertStringNotContainsString('Malang', $messages);
        $this->assertDoesNotMatchRegularExpression('/\d{9,}/', $messages);
        $this->assertDatabaseCount(Customer::class, 1);
        $this->assertDatabaseHas(Customer::class, ['name' => $name, 'address' => $address]);
    }

    public function test_formula_prefixes_are_rejected_except_for_valid_mobile_numbers(): void
    {
        $rows = ['Aman;+6281234567890;', 'Salah;=CMD;', 'Salah;+1+1;'];
        foreach (['=', '+', '-', '@'] as $index => $prefix) {
            $rows[] = "{$prefix}SUM(1);08131111111{$index};";
            $rows[] = "Budi;08141111111{$index};{$prefix}SUM(1)";
        }

        $this->upload(implode("\n", $rows))
            ->assertSessionHas('import_result.failed', 10)
            ->assertSessionHas('import_result.imported', 1);

        $this->assertSame(['phone' => 2, 'name' => 4, 'address' => 4], array_count_values(array_column(session('import_result.errors'), 'field')));
        $this->assertDatabaseCount(Customer::class, 1);
        $this->assertDatabaseHas(Customer::class, ['name' => 'Aman', 'phone' => '081234567890']);
    }

    public function test_user_id_header_is_rejected_before_any_customer_is_created(): void
    {
        $this->upload("name;phone;address;user_id\nSiti;081234567890;Malang;1", false)
            ->assertSessionHasErrors('file')
            ->assertSessionMissing('import_result');

        $this->assertDatabaseCount(Customer::class, 0);
    }

    public function test_all_invalid_rows_report_missing_fields_without_creating_customers(): void
    {
        $this->upload(';;Malang')
            ->assertSessionHas('import_result.imported', 0)
            ->assertSessionHas('import_result.skipped', 0)
            ->assertSessionHas('import_result.failed', 1)
            ->assertSessionHas('import_result.errors', [
                ['row' => 2, 'field' => 'name', 'message' => 'Nama pelanggan wajib diisi.'],
                ['row' => 2, 'field' => 'phone', 'message' => 'Nomor telepon wajib diisi.'],
            ]);

        $this->assertDatabaseCount(Customer::class, 0);
    }

    public function test_partial_import_counts_every_error_but_reports_only_the_first_twenty(): void
    {
        $rows = str_repeat(";invalid;Malang\n", 12)."Siti;081234567890;\nDuplikat;+6281234567890;";

        $this->upload($rows)
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.skipped', 1)
            ->assertSessionHas('import_result.failed', 12)
            ->assertSessionHas('import_result.total_errors', 24);

        $errors = session('import_result.errors');
        $this->assertCount(20, $errors);
        $this->assertSame(2, $errors[0]['row']);
        $this->assertSame(11, $errors[19]['row']);
        $this->assertDatabaseCount(Customer::class, 1);
        $this->get(route('admin.customers.index'))
            ->assertSee('1 pelanggan berhasil diimpor, 1 duplikat dilewati, 12 baris gagal validasi.')
            ->assertSee('menampilkan 20 dari 24 kesalahan');
    }

    public function test_import_summary_escapes_html_and_is_hidden_on_the_staff_page(): void
    {
        $message = '<script>alert(1)</script>';
        $session = ['import_result' => [
            'failed' => 1,
            'errors' => [['row' => 2, 'field' => 'name', 'message' => $message]],
        ]];

        $this->withSession($session)->get(route('admin.customers.index'))
            ->assertSee('Impor Data Pelanggan (CSV)')
            ->assertSee($message)
            ->assertDontSee($message, false);

        $this->withSession($session)->get(route('staff.customers.index'))
            ->assertOk()
            ->assertDontSee('Impor CSV')
            ->assertDontSee('Rincian baris bermasalah');
    }

    public function test_database_failure_in_the_second_batch_rolls_back_the_first_batch(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->unique('name');
        });
        $rows = [];
        for ($index = 1; $index <= 100; $index++) {
            $rows[] = "Pelanggan {$index};0812".sprintf('%08d', $index).';';
        }
        $rows[] = 'Pelanggan 1;085712345678;';
        Exceptions::fake();

        $this->upload(implode("\n", $rows))->assertInternalServerError();

        Exceptions::assertReported(UniqueConstraintViolationException::class);
        $this->assertDatabaseCount(Customer::class, 0);
    }

    private function upload(string $csv, bool $addHeader = true): TestResponse
    {
        if ($addHeader) {
            $csv = "name;phone;address\n".$csv;
        }

        return $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('pelanggan.csv', $csv),
        ]);
    }
}
