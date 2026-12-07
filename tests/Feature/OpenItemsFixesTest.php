<?php

namespace Tests\Feature;

use App\Mail\AdminCreatedAccountMail;
use App\Mail\EmailChangedMail;
use App\Mail\VerifyEmailMail;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Covers the follow-up fixes from the 2026-12 review: moderation deletes,
 * category deletion, ad renewal, email change and admin-created accounts.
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

    // ── Category deletion ───────────────────────────────────────────────

    public function test_category_with_ads_cannot_be_deleted(): void
    {
        $admin    = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $ad       = $this->makeAd(User::factory()->create(), [], $category);

        $this->actingAs($admin)->delete(route('admin.kategorije.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('advertisements', ['id' => $ad->id]);
    }

    public function test_category_with_subcategories_cannot_be_deleted(): void
    {
        $admin  = User::factory()->admin()->create();
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);

        $this->actingAs($admin)->delete(route('admin.kategorije.destroy', $parent))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $parent->id]);
    }

    public function test_empty_category_can_be_deleted_and_trashed_ads_are_removed(): void
    {
        $admin    = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $trashed  = $this->makeAd(User::factory()->create(), [], $category);
        $trashed->delete();

        $this->actingAs($admin)->delete(route('admin.kategorije.destroy', $category))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('advertisements', ['id' => $trashed->id]);
    }

    // ── Renewal ─────────────────────────────────────────────────────────

    public function test_active_ad_cannot_be_renewed(): void
    {
        $owner = User::factory()->customer()->create();
        $ad    = $this->makeAd($owner, ['expires_at' => now()->addDays(30)]);
        $createdAt = $ad->created_at->toDateTimeString();

        $this->actingAs($owner)->patch(route('advertisements.renew', $ad->id))
            ->assertSessionHas('error');

        $ad->refresh();
        $this->assertSame($createdAt, $ad->created_at->toDateTimeString());
        $this->assertTrue($ad->expires_at->lt(now()->addDays(31)));
    }

    public function test_expired_ad_can_be_renewed(): void
    {
        $owner = User::factory()->customer()->create();
        $ad    = $this->makeAd($owner, ['expires_at' => now()->subDay()]);

        $this->actingAs($owner)->patch(route('advertisements.renew', $ad->id))
            ->assertSessionHas('success');

        $this->assertFalse($ad->fresh()->isExpired());
    }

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
        ])->assertSessionHasErrors('email_current_password');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Marko Marković', 'email' => 'novi@example.com', 'email_current_password' => 'pogresna',
        ])->assertSessionHasErrors('email_current_password');

        $this->assertSame('stari@example.com', $user->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_old_address_is_notified_when_email_changes(): void
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Marko Marković', 'email' => 'stari@example.com']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Marko Marković', 'email' => 'novi@example.com', 'email_current_password' => 'password',
        ])->assertSessionHasNoErrors();

        Mail::assertQueued(EmailChangedMail::class, fn ($m) => $m->hasTo('stari@example.com') && $m->newEmail === 'novi@example.com');
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('novi@example.com'));
    }

    // ── Admin-created accounts ──────────────────────────────────────────

    public function test_super_admin_can_create_admin_and_password_is_not_emailed(): void
    {
        Mail::fake();
        $super = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($super)->post(route('admin.korisnici.store'), [
            'name'                  => 'Novi Admin',
            'email'                 => 'Admin2@Example.com',
            'password'              => 'TajnaLozinka123',
            'password_confirmation' => 'TajnaLozinka123',
            'role'                  => 'admin',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'admin2@example.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->hasVerifiedEmail());

        Mail::assertQueued(AdminCreatedAccountMail::class, function (AdminCreatedAccountMail $mail) {
            $html = $mail->render();
            return str_contains($mail->setPasswordUrl, '/resetovanje-lozinke/')
                && ! str_contains($html, 'TajnaLozinka123');
        });
    }
}
