<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;


class ProfileImageController extends Controller
{
   public function show($filename)
    {
        if (!auth()->check()) {
            abort(403, 'Unauthorized');
        }

        $path = storage_path('images/profile/' . $filename);

        if (!File::exists($path)) {
            abort(404, 'Image not found: ' . $path);
        }

        $file = File::get($path);
        $type = File::mimeType($path);

        return Response::make($file, 200)->header('Content-Type', $type);
    }

    public function update(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = auth()->user();

        $file = $request->file('image');
        $filename = $user->id . '.' . $file->getClientOriginalExtension();
        $destinationPath = storage_path('images/profile');

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $file->move($destinationPath, $filename);

        $user->userData->image = $filename;
        $user->userData->save();

        return response()->json(['message' => 'Image updated']);
    }

}
