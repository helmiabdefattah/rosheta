<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Form errors follow the language of the page. */
class ArabicFormErrorsTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public function test_every_laravel_message_has_arabic_text_with_the_same_kind_of_placeholders(): void
    {
        $english = Arr::dot(Arr::except(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'), ['custom', 'attributes']));
        $arabic = Arr::dot(Arr::except(require lang_path('ar/validation.php'), ['values', 'attributes']));

        $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($arabic))));
        foreach ($arabic as $key => $message) {
            preg_match_all('/:\w+/', $message, $used);
            foreach ($used[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $english[$key], $key);
            }
        }
    }

    public function test_arabic_pages_get_arabic_errors_and_english_pages_stay_english(): void
    {
        $pharmacy = Pharmacy::create(['name' => 'No Login', 'is_active' => true]);
        $store = route('admin.providers.account.store', ['pharmacies', $pharmacy]);
        $form = ['account_name' => '', 'account_email' => 'owner@provider.test', 'account_phone' => '01012345678', 'password' => 'secret-password', 'password_confirmation' => 'other'];
        $this->actingAs($this->makeAdmin());

        $this->withSession(['locale' => 'ar'])->post($store, $form)->assertSessionHasErrors([
            'account_name' => 'حقل اسم صاحب الحساب مطلوب.',
            'password' => 'تأكيد كلمة المرور غير مطابق.',
        ]);
        $this->withSession(['locale' => 'en'])->post($store, $form)->assertSessionHasErrors([
            'account_name' => 'The account name field is required.',
        ]);
    }

    public function test_wrong_login_and_taken_email_are_in_arabic(): void
    {
        $user = $this->makeAdmin();

        $this->withSession(['locale' => 'ar'])->post(route('login'), ['email' => 'nobody@provider.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'بيانات الدخول غير صحيحة.']);
        $this->post(route('register'), ['email' => $user->email])->assertSessionHasErrors([
            'email' => 'القيمة في حقل البريد الإلكتروني مستخدمة من قبل.',
            'city_id' => 'اختر المدينة.',
        ]);
    }

    public function test_repeated_rows_and_today_are_named_in_arabic(): void
    {
        app()->setLocale('ar');
        $errors = Validator::make(
            ['offer_lines' => [['price' => 'x']], 'visit_start_date' => '2020-01-01'],
            ['offer_lines.*.price' => 'numeric', 'visit_start_date' => 'date|after_or_equal:today'],
        )->errors();

        $this->assertSame('حقل السعر يجب أن يكون رقمًا.', $errors->first('offer_lines.0.price'));
        $this->assertSame('حقل تاريخ أول زيارة يجب ألا يكون قبل اليوم.', $errors->first('visit_start_date'));
    }

    public function test_a_background_poll_does_not_use_up_the_errors(): void
    {
        $this->actingAs($this->makeAdmin())->withSession(['locale' => 'ar']);
        $page = route('admin.pharmacies.create');

        $this->from($page)->post(route('admin.pharmacies.store'), [])->assertRedirect($page);
        $this->getJson(route('notifications.unread'))->assertOk();
        $this->get($page)->assertSee('حقل الاسم مطلوب.');
        $this->get($page)->assertDontSee('حقل الاسم مطلوب.');
    }

    public function test_every_message_from_the_web_code_has_arabic_text(): void
    {
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true);
        $missing = [];
        foreach (File::allFiles(app_path('Http')) as $file) {
            $code = $file->getContents();
            preg_match_all("/__\('([A-Z][^']+)'/", $code, $translated);
            preg_match_all("/with\('(?:success|status|info|error)',\s*'([A-Z][^']+)'/", $code, $plain);
            foreach ([...array_diff($translated[1], array_keys($arabic)), ...$plain[1]] as $message) {
                $missing[] = $file->getFilename().': '.$message;
            }
        }

        $this->assertSame([], $missing);
    }
}
