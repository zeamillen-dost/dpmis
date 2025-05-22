<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;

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

}
