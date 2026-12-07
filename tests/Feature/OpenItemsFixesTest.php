<?php

namespace Tests\Feature;

use App\Mail\AdminCreatedAccountMail;
use App\Mail\EmailChangedMail;
use App\Mail\VerifyEmailMail;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Covers the follow-up fixes from the 2026-12 review: moderation deletes,
 * the ad renewal window, email change and admin-created accounts.
 */
class OpenItemsFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAd(User $owner, array $attrs = [], ?Category $category = null): Advertisement
    {
        $category ??= Category::factory()->create();

        return Advertisement::factory()->create(array_merge([
            'user_id'     => $owner->id,
            'category_id' => $category->id,
        ], $attrs));
    }

    // ── Ads deleted by an admin ─────────────────────────────────────────

    public function test_owner_cannot_restore_ad_deleted_by_admin(): void
    {
        Mail::fake();
        $owner = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $ad    = $this->makeAd($owner);

        $this->actingAs($admin)->delete(route('admin.oglasi.destroy', $ad));
        $this->assertSoftDeleted('advertisements', ['id' => $ad->id, 'deleted_by_admin' => true]);

        $this->actingAs($owner)->patch(route('advertisements.restore', $ad->id))->assertForbidden();
        $this->actingAs($owner)->delete(route('advertisements.forceDelete', $ad->id))->assertForbidden();
        $this->assertSoftDeleted('advertisements', ['id' => $ad->id]);
    }

    public function test_ad_deleted_by_admin_is_hidden_from_owner_trash(): void
    {
        Mail::fake();
        $owner = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $mine  = $this->makeAd($owner, ['title' => 'Moj obrisani oglas']);
        $mod   = $this->makeAd($owner, ['title' => 'Uklonjen od admina']);

        $this->actingAs($owner)->delete(route('advertisements.destroy', $mine->id));
        $this->actingAs($admin)->delete(route('admin.oglasi.destroy', $mod));

        $this->actingAs($owner)->get(route('advertisements.trash'))
            ->assertInertia(fn ($page) => $page
                ->has('ads.data', 1)
                ->where('ads.data.0.id', $mine->id));
    }

    public function test_bulk_admin_delete_also_blocks_owner_restore(): void
    {
        Mail::fake();
        $owner = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $ad    = $this->makeAd($owner);

        $this->actingAs($admin)->post(route('admin.advertisements.bulk'), ['action' => 'delete', 'ids' => [$ad->id]]);

        $this->actingAs($owner)->patch(route('advertisements.restore', $ad->id))->assertForbidden();
    }

    public function test_owner_can_still_restore_own_deleted_ad(): void
    {
        $owner = User::factory()->customer()->create();
        $ad    = $this->makeAd($owner);

        $this->actingAs($owner)->delete(route('advertisements.destroy', $ad->id));
        $this->actingAs($owner)->patch(route('advertisements.restore', $ad->id))->assertRedirect();

        $this->assertNotSoftDeleted('advertisements', ['id' => $ad->id]);
    }

    // ── Renewal ─────────────────────────────────────────────────────────

    public function test_ad_expiring_within_a_week_can_be_renewed(): void
    {
        $owner = User::factory()->customer()->create();
        $ad    = $this->makeAd($owner, ['expires_at' => now()->addDays(5)]);

        $this->actingAs($owner)->patch(route('advertisements.renew', $ad->id))
            ->assertSessionHas('success');

        $this->assertTrue($ad->fresh()->expires_at->gt(now()->addDays(50)));
    }

    // ── Email change ────────────────────────────────────────────────────

    public function test_email_change_requires_current_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Marko Marković', 'email' => 'stari@example.com']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Marko Marković', 'email' => 'novi@example.com',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Marko Marković', 'email' => 'novi@example.com', 'current_password' => 'pogresna',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame('stari@example.com', $user->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_old_address_is_notified_when_email_changes(): void
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Marko Marković', 'email' => 'stari@example.com']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Marko Marković', 'email' => 'novi@example.com', 'current_password' => 'password',
        ])->assertSessionHasNoErrors();

        Mail::assertQueued(EmailChangedMail::class, fn ($m) => $m->hasTo('stari@example.com') && $m->newEmail === 'novi@example.com');
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('novi@example.com'));
    }

    // ── Admin-created accounts ──────────────────────────────────────────

    public function test_admin_created_account_is_verified_and_email_lowercased(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.korisnici.store'), [
            'name'                  => 'Novi Korisnik',
            'email'                 => 'Novi@Example.com',
            'password'              => 'TajnaLozinka123',
            'password_confirmation' => 'TajnaLozinka123',
            'role'                  => 'customer',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'novi@example.com')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        Mail::assertQueued(AdminCreatedAccountMail::class);
    }
}
