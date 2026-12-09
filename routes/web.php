<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Business\BusinessController;
use App\Http\Controllers\Business\DashboardController;
use App\Http\Controllers\Events\EventController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\BusinessController as PublicBusinessController;
use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\Public\HomeController::class, 'index'])->name('home');

// Public Pages
Route::get('/things-to-do', [App\Http\Controllers\Public\PageController::class, 'thingsToDo'])->name('pages.things-to-do');
Route::view('/photo-spots', 'pages.photo-spots')->name('pages.photo-spots');
Route::get('/places-to-shop', [App\Http\Controllers\Public\PageController::class, 'placesToShop'])->name('pages.places-to-shop');
Route::get('/food-drinks', [App\Http\Controllers\Public\PageController::class, 'foodDrinks'])->name('pages.food-drinks');
Route::get('/stay', [App\Http\Controllers\Public\PageController::class, 'stay'])->name('pages.stay');
Route::get('/plan-a-visit', [App\Http\Controllers\Public\PageController::class, 'planAVisit'])->name('pages.plan-a-visit');
Route::get('/map', [App\Http\Controllers\Public\MapController::class, 'index'])->name('pages.map');
Route::get('/visitors-guide', [App\Http\Controllers\Public\VisitorsGuideController::class, 'show'])->name('pages.visitors-guide');
Route::get('/visitors-guide/download', [App\Http\Controllers\Public\VisitorsGuideController::class, 'download'])
    ->middleware('throttle:20,1')
    ->name('visitors-guide.download');
// "Downtown Days" (formerly First Fridays). Route name/view/CMS key stay
// `first-fridays` internally; only the public URL + display copy were renamed.
// Old /first-fridays 301s to /downtown-days via the redirect system.
Route::get('/downtown-days', [App\Http\Controllers\Public\PageController::class, 'downtownDays'])->name('pages.first-fridays');
Route::get('/meeting-spaces', [App\Http\Controllers\Public\PageController::class, 'meetingSpaces'])->name('pages.meeting-spaces');
Route::get('/dora', [App\Http\Controllers\Public\PageController::class, 'dora'])->name('pages.dora');
Route::get('/revitalization', [App\Http\Controllers\Public\PageController::class, 'revitalization'])->name('pages.revitalization');
Route::get('/media', [App\Http\Controllers\Public\PageController::class, 'media'])->name('pages.media');
Route::get('/contact', [App\Http\Controllers\Public\ContactController::class, 'show'])->name('pages.contact');
Route::post('/contact', [App\Http\Controllers\Public\ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');
Route::get('/historic-walking-tour', [App\Http\Controllers\Public\WalkingTourController::class, 'index'])->name('pages.historic-walking-tour');
Route::get('/privacy-policy', [App\Http\Controllers\Public\PageController::class, 'privacyPolicy'])->name('pages.privacy-policy');
Route::get('/terms-of-service', [App\Http\Controllers\Public\PageController::class, 'termsOfService'])->name('pages.terms-of-service');

// SEO / crawlers
Route::get('/sitemap.xml', [App\Http\Controllers\Public\SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [App\Http\Controllers\Public\CrawlerController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [App\Http\Controllers\Public\CrawlerController::class, 'llms'])->name('llms');

// Public Events
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

// Public Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Day Agendas (itineraries) — same URLs as the old WordPress site
Route::get('/day-agendas', [App\Http\Controllers\Public\DayAgendaController::class, 'index'])->name('day-agendas.index');
Route::get('/day-agenda/{dayAgenda:slug}', [App\Http\Controllers\Public\DayAgendaController::class, 'show'])->name('day-agendas.show');

// Claim / add your business (review queue; never edits a listing directly)
Route::get('/claim-your-business', [App\Http\Controllers\Public\BusinessClaimController::class, 'create'])->name('business-claims.create');
Route::get('/claim-your-business/listing/{business}', [App\Http\Controllers\Public\BusinessClaimController::class, 'prefill'])
    ->whereNumber('business')->middleware('throttle:60,1')->name('business-claims.prefill');
Route::post('/claim-your-business', [App\Http\Controllers\Public\BusinessClaimController::class, 'store'])
    ->middleware('throttle:5,1')->name('business-claims.store');
// The old self-serve owner sign-up was replaced by the claim form.
Route::permanentRedirect('/register', '/claim-your-business');

// Public Business Directory
Route::get('/businesses', [PublicBusinessController::class, 'index'])->name('businesses.index');
Route::get('/businesses/category/{category:slug}', [PublicBusinessController::class, 'category'])->name('businesses.category');
Route::get('/businesses/{business:slug}', [PublicBusinessController::class, 'show'])->name('businesses.show');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [LogoutController::class, 'logout'])->middleware('auth')->name('logout');

// Email verification
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// Business Owner Portal
Route::prefix('portal')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('business.dashboard');
    Route::get('/business/create', [BusinessController::class, 'create'])->name('business.create');
    Route::post('/business', [BusinessController::class, 'store'])->name('business.store');
    Route::get('/business/{business}/edit', [BusinessController::class, 'edit'])->name('business.edit');
    Route::put('/business/{business}', [BusinessController::class, 'update'])->name('business.update');

    // Events Management
    Route::get('/events', [EventController::class, 'myEvents'])->name('business.events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
});

// Legacy WordPress URL redirects — runs only when nothing else matched.
// Keep this LAST.
Route::fallback([RedirectController::class, 'handle']);
