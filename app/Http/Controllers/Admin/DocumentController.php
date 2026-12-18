<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'documentable_type' => ['required', 'string', Rule::in(['client', 'project'])],
            'documentable_id' => ['required', 'integer'],
            'category' => ['required', 'string', Rule::in(['agreement', 'proposal', 'requirements', 'deliverable', 'other'])],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'max:10240'],
            'is_confidential' => ['boolean'],
        ]);

        $id = (int) $validated['documentable_id'];
        $owner = $validated['documentable_type'] === 'client'
            ? Client::query()->findOrFail($id)
            : Project::query()->findOrFail($id);

        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('documents', 'local');

        $document = Document::query()->create([
            'documentable_type' => $owner->getMorphClass(),
            'documentable_id' => $owner->getKey(),
            'uploaded_by' => Auth::id(),
            'category' => $validated['category'],
            'title' => $validated['title'],
            'file_path' => $path,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $uploadedFile->getClientMimeType(),
            'file_size' => $uploadedFile->getSize(),
            'is_confidential' => $request->boolean('is_confidential', true),
        ]);

        AuditLogger::log('document.uploaded', $document, ['title' => $document->title]);

        return back()->with('success', "Document '{$document->title}' uploaded.");
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Document $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->file_path);
        $title = $document->title;
        $document->delete();

        AuditLogger::log('document.deleted', $document, ['title' => $title]);

        return back()->with('success', "Document '{$title}' deleted.");
    }
}
