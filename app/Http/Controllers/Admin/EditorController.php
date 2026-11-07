<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EditorController extends Controller
{
    /**
     * Image upload endpoint for TinyMCE, which expects {location: url}.
     */
    public function upload(Request $request): JsonResponse
    {
        // The editor is used on landing pages and on CMS pages, which sit under settings.
        abort_unless($request->user()->canSection('landing') || $request->user()->canSection('settings'), 403);

        $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = $request->file('file')->store('editor', 'public');

        return response()->json(['location' => asset('storage/'.$path)]);
    }
}
