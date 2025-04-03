<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\TrackController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/public-data', function () {
    return response()->json([
        'message' => 'This is a public API endpoint',
        'data' => [1, 2, 3, 4, 5]
    ]);
});


Route::get('/getSubmissionStatuses', [TrackController::class, 'getSubmissionStatuses'])->name('submission.statuses');


Route::post('/login', function (Request $request) {
    $user = User::where('username', $request->username)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    return response()->json([
        'token' => $user->createToken('API Token')->plainTextToken
    ]);
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/private-data', function () {
        return response()->json([
            'message' => 'This is a protected API endpoint',
            'data' => ['secret' => 'only authenticated users can see this']
        ]);
    });

    Route::post('/create-item', function (Request $request) {
        return response()->json([
            'message' => 'Item created successfully',
            'item' => $request->all()
        ]);
    });
});

