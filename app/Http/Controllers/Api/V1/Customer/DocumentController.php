<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserDocumentResource;
use App\Models\UserDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Reusable saved documents (passport scan, photo, national ID). Visa documents
 * attached to an application live in the visa module; these are the customer's
 * reusable copies.
 */
class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'string', 'max:40'],
            'traveler_id' => ['sometimes', 'integer', 'exists:travelers,id'],
        ]);

        $query = $request->user()->documents()->latest('id');

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (! empty($validated['traveler_id'])) {
            $query->where('traveler_id', (int) $validated['traveler_id']);
        }

        return UserDocumentResource::collection($query->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['passport', 'photo', 'national_id', 'visa', 'other'])],
            'traveler_id' => ['nullable', 'integer', 'exists:travelers,id'],
            'file' => ['required', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240),
                'mimes:'.implode(',', (array) config('traway.uploads.document_mimes', ['pdf', 'jpg', 'jpeg', 'png']))],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        if (! empty($validated['traveler_id'])) {
            $request->user()->travelers()->findOrFail((int) $validated['traveler_id']);
        }

        $file = $validated['file'];
        $path = $file->store('user-documents/'.$request->user()->getKey(), 'local');

        $document = $request->user()->documents()->create([
            'traveler_id' => $validated['traveler_id'] ?? null,
            'type' => $validated['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return (new UserDocumentResource($document))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, UserDocument $document): JsonResponse
    {
        abort_unless((int) $document->user_id === (int) $request->user()->getKey(), 404);

        Storage::disk('local')->delete($document->file_path);

        $document->delete();

        return response()->json(null, 204);
    }
}
