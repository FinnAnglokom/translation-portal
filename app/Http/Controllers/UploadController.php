<?php

namespace App\Http\Controllers;

use App\Models\UploadSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Receives large files in small chunks so a dropped connection only
 * repeats one chunk, and each request stays under the host's PHP limits.
 */
class UploadController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $maxBytes = config('portal.max_upload_mb') * 1024 * 1024;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.$maxBytes],
            'extension' => ['required', 'string', Rule::in(config('portal.allowed_extensions'))],
        ], [
            'extension.in' => 'This file type is not accepted.',
            'size.max' => 'This file is larger than '.config('portal.max_upload_mb').' MB.',
        ]);

        $chunkBytes = config('portal.chunk_size_mb') * 1024 * 1024;

        $upload = UploadSession::create([
            'user_id' => $request->user()->id,
            'original_name' => basename(str_replace('\\', '/', $validated['name'])),
            'size' => $validated['size'],
            'total_chunks' => (int) ceil($validated['size'] / $chunkBytes),
        ]);

        return response()->json([
            'id' => $upload->id,
            'chunk_size' => $chunkBytes,
            'total_chunks' => $upload->total_chunks,
        ], 201);
    }

    public function status(Request $request, UploadSession $upload): JsonResponse
    {
        abort_unless($upload->user_id === $request->user()->id, 404);

        $directory = storage_path('app/'.$upload->chunkDirectory());
        $received = [];

        for ($index = 0; $index < $upload->total_chunks; $index++) {
            if (is_file($directory.'/'.$index)) {
                $received[] = $index;
            }
        }

        return response()->json(['received' => $received]);
    }

    public function chunk(Request $request, UploadSession $upload, int $index): JsonResponse
    {
        abort_unless($upload->user_id === $request->user()->id, 404);
        abort_if($index >= $upload->total_chunks || $upload->completed_at !== null, 422, 'Unexpected chunk.');

        $request->validate(['chunk' => ['required', 'file']]);

        $request->file('chunk')->move(storage_path('app/'.$upload->chunkDirectory()), (string) $index);

        return response()->json(['received' => $index]);
    }
}
