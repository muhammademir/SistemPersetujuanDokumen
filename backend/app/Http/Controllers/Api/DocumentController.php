<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Exceptions\TransitionNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Jobs\ProcessDocumentUpload;
use App\Models\Application;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentController extends Controller
{
    use AuthorizesRequests;

    public const MAX_DOCUMENTS_PER_APPLICATION = 20;

    public function store(StoreDocumentRequest $request, Application $application)
    {
        // ApplicationPolicy::update already restricts to owner + draft/revision_required
        $this->authorize('update', $application);

        $files = $request->file('files', []);
        $storedPaths = [];

        try {
            $docs = DB::transaction(function () use ($application, $request, $files, &$storedPaths) {
                $lockedApp = Application::lockForUpdate()->findOrFail($application->id);

                if (! in_array($lockedApp->status, [ApplicationStatus::Draft, ApplicationStatus::RevisionRequired], true)) {
                    throw new TransitionNotAllowedException(
                        'Dokumen hanya dapat diunggah saat permohonan berstatus draft atau perlu revisi.'
                    );
                }

                $existingCount = $lockedApp->documents()->count();
                if ($existingCount + count($files) > self::MAX_DOCUMENTS_PER_APPLICATION) {
                    throw ValidationException::withMessages([
                        'files' => ['Maksimal '.self::MAX_DOCUMENTS_PER_APPLICATION.' berkas per permohonan.'],
                    ]);
                }

                return collect($files)->map(function ($file) use ($lockedApp, $request, &$storedPaths) {
                    $path = $file->store("applications/{$lockedApp->id}", 'local');
                    $storedPaths[] = $path;

                    $safeName = basename(str_replace(["\0", '/', '\\'], '', $file->getClientOriginalName()));

                    return $lockedApp->documents()->create([
                        'uploaded_by'     => $request->user()->id,
                        'original_name'   => $safeName !== '' ? $safeName : 'document',
                        'path'            => $path,
                        'mime_type'       => $file->getMimeType(),
                        'size_bytes'      => $file->getSize(),
                        'revision_number' => $lockedApp->revision_count,
                    ]);
                });
            });
        } catch (\Throwable $e) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }
            throw $e;
        }

        $saved = $docs->map(function ($doc) {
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
