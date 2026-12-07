<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminActionController;
use App\Http\Controllers\Admin\AdminAdvertisementController;
use App\Http\Controllers\Admin\AdminFeedbackController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\AdvertisementTrashController;
use App\Http\Controllers\UserAdvertisementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [AdvertisementController::class, 'publicIndex'])->name('home');

Route::get('/kontakt',  [ContactController::class, 'index'])->name('contact');
Route::post('/kontakt', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:contact');

Route::get('/cesta-pitanja',      [FaqController::class, 'index'])->name('faq');
Route::get('/uslovi-koriscenja',  [FaqController::class, 'terms'])->name('terms');
Route::get('/politika-privatnosti', [FaqController::class, 'privacy'])->name('privacy');
Route::get('/o-nama',             [FaqController::class, 'about'])->name('about');

Route::get('/sitemap.xml',               [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-static.xml',        [SitemapController::class, 'static'])->name('sitemap.static');
Route::get('/sitemap-categories.xml',    [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-advertisements.xml', [SitemapController::class, 'advertisements'])->name('sitemap.advertisements');
Route::get('/sitemap-cities.xml',        [SitemapController::class, 'cities'])->name('sitemap.cities');

Route::middleware('auth')->group(function () {
    Route::get('/obavestenja', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/obavestenja/{id}/procitano', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/obavestenja/procitaj-sve', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::delete('/obavestenja/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/lozinka', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/sacuvani', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/sacuvani/{advertisement}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
});

// 'verified': ads can be posted/managed only after confirming the email address.
Route::middleware(['auth', 'verified', 'isCustomer'])->group(function () {
    Route::get('/moji-oglasi', [UserAdvertisementController::class, 'userIndex'])->name('advertisements.user');
    Route::get('/postavi-oglas', [UserAdvertisementController::class, 'create'])->name('advertisements.create');
    Route::post('/oglasi', [UserAdvertisementController::class, 'store'])->name('advertisements.store');
    Route::get('/oglasi/uredi/{slug}', [UserAdvertisementController::class, 'edit'])->name('advertisements.edit');
    Route::put('/oglasi/{slug}/azuriraj', [UserAdvertisementController::class, 'update'])->name('advertisements.update');
    Route::delete('/oglasi/{id}', [UserAdvertisementController::class, 'destroy'])->name('advertisements.destroy');
    Route::get('/obrisani-oglasi', [AdvertisementTrashController::class, 'trash'])->name('advertisements.trash');
    Route::delete('/oglasi/trajno-brisi/{id}', [AdvertisementTrashController::class, 'forceDelete'])->name('advertisements.forceDelete');
    Route::patch('/oglasi/{id}/vrati', [AdvertisementTrashController::class, 'restore'])->name('advertisements.restore');
    Route::patch('/oglasi/{id}/obnovi', [AdvertisementTrashController::class, 'renew'])->name('advertisements.renew');
    Route::delete('/slike-oglasa/{image}', [UserAdvertisementController::class, 'destroyImage'])->name('advertisement-images.destroy');
});

Route::middleware(['auth', 'isAdmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/statistika', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::resource('/kategorije', CategoryController::class)->parameters(['kategorije' => 'category']);
    Route::resource('/oglasi', AdminAdvertisementController::class)->except(['show', 'create', 'store'])->parameters(['oglasi' => 'advertisement']);
    Route::patch('/oglasi/{advertisement}/pin', [AdminAdvertisementController::class, 'togglePin'])->name('advertisements.pin');
    Route::patch('/oglasi/{advertisement}/pin-category', [AdminAdvertisementController::class, 'togglePinCategory'])->name('advertisements.pin-category');
    Route::patch('/oglasi/{advertisement}/obnovi', [AdminAdvertisementController::class, 'renew'])->name('advertisements.renew');
    Route::post('/oglasi/bulk-action', [AdminAdvertisementController::class, 'bulkAction'])->name('advertisements.bulk');
    Route::patch('/korisnici/{customer}/verifikacija', [AdminCustomerController::class, 'toggleCompanyVerification'])->name('korisnici.verify');
    Route::resource('/korisnici', AdminCustomerController::class)
        ->except(['show'])
        ->parameters(['korisnici' => 'customer']);
    Route::get('/prijave', [AdminReportController::class, 'index'])->name('reports.index');
    Route::patch('/prijave/{report}/resolve', [AdminReportController::class, 'resolve'])->name('reports.resolve');
    Route::delete('/prijave/{report}', [AdminReportController::class, 'destroy'])->name('reports.destroy');
    Route::get('/utisci', [AdminFeedbackController::class, 'index'])->name('feedbacks.index');
    Route::get('/dnevnik', [AdminActionController::class, 'index'])->name('actions.index');
    Route::patch('/utisci/{feedback}/read', [AdminFeedbackController::class, 'markRead'])->name('feedbacks.read');
    Route::delete('/utisci/{feedback}', [AdminFeedbackController::class, 'destroy'])->name('feedbacks.destroy');
});

Route::post('/oglasi/{advertisement}/prijavi', [ReportController::class, 'store'])->name('advertisements.report')->middleware('throttle:report');
Route::post('/feedback', [FeedbackController::class, 'store'])->name('feedback.store')->middleware('throttle:feedback');

Route::get('/oglas/{slug}', [AdvertisementController::class, 'show'])->name('advertisements.show');
Route::post('/oglas/{slug}/poziv', [AdvertisementController::class, 'trackPhoneClick'])->name('advertisements.phone-click')->middleware('throttle:phone-click');
Route::get('/korisnik/{user}', [UserController::class, 'show'])->name('user.show');

// Reviews — login-gate sets intended URL so user returns here after login
Route::get('/korisnik/{user}/recenzija-prijava', [ReviewController::class, 'loginThenReview'])->middleware('auth')->name('reviews.login');
Route::post('/korisnik/{user}/recenzije', [ReviewController::class, 'store'])->middleware(['auth', 'verified', 'throttle:review'])->name('reviews.store');
Route::put('/recenzije/{review}', [ReviewController::class, 'update'])->middleware(['auth', 'verified', 'throttle:review'])->name('reviews.update');
Route::delete('/recenzije/{review}', [ReviewController::class, 'destroy'])->middleware('auth')->name('reviews.destroy');
// Old (pre-December 2026) category URLs are 301-redirected to the new categories.
Route::middleware(\App\Http\Middleware\RedirectLegacyCategoryUrls::class)->group(function () {
    Route::get('/kategorija/{parent}/{child}/{city}', [AdvertisementController::class, 'byCategoryChildCity'])
        ->name('advertisements.byCategoryChildCity');
    Route::get('/kategorija/{parent}/{city}', [AdvertisementController::class, 'byCategoryCity'])
        ->name('advertisements.byCategoryCity');
    Route::get('/kategorija/{parent}/{child?}', [AdvertisementController::class, 'byCategory'])
        ->name('advertisements.byCategory');
});

require __DIR__.'/auth.php';
