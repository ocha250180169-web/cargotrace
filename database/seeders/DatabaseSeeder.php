<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\ShipmentException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email'=>'admin@cargotrace.test'],['name'=>'CargoTrace Admin','password'=>'password','role'=>'admin']);
        $operator = User::updateOrCreate(['email'=>'operator@cargotrace.test'],['name'=>'Logistics Operator','password'=>'password','role'=>'operator']);
        $customer = User::updateOrCreate(['email'=>'customer@cargotrace.test'],['name'=>'PT Maju Jaya','password'=>'password','role'=>'customer']);

        $carrier = Carrier::firstOrCreate(['code'=>'NEX'],['name'=>'Nexus Express','contact_email'=>'ops@nexus.test']);
        $globalCarrier = Carrier::firstOrCreate(['code'=>'GEX'],['name'=>'Global Express','contact_email'=>'network@globalexpress.test']);
        $jakarta = Location::firstOrCreate(['name'=>'Jakarta Port'],['city'=>'Jakarta','country'=>'Indonesia','latitude'=>-6.104,'longitude'=>106.880]);
        $singapore = Location::firstOrCreate(['name'=>'Singapore Port'],['city'=>'Singapore','country'=>'Singapore','latitude'=>1.264,'longitude'=>103.840]);
        $surabaya = Location::firstOrCreate(['name'=>'Surabaya Port'],['city'=>'Surabaya','country'=>'Indonesia','latitude'=>-7.200,'longitude'=>112.735]);
        $dubai = Location::firstOrCreate(['name'=>'Jebel Ali Port'],['city'=>'Dubai','country'=>'United Arab Emirates','latitude'=>24.985,'longitude'=>55.027]);
        $rotterdam = Location::firstOrCreate(['name'=>'Port of Rotterdam'],['city'=>'Rotterdam','country'=>'Netherlands','latitude'=>51.949,'longitude'=>4.145]);
        $losAngeles = Location::firstOrCreate(['name'=>'Port of Los Angeles'],['city'=>'Los Angeles','country'=>'United States','latitude'=>33.736,'longitude'=>-118.263]);

        $s1 = Shipment::firstOrCreate(['shipment_number'=>'CT20261110001'],[
            'customer_id'=>$customer->id,'carrier_id'=>$carrier->id,'origin_id'=>$jakarta->id,'destination_id'=>$singapore->id,
            'cargo_type'=>'Electronic Components','weight_kg'=>1200,'expected_departure'=>now()->subDays(2),
            'expected_arrival'=>now()->addDays(3),'current_status'=>'IN_TRANSIT'
        ]);
        TrackingEvent::firstOrCreate(['shipment_id'=>$s1->id,'status'=>'IN_TRANSIT'],[
            'event_time'=>now()->subHours(5),'location_id'=>$surabaya->id,'latitude'=>-7.200,'longitude'=>112.735,
            'description'=>'Shipment bergerak menuju pelabuhan tujuan.','created_by'=>$operator->id
        ]);
        ShipmentException::firstOrCreate(['shipment_id'=>$s1->id,'type'=>'PORT_CONGESTION'],[
            'severity'=>'LOW','status'=>'OPEN','description'=>'Contoh exception untuk demonstrasi.','detected_at'=>now()->subHours(2)
        ]);

        $globalShipment = Shipment::firstOrCreate(['shipment_number'=>'CTGLOBAL001'],[
            'customer_id'=>$customer->id,'carrier_id'=>$globalCarrier->id,'origin_id'=>$jakarta->id,'destination_id'=>$rotterdam->id,
            'cargo_type'=>'Industrial Machinery','weight_kg'=>8400,'volume_m3'=>38.500,
            'expected_departure'=>now()->subDays(3),'expected_arrival'=>now()->addDays(8),'current_status'=>'IN_TRANSIT'
        ]);
        TrackingEvent::firstOrCreate(['shipment_id'=>$globalShipment->id,'status'=>'IN_TRANSIT'],[
            'event_time'=>now()->subHours(4),'location_id'=>$dubai->id,'latitude'=>24.985,'longitude'=>55.027,
            'description'=>'Shipment departed the transshipment hub and is continuing to Europe.',
            'created_by'=>$operator->id,'estimated_arrival'=>now()->addDays(8)
        ]);

        Shipment::firstOrCreate(['shipment_number'=>'CTGLOBAL002'],[
            'customer_id'=>$customer->id,'carrier_id'=>$globalCarrier->id,'origin_id'=>$singapore->id,'destination_id'=>$losAngeles->id,
            'cargo_type'=>'Consumer Electronics','weight_kg'=>3100,'volume_m3'=>21.750,
            'expected_departure'=>now()->addDay(),'expected_arrival'=>now()->addDays(15),'current_status'=>'BOOKED'
        ]);
    }
}
