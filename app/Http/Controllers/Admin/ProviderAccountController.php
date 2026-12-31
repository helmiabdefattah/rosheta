<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laboratory;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Gives a login to a pharmacy or lab that was added without one. */
class ProviderAccountController extends Controller
{
    public function create(string $type, int $id)
    {
        $provider = $this->query($type)->findOrFail($id);
        if ($provider->users()->exists()) {
            return $this->alreadyHasLogin($type);
        }

        return view('admin.providers.account', compact('provider', 'type'));
    }

    public function store(Request $request, string $type, int $id)
    {
        $validated = $request->validate([
            'account_name' => 'required|string|max:255',
            'account_email' => 'required|email|max:255|unique:users,email',
            'account_phone' => 'required|string|max:50|unique:users,phone_number',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $created = DB::transaction(function () use ($type, $id, $validated) {
            // Locked, so a double click cannot make two owners.
            $provider = $this->query($type)->lockForUpdate()->findOrFail($id);
            if ($provider->users()->exists()) {
                return false;
            }

            $user = $provider->users()->create([
                'name' => $validated['account_name'],
                'email' => $validated['account_email'],
                'phone_number' => $validated['account_phone'],
                'password' => $validated['password'],
            ]);
            // Saving the owner also switches the login on or off to match the provider.
            $provider->update(['user_id' => $user->id]);

            return true;
        });

        if (! $created) {
            return $this->alreadyHasLogin($type);
        }

        return redirect()->route("admin.$type.index")->with('success', app()->getLocale() === 'ar'
            ? 'تم إنشاء حساب الدخول.'
            : 'Login account created.');
    }

    private function query(string $type)
    {
        return $type === 'pharmacies' ? Pharmacy::query() : Laboratory::query();
    }

    private function alreadyHasLogin(string $type)
    {
        return redirect()->route("admin.$type.index")->with('error', app()->getLocale() === 'ar'
            ? 'يوجد حساب دخول بالفعل.'
            : 'There is already a login account.');
    }
}
