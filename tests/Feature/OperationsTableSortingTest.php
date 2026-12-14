<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OperationsTableSortingTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_transactions_sort_filtered_rows_and_default_to_newest_creation(string $role): void
    {
        [$a, $b, $c] = $this->createTransactions($role);

        $this->assertTableSorting("$role.transactions.index", 'transactions', [$b->id, $c->id, $a->id], [
            'code' => [$a->id, $b->id, $c->id],
            'total' => [$c->id, $a->id, $b->id],
            'status' => [$b->id, $c->id, $a->id],
        ]);
    }

    public function test_transaction_sort_applies_before_pagination_and_keeps_equal_totals_stable(): void
    {
        $staff = User::factory()->staff()->create();
        $rows = Transaction::factory()->for($staff, 'creator')->for(Customer::factory())->count(11)
            ->sequence(fn (Sequence $sequence): array => [
                'transaction_code' => 'TRX-PAGE-'.$sequence->index,
                'total_amount' => $sequence->index < 2 ? 20000 : 10000,
            ])->create();
        $url = route('staff.transactions.index', ['status' => 'Diterima', 'sort' => 'total', 'dir' => 'asc']);

        $firstPage = $this->actingAs($staff)->get($url)->assertOk()->viewData('transactions');
        $this->assertSame($url.'&page=2', $firstPage->nextPageUrl());
        $secondPage = $this->get($firstPage->nextPageUrl())->assertOk();

        $this->assertSame([$rows->first()->id], $secondPage->viewData('transactions')->modelKeys());
        $secondPage->assertSee(route('staff.transactions.index', ['status' => 'Diterima', 'sort' => 'total', 'dir' => 'desc']));
    }

    public function test_admin_reports_sort_filtered_rows_and_default_to_newest_id(): void
    {
        [$a, $b, $c] = $this->createTransactions('admin');

        $this->assertTableSorting('admin.reports.index', 'transactions', [$c->id, $b->id, $a->id], [
            'code' => [$a->id, $b->id, $c->id],
            'date' => [$a->id, $c->id, $b->id],
            'total' => [$c->id, $a->id, $b->id],
            'status' => [$b->id, $c->id, $a->id],
        ]);
    }

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_payment_sorting_keeps_ties_stable_and_restores_the_pending_queue(string $role): void
    {
        [$a, $b, $c, $other] = $this->createTransactions($role);
        $first = Payment::factory()->for($a)->pendingProof()->create(['amount' => 20000, 'paid_at' => now()->subHour()]);
        $second = Payment::factory()->for($b)->pendingProof('QRIS')->create(['amount' => 10000, 'paid_at' => now()]);
        $third = Payment::factory()->for($c)->verified()->create(['amount' => 30000, 'paid_at' => now()->subHours(2)]);
        Payment::factory()->for($other)->verified()->create();

        $this->assertTableSorting("$role.payments.index", 'payments', [$third->id, $second->id, $first->id], [
            'paid_at' => [$third->id, $first->id, $second->id],
            'amount' => [$second->id, $first->id, $third->id],
            'method' => [$second->id, $third->id, $first->id],
            'status' => [$second->id, $first->id, $third->id],
        ], ['status' => 'Semua'], [
            'method' => [$third->id, $first->id, $second->id],
            'status' => [$third->id, $second->id, $first->id],
        ]);

        $pending = $this->get(route("$role.payments.index", ['sort' => 'amount', 'dir' => 'up']))->assertOk();
        $this->assertSame([$first->id, $second->id], $pending->viewData('payments')->modelKeys());
    }

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_complaints_sort_filtered_tickets_and_default_to_newest_id(string $role): void
    {
        [$a, $b, $c, $other] = $this->createTransactions($role);
        $first = Complaint::factory()->for($a)->create(['complaint_code' => 'TKT-B', 'deadline_at' => now()->subDay()]);
        $second = Complaint::factory()->for($b)->create(['complaint_code' => 'TKT-C', 'deadline_at' => now()->addDays(2), 'status' => 'Diproses']);
        $third = Complaint::factory()->for($c)->create(['complaint_code' => 'TKT-A', 'deadline_at' => now(), 'status' => 'Selesai']);
        Complaint::factory()->for($other)->create();

        $this->assertTableSorting("$role.complaints.index", 'complaints', [$third->id, $second->id, $first->id], [
            'code' => [$third->id, $first->id, $second->id],
            'deadline' => [$first->id, $third->id, $second->id],
            'status' => [$second->id, $first->id, $third->id],
        ]);
    }

    /** @return array{Transaction, Transaction, Transaction, Transaction} */
    private function createTransactions(string $role): array
    {
        $this->travelTo('2026-10-15 12:00:00');
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);

        return Transaction::factory()->for($user, 'creator')->for(Customer::factory())->count(4)->sequence(
            ['transaction_code' => 'TRX-SORT-A', 'total_amount' => 20000, 'status' => 'Selesai', 'created_at' => now()->subDays(2)],
            ['transaction_code' => 'TRX-SORT-B', 'total_amount' => 30000, 'status' => 'Diproses', 'created_at' => now()],
            ['transaction_code' => 'TRX-SORT-C', 'total_amount' => 10000, 'status' => 'Diterima', 'created_at' => now()->subDay()],
            ['transaction_code' => 'TRX-OTHER'],
        )->create()->all();
    }

    /**
     * @param  list<int>  $default
     * @param  array<string, list<int>>  $ascending
     * @param  array{status?: string}  $filters
     * @param  array<string, list<int>>  $descendingWithTies
     */
    private function assertTableSorting(
        string $route,
        string $table,
        array $default,
        array $ascending,
        array $filters = [],
        array $descendingWithTies = [],
    ): void {
        $filters['search'] = 'TRX-SORT';
        $url = route($route, $filters);
        $initial = $this->get($url)->assertOk();
        $this->assertSame($default, $initial->viewData($table)->modelKeys());

        foreach ($ascending as $column => $ids) {
            $asc = $url."&sort=$column&dir=asc";
            $desc = $url."&sort=$column&dir=desc";
            $initial->assertSee($asc);
            $sorted = $this->get($asc.'&page=1')->assertOk()
                ->assertSee($desc)
                ->assertSeeHtml(['aria-sort="ascending"', 'name="sort" value="'.$column.'"', 'name="dir" value="asc"']);
            $this->assertSame($ids, $sorted->viewData($table)->modelKeys(), "$column asc");

            $reversed = $this->get($desc)->assertOk()
                ->assertSeeHtml(['aria-sort="descending"', 'href="'.e($url).'"']);
            $this->assertSame($descendingWithTies[$column] ?? array_reverse($ids), $reversed->viewData($table)->modelKeys(), "$column desc");
        }

        $valid = array_key_first($ascending);
        foreach (['sort=evil;DROP&dir=up', 'sort=evil&dir=asc', "sort=$valid&dir=up", 'sort[]=code&dir=asc'] as $invalid) {
            $response = $this->get($url.'&'.$invalid)->assertOk()->assertDontSeeHtml('name="sort"');
            $this->assertSame($default, $response->viewData($table)->modelKeys(), $invalid);
        }
    }
}
