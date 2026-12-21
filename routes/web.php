<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RestaurantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.public.home');
})->name('home');

Route::get('/restaurants', function (Request $request, RestaurantController $controller) {
    if ($request->expectsJson()) {
        return $controller->index();
    }

    return view('pages.public.restaurants.index');
})->name('restaurants.index');

Route::get('/restaurants/{slug}', function (string $slug) {
    return view('pages.public.restaurants.show', [
        'slug' => $slug,
    ]);
})->name('restaurants.show');

Route::get('/about-us', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json([
            'page' => 'about',
            'message' => 'About us page route ready.',
        ]);
    }

    return view('pages.public.about');
})->name('about');

Route::get('/contact-us', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json([
            'page' => 'contact',
            'message' => 'Contact us page route ready.',
        ]);
    }

    return view('pages.public.contact');
})->name('contact');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified', 'account.active'])->name('dashboard');

Route::middleware(['auth', 'account.active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'admin',
                'message' => 'Admin dashboard endpoint ready.',
            ]);
        })->name('dashboard');
    });

Route::middleware(['auth', 'account.active', 'role:restaurant'])
    ->prefix('restaurant')
    ->name('restaurant.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'restaurant',
                'approval_status' => auth()->user()?->restaurantProfile?->approval_status,
                'message' => 'Restaurant dashboard endpoint ready.',
            ]);
        })->name('dashboard');
    });

Route::middleware(['auth', 'account.active', 'role:delivery_partner'])
    ->prefix('delivery')
    ->name('delivery.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return response()->json([
                'role' => 'delivery_partner',
                'verification_status' => auth()->user()?->deliveryPartnerProfile?->verification_status,
                'message' => 'Delivery partner dashboard endpoint ready.',
            ]);
        })->name('dashboard');
    });

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
