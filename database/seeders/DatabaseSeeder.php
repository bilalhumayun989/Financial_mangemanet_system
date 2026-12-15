<?php

namespace Database\Seeders;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Seed a repeatable, clearly named yarn-trading dataset without clearing existing data. */
    public function run(): void
    {
        DB::transaction(function (): void {
            $buyers = $this->parties('Buyer', 'DEMO-B', [
                ['Faisal Textile Mills', 'Faisalabad'], ['Yasir Yarn Market', 'Lahore'], ['Gujranwala Weaving Unit', 'Gujranwala'],
                ['Babar Fabrics', 'Karachi'], ['Muda Sir Bawa Textiles', 'Multan'], ['Danish Small State Mills', 'Sialkot'],
                ['Ahmad Mukhi Spinners', 'Faisalabad'], ['Yousaf Khadar Fabrics', 'Lahore'], ['Hassan Cotton Works', 'Gujranwala'],
                ['Naveed Manawar Textiles', 'Karachi'], ['Gulzar Ahmed Weaving', 'Multan'], ['Umer Usman Traders', 'Sialkot'],
            ]);
            $suppliers = $this->parties('Supplier', 'DEMO-S', [
                ['Indus Cotton Spinners', 'Faisalabad'], ['Chenab Yarn Industries', 'Multan'], ['Pak Fiber Mills', 'Karachi'],
                ['Al Noor Cotton Traders', 'Lahore'], ['Sutlej Spinning Company', 'Bahawalpur'], ['Prime Yarn Supply', 'Gujranwala'],
            ]);
            $brokers = $this->parties('Broker', 'DEMO-R', [
                ['Nill Brokerage House', 'Faisalabad'], ['Yasir Samee Brokerage', 'Lahore'], ['Haseeb Commission Agents', 'Gujranwala'],
                ['Ahsan Yarn Broker', 'Karachi'], ['Nill Brothers Agency', 'Multan'],
            ]);

            $qualities = [
                ['3786','12/ S ULFAT',40], ['3702','20/ P MANOWAL',52], ['3790','20/ S STAPLE AJ SLUB',48],
                ['3560','30/ S BHIMRA',36], ['3601','60/ S AJ',30], ['3501','80/ S VICHAO',24],
                ['3655','40/ S ALNASIR',42], ['3720','52/ S PANDA',50], ['3814','60/ S CRESCENT',28],
                ['3892','60/ S GULIAR KHAN',32], ['3901','80/ S SILVER RING',26], ['3754','54/ S AJ CC',44],
            ];
            $date = now()->startOfMonth();
            $contracts = [];

            // Ten sale contracts, each linked to a unique buyer and quality.
            for ($i=0; $i<10; $i++) {
                $buyer=$buyers[$i % count($buyers)]; $broker=$brokers[$i % count($brokers)]; $quality=$qualities[$i % count($qualities)];
                $contractNo='DEMO-SC-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
                $qty=35 + (($i*7)%46); $rate=$quality[2]*1000 + (($i%4)*450);
                $contracts[$i]=BusinessEntry::firstOrCreate(['page'=>'sale-contract','contract_number'=>$contractNo], [
                    'entry_date'=>$date->copy()->addDays($i*3)->toDateString(),'due_date'=>$date->copy()->addDays($i*3+35)->toDateString(),
                    'reference'=>'DEMO-BOOK-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'party_id'=>$buyer->id,'broker_id'=>$broker->id,
                    'entry_type'=>'Contract','description'=>$quality[1].' contract','yarn_type'=>$quality[1],'quality_code'=>$quality[0],
                    'quantity'=>$qty,'unit_price'=>$rate,'amount'=>round($qty*$rate,2),'brokerage'=>35 + ($i%4)*10,
                    'delivery_schedule'=>'Two scheduled deliveries','payment_terms'=>'30 days','posted'=>true,
                ]);
            }

            // Seventeen purchase vouchers with plausible supplier invoices.
            for ($i=0; $i<17; $i++) {
                $supplier=$suppliers[$i%count($suppliers)]; $quality=$qualities[($i*5)%count($qualities)];
                $qty=18+(($i*11)%58); $rate=$quality[2]*1000+(($i%5)*375); $amount=round($qty*$rate,2);
                $voucher='DEMO-PV-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT); $entryDate=$date->copy()->addDays($i*4);
                BusinessEntry::firstOrCreate(['page'=>'purchase-voucher','voucher_number'=>$voucher], [
                    'entry_date'=>$entryDate->toDateString(),'due_date'=>$entryDate->copy()->addDays(30)->toDateString(),
                    'reference'=>$voucher,'party_id'=>$supplier->id,'entry_type'=>$i%5===0?'Credit Slip':'Inward',
                    'description'=>$quality[1].' supplier invoice','yarn_type'=>$quality[1],'quality_code'=>$quality[0],
                    'quantity'=>$qty,'unit_price'=>$rate,'amount'=>$amount,'sales_tax'=>0,'tax_percent'=>0,
                    'inventory_number'=>'INV-'.str_pad((string)(4200+$i),5,'0',STR_PAD_LEFT),
                    'invoice_name'=>$supplier->name,'remarks'=>'Seeded supplier invoice with receiving record.','posted'=>true,
                ]);
            }

            // Twenty-three outward vouchers (delivery orders) linked to contracts.
            for ($i=0; $i<23; $i++) {
                $contractIndex=$i%10; $contract=$contracts[$contractIndex]; $buyer=$buyers[$contractIndex%count($buyers)];
                $broker=$brokers[$contractIndex%count($brokers)]; $quality=$qualities[$contractIndex%count($qualities)];
                $qty=min(8+(($i*7)%15),max(1,(int)$contract->quantity-($i%2?10:0)));
                $rate=(float)$contract->unit_price + (($i%3)*250); $amount=round($qty*$rate,2);
                $voucher='DEMO-SV-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT); $do='DEMO-DO-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
                $entryDate=$date->copy()->addDays(12+$i*3);
                BusinessEntry::firstOrCreate(['page'=>'sale-voucher','voucher_number'=>$voucher], [
                    'entry_date'=>$entryDate->toDateString(),'due_date'=>$entryDate->copy()->addDays(30)->toDateString(),
                    'reference'=>$do,'party_id'=>$buyer->id,'broker_id'=>$broker->id,'entry_type'=>'Outward',
                    'description'=>$quality[1].' delivery order','yarn_type'=>$quality[1],'quality_code'=>$quality[0],
                    'quantity'=>$qty,'unit_price'=>$rate,'amount'=>$amount,'tax_percent'=>0,'sales_tax'=>0,
                    'contract_number'=>$contract->contract_number,'delivery_order_number'=>$do,
                    'line_narration'=>$quality[1].' '.$qty.' bags','lifted'=>$i%4===0,'posted'=>true,
                ]);
            }

            // Ten receipts applied to buyer ledgers; seventeen supplier/broker payments.
            for ($i=0; $i<10; $i++) {
                $buyer=$buyers[$i%count($buyers)]; $amount=125000+(($i*37900)%350000);
                $this->voucherLine('cash-receipt','DEMO-CR-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),$date->copy()->addDays(18+$i*8),$buyer,$amount,'Cash In','Buyer collection');
            }
            for ($i=0; $i<17; $i++) {
                $party=$i%4===0?$brokers[intdiv($i,4)%count($brokers)]:$suppliers[$i%count($suppliers)];
                $amount=65000+(($i*28100)%285000);
                $this->voucherLine('cash-payment','DEMO-CP-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),$date->copy()->addDays(20+$i*6),$party,$amount,'Cash Out',$party->type==='Broker'?'Brokerage payment':'Supplier payment');
            }

            // Fifteen operational entries shared by cash detail, capital, drawings, bags, and journals.
            $other=[
                ['cash-detail',3,'Cash In','Counter cash received',null,0],['cash-detail',3,'Cash Out','Bank charges and loading',null,0],
                ['capital-tracking',2,'Capital','Owner capital introduced',null,1850000],['drawings',2,'Drawing','Owner drawings',null,145000],
                ['bags-purchase',3,'Inward','Packing bags received','Packing bags',0],['bags-sale',2,'Outward','Packing bags issued','Packing bags',0],
                ['purchase-order',2,'Order','Cotton yarn purchase order','30/ S BHIMRA',0],['sales-order',2,'Order','Yarn customer order','52/ S PANDA',0],
                ['purchase-contract',1,'Contract','Supplier cotton yarn contract','40/ S ALNASIR',0],['journal-voucher',1,'Journal','Monthly freight accrual',null,0],
            ];
            foreach ($other as $index=>[$page,$count,$type,$description,$yarn,$fixedAmount]) {
                for($n=0;$n<$count;$n++) {
                    $i=$index*3+$n; $party=$page==='purchase-order'||$page==='purchase-contract'?$suppliers[$n%count($suppliers)]:$buyers[$n%count($buyers)];
                    $qty=$page==='bags-purchase'||$page==='bags-sale'?200+($i*25):($page==='purchase-order'||$page==='sales-order'?40+($i*5):null);
                    $price=$qty?($page==='bags-purchase'||$page==='bags-sale'?65:58000+($i*750)):null;
                    $amount=$fixedAmount?:($qty?round($qty*$price,2):($page==='cash-detail'?48000+($i*15500):($page==='journal-voucher'?32500:0)));
                    $ref='DEMO-'.strtoupper(Str::slug($page)).'-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
                    BusinessEntry::firstOrCreate(['page'=>$page,'reference'=>$ref], [
                        'entry_date'=>$date->copy()->addDays($i*4)->toDateString(),'party_id'=>$party->id,'reference'=>$ref,
                        'entry_type'=>$type,'description'=>$description,'yarn_type'=>$yarn,'quantity'=>$qty,'unit_price'=>$price,'amount'=>$amount,
                        'lifted'=>$page==='sales-order'?false:true,'posted'=>true,'notes'=>'Seeded operational entry for reporting and workflow review.',
                        'voucher_number'=>in_array($page,['cash-detail','journal-voucher'],true)?$ref:null,
                    ]);
                }
            }

        });

        $this->call(SeededReportEntriesSeeder::class);
        $this->call(SeededPageCoverageSeeder::class);
    }

    /** @param array<int,array{0:string,1:string}> $names @return array<int,Party> */
    private function parties(string $type,string $prefix,array $names): array
    {
        $result=[];
        foreach($names as $index=>[$name,$city]) {
            $code=$prefix.'-'.str_pad((string)($index+1),3,'0',STR_PAD_LEFT);
            $result[]=Party::firstOrCreate(['account_code'=>$code], [
                'type'=>$type,'name'=>$name.' (Seed)'.' - '.$code,'phone'=>'+92 3'.str_pad((string)(100000000+$index*71319),9,'0',STR_PAD_LEFT),
                'address'=>'Industrial Estate, '.$city,'city'=>$city,'opening_balance'=>($type==='Buyer'?125000:($type==='Supplier'?-95000:0))+($index*12500),
                'notes'=>'Seed dataset account ('.$code.').',
            ]);
        }
        return $result;
    }

    private function voucherLine(string $page,string $number,\Illuminate\Support\Carbon $date,Party $party,float $amount,string $type,string $description): void
    {
        BusinessEntry::firstOrCreate(['page'=>$page,'voucher_number'=>$number], [
            'entry_date'=>$date->toDateString(),'reference'=>$number,'party_id'=>$party->id,'entry_type'=>$type,
            'description'=>$description,'amount'=>$amount,'posted'=>true,'notes'=>'Seeded voucher for workflow/report preview.',
        ]);
    }
}
