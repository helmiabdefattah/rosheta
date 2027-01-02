<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLoginForm()
    {
        // If already authenticated as client, redirect to client dashboard
        if (Auth::guard('client')->check()) {
            return redirect()->route('client.dashboard');
        }

                // If already authenticated as user, redirect based on user type
        if (Auth::check()) {
            $user = Auth::user();
            // Redirect laboratory owners to their dashboard
            if ($user->laboratory_id) {
                return redirect()->route('laboratories.dashboard');
            }
            if ($user->is_delivery) {
                return redirect()->route('delivery.orders.index');
            }
            if ($user->pharmacy_id) {
                return redirect()->route('pharmacies.dashboard');
            }
            if ($user->nurse_id) {
                return redirect()->route('nurse.dashboard');
            }
            if ($user->charitable_organization_id) {
                return redirect()->route('user.profile.edit');
            }
            // Doctors first: Clinic Quick Setup registers the doctor's own login
            // as the clinic's manager (clinics.user_id), so those accounts match
            // managedClinic too and used to land on the clinic staff portal.
            if ($user->doctor()->exists()) {
                return redirect()->route('doctor.dashboard');
            }
            if ($user->managedClinic) {
                return redirect()->route('clinic.dashboard');
            }

            // Doctor's assistant → clinic (design) system assistant workspace
            if ($user->doctor_id) {
                return redirect()->route('practice.assistant.dashboard');
            }
            // Redirect other users to admin dashboard
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle a login request.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string', // Changed from 'email' to 'string' to accept phone or email
            'password' => 'required|string',
        ]);

        $login = $request->email; // Can be email or phone number
        $password = $request->password;
        $remember = $request->filled('remember');

        LoginLimiter::attempt($login, $request->ip(), 'email');

        // First, try to authenticate as a User (admin/lab owner) - only by email
        $user = User::where(function($query) use ($login) {
            $query->where('email', $login)
                ->orWhere('phone_number', $login);
        })->first();
        if ($user && Hash::check($password, $user->password)) {
            LoginLimiter::passed($login, $request->ip());
            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    'email' => [
                        app()->getLocale() === 'ar'
                            ? 'حسابك غير مفعّل. يرجى التواصل مع الإدارة لتفعيل الحساب.'
                            : 'Your account is not active. Please contact the administration to activate it.',
                    ],
                ]);
            }

            // An assistant cannot work while the doctor they assist is deactivated.
            $doctorAccount = $user->supervisingDoctorAccount();
            if ($doctorAccount && ! $doctorAccount->is_active) {
                throw ValidationException::withMessages([
                    'email' => [
                        app()->getLocale() === 'ar'
                            ? 'حساب الطبيب الذي تعمل معه غير مفعّل. يرجى التواصل مع الإدارة.'
                            : 'The account of the doctor you work with is not active. Please contact the administration.',
                    ],
                ]);
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();

            // Trigger FCM token refresh after login
            $request->session()->put('fcm_token_refresh', true);

            // Redirect laboratory owners to their dashboard
            if ($user->laboratory_id) {
                return redirect()->route('laboratories.dashboard');
            }
            if ($user->is_delivery) {
                return redirect()->route('delivery.orders.index');
            }
            if ($user->pharmacy_id) {
                return redirect()->route('pharmacies.dashboard');
            }
            if ($user->nurse_id) {
                return redirect()->route('nurse.dashboard');
            }
            if ($user->charitable_organization_id) {
                return redirect()->route('user.profile.edit');
            }
            // Doctors first — see the note in showLoginForm().
            if ($user->doctor()->exists()) {
                return redirect()->route('doctor.dashboard');
            }
            if ($user->managedClinic) {
                return redirect()->route('clinic.dashboard');
            }
            // Doctor's assistant → clinic (design) system assistant workspace
            if ($user->doctor_id) {
                return redirect()->route('practice.assistant.dashboard');
            }
            // Redirect other users to admin dashboard
            return redirect()->route('admin.dashboard');
        }

        // Then, try to authenticate as a Client - by email or phone number
        $client = Client::where(function($query) use ($login) {
            $query->where('email', $login)
                ->orWhere('phone_number', $login);
        })->first();

        if ($client && Hash::check($password, $client->password)) {
            LoginLimiter::passed($login, $request->ip());
            Auth::guard('client')->login($client, $remember);
            $request->session()->regenerate();

            // Trigger FCM token refresh after login
            $request->session()->put('fcm_token_refresh', true);

            return redirect()->route('client.dashboard');
        }

        throw ValidationException::withMessages([
            'email' => [__('The provided credentials are incorrect.')],
        ]);
    }

    /**
     * Developer mode only: sign in as an admin without a password.
     *
     * An admin is a User with is_admin set and no provider attached.
     * DEV_ADMIN_EMAIL in .env pins a specific account.
     */
    public function devLoginAdmin(Request $request)
    {
        abort_unless(app()->environment('local'), 404);

        $email = env('DEV_ADMIN_EMAIL');

        $admin = $email
            ? User::where('email', $email)->first()
            : User::where('is_active', true)
                ->where('is_admin', true)
                ->whereNull('laboratory_id')
                ->whereNull('pharmacy_id')
                ->whereNull('nurse_id')
                ->whereNull('charitable_organization_id')
                ->whereNull('doctor_id')
                ->whereDoesntHave('doctor')
                ->whereDoesntHave('managedClinic')
                ->orderBy('id')
                ->first();

        if (! $admin) {
            throw ValidationException::withMessages([
                'email' => ['No admin account found for developer login.'],
            ]);
        }

        Auth::guard('client')->logout();
        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        // This browser stops getting the account's notifications.
        (Auth::guard('client')->user() ?? Auth::user())?->forceFill(['fcm_token_web' => null])->save();

        // Logout from both guards
        if (Auth::guard('client')->check()) {
            Auth::guard('client')->logout();
        } else {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
