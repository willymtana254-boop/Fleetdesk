<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\BackhaulLoad;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Verified brokers / farmers allowed to post return loads. A manager creating the account is the verification. */
class BrokerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fleet/brokers', [
            'items' => User::where('role', 'broker')
                ->select(['id', 'name', 'company', 'phone', 'email'])
                ->addSelect(['loads_count' => BackhaulLoad::selectRaw('count(*)')->whereColumn('posted_by', 'users.id')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $phone = Phone::require($data['phone']);
        if (User::where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'A user with this phone number already exists.']);
        }

        (new User)->forceFill([
            'name' => $data['name'],
            'company' => $data['company'] ?? null,
            'email' => strtolower($data['email']),
            'phone' => $phone,
            'role' => 'broker',
            'password' => $data['password'],
            'email_verified_at' => now(),
        ])->save();

        return back();
    }

    public function destroy(User $broker): RedirectResponse
    {
        abort_unless($broker->role === 'broker', 404);
        abort_if(BackhaulLoad::where('posted_by', $broker->id)->exists(), 422, 'This broker has posted loads and cannot be deleted.');
        $broker->delete();

        return back();
    }
}
