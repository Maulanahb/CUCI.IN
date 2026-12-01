<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRouteIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seluruh URL /admin/* harus mengembalikan 403 Forbidden bagi akun role staff.
     */
    public function test_staff_is_forbidden_from_all_admin_routes(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();
        $service = Service::factory()->create();
        $transaction = Transaction::factory()->create(['customer_id' => $customer->id]);
        $payment = Payment::factory()->pendingProof()->create(['transaction_id' => $transaction->id]);
        $complaint = Complaint::factory()->create(['transaction_id' => $transaction->id]);

        $getRoutes = [
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.reports.index'),
            route('admin.customers.index'),
            route('admin.transactions.index'),
            route('admin.transactions.create'),
            route('admin.transactions.show', $transaction),
            route('admin.transactions.print', $transaction),
            route('admin.payments.index'),
            route('admin.payments.show', $payment),
            route('admin.payments.proof', $payment),
            route('admin.services.index'),
            route('admin.complaints.index'),
            route('admin.complaints.show', $complaint),
        ];

        foreach ($getRoutes as $url) {
            $this->actingAs($staff)
                ->get($url)
                ->assertForbidden();
        }

        $mutationRequests = [
            ['post', route('admin.customers.store'), ['name' => 'Pelanggan Uji', 'phone' => '081234567890']],
            ['put', route('admin.customers.update', $customer), ['name' => 'Pelanggan Edit', 'phone' => '081234567890']],
            ['delete', route('admin.customers.destroy', $customer), []],
            ['post', route('admin.transactions.store'), []],
            ['patch', route('admin.transactions.status', $transaction), ['status' => 'Diproses']],
            ['post', route('admin.transactions.payments.store', $transaction), []],
            ['patch', route('admin.payments.verify', $payment), ['action' => 'approve']],
            ['post', route('admin.services.store'), ['name' => 'Layanan Ilegal', 'price' => 10000, 'estimated_duration' => 24]],
            ['put', route('admin.services.update', $service), ['name' => 'Ubah Ilegal', 'price' => 12000, 'estimated_duration' => 24]],
            ['patch', route('admin.services.toggle', $service), []],
            ['delete', route('admin.services.destroy', $service), []],
            ['patch', route('admin.complaints.update', $complaint), ['status' => 'Diproses']],
        ];

        foreach ($mutationRequests as [$method, $url, $payload]) {
            $this->actingAs($staff)
                ->{$method}($url, $payload)
                ->assertForbidden();
        }
    }

    /**
     * Akun admin tetap dapat mengakses rute /admin/* maupun rute operasional /staff/*.
     */
    public function test_admin_retains_access_to_admin_and_staff_operational_routes(): void
    {
        $this->withoutVite();

        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $transaction = Transaction::factory()->create(['customer_id' => $customer->id]);
        $payment = Payment::factory()->pendingProof()->create(['transaction_id' => $transaction->id]);
        $complaint = Complaint::factory()->create(['transaction_id' => $transaction->id]);

        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.reports.index'),
            route('admin.customers.index'),
            route('admin.transactions.index'),
            route('admin.transactions.create'),
            route('admin.transactions.show', $transaction),
            route('admin.transactions.print', $transaction),
            route('admin.payments.index'),
            route('admin.payments.show', $payment),
            route('admin.services.index'),
            route('admin.complaints.index'),
            route('admin.complaints.show', $complaint),
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk();
        }

        $sharedStaffRoutes = [
            route('staff.customers.index'),
            route('staff.transactions.index'),
            route('staff.transactions.create'),
            route('staff.payments.index'),
            route('staff.services.index'),
            route('staff.complaints.index'),
        ];

        foreach ($sharedStaffRoutes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk();
        }
    }

    /**
     * Akun staff tetap dapat mengakses seluruh rute operasional /staff/* seperti biasa.
     */
    public function test_staff_retains_access_to_staff_routes(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();

        $staffRoutes = [
            route('staff.dashboard'),
            route('staff.customers.index'),
            route('staff.transactions.index'),
            route('staff.transactions.create'),
            route('staff.payments.index'),
            route('staff.services.index'),
            route('staff.complaints.index'),
        ];

        foreach ($staffRoutes as $url) {
            $this->actingAs($staff)
                ->get($url)
                ->assertOk();
        }
    }
}
