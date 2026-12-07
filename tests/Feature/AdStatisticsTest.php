<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private function ad(?User $owner = null): Advertisement
    {
        return Advertisement::factory()->create(['user_id' => ($owner ?? User::factory()->create())->id]);
    }

    public function test_phone_click_is_counted_once_per_visitor_per_day(): void
    {
        $ad = $this->ad();

        $this->post(route('advertisements.phone-click', $ad->slug))->assertNoContent();
        $this->post(route('advertisements.phone-click', $ad->slug))->assertNoContent();

        $this->assertSame(1, $ad->fresh()->phone_clicks);

        $this->travel(1)->days();
        $this->post(route('advertisements.phone-click', $ad->slug));
        $this->assertSame(2, $ad->fresh()->phone_clicks);
    }

    public function test_dropping_the_session_does_not_count_again(): void
    {
        $ad = $this->ad();

        $this->post(route('advertisements.phone-click', $ad->slug));
        $this->flushSession();
        $this->post(route('advertisements.phone-click', $ad->slug));

        $this->assertSame(1, $ad->fresh()->phone_clicks);
    }

    public function test_counting_does_not_change_the_ad_updated_date(): void
    {
        $ad = $this->ad();
        $ad->forceFill(['created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)])->save();
        $before = $ad->fresh()->updated_at->toDateTimeString();

        $this->post(route('advertisements.phone-click', $ad->slug));
        $this->get(route('advertisements.show', $ad->slug));

        $fresh = $ad->fresh();
        $this->assertSame(1, $fresh->phone_clicks);
        $this->assertSame(1, $fresh->views);
        $this->assertSame($before, $fresh->updated_at->toDateTimeString());
    }

    public function test_expired_ad_click_is_not_counted(): void
    {
        $ad = $this->ad();
        $ad->forceFill(['expires_at' => now()->subDay()])->save();

        $this->post(route('advertisements.phone-click', $ad->slug))->assertNoContent();

        $this->assertSame(0, $ad->fresh()->phone_clicks);
    }

    public function test_owner_click_is_not_counted(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);

        $this->actingAs($owner)->post(route('advertisements.phone-click', $ad->slug))->assertNoContent();

        $this->assertSame(0, $ad->fresh()->phone_clicks);
    }

    public function test_unknown_ad_is_404(): void
    {
        $this->post(route('advertisements.phone-click', 'ne-postoji'))->assertNotFound();
    }

    public function test_phone_click_route_is_rate_limited(): void
    {
        // ThrottleRequests is disabled in tests (see TestCase), so check the route instead.
        $this->assertContains(
            'throttle:phone-click',
            \Illuminate\Support\Facades\Route::getRoutes()->getByName('advertisements.phone-click')->middleware()
        );
    }

    public function test_owner_sees_statistics_on_my_ads(): void
    {
        $owner = User::factory()->create();
        $a = $this->ad($owner);
        $b = $this->ad($owner);
        $a->forceFill(['views' => 40, 'phone_clicks' => 5])->save();
        $b->forceFill(['views' => 10, 'phone_clicks' => 2])->save();
        Favorite::create(['user_id' => User::factory()->create()->id, 'advertisement_id' => $a->id]);
        Favorite::create(['user_id' => User::factory()->create()->id, 'advertisement_id' => $a->id]);

        // Someone else's ad does not count.
        $this->ad()->forceFill(['views' => 999, 'phone_clicks' => 99])->save();

        $this->actingAs($owner)->get(route('advertisements.user'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.views', 50)
                ->where('stats.phone_clicks', 7)
                ->where('stats.saves', 2)
                ->where('ads.data', fn ($ads) => collect($ads)->firstWhere('id', $a->id)['phone_clicks'] === 5
                    && collect($ads)->firstWhere('id', $a->id)['saves'] === 2)
            );
    }

    public function test_phone_clicks_are_not_public(): void
    {
        $ad = $this->ad();

        $this->get(route('advertisements.show', $ad->slug))
            ->assertInertia(fn (Assert $page) => $page->missing('ad.phone_clicks'));
    }
}
