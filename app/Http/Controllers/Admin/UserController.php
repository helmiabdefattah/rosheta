<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['pharmacy', 'laboratory'])->orderByDesc('id');

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhereHas('pharmacy', function ($q) use ($term) {
                        $q->where('name', 'like', $term);
                    })
                    ->orWhereHas('laboratory', function ($q) use ($term) {
                        $q->where('name', 'like', $term);
                    });
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create', ['cities' => City::orderBy('name')->pluck('name', 'id')]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            // Pharmacies call the delivery person on this number.
            'phone_number' => 'nullable|required_if_accepted:is_delivery|string|max:20|unique:users,phone_number',
            'is_delivery' => 'nullable|boolean',
            'city_id' => 'nullable|exists:cities,id',
            'pharmacy_id' => 'nullable|exists:pharmacies,id',
            'laboratory_id' => 'nullable|exists:laboratories,id',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = new User($validated);
        $user->is_delivery = $request->boolean('is_delivery');
        // A user made here who is not a delivery person and has no pharmacy or lab is a platform admin.
        $user->is_admin = ! $user->is_delivery && empty($validated['pharmacy_id']) && empty($validated['laboratory_id']);
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم إنشاء المستخدم بنجاح' : 'User created successfully');
    }

    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['user' => $user, 'cities' => City::orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'phone_number' => [$user->is_delivery ? 'required' : 'nullable', 'string', 'max:20', 'unique:users,phone_number,' . $user->id],
            'city_id' => 'nullable|exists:cities,id',
            'pharmacy_id' => 'nullable|exists:pharmacies,id',
            'laboratory_id' => 'nullable|exists:laboratories,id',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['notification_sound'] = $request->has('notification_sound');

        // Only delivery accounts are switched on and off here; pharmacies and labs have their own switch.
        if ($user->is_delivery) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $user->update($validated);

        // Orders not collected yet go back to the others.
        if ($user->is_delivery && $user->wasChanged('is_active') && ! $user->is_active) {
            Order::where('delivery_user_id', $user->id)->where('status', 'preparing')->get()
                ->each(fn ($order) => app(OrderWorkflow::class)->releaseDelivery($order));
        }

        return redirect()->route('admin.users.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث المستخدم بنجاح' : 'User updated successfully');
    }

    public function destroy(User $user)
    {
        // The orders would lose who holds them, or whose cash is still out.
        if (Order::openForCourier($user)->exists()) {
            return redirect()->route('admin.users.index')->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف المندوب وعنده طلبات لم تُسلَّم أو مبالغ لم تُسدَّد للصيدلية.'
                : 'This delivery person still has orders to deliver or cash to hand over.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حذف المستخدم بنجاح' : 'User deleted successfully');
    }
}
