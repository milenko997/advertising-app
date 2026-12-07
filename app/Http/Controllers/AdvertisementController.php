<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HasPagination;
use App\Http\Resources\AdvertisementResource;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdvertisementController extends Controller
{
    use HasPagination;

    public function publicIndex(Request $request)
    {
        $search   = $request->get('search');
        $location = $request->get('location');

        $pinnedAds = [];
        if (!$search && !$location) {
            $pinnedAds = Advertisement::with('user', 'category')
                ->active()
                ->where('is_pinned', true)
                ->latest()
                ->get()
                ->map(fn ($ad) => $this->formatAd($ad))
                ->values()
                ->all();
        }

        $pinnedIds = collect($pinnedAds)->pluck('id')->all();

        $ads = Advertisement::with('user', 'category')
            ->active()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', '%' . $search . '%')
                      ->orWhere('description', 'like', '%' . $search . '%')
                      ->orWhere('location', 'like', '%' . $search . '%')
                      ->orWhereHas('category', fn ($q) => $q->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($location, fn ($q) => $q->where('location', 'like', '%' . $location . '%'))
            ->when(!empty($pinnedIds), fn ($q) => $q->whereNotIn('id', $pinnedIds))
            ->latest()
            ->paginate(21);

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'ads'     => $this->formatAds($ads),
                'hasMore' => $ads->hasMorePages(),
            ]);
        }

        view()->share('meta', [
            'title'       => $search
                ? '"' . $search . '" | Transporteri'
                : 'Transporteri | Oglasi za transport i logistiku u Srbiji',
            'description' => 'Pregledajte kamione, kombije, prikolice i logističke usluge širom Srbije. Pronađite pouzdane prevoznike ili postavite oglas besplatno.',
            'url'         => url('/'),
        ]);

        return Inertia::render('Home', [
            'ads'          => $this->paginationData($ads, $this->formatAds($ads)),
            'pinnedAds'    => $pinnedAds,
            'search'       => $search,
            'location'     => $location,
            'favoritedIds' => Favorite::idsForUser(Auth::id()),
        ]);
    }

    /**
     * Counts a tap on the phone number, for the advertiser's statistics.
     * The owner is not counted, nor are expired ads, and each visitor counts
     * at most once per ad per day. The visitor is recognised by account or by
     * IP and browser rather than by session, so a client that drops cookies
     * cannot inflate the count.
     */
    public function trackPhoneClick(Request $request, string $slug)
    {
        $ad = Advertisement::where('slug', $slug)->firstOrFail();

        if ($ad->isExpired() || Auth::id() === $ad->user_id) {
            return response()->noContent();
        }

        $visitor = Auth::check()
            ? 'u' . Auth::id()
            : 'g' . sha1($request->ip() . '|' . $request->userAgent());
        $key = "phone_click:{$ad->id}:{$visitor}:" . now()->toDateString();

        if (Cache::add($key, true, now()->endOfDay())) {
            $this->incrementCounter($ad, 'phone_clicks');
        }

        return response()->noContent();
    }

    /**
     * increment() would also move updated_at, which the ad page and the
     * sitemap show as the last change; a visitor must not be able to do that.
     */
    private function incrementCounter(Advertisement $ad, string $column): void
    {
        $ad->timestamps = false;
        $ad->increment($column);
        $ad->timestamps = true;
    }

    public function show(Request $request, $slug)
    {
        $ad = Advertisement::with('user.companyProfile', 'category', 'images')->where('slug', $slug)->firstOrFail();

        if ($request->ajax() && !$request->hasHeader('X-Inertia') && $request->boolean('reviews')) {
            if (!$ad->user) {
                return response()->json(['reviews' => [], 'hasMore' => false]);
            }
            $paginated = Review::with(['reviewer' => fn ($q) => $q->withTrashed()])
                ->where('reviewed_user_id', $ad->user_id)
                ->latest()
                ->paginate(6);

            return response()->json([
                'reviews' => $paginated->map(fn ($r) => $this->formatReview($r))->values()->all(),
                'hasMore' => $paginated->hasMorePages(),
            ]);
        }

        view()->share('meta', [
            'title'       => $ad->title . ' | ' . config('app.name'),
            'description' => Str::limit(strip_tags($ad->description), 160),
            'image'       => $ad->image ? url('storage/' . $ad->image) : null,
            'url'         => url('/oglas/' . $ad->slug),
            'type'        => 'product',
        ]);

        $sessionKey = 'viewed_ad_' . $ad->id . '_' . now()->toDateString();
        if (!Auth::check() || Auth::id() !== $ad->user_id) {
            if (!session()->has($sessionKey)) {
                $this->incrementCounter($ad, 'views');
                session()->put($sessionKey, true);
            }
        }

        $isSaved = Auth::check()
            ? Auth::user()->favorites()->where('advertisement_id', $ad->id)->exists()
            : false;

        $reviews = [];
        $avgRating = null;
        $myReview = null;
        $hasMoreReviews = false;
        $reviewsTotal = 0;

        if ($ad->user) {
            $stats = Review::where('reviewed_user_id', $ad->user_id)
                ->selectRaw('COUNT(*) as total, ROUND(AVG(rating), 1) as avg_rating')
                ->first();
            $reviewsTotal = (int) $stats->total;
            $avgRating = $reviewsTotal > 0 ? (float) $stats->avg_rating : null;

            $initialReviews = Review::with(['reviewer' => fn ($q) => $q->withTrashed()])
                ->where('reviewed_user_id', $ad->user_id)
                ->latest()
                ->paginate(6);

            $reviews = $initialReviews->map(fn ($r) => $this->formatReview($r))->values()->all();
            $hasMoreReviews = $initialReviews->hasMorePages();

            if (Auth::check()) {
                $raw = Review::where('reviewer_id', Auth::id())
                    ->where('reviewed_user_id', $ad->user_id)
                    ->first();
                $myReview = $raw ? ['id' => $raw->id, 'rating' => $raw->rating, 'comment' => $raw->comment] : null;
            }
        }

        return Inertia::render('Advertisements/Show', [
            'ad'             => $this->formatAd($ad),
            'isSaved'        => $isSaved,
            'reviews'        => $reviews,
            'hasMoreReviews' => $hasMoreReviews,
            'reviewsTotal'   => $reviewsTotal,
            'avgRating'      => $avgRating,
            'myReview'       => $myReview,
        ]);
    }

    public function byCategory(Request $request, string $parent, ?string $child = null)
    {
        $parentCategory = Category::where('slug', $parent)->firstOrFail();
        $category = $child
            ? Category::where('slug', $child)->where('parent_id', $parentCategory->id)->firstOrFail()
            : $parentCategory;

        $location = $request->get('location');

        $categoryIds = $child
            ? [$category->id]
            : $parentCategory->children()->pluck('id')->prepend($category->id)->all();

        $pinnedCategoryAds = [];
        if (!$location) {
            $pinnedCategoryAds = Advertisement::whereIn('category_id', $categoryIds)
                ->active()
                ->where('is_pinned_category', true)
                ->with('user', 'category')
                ->latest()
                ->get()
                ->map(fn ($ad) => $this->formatAd($ad))
                ->values()
                ->all();
        }

        $pinnedCategoryIds = collect($pinnedCategoryAds)->pluck('id')->all();

        $ads = Advertisement::whereIn('category_id', $categoryIds)
            ->with('user', 'category')
            ->active()
            ->when($location, fn ($q) => $q->where('location', 'like', '%' . $location . '%'))
            ->when(!empty($pinnedCategoryIds), fn ($q) => $q->whereNotIn('id', $pinnedCategoryIds))
            ->latest()
            ->paginate(21);

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'ads'     => $this->formatAds($ads),
                'hasMore' => $ads->hasMorePages(),
            ]);
        }

        view()->share('meta', [
            'title'       => $category->name . ' | Oglasi za transport u Srbiji',
            'description' => $ads->total() . ' ' . ($ads->total() === 1 ? 'oglas' : 'oglasa') . ' u kategoriji ' . $category->name . '. Kamioni, kombiji i teretna vozila širom Srbije na Transporterima.',
            'url'         => url()->current(),
        ]);

        return Inertia::render('Advertisements/ByCategory', [
            'category'           => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug],
            'ads'                => $this->paginationData($ads, $this->formatAds($ads)),
            'pinnedCategoryAds'  => $pinnedCategoryAds,
            'location'           => $location,
            'favoritedIds'       => Favorite::idsForUser(Auth::id()),
        ]);
    }

    public function byCategoryCity(Request $request, string $parent, string $city)
    {
        $parentCategory = Category::where('slug', $parent)->firstOrFail();
        if (Category::where('slug', $city)->where('parent_id', $parentCategory->id)->exists()) {
            return $this->byCategory($request, $parent, $city);
        }
        return $this->byCategoryWithCity($request, $parent, null, $city);
    }

    public function byCategoryChildCity(Request $request, string $parent, string $child, string $city)
    {
        return $this->byCategoryWithCity($request, $parent, $child, $city);
    }

    private function byCategoryWithCity(Request $request, string $parent, ?string $child, string $citySlug)
    {
        $cities = config('cities');

        $cityName = $cities[$citySlug] ?? Str::title(str_replace('-', ' ', $citySlug));

        $parentCategory = Category::where('slug', $parent)->firstOrFail();
        $category = $child
            ? Category::where('slug', $child)->where('parent_id', $parentCategory->id)->firstOrFail()
            : $parentCategory;

        $categoryIds = $child
            ? [$category->id]
            : $parentCategory->children()->pluck('id')->prepend($category->id)->all();

        $pinnedCategoryAds = Advertisement::whereIn('category_id', $categoryIds)
            ->active()
            ->where('is_pinned_category', true)
            ->where('location', 'like', '%' . $cityName . '%')
            ->with('user', 'category')
            ->latest()
            ->get()
            ->map(fn ($ad) => $this->formatAd($ad))
            ->values()
            ->all();

        $pinnedCategoryIds = collect($pinnedCategoryAds)->pluck('id')->all();

        $ads = Advertisement::whereIn('category_id', $categoryIds)
            ->with('user', 'category')
            ->active()
            ->where('location', 'like', '%' . $cityName . '%')
            ->when(!empty($pinnedCategoryIds), fn ($q) => $q->whereNotIn('id', $pinnedCategoryIds))
            ->latest()
            ->paginate(21);

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'ads'     => $this->formatAds($ads),
                'hasMore' => $ads->hasMorePages(),
            ]);
        }

        $total = $ads->total();

        view()->share('meta', [
            'title'       => $category->name . ' u ' . $cityName . ' | Oglasi | Transporteri',
            'description' => $total . ' ' . ($total === 1 ? 'oglas' : 'oglasa') . ' u kategoriji ' . $category->name . ' u ' . $cityName . '. Pronađite pouzdane prevoznike na Transporterima.',
            'url'         => url()->current(),
        ]);

        return Inertia::render('Advertisements/ByCategory', [
            'category'          => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug],
            'ads'               => $this->paginationData($ads, $this->formatAds($ads)),
            'pinnedCategoryAds' => $pinnedCategoryAds,
            'location'          => $cityName,
            'city'              => ['slug' => $citySlug, 'name' => $cityName],
            'favoritedIds'      => Favorite::idsForUser(Auth::id()),
        ]);
    }

    private function formatAd($ad): array
    {
        return AdvertisementResource::make($ad)->resolve();
    }

    private function formatAds($paginator): array
    {
        return $paginator->map(fn ($ad) => $this->formatAd($ad))->values()->all();
    }

    private function formatReview($r): array
    {
        return [
            'id'         => $r->id,
            'rating'     => $r->rating,
            'comment'    => $r->comment,
            'created_at' => $r->created_at->format('d.m.Y'),
            'reviewer'   => [
                'id'     => $r->reviewer?->id,
                'name'   => $r->reviewer?->name ?? 'Obrisan korisnik',
                'slug'   => $r->reviewer?->slug,
                'avatar' => $r->reviewer?->avatar,
            ],
        ];
    }
}
