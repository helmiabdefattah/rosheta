<?php

namespace Tests\Feature;

use App\Models\HomeNurseRequest;
use App\Models\Nurse;
use App\Models\NurseOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** The nurse's offer forms have no English labels on the Arabic site. */
class NurseOfferFormArabicTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public function test_create_and_edit_forms_are_in_the_page_language(): void
    {
        [$client, $address] = $this->makePatient('01099887766');
        $login = User::create(['name' => 'Nurse', 'email' => 'nurse@staff.test', 'password' => 'secret-password']);
        $nurse = Nurse::create(['user_id' => $login->id, 'gender' => 'female', 'area_ids' => [], 'status' => 'active']);
        $login->forceFill(['nurse_id' => $nurse->id, 'is_active' => true])->save();
        $request = HomeNurseRequest::create(['client_id' => $client->id, 'address_id' => $address->id, 'service_type' => 'Wound Care & Dressing Changes',
            'preferred_gender' => 'female', 'visits_count' => 1, 'visit_start_date' => today(), 'visit_time' => '10:00', 'status' => 'pending']);
        $create = route('nurse.offers.create', ['request_id' => $request->id]);
        $this->actingAs($login->fresh());

        $this->withSession(['locale' => 'en'])->get($create)->assertOk()->assertSee('Total price (EGP)')->assertSee('Visit start time');
        $this->withSession(['locale' => 'ar'])->get($create)->assertOk()
            ->assertSeeInOrder(['إنشاء عرض تمريض', 'النوع المفضل:', 'أنثى', 'وقت بداية الزيارة', 'السعر الإجمالي (ج.م)'])
            ->assertDontSee('(EGP)')->assertDontSee('Visit start time');

        $offer = NurseOffer::create(['home_nurse_request_id' => $request->id, 'nurse_id' => $nurse->id, 'visits_count' => 1, 'visit_period' => 'custom',
            'custom_visit_days' => [0, 2], 'visit_start_time' => '10:00', 'visit_duration' => 2, 'visit_price' => 100, 'total_price' => 100, 'price' => 100, 'status' => 'pending']);
        $page = $this->get(route('nurse.offers.edit', $offer))->assertOk()
            ->assertSeeInOrder(['تعديل عرض التمريض', 'رعاية الجروح وتغيير الضمادات', 'السعر الإجمالي (ج.م)', 'حفظ'])
            ->assertDontSee('(EGP)')->assertDontSee('Wound Care');

        // Saving the form as it opened must not change the schedule.
        $form = new \DOMXPath(tap(new \DOMDocument, fn ($dom) => @$dom->loadHTML($page->getContent())));
        $sent = ['visits_count' => 1, 'visit_price' => 120, 'visit_period' => $form->evaluate('string(//select[@name="visit_period"]/option[@selected]/@value)')];
        foreach ($form->query('//input[@type="hidden"][starts-with(@name, "visit_") or @name="custom_visit_days[]"]') as $input) {
            str_ends_with($input->getAttribute('name'), '[]')
                ? $sent['custom_visit_days'][] = $input->getAttribute('value')
                : $sent[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        $this->put(route('nurse.offers.update', $offer), $sent)->assertSessionHasNoErrors();
        $offer->refresh();
        $this->assertSame(['custom', [0, 2], '10:00:00', 2], [$offer->visit_period, array_map('intval', $offer->custom_visit_days), $offer->visit_start_time, (int) $offer->visit_duration]);
    }
}
