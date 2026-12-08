<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_successfully(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('CUCI');
        $response->assertSee('Lacak Cucian');
    }

    public function test_landing_page_loads_livewire_and_alpine_assets(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('livewire', $content, 'Landing page harus memuat bundle script Livewire/Alpine.');
    }

    public function test_landing_page_renders_accessible_mobile_navigation(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('aria-label="Toggle Navigation Menu"', $content);
        $this->assertStringContainsString(':aria-expanded="mobileMenuOpen ? \'true\' : \'false\'"', $content);
        $this->assertStringContainsString('aria-controls="mobile-nav"', $content);
        $this->assertStringContainsString('id="mobile-nav"', $content);
        $this->assertStringContainsString('@click.outside="mobileMenuOpen = false"', $content);
        $this->assertStringContainsString('@keydown.escape.window="mobileMenuOpen = false"', $content);
    }

    public function test_landing_page_renders_interactive_pricing_calculator(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('x-model="weight"', $content);
        $this->assertStringContainsString('x-text="formatMoney(total)"', $content);
    }

    public function test_landing_page_calculator_loads_active_services_dynamically_from_database(): void
    {
        $activeService = Service::factory()->create([
            'name' => 'Paket Dinamis Reguler',
            'price' => 11500,
            'unit' => 'kg',
            'minimum_order' => 3.00,
            'estimated_duration' => 24,
            'is_active' => true,
        ]);

        Service::factory()->inactive()->create([
            'name' => 'Paket Nonaktif Tersembunyi',
            'price' => 99000,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Paket Dinamis Reguler');
        $response->assertSee('Rp 11.500 /kg');
        $response->assertSee('Min. 3 Kg');
        $response->assertDontSee('Paket Nonaktif Tersembunyi');

        // Pembaruan harga pada database langsung tercermin pada kalkulator landing page
        $activeService->update(['price' => 13000]);

        $updatedResponse = $this->get(route('home'));
        $updatedResponse->assertOk();
        $updatedResponse->assertSee('Rp 13.000 /kg');
        $updatedResponse->assertDontSee('Rp 11.500 /kg');
    }
}
