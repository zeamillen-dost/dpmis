<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GuessController;
use App\Http\Controllers\Proponents\FullBlownSubmissionsController;
use App\Http\Controllers\Proponents\ConceptSubmissionsController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

Route::get('/track', function () {
    return Inertia::render('Track');
})->name('track');

Route::get('/execom', function () {
    return Inertia::render('Execom');
})->name('execom');

Route::get('/faqs', function () {
    return Inertia::render('Faqs');
})->name('faqs');

Route::get('/about-us', function () {
    return Inertia::render('AboutUs');
})->name('about-us');

Route::get('/announcements', function () {
    return Inertia::render('Announcements');
})->name('announcements');

Route::get('/call-for-proposal', function () {
    return Inertia::render('CallForProposals');
})->name('call-for-proposal');

Route::get('/downloads', function () {
    return Inertia::render('Downloads');
})->name('downloads');

Route::get('/contact-us', function () {
    return Inertia::render('ContactUs');
})->name('contact-us');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/access-denied', function () {
    return Inertia::render('AccessDenied');
})->name('access.denied');

Route::post('/getSubmissionStatuses', [GuessController::class, 'getSubmissionStatuses'])->name('submission.statuses');
Route::get('/getCallForProposals', [GuessController::class, 'getCallForProposals'])->name('call_for_proposals');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    //Full Blown Submissions
    Route::get('/fullblown/add', [FullBlownSubmissionsController::class, 'addNew'])->name('fullblown.add');
    Route::get('/fullblown/submissions', [FullBlownSubmissionsController::class, 'index'])->name('fullblown.index');
    Route::get('/fullblown/list', [FullBlownSubmissionsController::class, 'fetchFullBlownList'])->name('fullblown.list');


    Route::get('/concept/add', [ConceptSubmissionsController::class, 'add'])->name('concept.add');
    Route::get('/concept/submissions', [ConceptSubmissionsController::class, 'index'])->name('concept.index');
    Route::get('/concept/list', [ConceptSubmissionsController::class, 'fetchConceptList'])->name('concept.list');

});

require __DIR__.'/auth.php';
