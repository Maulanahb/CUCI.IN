<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterDataCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $customerUser;

    private User $inactiveAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->staff()->create();
        $this->customerUser = User::factory()->customer()->create();
        $this->inactiveAdmin = User::factory()->admin()->inactive()->create();
    }

    public function test_guest_staff_customer_and_inactive_admin_cannot_access_import_endpoints(): void
    {
        $templateRoutes = [
            route('admin.customers.import.template'),
            route('admin.services.import.template'),
        ];

        $importRoutes = [
            route('admin.customers.import'),
            route('admin.services.import'),
        ];

        foreach ($templateRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
            $this->actingAs($this->staff)->get($url)->assertForbidden();
            $this->actingAs($this->customerUser)->get($url)->assertForbidden();
            $this->actingAs($this->inactiveAdmin)->get($url)->assertRedirect(route('login'));
        }

        foreach ($importRoutes as $url) {
            $file = UploadedFile::fake()->createWithContent('pelanggan.csv', "name;phone;address\nBudi;081234567890;Malang\n");

            $this->post($url, ['file' => $file])->assertRedirect(route('login'));
            $this->actingAs($this->staff)->post($url, ['file' => $file])->assertForbidden();
            $this->actingAs($this->customerUser)->post($url, ['file' => $file])->assertForbidden();
            $this->actingAs($this->inactiveAdmin)->post($url, ['file' => $file])->assertRedirect(route('login'));
        }
    }

    public function test_import_ui_button_and_template_link_appear_only_on_admin_pages(): void
    {
        $this->actingAs($this->admin)->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Impor CSV')
            ->assertSee(route('admin.customers.import.template'), false);

        $this->actingAs($this->admin)->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('Impor CSV')
            ->assertSee(route('admin.services.import.template'), false);

        $this->actingAs($this->staff)->get(route('staff.customers.index'))
            ->assertOk()
            ->assertDontSee('Impor CSV')
            ->assertDontSee(route('admin.customers.import.template'), false);

        $this->actingAs($this->staff)->get(route('staff.services.index'))
            ->assertOk()
            ->assertDontSee('Impor CSV')
            ->assertDontSee(route('admin.services.import.template'), false);
    }

    public function test_templates_download_with_utf8_bom_and_can_be_reimported_cleanly(): void
    {
        $customerTemplate = $this->actingAs($this->admin)->get(route('admin.customers.import.template'));
        $customerTemplate->assertOk();
        $this->assertStringContainsString('template-pelanggan.csv', (string) $customerTemplate->headers->get('Content-Disposition'));
        $customerContent = $customerTemplate->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFname;phone;address", $customerContent);

        $this->actingAs($this->admin)
            ->post(route('admin.customers.import'), [
                'file' => UploadedFile::fake()->createWithContent('template-pelanggan.csv', $customerContent),
            ])
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('import_result.imported', 3)
            ->assertSessionHas('import_result.failed', 0);

        $this->assertSame(3, Customer::count());

        $serviceTemplate = $this->actingAs($this->admin)->get(route('admin.services.import.template'));
        $serviceTemplate->assertOk();
        $this->assertStringContainsString('template-layanan.csv', (string) $serviceTemplate->headers->get('Content-Disposition'));
        $serviceContent = $serviceTemplate->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFname;price;unit;service_type;is_express;minimum_order;estimated_duration;description;is_active", $serviceContent);

        $this->actingAs($this->admin)
            ->post(route('admin.services.import'), [
                'file' => UploadedFile::fake()->createWithContent('template-layanan.csv', $serviceContent),
            ])
            ->assertRedirect(route('admin.services.index'))
            ->assertSessionHas('import_result.imported', 4)
            ->assertSessionHas('import_result.failed', 0);

        $this->assertSame(4, Service::count());
    }

    public function test_import_rejects_invalid_extension_empty_file_header_only_wrong_headers_and_invalid_utf8(): void
    {
        $this->actingAs($this->admin);

        // Ekstensi salah
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('data.txt', "name;phone;address\nBudi;081234567890;Malang\n"),
        ])->assertSessionHasErrors('file');

        // File kosong
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('kosong.csv', ''),
        ])->assertSessionHasErrors('file');

        // Hanya header
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('header-only.csv', "name;phone;address\n\n"),
        ])->assertSessionHasErrors('file');

        // Header salah (template layanan diunggah ke pelanggan)
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('salah.csv', "name;price;unit\nCuci;8000;kg\n"),
        ])->assertSessionHasErrors('file');

        // Encoding non-UTF-8 / binary
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('binary.csv', "name;phone;address\n\xFF\xFE;081234567890;Malang\n"),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Customer::count());
    }

    public function test_import_rejects_files_exceeding_two_megabytes(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.customers.import'), [
                'file' => UploadedFile::fake()->create('besar.csv', 2049, 'text/csv'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Customer::count());
    }

    public function test_import_supports_comma_delimiter_and_crlf_line_endings(): void
    {
        $csv = "name,phone,address\r\n\"Siti, S.Pd\",081234567890,\"Jl. \"\"Merdeka\"\" No. 1\"\r\n";

        $this->actingAs($this->admin)
            ->post(route('admin.customers.import'), [
                'file' => UploadedFile::fake()->createWithContent('koma.csv', $csv),
            ])
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('import_result.imported', 1);

        $customer = Customer::firstOrFail();
        $this->assertSame('Siti, S.Pd', $customer->name);
        $this->assertSame('Jl. "Merdeka" No. 1', $customer->address);
    }

    public function test_import_accepts_1000_rows_and_rejects_1001_rows_without_partial_writes(): void
    {
        $this->actingAs($this->admin);

        $lines1001 = ['name;phone;address'];
        for ($i = 1; $i <= 1001; $i++) {
            $phone = '0812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT);
            $lines1001[] = "Pelanggan {$i};{$phone};Malang";
        }

        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('too-many.csv', implode("\n", $lines1001)),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Customer::count());

        $lines1000 = array_slice($lines1001, 0, 1001);
        $this->post(route('admin.customers.import'), [
            'file' => UploadedFile::fake()->createWithContent('exact-1000.csv', implode("\n", $lines1000)),
        ])
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('import_result.imported', 1000);

        $this->assertSame(1000, Customer::count());
    }

    public function test_import_endpoints_enforce_shared_rate_limit_of_five_requests_per_minute(): void
    {
        $this->actingAs($this->admin);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $csv = "name;phone;address\nPelanggan {$attempt};08120000000{$attempt};Malang\n";
            $this->post(route('admin.customers.import'), [
                'file' => UploadedFile::fake()->createWithContent("batch-{$attempt}.csv", $csv),
            ])->assertRedirect(route('admin.customers.index'));
        }

        $sixth = $this->post(route('admin.services.import'), [
            'file' => UploadedFile::fake()->createWithContent(
                'services.csv',
                "name;price;unit;service_type;is_express;minimum_order;estimated_duration;description;is_active\nCuci;8000;kg;reguler;0;1;24;;1\n"
            ),
        ]);

        $sixth->assertStatus(429);
    }
}
