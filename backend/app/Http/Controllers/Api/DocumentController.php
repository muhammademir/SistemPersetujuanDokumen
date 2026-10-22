<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Jobs\ProcessDocumentUpload;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class DocumentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreDocumentRequest $request, Application $application)
    {
        // ApplicationPolicy::update already restricts to owner + draft/revision_required
        $this->authorize('update', $application);

        $saved = collect($request->file('files'))->map(function ($file) use ($application, $request) {
            $path = $file->store("applications/{$application->id}", 'local');

            $safeName = basename(str_replace(["\0", '/', '\\'], '', $file->getClientOriginalName()));

            $doc = $application->documents()->create([
                'uploaded_by'     => $request->user()->id,
                'original_name'   => $safeName !== '' ? $safeName : 'document',
                'path'            => $path,
                'mime_type'       => $file->getMimeType(),
                'size_bytes'      => $file->getSize(),
                'revision_number' => $application->revision_count,
            ]);

            ProcessDocumentUpload::dispatch($doc);

            return [
                'id'              => $doc->id,
                'original_name'   => $doc->original_name,
                'mime_type'       => $doc->mime_type,
                'size_bytes'      => $doc->size_bytes,
                'revision_number' => $doc->revision_number,
                'uploaded_at'     => $doc->created_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'data' => $saved,
        ]);
    }
}
