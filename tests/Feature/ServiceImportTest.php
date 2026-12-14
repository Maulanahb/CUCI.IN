<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Services\ImportServices;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServiceImportTest extends TestCase
{
    use RefreshDatabase;

    private const string HEADER = 'name;price;unit;service_type;is_express;minimum_order;estimated_duration;description;is_active';

    public function test_admin_can_import_the_template_with_all_units_and_service_types(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $template = $this->get(route('admin.services.import.template'));
        $template->assertDownload('template-layanan.csv');
        $contents = $template->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF".self::HEADER, $contents);

        $this->post(route('admin.services.import'), [
            'file' => UploadedFile::fake()->createWithContent('layanan.csv', $contents),
        ])->assertRedirectToRoute('admin.services.index')
            ->assertSessionHas('import_result.entity', 'layanan')
            ->assertSessionHas('import_result.imported', 4)
            ->assertSessionHas('import_result.failed', 0);

        $this->assertDatabaseHas('services', [
            'name' => 'Cuci Reguler', 'unit' => 'kg', 'service_type' => 'reguler',
            'price' => 8000, 'minimum_order' => 2, 'description' => 'Cuci kering dan setrika',
        ]);
        $this->assertDatabaseHas('services', [
            'name' => 'Cuci Kilat', 'service_type' => 'express', 'is_express' => true, 'estimated_duration' => 6,
        ]);
        $this->assertDatabaseHas('services', [
            'name' => 'Cuci Sepatu', 'unit' => 'pcs', 'service_type' => 'khusus',
        ]);
        $this->assertDatabaseHas('services', [
            'name' => 'Cuci Karpet', 'unit' => 'meter', 'minimum_order' => 1.5, 'is_active' => false,
        ]);
    }

    public function test_import_defaults_empty_fields_and_preserves_dot_and_comma_decimals(): void
    {
        $this->upload([
            'Standar;8000.50;;;;;24;;',
            'Cepat;8000,50;PCS;EXPRESS;;1,75;01;;0',
            'Maksimum;9999999999.99;METER;KHUSUS;1;999999.99;720;;1',
            'Minimum;0.01;kg;reguler;0;0.01;1;;1',
        ])->assertSessionHas('import_result.imported', 4);

        $standard = Service::where('name', 'Standar')->sole();
        $this->assertSame('8000.50', $standard->price);
        $this->assertSame('kg', $standard->unit);
        $this->assertSame('reguler', $standard->service_type);
        $this->assertFalse($standard->is_express);
        $this->assertSame('1.00', $standard->minimum_order);
        $this->assertNull($standard->description);
        $this->assertTrue($standard->is_active);

        $express = Service::where('name', 'Cepat')->sole();
        $this->assertSame('8000.50', $express->price);
        $this->assertSame('1.75', $express->minimum_order);
        $this->assertSame('pcs', $express->unit);
        $this->assertSame('express', $express->service_type);
        $this->assertTrue($express->is_express);
        $this->assertFalse($express->is_active);
        $this->assertSame(1, $express->estimated_duration);
        $this->assertDatabaseHas('services', [
            'name' => 'Maksimum', 'price' => '9999999999.99', 'minimum_order' => '999999.99', 'is_express' => true,
        ]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFields(): iterable
    {
        $cases = [
            'name' => ['', str_repeat('a', 101), ' =SUM(A1)', '+123'],
            'price' => ['', '0', '-1', '10000000000', '8.000', '8,000.50', 'Rp 8000', '1e3', '12.3456'],
            'minimum_order' => ['0', '-1', '1000000', '1,234', '.5', '1e2'],
            'estimated_duration' => ['', '0', '721', '2.5', '+1', '1e2'],
            'unit' => ['liter', '0'],
            'service_type' => ['satuan', '0'],
            'is_active' => ['true', '2', '01'],
            'is_express' => ['false', '2', '00'],
            'description' => [str_repeat('a', 1001), '@SUM(A1)', '-123'],
        ];

        foreach ($cases as $field => $values) {
            foreach ($values as $value) {
                yield $field.' = '.mb_substr($value, 0, 15) => [$field, $value];
            }
        }
    }

    #[DataProvider('invalidFields')]
    public function test_rejects_invalid_fields_and_reports_the_csv_position(string $field, string $value): void
    {
        $row = array_combine(explode(';', self::HEADER), explode(';', 'Cuci;8000;kg;reguler;0;1;24;;1'));
        $row[$field] = $value;

        $this->upload([implode(';', $row)])
            ->assertSessionHas('import_result.failed', 1)
            ->assertSessionHas('import_result.errors.0.row', 2)
            ->assertSessionHas('import_result.errors.0.field', $field);

        $this->assertDatabaseCount('services', 0);
    }

    public function test_express_service_cannot_explicitly_disable_express(): void
    {
        $this->upload(['Kilat;9000;kg;express;0;1;6;;1'])
            ->assertSessionHas('import_result.errors.0.field', 'is_express')
            ->assertSessionHas('import_result.errors.0.message', 'Layanan express harus memiliki is_express bernilai 1.');

        $this->assertDatabaseCount('services', 0);
    }

    public function test_import_skips_existing_and_repeated_names_without_overwriting_prices(): void
    {
        Service::factory()->create(['name' => 'Cuci Baju', 'price' => 4000]);
        Service::factory()->inactive()->create(['name' => '  Cuci Jaket  ', 'price' => 7000]);

        $this->upload([
            ' CUCI BAJU ;9000;;;;;24;;',
            'cuci jaket;9000;;;;;24;;',
            'Sepatu;0;;;;;24;;',
            'Sepatu;15000;;;;;24;;',
            ' sePATU ;25000;;;;;24;;',
        ])->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.skipped', 3)
            ->assertSessionHas('import_result.failed', 1);

        $this->assertDatabaseCount('services', 3);
        $this->assertDatabaseHas('services', ['name' => 'Cuci Baju', 'price' => 4000]);
        $this->assertDatabaseHas('services', ['name' => '  Cuci Jaket  ', 'price' => 7000, 'is_active' => false]);
        $this->assertDatabaseHas('services', ['name' => 'Sepatu', 'price' => 15000]);
    }

    public function test_partial_import_counts_each_invalid_field_and_displays_only_twenty_errors(): void
    {
        $this->withoutVite();
        $rows = array_fill(0, 12, 'Salah;0;kg;reguler;0;1;721;;1');
        $rows[] = 'Valid;8000;;;;;24;;';

        $this->upload($rows)
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.failed', 12)
            ->assertSessionHas('import_result.total_errors', 24)
            ->assertSessionHas('import_result.errors', fn (array $errors): bool => count($errors) === 20);

        $this->assertDatabaseCount('services', 1);
        $this->assertDatabaseHas('services', ['name' => 'Valid']);
        $this->get(route('admin.services.index'))
            ->assertSee('Impor Katalog Layanan (CSV)')
            ->assertSee('menampilkan 20 dari 24 kesalahan')
            ->assertSee('Baris 11')
            ->assertDontSee('Baris 12');
    }

    public function test_admin_on_staff_catalog_cannot_see_import_controls_or_summary(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['import_result' => ['message' => 'Ringkasan khusus admin']])
            ->get(route('staff.services.index'))
            ->assertOk()
            ->assertDontSee('Impor CSV')
            ->assertDontSee('Ringkasan khusus admin');
    }

    public function test_database_error_in_second_batch_rolls_back_first_batch(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->unique('price');
        });
        $rows = [];
        for ($i = 1; $i <= 100; $i++) {
            $rows[] = "Layanan {$i};{$i};;;;;24;;";
        }
        $rows[] = 'Harga sama;1;;;;;24;;';

        try {
            app(ImportServices::class)->import($this->csv($rows));
            $this->fail('Harga duplikat seharusnya melanggar indeks unik pengujian.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('services', 0);
        }
    }

    /** @param  list<string>  $rows */
    private function upload(array $rows): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.services.import'), ['file' => $this->csv($rows)])
            ->assertRedirectToRoute('admin.services.index');
    }

    /** @param  list<string>  $rows */
    private function csv(array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('layanan.csv', self::HEADER."\n".implode("\n", $rows));
    }
}
