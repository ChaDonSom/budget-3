<?php

use App\Actions\Permissions\ShareAccountHolderToUserByNameOrEmail;
use App\Http\Controllers\UserProfileController;
use Illuminate\Http\Request;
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

// The SPA build is copied into public/ on Laravel Cloud; serve its shell at the root (the router uses hash history).
Route::get('/', fn () => response()->file(public_path('index.html')));

// TODO:
/**
 * If you choose to disable Fortify's views and you will be implementing password reset features for your application,
 * you should still define a route named password.reset that is responsible for displaying your application's
 * "reset password" view. This is necessary because Laravel's Illuminate\Auth\Notifications\ResetPassword
 * notification will generate the password reset URL via the password.reset named route.
 */
Route::get('/password-reset', function () {
    return view('app');
})->name('password.reset');

Route::post('/user/share-by-search', [UserProfileController::class, 'shareBySearch']);
Route::post('/user/remove-shared-user', [UserProfileController::class, 'removeSharedUser']);