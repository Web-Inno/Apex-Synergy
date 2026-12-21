<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $verifiedOtp = $request->session()->get('sms_otp_verified');
        $verifiedPhone = is_array($verifiedOtp) ? ($verifiedOtp['phone'] ?? null) : null;

        if ($verifiedPhone && User::where('phone', $verifiedPhone)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account with this phone number already exists. Please sign in instead.',
            ]);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $verifiedPhone,
            'password' => Hash::make($request->password),
        ]);

        if ($verifiedPhone) {
            $user->forceFill(['phone_verified_at' => now()])->save();
            $request->session()->forget('sms_otp_verified');
        }

        $user->ensureCustomerRoleAndProfile();
        $user->recordLogin();

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->dashboardRoute(), absolute: false));
    }
}
