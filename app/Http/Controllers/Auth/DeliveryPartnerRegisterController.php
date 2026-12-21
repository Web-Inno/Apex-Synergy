<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DeliveryPartnerRegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DeliveryPartnerRegisterController extends Controller
{
    public function create(): JsonResponse
    {
        return response()->json([
            'role' => 'delivery_partner',
            'submit_url' => route('register.delivery-partner.store'),
            'vehicle_types' => ['bicycle', 'motorcycle', 'car', 'van'],
            'fields' => [
                'name',
                'email',
                'phone',
                'password',
                'password_confirmation',
                'vehicle_type',
                'vehicle_number',
                'nrc_number',
                'nrc_front_image',
                'nrc_back_image',
                'identity_document',
                'license_document',
            ],
        ]);
    }

    public function store(DeliveryPartnerRegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $nrcFrontPath = $request->file('nrc_front_image')?->store('documents/delivery-partners/nrc', 'local');
        $nrcBackPath = $request->file('nrc_back_image')?->store('documents/delivery-partners/nrc', 'local');
        $identityDocumentPath = $request->file('identity_document')?->store('documents/delivery-partners/identity', 'local');
        $licenseDocumentPath = $request->file('license_document')?->store('documents/delivery-partners/license', 'local');

        $user = DB::transaction(function () use ($validated, $nrcFrontPath, $nrcBackPath, $identityDocumentPath, $licenseDocumentPath) {
            $bikerRole = Role::where('slug', 'delivery_partner')->firstOrFail();

            $user = User::create([
                'role_id' => $bikerRole->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'status' => 'active',
            ]);

            $user->deliveryPartnerProfile()->create([
                'vehicle_type' => $validated['vehicle_type'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'nrc_number' => $validated['nrc_number'],
                'nrc_front_image' => $nrcFrontPath,
                'nrc_back_image' => $nrcBackPath,
                'identity_document' => $identityDocumentPath,
                'license_document' => $licenseDocumentPath,
                'verification_status' => 'pending',
                'availability_status' => 'offline',
            ]);

            $user->recordLogin();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->dashboardRoute(), absolute: false));
    }
}
