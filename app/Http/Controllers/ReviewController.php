<?php

namespace App\Http\Controllers;

use App\Mail\NewReviewMail;
use App\Mail\ReviewDeletedMail;
use App\Models\Review;
use App\Models\User;
use App\Notifications\NewReviewNotification;
use App\Notifications\ReviewDeletedNotification;
use App\Notifications\ReviewUpdatedNotification;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ReviewController extends Controller
{
    /**
     * Auth-gate route: sets intended URL so after login the user returns here,
     * then we redirect them to the profile page.
     */
    public function loginThenReview(User $user)
    {
        return redirect("/korisnik/{$user->slug}#recenzije");
    }

    public function store(Request $request, User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Ne možete ostaviti recenziju sebi.');
        }

        if (Review::where('reviewer_id', auth()->id())->where('reviewed_user_id', $user->id)->exists()) {
            return back()->with('error', 'Već ste ostavili recenziju ovom korisniku.');
        }

        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        try {
            Review::create([
                'reviewer_id'      => auth()->id(),
                'reviewed_user_id' => $user->id,
                'rating'           => $validated['rating'],
                'comment'          => isset($validated['comment']) ? strip_tags($validated['comment']) : null,
            ]);
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                return back()->with('error', 'Već ste ostavili recenziju ovom korisniku.');
            }
            throw $e;
        }

        $user->notify(new NewReviewNotification(auth()->user(), $validated['rating']));

        try {
            Mail::to($user->email)->queue(new NewReviewMail(
                $user->name,
                auth()->user()->name,
                $validated['rating'],
                $user->slug,
            ));
        } catch (\Throwable $e) { report($e); }

        return back()->with('success', 'Recenzija je dodata.');
    }

    public function update(Request $request, Review $review)
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $reviewedUser = $review->reviewedUser;

        $review->update([
            'rating'  => $validated['rating'],
            'comment' => isset($validated['comment']) ? strip_tags($validated['comment']) : null,
        ]);

        if ($reviewedUser) {
            $reviewedUser->notify(new ReviewUpdatedNotification(auth()->user(), $validated['rating']));
        }

        return back()->with('success', 'Recenzija je ažurirana.');
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);

        $reviewedUser = $review->reviewedUser;
        $reviewer = auth()->user();

        $review->delete();

        if ($reviewedUser) {
            $reviewedUser->notify(new ReviewDeletedNotification($reviewer));

            try {
                Mail::to($reviewedUser->email)->queue(new ReviewDeletedMail(
                    $reviewedUser->name,
                    $reviewer->name,
                ));
            } catch (\Throwable $e) { report($e); }
        }

        return back()->with('success', 'Recenzija je obrisana.');
    }
}
