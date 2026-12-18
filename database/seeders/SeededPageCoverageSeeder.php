<?php

namespace Database\Seeders;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SeededPageCoverageSeeder extends Seeder
{
    public function run(): void
    {
        $buyers = Party::where('account_code', 'like', 'DEMO-B-%')->orderBy('id')->get()->values();
        $suppliers = Party::where('account_code', 'like', 'DEMO-S-%')->orderBy('id')->get()->values();
        $brokers = Party::where('account_code', 'like', 'DEMO-R-%')->orderBy('id')->get()->values();
        if ($buyers->isEmpty() || $suppliers->isEmpty() || $brokers->isEmpty()) {
            return;
        }
        $targetCounts = ['cash-detail' => 15, 'capital-tracking' => 10, 'drawings' => 10, 'journal-voucher' => 10, 'purchase-contract' => 10];
        $qualities = [['3786', '12/ S ULFAT', 40000], ['3702', '20/ P MANOWAL', 52000], ['3790', '20/ S STAPLE AJ SLUB', 48000], ['3560', '30/ S BHIMRA', 36000], ['3601', '60/ S AJ', 30000], ['3501', '80/ S VICHAO', 24000], ['3655', '40/ S ALNASIR', 42000], ['3720', '52/ S PANDA', 50000]];
        $date = now()->startOfMonth();
        foreach ($targetCounts as $page => $target) {
            $existing = BusinessEntry::where('page', $page)->where('reference', 'like', 'DEMO-%')->count();
            for ($i = $existing; $i < $target; $i++) {
                $buyer = $buyers[$i % $buyers->count()];
                $supplier = $suppliers[$i % $suppliers->count()];
                $broker = $brokers[$i % $brokers->count()];
                $quality = $qualities[$i % count($qualities)];
                $isPurchase = $page === 'purchase-contract';
                $isBags = false;
                $party = $isPurchase ? $supplier : $buyer;
                $quantity = $page === 'purchase-contract' ? 25 + ($i * 3) : null;
                $price = $quantity ? ($isBags ? 65 : $quality[2] + ($i % 4) * 250) : null;
                $amount = $quantity ? (float) $quantity * (float) $price : ($page === 'capital-tracking' ? 375000 : ($page === 'drawings' ? 27500 : ($page === 'journal-voucher' ? 42000 : 36000 + ($i * 4200))));
                $reference = 'DEMO-COVER-'.strtoupper($page).'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
                $data = [
                    'entry_date' => $date->copy()->addDays(($i * 5) % 160)->toDateString(), 'party_id' => $party->id,
                    'broker_id' => $page === 'purchase-contract' ? $broker->id : null,
                    'reference' => $reference, 'voucher_number' => in_array($page, ['cash-detail', 'journal-voucher'], true) ? $reference : null,
                    'contract_number' => $page === 'purchase-contract' ? 'DEMO-PC-COVER-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT) : null,
                    'entry_type' => match ($page) {
                        'cash-detail' => 'Cash In','capital-tracking' => 'Capital','drawings' => 'Drawing','purchase-contract' => 'Contract','journal-voucher' => 'Journal',default => 'Entry'
                    },
                    'description' => match ($page) {
                        'cash-detail' => 'Customer counter receipt','capital-tracking' => 'Owner capital contribution','drawings' => 'Owner drawings','journal-voucher' => 'Period-end yarn trading journal','purchase-contract' => 'Supplier yarn contract',default => 'Yarn trading entry'
                    },
                    'yarn_type' => $isBags ? 'Packing bags' : $quality[1], 'quality_code' => $isBags ? 'BAG' : $quality[0],
                    'quantity' => $quantity, 'unit_price' => $price, 'amount' => round($amount, 2),
                    'due_date' => $date->copy()->addDays(($i * 5) % 160 + 30)->toDateString(), 'lifted' => true,
                    'posted' => true, 'notes' => 'Seed data for '.$page.'; clearly identified by DEMO reference.',
                ];
                BusinessEntry::firstOrCreate(['page' => $page, 'reference' => $reference], $data);
            }
        }

        // Keep existing generated data inside the dashboard's default Month range.
        // Group by reference so linked order/voucher rows retain the same transaction date.
        $today = now();
        $dayCount = max(1, $today->day);
        $references = BusinessEntry::where('reference', 'like', 'DEMO-%')->select('reference')->distinct()->orderBy('reference')->pluck('reference');
        foreach ($references as $index => $reference) {
            $newDate = $today->copy()->startOfMonth()->addDays(($index * 7) % $dayCount);
            $entries = BusinessEntry::where('reference', $reference)->where('reference', 'like', 'DEMO-%')->get();
            foreach ($entries as $entry) {
                $oldDate = Carbon::parse($entry->entry_date);
                $dueOffset = $entry->due_date ? $oldDate->diffInDays(Carbon::parse($entry->due_date), false) : null;
                $entry->entry_date = $newDate->toDateString();
                if ($dueOffset !== null) {
                    $entry->due_date = $newDate->copy()->addDays($dueOffset)->toDateString();
                }
                $entry->save();
            }
        }
    }
}
