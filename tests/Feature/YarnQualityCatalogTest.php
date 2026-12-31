<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\Party;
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
            'quality_code' => '1001',
        ]);

        $response->assertRedirect(route('business.page', 'stock-inventory'));
        $this->assertDatabaseHas('yarn_qualities', [
            'name' => '30/1 Cotton',
            'sku' => '1001',
        ]);
        $this->assertDatabaseHas('business_entries', [
            'yarn_type' => '30/1 Cotton',
            'quality_code' => '1001',
        ]);
    }

    public function test_existing_sku_fills_the_quality_name_when_saving_an_entry(): void
    {
        YarnQuality::query()->create([
            'name' => '40/1 Cotton',
            'name_key' => '40/1 cotton',
            'sku' => '1003',
            'is_active' => true,
        ]);

        $response = $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'quality_code' => '1003',
        ]);

        $response->assertRedirect(route('business.page', 'stock-inventory'));
        $this->assertSame('40/1 Cotton', BusinessEntry::query()->sole()->yarn_type);
        $this->assertSame('1003', BusinessEntry::query()->sole()->quality_code);
    }

    public function test_duplicate_quality_names_and_skus_are_rejected(): void
    {
        YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => '1001',
            'is_active' => true,
        ]);

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Duplicate name',
            'yarn_type' => '30/1 Cotton',
            'quality_code' => '1002',
        ])->assertSessionHasErrors('quality_code');

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Duplicate SKU',
            'yarn_type' => '40/1 Cotton',
            'quality_code' => '1001',
        ])->assertSessionHasErrors('quality_code');

        $this->assertDatabaseCount('yarn_qualities', 1);
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_existing_quality_name_fetches_its_sku_ignoring_case_and_extra_spaces(): void
    {
        YarnQuality::query()->create([
            'name' => '30/1 Cotton',
            'name_key' => '30/1 cotton',
            'sku' => '1001',
            'is_active' => true,
        ]);

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '  30/1   COTTON ',
        ])->assertRedirect(route('business.page', 'stock-inventory'));

        $entry = BusinessEntry::query()->sole();
        $this->assertSame('30/1 Cotton', $entry->yarn_type);
        $this->assertSame('1001', $entry->quality_code);
        $this->assertDatabaseCount('yarn_qualities', 1);
    }

    public function test_a_quality_is_added_from_the_popup_of_a_voucher_page(): void
    {
        $this->get(route('business.page', 'sale-voucher'))->assertOk()->assertSee('id="yqa-dialog"', false);
        $this->postJson(route('yarn-qualities.store'), ['name' => ' 24/1  Carded ', 'sku' => '1005'])
            ->assertCreated()->assertExactJson(['quality' => ['sku' => '1005', 'name' => '24/1 Carded']]);
        $this->postJson(route('yarn-qualities.store'), ['name' => '24/1 carded', 'sku' => '1006'])
            ->assertJsonValidationErrors(['name_key' => 'This yarn quality is already saved.']);
        $this->postJson(route('yarn-qualities.store'), ['name' => 'Other', 'sku' => '1005'])
            ->assertJsonValidationErrors(['sku' => 'This SKU already belongs to another yarn quality.']);
        $this->assertDatabaseCount('yarn_qualities', 1);
    }

    public function test_the_yarn_page_fills_the_next_free_sku_and_refuses_a_used_one(): void
    {
        foreach (['1000' => '20/1 Cotton', '1001' => '30/1 Cotton'] as $sku => $name) {
            YarnQuality::query()->create(['name' => $name, 'name_key' => mb_strtolower($name), 'sku' => (string) $sku, 'is_active' => true]);
        }

        $this->get(route('yarn-qualities.index'))->assertOk()->assertViewHas('nextSku', '1002');

        $this->post(route('yarn-qualities.store'), ['name' => '40/1 Cotton', 'sku' => '1001'])->assertSessionHasErrors('sku');
        $this->assertDatabaseCount('yarn_qualities', 2);

        $this->post(route('yarn-qualities.store'), ['name' => '40/1 Cotton', 'sku' => '1005'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('yarn_qualities', ['name' => '40/1 Cotton', 'sku' => '1005']);
    }

    public function test_new_quality_name_without_sku_takes_the_first_free_sku_from_1000(): void
    {
        foreach (['1000', '1001', '1003', '3901'] as $usedSku) {
            YarnQuality::query()->create(['name' => 'Quality '.$usedSku, 'name_key' => 'quality '.$usedSku, 'sku' => $usedSku, 'is_active' => true]);
        }

        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '20/1  Polyester',
        ])->assertRedirect(route('business.page', 'stock-inventory'));

        $this->assertDatabaseHas('yarn_qualities', ['name' => '20/1 Polyester', 'sku' => '1002']);
        $this->assertDatabaseHas('business_entries', ['yarn_type' => '20/1 Polyester', 'quality_code' => '1002']);

        $supplier = Party::create(['type' => 'Supplier', 'name' => 'Yarn Supplier']);
        foreach (['Typed Yarn' => ['2500', '2500'], 'Next Yarn' => [null, '1004']] as $name => [$typedSku, $savedSku]) {
            $this->post(route('business.store', 'purchase-voucher'), [
                'entry_date' => '2026-12-23', 'party_id' => $supplier->id, 'yarn_type' => $name, 'quality_code' => $typedSku, 'quantity' => 5, 'unit_price' => 100,
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('business_entries', ['page' => 'purchase-voucher', 'yarn_type' => $name, 'quality_code' => $savedSku]);
        }
    }

    public function test_yarn_sku_must_be_exactly_four_digits(): void
    {
        $this->post(route('business.store', 'stock-inventory'), [
            'entry_date' => '2026-12-23',
            'description' => 'Yarn stock receipt',
            'yarn_type' => '30/1 Cotton',
            'quality_code' => 'COT-30-001',
        ])->assertSessionHasErrors('quality_code');

        $this->assertDatabaseCount('yarn_qualities', 0);
        $this->assertDatabaseCount('business_entries', 0);
    }

    public function test_business_forms_share_quality_names_and_sku_choices(): void
    {
        YarnQuality::query()->create([
            'name' => '52/1 Cotton',
            'name_key' => '52/1 cotton',
            'sku' => '1004',
            'is_active' => true,
        ]);

        foreach (['sale-voucher', 'purchase-voucher', 'sale-contract', 'purchase-contract', 'stock-inventory'] as $page) {
            $response = $this->get(route('business.page', $page));

            $response->assertOk();
            $response->assertSee('data-yarn-quality-name', false);
            $response->assertSee('data-yarn-quality-sku', false);
            $response->assertSee('1004', false);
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
            'quality_code' => '1005',
            'quantity' => 4,
            'unit_price' => 100,
            'amount' => 400,
        ]);

        $response = $this->get(route('accounts.report', ['report' => 'stock-report', 'preview' => 1, 'up_to' => '2026-12-23']));

        $response->assertOk();
        $response->assertSee('Yarn SKU');
        $response->assertSee('1005');
        $response->assertSee('60/1 Cotton');
    }
}
