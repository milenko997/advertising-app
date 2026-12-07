<?php

namespace App\Http\Controllers;

use App\Http\Resources\AdvertisementResource;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class UserController extends Controller
{
    use \App\Http\Controllers\Concerns\HasPagination;
    public function show(Request $request, User $user)
    {
        if ($request->ajax() && !$request->hasHeader('X-Inertia') && $request->boolean('reviews')) {
            $paginated = Review::with(['reviewer' => fn ($q) => $q->withTrashed()])
                ->where('reviewed_user_id', $user->id)
                ->latest()
                ->paginate(6);

            return response()->json([
                'reviews' => $paginated->map(fn ($r) => $this->formatReview($r))->values()->all(),
                'hasMore' => $paginated->hasMorePages(),
            ]);
        }

        $ads = $user->advertisements()
            ->with('category')
            ->active()
            ->latest()
            ->paginate(21);

        $formatAd = fn ($ad) => AdvertisementResource::make($ad)->resolve();

        if ($request->ajax() && !$request->hasHeader('X-Inertia')) {
            return response()->json([
                'ads'     => $ads->map($formatAd)->values()->all(),
                'hasMore' => $ads->hasMorePages(),
            ]);
        }

        view()->share('meta', [
            'title'       => $user->name . ' | ' . config('app.name'),
            'description' => 'Profil korisnika ' . $user->name . ' na ' . config('app.name') . '.',
            'image'       => $user->avatar ? url('storage/' . $user->avatar) : null,
            'url'         => url('/korisnik/' . $user->slug),
            'type'        => 'profile',
        ]);

        $favoritedIds = Favorite::idsForUser(Auth::id());

        $reviewsTotal = Review::where('reviewed_user_id', $user->id)->count();
        $avgRating = $reviewsTotal > 0
            ? round(Review::where('reviewed_user_id', $user->id)->avg('rating'), 1)
            : null;

        $initialReviews = Review::with(['reviewer' => fn ($q) => $q->withTrashed()])
            ->where('reviewed_user_id', $user->id)
            ->latest()
            ->paginate(6);

        $myReview = Auth::check()
            ? Review::where('reviewer_id', Auth::id())
                ->where('reviewed_user_id', $user->id)
                ->first()
            : null;

        $user->loadMissing('companyProfile');

        return Inertia::render('Users/Show', [
            'user' => [
                'id'              => $user->id,
                'name'            => $user->name,
                'slug'            => $user->slug,
                'avatar'          => $user->avatar,
                'account_type'    => $user->account_type ?? 'personal',
                'company_profile' => $user->account_type === 'company' ? [
                    'company_name' => $user->companyProfile?->company_name,
                    'city'         => $user->companyProfile?->city,
                    'website'      => $user->companyProfile?->website,
                    'verified'     => $user->isVerifiedCompany(),
                ] : null,
            ],
            'ads'            => $this->paginationData($ads, $ads->map($formatAd)->values()->all()),
            'favoritedIds'   => $favoritedIds,
            'reviews'        => $initialReviews->map(fn ($r) => $this->formatReview($r))->values()->all(),
            'hasMoreReviews' => $initialReviews->hasMorePages(),
            'reviewsTotal'   => $reviewsTotal,
            'avgRating'      => $avgRating,
            'myReview'       => $myReview ? [
                'id'      => $myReview->id,
                'rating'  => $myReview->rating,
                'comment' => $myReview->comment,
            ] : null,
        ]);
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
