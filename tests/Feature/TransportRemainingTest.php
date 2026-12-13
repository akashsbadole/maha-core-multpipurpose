<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Transport\Models\Trip;
use App\Transport\Models\Vehicle;
use App\Transport\Services\LrService;
use App\Transport\Services\TripService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransportRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Trans', 'slug' => 'trans-r', 'business_type' => 'transport']);
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_eway_bill_no_stored_and_pod_upload_private(): void
    {
        Storage::fake('local');
        $party = Party::create(['name' => 'Consignor', 'phone' => '9822012345']);
        $lr = app(LrService::class)->create([
            'lr_date' => today()->toDateString(), 'consignor_party_id' => $party->id,
            'consignee_name' => 'Receiver', 'from_place' => 'Pune', 'to_place' => 'Mumbai',
            'goods_desc' => 'Boxes', 'packages' => 5, 'weight_kg' => 100,
            'freight_rupees' => 1000, 'freight_type' => 'to_be_billed',
            'eway_bill_no' => 'EWB123456789012',
        ]);
        $this->assertSame('EWB123456789012', $lr->eway_bill_no);

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001800', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->post(route('transport.lrs.pod', $lr), [
            'pod_photo' => UploadedFile::fake()->image('pod.jpg'),
        ])->assertRedirect();
        $this->assertNotEmpty($lr->fresh()->pod_photo_path);
        $this->actingAs($owner)->get(route('transport.lrs.pod.download', $lr))->assertOk();
        $this->actingAs($owner)->get(route('transport.lrs.show', $lr))->assertOk()->assertSee('EWB123456789012');
    }

    public function test_mileage_and_maintenance_log(): void
    {
        $vehicle = Vehicle::create(['registration' => 'MH12AB1234']);
        $trip = Trip::create([
            'vehicle_id' => $vehicle->id, 'started_on' => today()->toDateString(),
            'status' => 'completed', 'distance_km' => 250, 'fuel_litres' => 50,
        ]);
        $this->assertSame(5.0, app(TripService::class)->mileage($trip));
        $profit = app(TripService::class)->profit($trip);
        $this->assertSame(5.0, $profit['mileage_kmpl']);

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001801', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('transport.maintenance.index'))->assertOk();
        $this->actingAs($owner)->post(route('transport.maintenance.store'), [
            'vehicle_id' => $vehicle->id, 'on_date' => today()->toDateString(),
            'kind' => 'tyre', 'label' => 'Front tyres replaced', 'cost' => 12000,
        ])->assertRedirect();
        $this->assertSame(1, \App\Transport\Models\VehicleMaintenance::count());
    }
}
