<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use App\Services\DriverCommands;
use App\Services\Messaging\DriverMessenger;
use App\Services\Messaging\MockMessenger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(DriverMessenger $messenger): Response
    {
        return Inertia::render('fleet/messages/index', [
            'messages' => Message::latest('id')->limit(80)->get()->reverse()->values(),
            'drivers' => User::where('role', 'driver')->orderBy('name')->get(['id', 'name', 'phone']),
            'isMock' => $messenger instanceof MockMessenger,
        ]);
    }

    /** Test mode: act as a driver sending a WhatsApp/SMS message (optionally with a photo). */
    public function simulate(Request $request, DriverMessenger $messenger, DriverCommands $commands): RedirectResponse
    {
        abort_unless($messenger instanceof MockMessenger, 404);

        $data = $request->validate([
            'channel' => ['required', Rule::in(['whatsapp', 'sms'])],
            'from' => ['required', 'string', 'max:20'],
            'text' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:10240'],
        ]);

        $media = null;
        if ($file = $request->file('photo')) {
            $media = ['bytes' => $file->get(), 'mime' => $file->getMimeType() ?: 'image/jpeg'];
        }

        $commands->handle($data['channel'], $data['from'], $data['text'] ?? null, $media);

        return back();
    }
}
