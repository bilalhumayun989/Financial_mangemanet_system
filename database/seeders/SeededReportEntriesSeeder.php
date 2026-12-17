<?php

namespace Database\Seeders;

use App\Models\BusinessEntry;
use Illuminate\Database\Seeder;

class SeededReportEntriesSeeder extends Seeder
{
    public function run(): void
    {
        $buyers=\App\Models\Party::where('account_code','like','DEMO-B-%')->orderBy('id')->get()->values();
        $brokers=\App\Models\Party::where('account_code','like','DEMO-R-%')->orderBy('id')->get()->values();
        $suppliers=\App\Models\Party::where('account_code','like','DEMO-S-%')->orderBy('id')->get()->values();
        $qualities=[['3786','12/ S ULFAT',40],['3702','20/ P MANOWAL',52],['3790','20/ S STAPLE AJ SLUB',48],['3560','30/ S BHIMRA',36],['3601','60/ S AJ',30],['3501','80/ S VICHAO',24],['3655','40/ S ALNASIR',42],['3720','52/ S PANDA',50]];
        $base=now()->startOfMonth();
        $make=function(string $page,string $ref,int $day,?int $partyId,?int $brokerId,string $type,string $description,?string $quality,?array $q,float $amount,array $extra=[])use($base){
            BusinessEntry::firstOrCreate(['page'=>$page,'reference'=>$ref],array_merge([
                'entry_date'=>$base->copy()->addDays($day)->toDateString(),'party_id'=>$partyId,'broker_id'=>$brokerId,'reference'=>$ref,
                'entry_type'=>$type,'description'=>$description,'yarn_type'=>$quality,'quality_code'=>$q[0]??null,
                'quantity'=>$q[1]??null,'unit_price'=>$q[2]??null,'amount'=>$amount,'posted'=>true,
                'notes'=>'Seeded report record for realistic report preview.',
            ],$extra));
        };

        // Ten supplier receipts provide opening stock and recent inventory movement.
        for($i=0;$i<10;$i++){
            $q=$qualities[$i%count($qualities)];$qty=20+(($i*13)%45);$rate=$q[2]*1000+($i%4)*300;
            $ref='DEMO-INV-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
            $make('purchase-voucher',$ref,4+$i*9,$suppliers[$i%$suppliers->count()]->id,null,'Inward',$q[1].' stock receipt',$q[1],[$q[0],$qty,$rate],round($qty*$rate,2),['voucher_number'=>$ref]);
        }

        // 15 additional commercial transactions to populate a useful day book.
        for($i=0;$i<15;$i++){
            $q=$qualities[$i%count($qualities)];$buyer=$buyers[$i%$buyers->count()];$broker=$brokers[$i%$brokers->count()];
            $page=$i%2===0?'cash-detail':'journal-voucher';
            $amount=24500+($i*11750);$ref='DEMO-DAY-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
            $make($page,$ref,2+$i*7,$buyer->id,$broker->id,'Cash In',$q[1].' trade settlement',$q[1],null,$amount,[
                'voucher_number'=>'DEMO-DB-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),
                'quantity'=>null,'amount'=>$amount,'lifted'=>true,
            ]);
        }

        // 17 payment entries dedicated to the broker statements and monthly brokerage report.
        for($i=0;$i<17;$i++){
            $broker=$brokers[$i%$brokers->count()];$amount=18000+(($i*6900)%63000);$ref='DEMO-BP-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
            $make('cash-payment',$ref,10+$i*6,$broker->id,null,'Cash Out','Brokerage payment',$qualities[$i%count($qualities)][1],null,$amount,[
                'voucher_number'=>$ref,'booking_ref'=>'Brokerage settlement '.($i+1),
            ]);
        }

        // Ten additional receipts and three supplier contracts.
        for($i=0;$i<10;$i++){
            $q=$qualities[$i%count($qualities)];$supplier=$suppliers[$i%$suppliers->count()];$qty=25+(($i*9)%38);$rate=$q[2]*1000+($i%3)*325;$ref='DEMO-PV-REPORT-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
            $make('purchase-voucher',$ref,9+$i*8,$supplier->id,null,'Inward',$q[1].' received yarn',$q[1],[$q[0],$qty,$rate],round($qty*$rate,2),['voucher_number'=>$ref,'inventory_number'=>'INV-DEMO-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT)]);
        }
        for($i=0;$i<3;$i++){
            $q=$qualities[$i+2];$supplier=$suppliers[$i];$ref='DEMO-PC-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);$qty=90+$i*20;$rate=$q[2]*1000;
            $make('purchase-contract',$ref,3+$i*25,$supplier->id,$brokers[$i%$brokers->count()]->id,'Contract',$q[1].' supply contract',$q[1],[$q[0],$qty,$rate],round($qty*$rate,2),['contract_number'=>$ref,'due_date'=>$base->copy()->addDays(50+$i*20)->toDateString()]);
        }

        // Supporting account entries across active screens.
        $utilities=[['cash-detail',5,'Cash Out','Bank transfer, freight and handling'],['capital-tracking',5,'Capital','Owner capital movement'],['drawings',5,'Drawing','Owner drawings']];
        $cursor=0;
        foreach($utilities as [$page,$count,$type,$description])for($n=0;$n<$count;$n++){
            $ref='DEMO-UTIL-'.strtoupper($page).'-'.str_pad((string)($cursor+1),4,'0',STR_PAD_LEFT);$buyer=$buyers[$cursor%$buyers->count()];$q=$qualities[$cursor%count($qualities)];
            $amount=52000+($cursor*8300);
            $make($page,$ref,1+$cursor*4,$buyer->id,null,$type,$description,$q[1],null,$amount);$cursor++;
        }
    }
}



