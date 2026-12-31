<?php

namespace Tests\Feature\Admin;

use App\Models\Laboratory;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\NewClientRequestNotification;
use App\Services\NewRequestNotifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Admins see which pharmacies and labs nobody can sign in for, and give them a login. */
class ProviderLoginTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public static function types(): array
    {
        return [
            'pharmacy' => ['pharmacies', Pharmacy::class, 'pharmacy_id', 'pharmacies.dashboard'],
            'lab' => ['laboratories', Laboratory::class, 'laboratory_id', 'laboratories.dashboard'],
        ];
    }

    private function form(array $more = []): array
    {
        return $more + [
            'account_name' => 'Owner', 'account_email' => 'owner@provider.test', 'account_phone' => '01012345678',
            'password' => 'secret-password', 'password_confirmation' => 'secret-password',
        ];
    }

    #[DataProvider('types')]
    public function test_admin_sees_the_mark_and_creates_a_login_that_works(string $type, string $model, string $column, string $dashboard): void
    {
        $provider = $model::create(['name' => 'No Login Provider', 'is_active' => true]);
        $admin = $this->makeAdmin();
        $page = route('admin.providers.account.create', [$type, $provider]);

        $this->actingAs($admin)->get(route("admin.$type.index"))->assertOk()->assertSee($page);
        $this->get(route("admin.$type.edit", $provider))->assertOk()->assertSee($page);
        $this->get($page)->assertOk()->assertSee('No Login Provider');

        $this->post(route('admin.providers.account.store', [$type, $provider]), $this->form())
            ->assertRedirect(route("admin.$type.index"))->assertSessionHas('success');

        $user = User::where('email', 'owner@provider.test')->sole();
        $this->assertSame($provider->id, (int) $user->$column);
        $this->assertSame($user->id, (int) $provider->fresh()->user_id);
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->is_admin);

        $this->get(route("admin.$type.index"))->assertOk()->assertDontSee($page);
        $this->get(route("admin.$type.edit", $provider))->assertOk()->assertDontSee($page);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'owner@provider.test', 'password' => 'secret-password'])
            ->assertRedirect(route($dashboard));
        $this->get(route($dashboard))->assertOk();
    }

    #[DataProvider('types')]
    public function test_the_filter_lists_only_those_without_a_login(string $type, string $model, string $column): void
    {
        $model::create(['name' => 'Zeta Without', 'is_active' => true]);
        $model::create(['name' => 'Other Without', 'is_active' => true]);
        $with = $model::create(['name' => 'Zeta With', 'is_active' => true]);
        User::create(['name' => 'Staff', 'email' => 'staff@provider.test', 'password' => 'secret-password', $column => $with->id]);

        $this->actingAs($this->makeAdmin())->get(route("admin.$type.index"))->assertSee('Zeta Without')->assertSee('Zeta With<', false);
        $this->get(route("admin.$type.index", ['no_login' => 1]))->assertOk()
            ->assertSee('Zeta Without')->assertSee('Other Without')->assertDontSee('Zeta With<', false);
        $this->get(route("admin.$type.index", ['no_login' => 1, 'search' => 'Zeta']))
            ->assertSee('Zeta Without')->assertDontSee('Other Without')->assertDontSee('Zeta With<', false);
    }

    #[DataProvider('types')]
    public function test_a_second_login_is_refused(string $type, string $model, string $column): void
    {
        $provider = $model::create(['name' => 'Has Login', 'is_active' => true]);
        $owner = User::create(['name' => 'First', 'email' => 'first@provider.test', 'password' => 'secret-password', $column => $provider->id]);
        $provider->update(['user_id' => $owner->id]);

        $this->actingAs($this->makeAdmin())->get(route('admin.providers.account.create', [$type, $provider]))->assertSessionHas('error');
        $this->post(route('admin.providers.account.store', [$type, $provider]), $this->form())->assertSessionHas('error');

        $this->assertSame(1, User::where($column, $provider->id)->count());
        $this->assertSame($owner->id, (int) $provider->fresh()->user_id);
    }

    public function test_an_inactive_pharmacy_gets_a_login_that_waits_for_activation(): void
    {
        $pharmacy = Pharmacy::create(['name' => 'Closed', 'is_active' => false]);
        $this->actingAs($this->makeAdmin())->post(route('admin.providers.account.store', ['pharmacies', $pharmacy]), $this->form());

        $user = User::where('email', 'owner@provider.test')->sole();
        $this->assertFalse($user->is_active);

        $pharmacy->fresh()->update(['is_active' => true]);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_a_taken_email_or_phone_is_refused(): void
    {
        $pharmacy = Pharmacy::create(['name' => 'New', 'is_active' => true]);
        User::create(['name' => 'Other', 'email' => 'owner@provider.test', 'phone_number' => '01012345678', 'password' => 'secret-password']);

        $this->actingAs($this->makeAdmin())->post(route('admin.providers.account.store', ['pharmacies', $pharmacy]), $this->form())
            ->assertSessionHasErrors(['account_email', 'account_phone']);
        $this->assertNull($pharmacy->fresh()->user_id);
    }

    public function test_only_admins_can_create_a_login(): void
    {
        [, $staff] = $this->makePharmacy();
        $lab = Laboratory::create(['name' => 'Lab', 'is_active' => true]);
        $url = route('admin.providers.account.store', ['laboratories', $lab]);

        $this->post($url, $this->form())->assertRedirect();
        $this->actingAs($staff)->post($url, $this->form());
        $this->assertDatabaseMissing('users', ['email' => 'owner@provider.test']);
    }

    public function test_the_new_login_is_told_about_new_requests(): void
    {
        $pharmacy = Pharmacy::create(['name' => 'New', 'is_active' => true]);
        $this->actingAs($this->makeAdmin())->post(route('admin.providers.account.store', ['pharmacies', $pharmacy]), $this->form());

        Notification::fake();
        [$client, $address] = $this->makePatient();
        NewRequestNotifier::pharmacies($this->makeRequest($client, $address, $this->makeMedicine()));

        Notification::assertSentTo(User::where('email', 'owner@provider.test')->sole(), NewClientRequestNotification::class);
    }
}
