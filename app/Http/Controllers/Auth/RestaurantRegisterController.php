<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RestaurantRegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RestaurantRegisterController extends Controller
{
    public function create(): JsonResponse
    {
        return response()->json([
            'role' => 'restaurant',
            'submit_url' => route('register.restaurant.store'),
            'fields' => [
                'name',
                'email',
                'phone',
                'password',
                'password_confirmation',
                'restaurant_name',
                'restaurant_phone',
                'restaurant_email',
                'description',
                'nrc_number',
                'nrc_front_image',
                'nrc_back_image',
                'business_document',
            ],
        ]);
    }

    public function store(RestaurantRegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $nrcFrontPath = $request->file('nrc_front_image')?->store('documents/restaurants/nrc', 'local');
        $nrcBackPath = $request->file('nrc_back_image')?->store('documents/restaurants/nrc', 'local');
        $businessDocumentPath = $request->file('business_document')?->store('documents/restaurants/business', 'local');

        $user = DB::transaction(function () use ($validated, $nrcFrontPath, $nrcBackPath, $businessDocumentPath) {
            $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();

            $user = User::create([
                'role_id' => $restaurantRole->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'status' => 'active',
            ]);

            $baseSlug = Str::slug($validated['restaurant_name']);
            $slug = $baseSlug.'-'.Str::lower(Str::random(6));

            $user->restaurantProfile()->create([
                'name' => $validated['restaurant_name'],
                'slug' => $slug,
                'phone' => $validated['restaurant_phone'],
                'email' => $validated['restaurant_email'] ?? $validated['email'],
                'description' => $validated['description'] ?? null,
                'nrc_number' => $validated['nrc_number'],
                'nrc_front_image' => $nrcFrontPath,
                'nrc_back_image' => $nrcBackPath,
                'business_document' => $businessDocumentPath,
                'approval_status' => 'pending',
            ]);

            $user->recordLogin();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->dashboardRoute(), absolute: false));
    }
}
