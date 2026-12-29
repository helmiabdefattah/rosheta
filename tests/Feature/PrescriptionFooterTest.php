<?php

namespace Tests\Feature;

use App\Http\Controllers\Clinic\PrescriptionController;
use App\Models\Client;
use App\Models\Doctor;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

/** The clinic's details and signature belong at the bottom of every printed page. */
class PrescriptionFooterTest extends TestCase
{
    private function prescription(int $medicines): Prescription
    {
        $prescription = (new Prescription)->forceFill(['code' => 'RX-TEST', 'created_at' => now()]);
        $prescription->setRelation('client', (new Client)->forceFill(['name' => 'Patient']));
        $prescription->setRelation('doctor', (new Doctor)->forceFill(['name' => 'Doctor'])->setRelation('specialization', null));
        $prescription->setRelation('appointment', null)->setRelation('diagnosis', null);

        return $prescription->setRelation('items', collect(range(1, $medicines))->map(
            fn ($i) => (new PrescriptionItem)->forceFill(['medicine_name' => "Medicine {$i}", 'dose' => '1'])
        ));
    }

    public function test_the_download_uses_a_page_footer_and_leaves_room_for_it(): void
    {
        $html = view('clinic.prescriptions.pdf', ['prescription' => $this->prescription(1)])->render();
        $this->assertMatchesRegularExpression('/@page :first \{[^}]*footer: html_rx/', $html);
        $this->assertStringContainsString(e(__('app.print.signature')), Str::between($html, '<htmlpagefooter name="rx">', '</htmlpagefooter>'));

        $pages = function (int $medicines): int {
            $pdf = (new ReflectionMethod(PrescriptionController::class, 'streamPrescriptionPdf'))
                ->invoke(app(PrescriptionController::class), new Request, $this->prescription($medicines))->getContent();

            return preg_match_all('/\/Type\s*\/Page\b/', $pdf);
        };

        $this->assertSame(1, $pages(2));
        $this->assertSame(2, $pages(14));
    }

    public function test_the_print_page_only_fixes_the_footer_where_pages_keep_room_for_it(): void
    {
        $html = view('clinic.prescriptions.print', ['prescription' => $this->prescription(1)])->render();

        $this->assertMatchesRegularExpression(
            '/@supports \(box-decoration-break: clone\) \{.*padding-bottom: calc\(var\(--footer-h.*\.footer \{ position: fixed; bottom: 0/s',
            $html
        );
        $this->assertSame(1, substr_count($html, 'position: fixed'));
    }
}
