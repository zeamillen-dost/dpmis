<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class ProfileImageController extends Controller
{
    private function profileDirectory(): string
    {
        return storage_path('images/profile');
    }

    public function show(User $user)
    {
        $filename = optional($user->userData)->image;

        if (!$filename) {
            abort(404, 'Image not found.');
        }

        // Only allow expected image filenames
        if (!preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png)$/i', $filename)) {
            abort(404, 'Image not found.');
        }

        $path = $this->profileDirectory() . DIRECTORY_SEPARATOR . basename($filename);

        if (!File::exists($path)) {
            abort(404, 'Image not found.');
        }

        $mime = File::mimeType($path);

        if (!in_array($mime, ['image/jpeg', 'image/png'])) {
            abort(404, 'Image not found.');
        }

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="profile-image"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimetypes:image/jpeg,image/png',
                'max:2048',
            ],
        ]);

        $user = auth()->user();

        if (!$user) {
            abort(403, 'Unauthorized');
        }

        $file = $request->file('image');
        $mime = $file->getMimeType();

        $safeExtension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => null,
        };

        if (!$safeExtension) {
            return response()->json([
                'message' => 'Invalid image type.',
            ], 422);
        }

        $destinationPath = $this->profileDirectory();

        if (!File::isDirectory($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        // Remove old file if it exists and is a safe image filename
        $oldFilename = optional($user->userData)->image;

        if (
            $oldFilename &&
            preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png)$/i', $oldFilename)
        ) {
            $oldPath = $destinationPath . DIRECTORY_SEPARATOR . basename($oldFilename);

            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        // IMPORTANT: never trust the original extension from the client
        $filename = $user->id . '.' . $safeExtension;

        $file->move($destinationPath, $filename);

        $user->userData()->updateOrCreate(
            ['user_id' => $user->id],
            ['image' => $filename]
        );

        return response()->json([
            'message' => 'Image updated successfully.',
            'image_url' => route('profile.image', $user->id),
        ]);
    }
}