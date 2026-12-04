<?php

namespace App\Http\Controllers;

use App\Models\LessonAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateFileController extends Controller
{
    public function show(Request $request, LessonAsset $asset): BinaryFileResponse
    {
        Gate::authorize('download', $asset);
        abort_unless($asset->storage_disk === 'private', 404);
        $path = $asset->storage_path;
        abort_if(str_contains($path, "\0") || str_contains($path, '\\') || preg_match('#(^|/)\.\.?(/|$)#', $path), 404);
        $disk = Storage::disk('private');
        $root = realpath($disk->path(''));
        $file = realpath($disk->path($path));
        abort_unless($root && $file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

        $name = $asset->original_name ?: basename($file);

        return response()->download($file, $name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
