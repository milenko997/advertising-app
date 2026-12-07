<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Advertisement;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VerifiedCompanyTest extends TestCase
{
    use RefreshDatabase;

    private function company(bool $verified = false): User
    {
        $user = User::factory()->create(['name' => 'Petar Petrović', 'account_type' => 'company']);
        $profile = CompanyProfile::create([
            'user_id' => $user->id, 'company_name' => 'Prevoz Petrović d.o.o.', 'pib' => '100002887',
            'maticni_broj' => '12345678', 'address' => 'Bulevar 1', 'city' => 'Novi Sad',
        ]);
        if ($verified) {
            $profile->verified_at = now();
            $profile->save();
        }

        return $user->fresh();
    }

    public function test_admin_can_verify_and_unverify_a_company(): void
    {
        $admin   = User::factory()->admin()->create();
        $company = $this->company();

        $this->actingAs($admin)
            ->patch(route('admin.korisnici.verify', $company))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($company->fresh()->isVerifiedCompany());
        $this->assertSame('company_verified', AdminAction::latest('id')->value('action'));

        $this->actingAs($admin)->patch(route('admin.korisnici.verify', $company));

        $this->assertFalse($company->fresh()->isVerifiedCompany());
        $this->assertSame('company_unverified', AdminAction::latest('id')->value('action'));
    }

    public function test_regular_user_cannot_verify(): void
    {
        $company = $this->company();

        $this->actingAs(User::factory()->create())
            ->patch(route('admin.korisnici.verify', $company))
            ->assertForbidden();

        $this->assertFalse($company->fresh()->isVerifiedCompany());
    }

    public function test_company_cannot_set_verified_itself_through_profile_update(): void
    {
        $company = $this->company();

        $this->actingAs($company)->put(route('profile.update'), [
            'name' => 'Petar Petrović', 'email' => $company->email, 'account_type' => 'company',
            'company_name' => 'Prevoz Petrović d.o.o.', 'pib' => '100002887', 'maticni_broj' => '12345678',
            'address' => 'Bulevar 1', 'city' => 'Novi Sad', 'verified_at' => now()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $this->assertFalse($company->fresh()->isVerifiedCompany());
    }

    public function test_personal_account_cannot_be_verified(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.korisnici.verify', $user))
            ->assertStatus(422);
    }

    public function test_changing_company_name_or_pib_removes_the_badge(): void
    {
        $company = $this->company(verified: true);
        $profile = $company->companyProfile;

        // Unrelated fields keep it.
        $profile->update(['address' => 'Nova adresa 5', 'website' => 'https://firma.rs']);
        $this->assertTrue($profile->fresh()->isVerified());

        $profile->update(['company_name' => 'Druga firma d.o.o.']);
        $this->assertFalse($profile->fresh()->isVerified());
    }

    public function test_changing_pib_via_profile_form_removes_the_badge(): void
    {
        $company = $this->company(verified: true);

        $this->actingAs($company)->put(route('profile.update'), [
            'name' => 'Petar Petrović', 'email' => $company->email, 'account_type' => 'company',
            'company_name' => 'Prevoz Petrović d.o.o.', 'pib' => '101670560', 'maticni_broj' => '12345678',
            'address' => 'Bulevar 1', 'city' => 'Novi Sad',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($company->fresh()->isVerifiedCompany());
    }

    public function test_badge_flag_is_sent_to_profile_and_ad_pages(): void
    {
        $company = $this->company(verified: true);
        $ad = Advertisement::factory()->create(['user_id' => $company->id]);

        $this->get(route('user.show', $company))
            ->assertInertia(fn (Assert $page) => $page->where('user.company_profile.verified', true));

        $this->get(route('advertisements.show', $ad->slug))
            ->assertInertia(fn (Assert $page) => $page->where('ad.user.company_verified', true));
    }

    public function test_unverified_company_has_no_badge(): void
    {
        $company = $this->company();
        $ad = Advertisement::factory()->create(['user_id' => $company->id]);

        $this->get(route('user.show', $company))
            ->assertInertia(fn (Assert $page) => $page->where('user.company_profile.verified', false));

        $this->get(route('advertisements.show', $ad->slug))
            ->assertInertia(fn (Assert $page) => $page->where('ad.user.company_verified', false));
    }

    public function test_admin_can_find_company_by_name_or_pib(): void
    {
        $this->company();
        $admin = User::factory()->admin()->create();

        foreach (['Petrović d.o.o', '100002887'] as $term) {
            $this->actingAs($admin)->get(route('admin.korisnici.index', ['search' => $term]))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('customers.data.0.company_name', 'Prevoz Petrović d.o.o.'));
        }
    }
}
