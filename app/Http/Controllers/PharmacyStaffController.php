<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** The pharmacy owner's own list of people who may sign in to the pharmacy. */
class PharmacyStaffController extends Controller
{
    public function index()
    {
        $pharmacy = $this->ownPharmacy();

        return view('pharmacies.staff.index', [
            'staff' => User::where('pharmacy_id', $pharmacy->id)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $pharmacy = $this->ownPharmacy();
        $data = $request->validate($this->rules() + ['password' => 'required|string|min:8']);

        User::create($data + ['pharmacy_id' => $pharmacy->id, 'is_active' => true]);

        return $this->back('تمت إضافة المستخدم.', 'User added.');
    }

    public function update(Request $request, User $staff)
    {
        $this->authorizeMember($staff);
        $data = $request->validate($this->rules($staff) + ['password' => 'nullable|string|min:8']);

        $staff->update(array_filter($data, fn ($value, $key) => $key !== 'password' || filled($value), ARRAY_FILTER_USE_BOTH));

        return $this->back('تم حفظ التغييرات.', 'Changes saved.');
    }

    public function destroy(User $staff)
    {
        $this->authorizeMember($staff);
        abort_if($staff->id === Auth::id(), 403);

        $staff->tokens()->delete();
        if (Offer::where('user_id', $staff->id)->exists() || Order::where('user_id', $staff->id)->exists()) {
            // Their offers stay on record, so the account is closed rather than deleted.
            $staff->update([
                'pharmacy_id' => null, 'is_active' => false, 'phone_number' => null,
                'email' => "removed-{$staff->id}@removed.invalid", 'password' => Str::random(40),
                'fcm_token_web' => null, 'fcm_token_mobile' => null,
            ]);
        } else {
            $staff->delete();
        }

        return $this->back('تم حذف المستخدم.', 'User removed.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user?->id,
            'phone_number' => 'nullable|string|max:20|unique:users,phone_number,'.$user?->id,
        ];
    }

    private function ownPharmacy(): Pharmacy
    {
        $pharmacy = Pharmacy::find(Auth::user()->pharmacy_id);
        abort_unless($pharmacy && (int) $pharmacy->user_id === (int) Auth::id(), 403);

        return $pharmacy;
    }

    private function authorizeMember(User $user): void
    {
        abort_unless((int) $user->pharmacy_id === (int) $this->ownPharmacy()->id, 403);
    }

    private function back(string $ar, string $en)
    {
        return redirect()->route('pharmacies.staff.index')->with('success', app()->getLocale() === 'ar' ? $ar : $en);
    }
}
