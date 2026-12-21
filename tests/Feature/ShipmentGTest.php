<?php

namespace Tests\Feature;

use App\Http\Middleware\RunScheduler;
use App\Models\ShipG;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ShipmentGTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_12_16_000001_create_shippmentg_table.php'))->up();
        (require database_path('migrations/2026_12_21_000001_add_customer_to_shippmentg_table.php'))->up();
        $this->withoutMiddleware(RunScheduler::class);
    }

    private function signIn(int $role): void
    {
        $user = new User(['name' => 'Test User', 'role' => $role, 'type' => '["SP"]']);
        $user->id = 1;
        $this->actingAs($user);
    }

    private function input(): array
    {
        return ['unicode' => 'HP00038095', 'pod' => 'VCR BC', 'spec' => 'NEXIUM STEEL', 'size' => '0.0580 x 45.250', 'heat_no' => 'SK19610', 'Attribute' => 'SOX26-26045-1', 'so' => 'CL001'];
    }

    private function excel(array $rows): UploadedFile
    {
        $file = UploadedFile::fake()->create('shipment.xlsx');
        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->fromArray($rows);
        (new Xlsx($sheet))->save($file->getRealPath());
        $sheet->disconnectWorksheets();
        return $file;
    }

    public function test_both_roles_can_create_and_view_a_shipment(): void
    {
        foreach (['admin' => 0, 'pegawai' => 1] as $role => $number) {
            $this->signIn($number);
            $this->get(route("Ship-Mark.$role.shipment-g-add"))->assertOk()->assertSee('Heat no');
            $this->post(route("Ship-Mark.$role.shipment-g-store"), $this->input())->assertSessionHasNoErrors();
            $item = ShipG::latest('id')->firstOrFail();
            $this->assertSame('SK19610', $item->getAttribute('heat no'));
            $this->get(route("Ship-Mark.$role.shipment-g-show", $item->id))->assertOk()->assertSee('HP00038095')->assertSee('SK19610');
        }
    }

    public function test_excel_headers_import_and_atomic_validation(): void
    {
        $this->signIn(0);
        $headers = ['unicode', 'pod', 'spec', 'size', 'heat no', 'Attribute', 'so'];
        $response = $this->get(route('Ship-Mark.admin.shipment-g-template'));
        $response->assertOk()->assertDownload('ShippmentG.xlsx');
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $this->assertSame([...$headers, 'customer'], $sheet->getActiveSheet()->rangeToArray('A1:H1')[0]);
        $sheet->disconnectWorksheets();
        $row = ['HP00038095', 'VCR BC', 'NEXIUM STEEL', 'SIZE', 'SK19610', 'SOX26-26045-1', 'CL001'];
        $this->post(route('Ship-Mark.admin.shipment-g-import'), ['file' => $this->excel([$headers, $row])])->assertSessionHasNoErrors();
        $this->assertSame('SK19610', ShipG::firstOrFail()->getAttribute('heat no'));
        $this->post(route('Ship-Mark.admin.shipment-g-import'), ['file' => $this->excel([$headers, $row, ['', 'POD', '', '', '', '', '']])])->assertSessionHasErrors('file');
        $this->assertSame(1, ShipG::count());
    }

    public function test_excel_customer_is_saved_and_printed_for_each_item(): void
    {
        $this->signIn(0);
        $headers = ['unicode', 'pod', 'spec', 'size', 'heat no', 'Attribute', 'so', 'customer'];
        $row = ['COIL-1', 'POD', 'SPEC', 'SIZE', 'HEAT', 'ATTR', 'SO-1', 'CUSTOMER SATU'];
        $other = ['COIL-2', 'POD', 'SPEC', 'SIZE', 'HEAT', 'ATTR2', 'SO-1', 'CUSTOMER DUA'];
        $this->post(route('Ship-Mark.admin.shipment-g-import'), ['file' => $this->excel([$headers, $row, $other])])->assertSessionHasNoErrors();
        $item = ShipG::where('unicode', 'COIL-1')->firstOrFail();
        $this->assertSame('CUSTOMER SATU', $item->customer);
        $this->get(route('Ship-Mark.admin.shipment-g-print', $item->id))->assertOk()->assertSee('CUSTOMER SATU')->assertSee('CUSTOMER DUA');
        $this->get(route('Ship-Mark.admin.shipment-g-printone', $item->id))->assertOk()->assertSee('CUSTOMER SATU')->assertDontSee('CUSTOMER DUA');
    }

    public function test_both_roles_can_create_and_edit_customer_manually(): void
    {
        foreach (['admin' => 0, 'pegawai' => 1] as $role => $number) {
            $this->signIn($number);
            $prefix = "Ship-Mark.$role.shipment-g";
            $this->get(route("$prefix-add"))->assertOk()->assertSee('name="customer"', false);
            $this->post(route("$prefix-store"), array_merge($this->input(), ['customer' => 'CUSTOMER AWAL']))->assertSessionHasNoErrors();
            $item = ShipG::latest('id')->firstOrFail();
            $this->assertSame('CUSTOMER AWAL', $item->customer);
            $this->get(route("$prefix-edit", $item->id))->assertOk()->assertSee('CUSTOMER AWAL');
            $this->put(route("$prefix-update", $item->id), array_merge($this->input(), ['customer' => 'CUSTOMER BARU']))->assertSessionHasNoErrors();
            $this->assertSame('CUSTOMER BARU', $item->fresh()->customer);
            $this->get(route("$prefix-show", $item->id))->assertOk()->assertSeeInOrder(['Attribute', 'Customer', 'Aksi'])->assertSee('CUSTOMER BARU');
            $this->get(route("$prefix-printone", $item->id))->assertOk()->assertSee('CUSTOMER BARU');
        }
    }

    public function test_group_print_and_single_print_show_correct_data(): void
    {
        $this->signIn(0);
        $this->post(route('Ship-Mark.admin.shipment-g-store'), $this->input())->assertSessionHasNoErrors();
        $item = ShipG::firstOrFail();
        ShipG::create(['unicode' => 'OTHER', 'pod' => 'VCR BC', 'spec' => 'SPEC', 'size' => 'SIZE', 'heat no' => 'H', 'Attribute' => 'A', 'so' => 'CL001']);
        ShipG::create(['unicode' => 'OTHER GROUP', 'pod' => 'POD', 'spec' => 'SPEC', 'size' => 'SIZE', 'heat no' => 'H', 'Attribute' => 'B', 'so' => 'CL002']);
        $this->get(route('Ship-Mark.admin.shipment-g-print', $item->id))->assertOk()->assertSee('OTHER')->assertDontSee('OTHER GROUP');
        $this->get(route('Ship-Mark.admin.shipment-g-printone', $item->id))->assertOk()
            ->assertSeeInOrder(['SHIPPING MARK', 'HP00038095', 'VCR BC', 'NEXIUM STEEL', 'SK19610', 'PT TATAMETAL LESTARI', 'MADE IN INDONESIA', 'SOX26-26045-1 | CL001'])
            ->assertDontSee('OTHER GROUP');
    }
}
