<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fleet/clients', [
            'items' => Client::withCount('trips')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
        ]);

        Client::create([...$data, 'phone' => Phone::require($data['phone'])]);

        return back();
    }

    public function destroy(Client $client): RedirectResponse
    {
        abort_if($client->trips()->exists(), 422, 'This client has trips and cannot be deleted.');
        $client->delete();

        return back();
    }
}
