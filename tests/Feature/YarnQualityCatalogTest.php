<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\YarnQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YarnQualityCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_yarn_quality_is_saved_with_one_sku(): void
    {
        $response = $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '30/1 Cotton',
            'quality_code' => 'COT-30-001',
        ]);

        $response->assertRedirect(route('business.page', 'stock-inventory'));
        $this->assertDatabaseHas('yarn_qualities', [
            'name' => '30/1 Cotton',
            'sku' => 'COT-30-001',
        ]);
        $this->assertDatabaseHas('business_entries', [
            'yarn_type' => '30/1 Cotton',
            'quality_code' => 'COT-30-001',
        ]);
    }

    public function test_existing_sku_fills_the_quality_name_when_saving_an_entry(): void
    {
        YarnQuality::query()->create([
            'name' => '40/1 Cotton',
            'name_key' => '40/1 cotton',
            'sku' => 'COT-40-001',
            'is_active' => true,
        ]);

        $response = $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'quality_code' => 'cot-40-001',
        ]);

        $response->assertRedirect(route('business.page', 'stock-inventory'));
        $this->assertSame('40/1 Cotton', BusinessEntry::query()->sole()->yarn_type);
        $this->assertSame('COT-40-001', BusinessEntry::query()->sole()->quality_code);
    }

    public function test_duplicate_quality_names_and_skus_are_rejected(): void
    {
        YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => 'COT-30-001',
            'is_active' => true,
        ]);

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Duplicate name',
            'yarn_type' => '30/1 Cotton',
            'quality_code' => 'COT-30-002',
        ])->assertSessionHasErrors('quality_code');

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Duplicate SKU',
            'yarn_type' => '40/1 Cotton',
            'quality_code' => 'COT-30-001',
        ])->assertSessionHasErrors('quality_code');

        $this->assertDatabaseCount('yarn_qualities', 1);
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_existing_quality_name_fetches_its_sku_ignoring_case_and_extra_spaces(): void
    {
        YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => 'COT-30-001',
            'is_active' => true,
        ]);

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '  30/1   COTTON ',
        ])->assertRedirect(route('business.page', 'stock-inventory'));

        $entry = BusinessEntry::query()->sole();
        $this->assertSame('30/1 Cotton', $entry->yarn_type);
        $this->assertSame('COT-30-001', $entry->quality_code);
        $this->assertDatabaseCount('yarn_qualities', 1);
    }

    public function test_new_quality_name_without_sku_creates_the_next_sku_automatically(): void
    {
        YarnQuality::query()->create([
            'name' => 'Old Quality',
            'name_key' => 'old quality',
            'sku' => 'YRN-000007',
            'is_active' => true,
        ]);

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '20/1  Polyester',
        ])->assertRedirect(route('business.page', 'stock-inventory'));

        $this->assertDatabaseHas('yarn_qualities', ['name' => '20/1 Polyester', 'sku' => 'YRN-000008']);
        $this->assertDatabaseHas('business_entries', ['yarn_type' => '20/1 Polyester', 'quality_code' => 'YRN-000008']);
    }

    public function test_business_forms_share_quality_names_and_sku_choices(): void
    {
        YarnQuality::query()->create([
            'name' => '52/1 Cotton',
            'name_key' => '52/1 cotton',
            'sku' => 'COT-52-001',
            'is_active' => true,
        ]);

        foreach (['sale-voucher', 'purchase-voucher', 'sale-contract', 'purchase-contract', 'stock-inventory'] as $page) {
            $response = $this->get(route('business.page', $page));

            $response->assertOk();
            $response->assertSee('data-yarn-quality-name', false);
            $response->assertSee('data-yarn-quality-sku', false);
            $response->assertSee('COT-52-001', false);
            $response->assertSee('52/1 Cotton', false);
        }
    }

    public function test_stock_report_displays_the_yarn_sku_with_its_quality(): void
    {
        BusinessEntry::query()->create([
            'page' => 'purchase-voucher',
            'entry_date' => '2026-12-23',
            'description' => 'Yarn purchase',
            'yarn_type' => '60/1 Cotton',
            'quality_code' => 'COT-60-001',
            'quantity' => 4,
            'unit_price' => 100,
            'amount' => 400,
        ]);

        $response = $this->get(route('accounts.report', ['report' => 'stock-report', 'preview' => 1, 'up_to' => '2026-12-23']));

        $response->assertOk();
        $response->assertSee('Yarn SKU');
        $response->assertSee('COT-60-001');
        $response->assertSee('60/1 Cotton');
    }
}
