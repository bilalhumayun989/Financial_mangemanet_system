<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_by_type_counts_bags_varieties_and_low_stock(): void
    {
        foreach (['3702' => 281, '1002' => 20, '4010' => 19, '2090' => 9, '5000' => 0] as $code => $bags) {
            BusinessEntry::create(['page' => 'purchase-voucher', 'entry_date' => today(), 'description' => 'Stock', 'yarn_type' => 'COTTON', 'quality_code' => (string) $code, 'quantity' => $bags, 'amount' => 500]);
        }

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Total Stock: 329 bags')
            ->assertSee('Yarn Varieties: 4')
            ->assertSee('Low Stock (<20): 2 items')
            ->assertViewHas('stockTypes', fn ($types) => $types->all() == ['3702 · COTTON' => 281, '1002 · COTTON' => 20, '4010 · COTTON' => 19, '2090 · COTTON' => 9]);
    }

    public function test_stock_by_type_is_empty_without_stock(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee('No stock data')->assertDontSee('Total Stock:');
    }

    public function test_buyers_after_the_fifth_are_counted_together(): void
    {
        foreach (range(1, 7) as $number) {
            $buyer = Party::create(['type' => 'Buyer', 'name' => "Buyer {$number}"]);
            BusinessEntry::create(['page' => 'sale-voucher', 'entry_date' => today(), 'description' => 'Sale', 'party_id' => $buyer->id, 'quantity' => 1, 'amount' => $number * 100, 'confirmed_at' => now()]);
        }

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('topBuyers', fn ($buyers) => $buyers->pluck('total')->all() == [700, 600, 500, 400, 300])
            ->assertViewHas('otherBuyers', ['count' => 2, 'total' => 300.0]);
    }
}
