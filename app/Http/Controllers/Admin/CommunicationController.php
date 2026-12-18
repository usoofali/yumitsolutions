<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Communication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    public function store(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'channel' => ['required', 'string', Rule::in(['call', 'whatsapp', 'email', 'meeting', 'consultation', 'note'])],
            'subject' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:5000'],
            'communicated_at' => ['nullable', 'date'],
        ]);

        $record = $client->communications()->create([
            ...$validated,
            'user_id' => Auth::id(),
            'communicated_at' => $validated['communicated_at'] ?? now(),
        ]);

        AuditLogger::log('communication.logged', $record, ['client_id' => $client->id, 'channel' => $record->channel]);

        return back()->with('success', 'Communication record logged.');
    }

    public function destroy(Communication $communication): RedirectResponse
    {
        $communication->delete();

        return back()->with('success', 'Communication record removed.');
    }
}
