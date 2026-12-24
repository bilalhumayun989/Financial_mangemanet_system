<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\YarnQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YarnQualityCatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_yarn_sku_page_is_linked_below_chart_of_accounts(): void
    {
        $response = $this->get(route('yarn-qualities.index'));

        $response->assertOk()
            ->assertSee('Yarn Quality / SKU')
            ->assertSee('Saved Yarn Qualities');
        $dashboard = $this->get(route('dashboard'))->assertOk()->getContent();
        $chartPosition = strpos($dashboard, 'Chart of A/C');
        $skuPosition = strpos($dashboard, 'Yarn Quality / SKU');

        $this->assertNotFalse($chartPosition);
        $this->assertNotFalse($skuPosition);
        $this->assertGreaterThan($chartPosition, $skuPosition);
    }

    public function test_new_yarn_quality_and_sku_are_saved_from_catalog_page(): void
    {
        $response = $this->post(route('yarn-qualities.store'), [
            'name' => '30/1 Cotton',
            'sku' => '1001',
        ]);

        $response->assertRedirect(route('yarn-qualities.index'));
        $this->assertDatabaseHas('yarn_qualities', [
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => '1001',
        ]);
    }

    public function test_catalog_rejects_a_sku_that_is_not_four_digits(): void
    {
        $this->post(route('yarn-qualities.store'), [
            'name' => '30/1 Cotton',
            'sku' => 'COT-30-001',
        ])->assertSessionHasErrors('sku');

        $this->assertDatabaseCount('yarn_qualities', 0);
    }

    public function test_catalog_rejects_duplicate_quality_names_and_skus(): void
    {
        YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => '1001',
            'is_active' => true,
        ]);

        $this->post(route('yarn-qualities.store'), [
            'name' => '30/1 COTTON',
            'sku' => '1002',
        ])->assertSessionHasErrors('name_key');

        $this->post(route('yarn-qualities.store'), [
            'name' => '40/1 Cotton',
            'sku' => 'cot-30-001',
        ])->assertSessionHasErrors('sku');

        $this->assertDatabaseCount('yarn_qualities', 1);
    }

    public function test_editing_catalog_pair_updates_linked_vouchers_and_contracts(): void
    {
        $quality = YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => '1001',
            'is_active' => true,
        ]);
        BusinessEntry::query()->create([
            'page' => 'purchase-voucher',
            'entry_date' => '2026-12-23',
            'description' => 'Cotton stock receipt',
            'yarn_type' => '30/1 Cotton',
            'quality_code' => '1001',
        ]);

        $response = $this->put(route('yarn-qualities.update', $quality), [
            'name' => '30/1 Combed Cotton',
            'sku' => '1003',
        ]);

        $response->assertRedirect(route('yarn-qualities.index'));
        $this->assertDatabaseHas('yarn_qualities', [
            'id' => $quality->id,
            'name' => '30/1 Combed Cotton',
            'sku' => '1003',
        ]);
        $this->assertDatabaseHas('business_entries', [
            'quality_code' => '1003',
            'yarn_type' => '30/1 Combed Cotton',
        ]);
    }
}
