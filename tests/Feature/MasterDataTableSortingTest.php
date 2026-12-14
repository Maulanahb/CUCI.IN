<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MasterDataTableSortingTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_services_sort_within_the_filtered_catalogue(string $role): void
    {
        $this->actingAs(User::factory()->$role()->create());
        $first = Service::factory()->create(['name' => 'Paket A', 'price' => 9000, 'estimated_duration' => 12, 'is_active' => false]);
        $second = Service::factory()->create(['name' => 'Paket B', 'price' => 5000, 'estimated_duration' => 24]);
        Service::factory()->satuan()->create(['name' => 'Paket C']);

        $this->assertSorting($role, 'services', ['q' => 'Paket', 'type' => 'kiloan'], [
            'name' => [$first->id, $second->id],
            'price' => [$second->id, $first->id],
            'duration' => [$first->id, $second->id],
            'status' => [$first->id, $second->id],
        ], [$second->id, $first->id]);
    }

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_customers_sort_by_name_and_order_count_within_the_status_filter(string $role): void
    {
        $operator = User::factory()->$role()->create();
        $this->actingAs($operator);
        $first = Customer::factory()->create(['name' => 'Mitra A']);
        $second = Customer::factory()->create(['name' => 'Mitra B']);
        Customer::factory()->create(['name' => 'Mitra C']);
        foreach ([$first, $first, $second] as $customer) {
            Transaction::factory()->for($customer)->create(['created_by' => $operator->id]);
        }

        $this->assertSorting($role, 'customers', ['q' => 'Mitra', 'status' => 'processing'], [
            'name' => [$first->id, $second->id],
            'orders' => [$second->id, $first->id],
        ], [$second->id, $first->id]);
    }

    public function test_admin_sorts_users_matching_the_search(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Operator', 'email' => 'operator@example.com']));
        $first = User::factory()->staff()->create(['name' => 'Tim A', 'created_at' => '2026-03-01']);
        $second = User::factory()->customer()->create(['name' => 'Tim B', 'is_active' => false, 'created_at' => '2026-02-01']);

        $this->assertSorting('admin', 'users', ['q' => 'Tim'], [
            'name' => [$first->id, $second->id],
            'role' => [$second->id, $first->id],
            'status' => [$second->id, $first->id],
            'created_at' => [$second->id, $first->id],
        ], [$second->id, $first->id]);
    }

    /**
     * @param  array<string, string>  $filters
     * @param  array<string, list<int>>  $ascendingIds
     * @param  list<int>  $defaultIds
     */
    private function assertSorting(string $role, string $table, array $filters, array $ascendingIds, array $defaultIds): void
    {
        $this->withoutVite();
        $route = "{$role}.{$table}.index";
        $defaultUrl = route($route, $filters);
        $default = $this->get($defaultUrl);
        $this->assertSame($defaultIds, $default->viewData($table)->modelKeys());

        foreach ($ascendingIds as $column => $ids) {
            $ascendingUrl = route($route, $filters + ['sort' => $column, 'dir' => 'asc']);
            $descendingUrl = route($route, $filters + ['sort' => $column, 'dir' => 'desc']);
            $default->assertSeeHtml('href="'.e($ascendingUrl).'"');

            $ascending = $this->get($ascendingUrl.'&page=1');
            $this->assertSame($ids, $ascending->viewData($table)->modelKeys(), $column);
            $ascending->assertSeeHtml('href="'.e($descendingUrl).'"')
                ->assertSeeHtml('aria-sort="ascending"')
                ->assertSeeHtml('name="sort" value="'.$column.'"')
                ->assertSeeHtml('name="dir" value="asc"');

            $descending = $this->get($descendingUrl);
            $this->assertSame(array_reverse($ids), $descending->viewData($table)->modelKeys(), $column);
            $descending->assertSeeHtml('aria-sort="descending"')
                ->assertSeeHtml('href="'.e($defaultUrl).'"');
        }

        foreach ([['id', 'asc'], ['name', 'invalid'], [['name'], 'desc']] as [$sort, $direction]) {
            $response = $this->get(route($route, $filters + ['sort' => $sort, 'dir' => $direction]));
            $this->assertSame($defaultIds, $response->viewData($table)->modelKeys());
            $response->assertDontSeeHtml('name="sort"')->assertDontSeeHtml('name="dir"');
        }
    }
}
