<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Truck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TruckController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fleet/trucks', [
            'items' => Truck::withCount('trips')->orderBy('plate')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plate' => ['required', 'string', 'max:20', 'unique:trucks,plate'],
            'make' => ['nullable', 'string', 'max:60'],
            'capacity_kg' => ['nullable', 'integer', 'min:1'],
        ]);

        Truck::create([...$data, 'plate' => strtoupper(trim($data['plate']))]);

        return back();
    }

    public function destroy(Truck $truck): RedirectResponse
    {
        abort_if($truck->trips()->exists(), 422, 'This truck has trips and cannot be deleted.');
        $truck->delete();

        return back();
    }
}
