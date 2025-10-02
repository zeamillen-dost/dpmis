<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\FetchAgencies;
use App\Http\Controllers\fetchPMpriority;
use App\Http\Controllers\fetchProponentRoles;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ProfileImageController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\CallProposalsController;
use App\Http\Controllers\CouncilAPIController;
use App\Http\Controllers\Proponents\ConceptSubmissionsController;
use App\Http\Controllers\CSFController;
use App\Http\Controllers\Libraries\SupplementariesController;
use App\Http\Controllers\ForwardProposalController;
use App\Http\Controllers\TokenAuthController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/public-data', function () {
    return response()->json([
        'message' => 'This is a public API endpoint',
        'data' => [1, 2, 3, 4, 5]
    ]);
});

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

Route::get('/agencies', [FetchAgencies::class, 'getAgencies']);
Route::get('/fetchPMpriority', [fetchPMpriority::class, 'getPMpriority']);
Route::get('/proponent_roles', [fetchProponentRoles::class, 'getProponentRoles']);
Route::get('/proponent_roles', [RoleController::class, 'index']);
Route::post('/proponent_roles', [RoleController::class, 'store']);
Route::put('/proponent_roles/{id}', [RoleController::class, 'update']);
Route::get('/proponent_roles_with_count', [RoleController::class, 'getProponentRolesWithCount']);

Route::post('/admin/profile-image-update/{id}', [ProfileImageController::class, 'update']);

Route::prefix('locations')->group(function () {
    Route::get('countries', [LocationController::class, 'getCountries']);
    Route::get('regions/{countryId}', [LocationController::class, 'getRegions']);
    Route::get('provinces/{regionId}', [LocationController::class, 'getProvinces']);
    Route::get('municipalities/{provinceId}', [LocationController::class, 'getMunicipalities']);
    Route::get('barangays/{municipalityId}', [LocationController::class, 'getBarangays']);
});

Route::get('/call-proposals', [CallProposalsController::class, 'index']);



Route::get('/recaptcha-sitekey', function () {
    return response()->json([
        'sitekey' => config('services.recaptcha.sitekey') // adjust depending on how you store it
    ]);
});

Route::post('/concept-proposal/save', [ConceptSubmissionsController::class, 'save']);
Route::post('/component-project/save', [ConceptSubmissionsController::class, 'saveComponentProject']);
Route::get('/estimated-budgetary/{concept_id}', [ConceptSubmissionsController::class, 'getEstimatedBudgetary']);

Route::get('/csf/questions', [CSFController::class, 'getQuestions']);
Route::get('/csf/header', [CSFController::class, 'getCsfHeader']); // optional
Route::post('/csf/submit', [CSFController::class, 'submit']);
Route::get('/concept/user-info/{concept_id}', [ConceptSubmissionsController::class, 'getUserInfo']);
Route::post('/component-project/save-lib', [ConceptSubmissionsController::class, 'saveComponentLIB']);
Route::get('/concept/component-projects/{concept_id}', [ConceptSubmissionsController::class, 'getComponentProjectsByConcept']);
Route::get('/supplementaries', [SupplementariesController::class, 'index']);
Route::get('/supplementaries/all', [SupplementariesController::class, 'all']);

Route::get('/concept/{concept}/supplementary-files', [ConceptSubmissionsController::class, 'indexSupplementaryFiles']);
Route::get('/concept/supplementary-files/{conceptFileId}/download',[ConceptSubmissionsController::class, 'downloadSupplementaryFile']);
// List all component projects for a concept (keeps your existing one too)
Route::get('/concept/{concept}/component-projects',
    [ConceptSubmissionsController::class, 'getComponentProjectsByConcept']);

// Get ONE component project (for editing)
Route::get('/concept/{concept}/component-projects/{project}',[ConceptSubmissionsController::class, 'getSingleComponentProject']);
Route::get('/concept/{concept}/',[ConceptSubmissionsController::class, 'getConceptDetails']);


// Delete ONE component project
Route::delete('/concept/{concept}/component-projects/{project}',
    [ConceptSubmissionsController::class, 'deleteComponentProject']);
Route::get('/component-project/{concept}/lib', [ConceptSubmissionsController::class, 'getComponentLIB']);

// routes/api.php
Route::get('/concepts/{id}/submission-check', [ConceptSubmissionsController::class, 'checkSubmission']);




// Council API
Route::post('v1/auth/token', [TokenAuthController::class, 'login'])->name('api.v1.auth.token');

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [TokenAuthController::class, 'logout'])->name('api.v1.auth.logout');

  
    Route::match(['GET', 'POST'], 'dpmis/projects', [CouncilAPIController::class, 'searchProjects'])
        ->name('api.v1.dpmis.projects.index');

    Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment'])
        ->name('api.v1.dpmis.equipment.index');


    Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment'])
        ->name('api.v1.dpmis.equipment.index');
    

    Route::get('dpmis/statuses', [CouncilAPIController::class, 'listAllStatuses'])
        ->name('api.v1.dpmis.statuses.index');




    // Route::post('projects/details', [CouncilAPIController::class, 'searchProjects']);
});




