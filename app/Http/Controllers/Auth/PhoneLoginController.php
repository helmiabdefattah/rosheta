<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PhoneAccount;
use App\Services\PhoneOtp;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Patients sign in — or create an account — with just their phone number:
 * step 1 sends a one-time code, step 2 checks it. A new number becomes a new
 * account (a name is optional); a known number signs into the existing one.
 */
class PhoneLoginController extends Controller
{
    private const SESSION = 'phone_login';

    public function show(Request $request): View
    {
        return view('auth.phone-login', [
            'pending' => $request->session()->get(self::SESSION),
        ]);
    }

    public function sendCode(Request $request, PhoneOtp $otp, PhoneAccount $accounts): RedirectResponse
    {
        $request->validate(['phone' => 'required|string|max:30']);
        $ar = app()->getLocale() === 'ar';

        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => $ar
                ? 'أدخل رقم موبايل مصري صحيح (مثل 01012345678).'
                : 'Enter a valid Egyptian mobile number (e.g. 01012345678).']);
        }

        $result = $otp->send($phone, $request->ip());
        if (! $result['sent']) {
            return back()->withInput()->withErrors(['phone' => $ar
                ? 'انتظر '.$result['retry_after'].' ثانية قبل طلب رمز جديد.'
                : 'Please wait '.$result['retry_after'].' seconds before asking for a new code.']);
        }

        $request->session()->put(self::SESSION, [
            'phone' => $phone,
            'is_new' => $accounts->find($phone) === null,
        ]);

        return redirect()->route('login.phone')
            ->with('status', $ar ? 'تم إرسال رمز التحقق إلى '.$phone : 'We sent a code to '.$phone)
            ->with('dev_code', $result['dev_code'] ?? null);
    }

    public function verify(Request $request, PhoneOtp $otp, PhoneAccount $accounts): RedirectResponse
    {
        $pending = $request->session()->get(self::SESSION);
        if (! $pending) {
            return redirect()->route('login.phone');
        }

        $request->validate([
            'code' => 'required|digits:'.config('otp.length', 6),
            'name' => 'nullable|string|max:255',
        ]);

        if (! $otp->verify($pending['phone'], $request->input('code'))) {
            return back()->withErrors(['code' => app()->getLocale() === 'ar'
                ? 'الرمز غير صحيح أو انتهت صلاحيته.'
                : 'That code is wrong or has expired.']);
        }

        [$client] = $accounts->findOrCreate($pending['phone'], $request->input('name'));

        $request->session()->forget(self::SESSION);
        Auth::guard('client')->login($client, true);
        $request->session()->regenerate();

        return redirect()->intended(route('client.dashboard'));
    }

    /** Use a different number. */
    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION);

        return redirect()->route('login.phone');
    }
}
