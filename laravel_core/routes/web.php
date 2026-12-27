<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\WebEntryController;
use App\Http\Controllers\Api\V1\ExerciseCatalogController;
use App\Services\Auth\AdminAccess;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ClubStudioController;
use App\Http\Controllers\ClubTeamController;
use App\Http\Controllers\ClubMoneyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Media Serving Route (serves verified public images from storage/app/public/media)
Route::get('/media/{filename}', [MediaController::class, 'serve'])
    ->where('filename', '^media_[a-f0-9\-]{36}\.(jpg|png|webp)$');

// Dynamic White-Label SEO Sitemap & Robots.txt
Route::get('/sitemap.xml', [WebEntryController::class, 'sitemap']);
Route::get('/robots.txt', [WebEntryController::class, 'robots']);

Route::redirect('/account', '/athlete');
Route::get('/athlete', fn () => response()->view('athlete')->header('Cache-Control', 'no-store, private'));
$accessPage = fn (string $mode) => response()->view('access', ['mode' => $mode])
    ->header('Cache-Control', 'no-store, private')
    ->header('Referrer-Policy', 'same-origin');

Route::get('/athlete/login', fn () => $accessPage('customer-login'));
Route::get('/athlete/register', fn () => $accessPage('customer-register'));
Route::get('/admin/login', fn () => $accessPage('admin-login'));
Route::get('/admin/register', fn () => $accessPage('admin-register'));
Route::get('/admin', function (Request $request, WebEntryController $entry) {
    return AdminAccess::verified($request->user(), $request)
        ? $entry->show($request)
        : redirect('/admin/login');
});
Route::get('/athlete/membership-payment/{id}', [ClubMoneyController::class,'callback'])->whereUuid('id')->middleware('throttle:30,1');
Route::middleware(['athlete.auth','throttle:40,1'])->group(function () {
    Route::post('/athlete/memberships/{term}/pass', [ClubTeamController::class,'pass']);
    Route::post('/athlete/memberships/{term}/pay', [ClubMoneyController::class,'pay']);
    Route::post('/athlete/membership-payment/{id}/retry', [ClubMoneyController::class,'retry'])->whereUuid('id');
});
Route::get('/club-logo/{key}',[PlatformController::class,'logo'])->whereUuid('key');
Route::get('/notifications',[PlatformController::class,'inbox']);
Route::post('/notifications',[PlatformController::class,'preferences'])->middleware('throttle:60,1');
Route::middleware(['admin.auth','throttle:60,1'])->group(function () {
    Route::get('/admin/platform',[PlatformController::class,'index']);
    Route::post('/admin/platform/clubs/{club}',[PlatformController::class,'update'])->whereNumber('club');
    Route::post('/admin/platform/sms/{id}',[PlatformController::class,'queue'])->whereNumber('id');
    Route::post('/coach/studio/{club}/brand',[PlatformController::class,'brand'])->whereNumber('club');
});
Route::get('/coach/team', [ClubTeamController::class,'index']);
Route::post('/coach/team/{club}', [ClubTeamController::class,'manage'])->middleware(['admin.auth','throttle:30,1']);
Route::post('/coach/team/{club}/visit', [ClubTeamController::class,'visit'])->middleware('throttle:30,1');
Route::post('/coach/team/{club}/meal', [ClubTeamController::class,'meal'])->middleware('throttle:30,1');

Route::get('/athlete/memberships', [ClubStudioController::class, 'mine'])->middleware('athlete.auth');
Route::middleware('admin.auth')->group(function () {
    Route::get('/coach/studio', [ClubStudioController::class, 'index'])->name('club.studio');
    Route::post('/coach/studio/clubs', [ClubStudioController::class, 'club'])->middleware('throttle:30,1');
    Route::post('/coach/studio/{club}', [ClubStudioController::class, 'post'])->whereNumber('club')->middleware('throttle:60,1');
});

Route::get('/coach/athletes', fn () => response()->view('coach-athletes')->header('Cache-Control', 'no-store, private'));
Route::get('/coach/schedule', fn () => response()->view('coach-schedule')->header('Cache-Control', 'no-store, private')); 

Route::get('/coach/exercises', [ExerciseCatalogController::class, 'page'])->name('coach.exercises')->middleware('throttle:60,1');

// Dynamic White-Label SEO & SPA Entry Routes (Homepage, Products, Posts, Profile, Shop, Explore, Admin, Installer)
Route::get('/', [WebEntryController::class, 'show']);
Route::get('/products/{id}', [WebEntryController::class, 'show']);
Route::get('/product/{id}', [WebEntryController::class, 'show']);
Route::get('/posts/{id}', [WebEntryController::class, 'show']);
Route::get('/profile', [WebEntryController::class, 'show']);
Route::get('/coach', [WebEntryController::class, 'show']);
Route::get('/shop', [WebEntryController::class, 'show']);
Route::get('/explore', [WebEntryController::class, 'show']);
Route::get('/contact', [WebEntryController::class, 'show']);

Route::get('/{any?}', [WebEntryController::class, 'show'])
    ->where('any', '^(?!api|media|sitemap\.xml|robots\.txt).*$');

