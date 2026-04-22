<?php

use App\Http\Controllers\ActionController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\BudgetAllocationController;
use App\Http\Controllers\Proponents\FullBlownSubmissionsController;
use App\Http\Controllers\Proponents\SubmissionLibController;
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
use App\Http\Controllers\FakePartnerController;
use App\Http\Controllers\Libraries\SupplementariesController;
use App\Http\Controllers\Proponents\ForwardProposalController;
use App\Http\Controllers\Libraries\AgendaController as LibrariesAgendaController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TokenAuthController;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\Http\Middleware\CheckToken;
use Laravel\Passport\Http\Middleware\CheckTokenForAnyScope;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ProjectManagerController;






Route::get('/debug/last-forward', function () {
    return response()->json(cache()->get('last_forward_payload'));
});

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
Route::get('/available-actions', [ForwardProposalController::class, 'getAvailableActions']);
Route::post('/action/save', [ActionController::class, 'saveAction']);
Route::get('/submissions/{id}/statuses', [ActionController::class, 'getStatuses']);
Route::get('/submissions/{id}/header', [ActionController::class, 'getHeader']);
Route::get('/submissions/status/{id}/notify-council', [ActionController::class, 'notifyCouncil']);
Route::post('/submissions/revise/create', [FullBlownSubmissionsController::class, 'createRevision']);
Route::post('/submissions/revise/update', [FullBlownSubmissionsController::class, 'updateRevision']);
Route::prefix('submissions/revise')->group(function () {
    Route::post('/lib/create', [FullBlownSubmissionsController::class, 'createRevisionLib']); // create audit trail copy
    Route::post('/lib/update', [SubmissionLibController::class, 'updateRevisionLib']); // update audit trail during editing
     Route::post('/{submission}/submit-final', [CouncilAPIController::class, 'apisubmitRevision'])
        ->whereNumber('submission')
        ->name('submissions.submit-final');
});
Route::get('/submissions/revisions/{revision}/compare', [FullBlownSubmissionsController::class, 'compareRevision']);
Route::get('/cron/forward-proposals', [ForwardProposalController::class, 'autoForwardPending']);





// Council API
// Route::post('v1/auth/token', [TokenAuthController::class, 'login'])->name('api.v1.auth.token');

// Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
//     Route::post('auth/logout', [TokenAuthController::class, 'logout'])->name('api.v1.auth.logout');

  
//     Route::match(['GET', 'POST'], 'dpmis/projects', [CouncilAPIController::class, 'searchProjects'])
//         ->name('api.v1.dpmis.projects.index');

//     Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment'])
//         ->name('api.v1.dpmis.equipment.index');

//     Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment'])
//         ->name('api.v1.dpmis.equipment.index');
    
//     Route::get('dpmis/statuses', [CouncilAPIController::class, 'listAllStatuses'])
//         ->name('api.v1.dpmis.statuses.index');

//     Route::post('dpmis/submit', [CouncilAPIController::class, 'apisubmit'])
//         ->name('api.v1.dpmis.submit');



    
//     Route::get('dpmis/debug/project-payload/{submissionId}', [CouncilAPIController::class, 'debugProjectPayload'])
//         ->name('api.v1.dpmis.debug.project_payload');


//     Route::get('dpmis/debug/program-payload/{submissionId}',
//         [CouncilAPIController::class, 'debugProgramPayload']
//     )->name('api.v1.dpmis.debug.program_payload');
    


//     // Route::post('projects/details', [CouncilAPIController::class, 'searchProjects']);
// });


// Route::post('v1/auth/token', [TokenAuthController::class, 'login']);

// Route::prefix('v1')->middleware('auth:api')->group(function () { // ?? Passport here
//     Route::post('auth/logout', [TokenAuthController::class, 'logout']);

//     Route::match(['GET','POST'], 'dpmis/projects',  [CouncilAPIController::class, 'searchProjects']);
//     Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment']);
//     Route::get('dpmis/statuses',                    [CouncilAPIController::class, 'listAllStatuses']);
//     Route::post('dpmis/submit',                     [CouncilAPIController::class, 'apisubmit']);

//     Route::get('dpmis/debug/project-payload/{submissionId}',  [CouncilAPIController::class, 'debugProjectPayload']);
//     Route::get('dpmis/debug/program-payload/{submissionId}',  [CouncilAPIController::class, 'debugProgramPayload']);



//      // Add StatusesController endpoints:
//     Route::post('dpmis/statuses',                      [StatusController::class, 'store']);                  // create/upsert
//     Route::put('dpmis/statuses/{id}',                  [StatusController::class, 'update']);                 // update by PK id
//     Route::delete('dpmis/statuses/by-submission/{id}', [StatusController::class, 'destroy']);               // delete all for a submission

//     // (Optional) paginated list via StatusesController to avoid path clash:
//     Route::get('dpmis/statuses/paged',                 [StatusController::class, 'index']);                  // paginate
//     // ^ Postman: GET /api/v1/dpmis/statuses/paged?per_page=10
// });
// ===================== USER TOKENS (auth:api) =====================
// M2M write endpoints
// WRITE endpoints (require dpmis:write)
Route::prefix('v1')
    ->middleware([ CheckToken::using('dpmis:write') ])
    ->group(function () {
        Route::post('dpmis/statuses',                      [StatusController::class, 'store']);
        Route::put('dpmis/statuses/{id}',                  [StatusController::class, 'update']);
        Route::delete('dpmis/statuses/by-submission/{id}', [StatusController::class, 'destroy']);
        Route::post('dpmis/submit',                        [CouncilAPIController::class, 'apisubmit']);
    });

// READ endpoints (require dpmis:read)
Route::prefix('v1')
    ->middleware([ CheckToken::using('dpmis:read') ])
    ->group(function () {
        Route::match(['GET','POST'], 'dpmis/projects',  [CouncilAPIController::class, 'searchProjects']);
        Route::match(['GET','POST'], 'dpmis/equipment', [CouncilAPIController::class, 'listEquipment']);
        Route::get('dpmis/statuses',                    [CouncilAPIController::class, 'listAllStatuses']);
        Route::get('dpmis/statuses/paged',              [StatusController::class, 'index']);
        Route::get('/userData',[CouncilAPIController::class,'getUserData']);
        Route::match(['GET','POST'], 'dpmis/projects-detailed', [CouncilAPIController::class, 'searchProjectsDetailed']);
        Route::match(['GET','POST'], 'dpmis/budget-hearing', [CouncilAPIController::class, 'budgetHearing']);

    });


Route::prefix('v1')
    ->middleware([CheckToken::using('dpmis:write')])
    ->group(function () {
        Route::post('projectmanagers', [ProjectManagerController::class, 'store']);
        Route::put('projectmanagers/{id}', [ProjectManagerController::class, 'update']);

        Route::post('projectmanagerseducation', [ProjectManagerController::class, 'storeEducation']);
        Route::put('projectmanagerseducation/{id}', [ProjectManagerController::class, 'updateEducation']);
        Route::delete('projectmanagerseducation/{id}', [ProjectManagerController::class, 'destroyEducation']);

        Route::put('projectManagersAssignment/{project_id}', [ProjectManagerController::class, 'assignProjectManager']);
    });

Route::prefix('v1')
    ->middleware([CheckToken::using('dpmis:read')])
    ->group(function () {
        Route::get('projectmanagers/{id}', [ProjectManagerController::class, 'show']);
        Route::get('projectmanagerseducation/{id}', [ProjectManagerController::class, 'showEducation']);
        Route::get('projectManagersAssignment/{project_id}', [ProjectManagerController::class, 'showAssignment']);
    });
// // Example if you want to allow either read OR write:
// Route::get('v1/example', [SomeController::class, 'show'])
//     ->middleware([ CheckTokenForAnyScope::using(['dpmis:read','dpmis:write']) ]);



Route::get('/council/statuses', [CouncilAPIController::class, 'listAllStatuses']);
Route::get('/council/projects', [CouncilAPIController::class, 'searchProjects']);
Route::get('/council/equipment', [CouncilAPIController::class, 'listEquipment']);
Route::post('/council/apisubmit', [CouncilAPIController::class, 'apisubmit']);


// Your real endpoint
// Route::post('/admin/apisubmit', [CouncilAPIController::class, 'apisubmit'])
//     ->middleware([ CheckToken::using('dpmis:write'), 'throttle:30,1' ]);
// Route::post('v1/dpmis/submit', [CouncilAPIController::class, 'apisubmit'])
//     ->middleware(['auth:sanctum', 'ability:dpmis:write', 'throttle:60,1']);


Route::get('/agenda/{slug?}', [LibrariesAgendaController::class, 'show']);




// // Protected: only signed-in users who pass the Gate can save
// Route::post('/agenda/{slug?}', [AgendaController::class, 'store'])
//     ->middleware(['auth', 'can:edit-agenda']);






// Route::post('/fake/token', function () {
//     return response()->json(['access_token' => 'FAKE_TOKEN', 'token_type' => 'Bearer', 'expires_in' => 3600]);
// });

// Route::post('/fake/programs', fn() => response()->json(['ok' => true], 200));
// Route::post('/fake/projects', fn() => response()->json(['ok' => true], 200));
// Route::post('/fake/files',    fn() => response()->json(['ok' => true], 200));

// // Example LIB endpoint template: /api/fake/lib/{proposalCode}
// Route::post('/fake/lib/{proposalCode}', function ($proposalCode) {
//     // Optionally simulate per-proposal behavior
//     return response()->json(['ok' => true, 'proposalCode' => $proposalCode], 200);
// });




// Route::post('/fake/token', function (Request $req) {
//     Log::info('FAKE /token', [
//         'headers' => $req->headers->all(),
//         'json'    => $req->all(),
//         'raw'     => $req->getContent(),
//     ]);
//     return response()->json([
//         'access_token' => 'FAKE_TOKEN',
//         'token_type'   => 'Bearer',
//         'expires_in'   => 3600,
//     ]);
// });

// Route::post('/fake/programs', function (Request $req) {
//     Log::info('FAKE /programs', [
//         'headers' => $req->headers->all(),
//         'json'    => $req->all(),
//         'raw'     => $req->getContent(),
//     ]);
//     return response()->json(['ok' => true], 200);
// });

// Route::post('/fake/projects', function (Request $req) {
//     Log::info('FAKE /projects', [
//         'headers' => $req->headers->all(),
//         'json'    => $req->all(),
//         'raw'     => $req->getContent(),
//     ]);
//     return response()->json(['ok' => true], 200);
// });

// Route::post('/fake/files', function (Request $req) {
//     Log::info('FAKE /files', [
//         'headers' => $req->headers->all(),
//         'json'    => $req->all(),
//         'raw'     => $req->getContent(),
//     ]);
//     return response()->json(['ok' => true], 200);
// });

// Route::post('/fake/lib/{proposalCode}', function (Request $req, $proposalCode) {
//     Log::info('FAKE /lib/'.$proposalCode, [
//         'headers'       => $req->headers->all(),
//         'json'          => $req->all(),
//         'raw'           => $req->getContent(),
//         'proposal_code' => $proposalCode,
//     ]);
//     return response()->json(['ok' => true, 'proposalCode' => $proposalCode], 200);
// });


// // routes/api.php
// Route::post('/apisubmit/ping', function () {
//     Log::info('apisubmit PING hit', ['at' => now()->toDateTimeString()]);
//     return response()->json(['ok' => true, 'now' => now()->toDateTimeString()]);
// });




Route::get('/debug/program/{submissionId}', [CouncilAPIController::class, 'debugProgramPayload']);
Route::get('/debug/project/{submissionId}', [CouncilAPIController::class, 'debugProjectPayload']);



Route::prefix('budget')->controller(BudgetAllocationController::class)->group(function () {
    Route::post('/project-years', 'projectYearsBudget');
    Route::post('/lib-items', 'libProjectYear');
    Route::post('/agency-details', 'agencyDetails');
    Route::post('/obligate', 'obligate');
    Route::post('/obligations', 'obligationList');
    Route::post('/obligation-details', 'obligationDetails');
    Route::post('/release', 'budgetRelease');
    Route::get('/export-ors', 'exportORS');
    Route::get('/export-dv', 'exportDV');
});

Route::get('/action/get-status-form', [ActionController::class, 'getStatusForm']);
Route::get('/actions/{submission_id}', [ActionController::class, 'availableActions']);
Route::get('/concepts/{conceptId}/statuses', [ConceptSubmissionsController::class, 'getConceptStatusesApi']);






Route::post('/fake-partner/oauth/token',       [FakePartnerController::class, 'token']);
Route::post('/fake-partner/programs',          [FakePartnerController::class, 'programs']);
Route::post('/fake-partner/projects',          [FakePartnerController::class, 'projects']);
Route::post('/fake-partner/files',             [FakePartnerController::class, 'files']);
Route::post('/fake-partner/lib/{proposalCode}',[FakePartnerController::class, 'lib']);

Route::get('/apisubmit/preview', [CouncilAPIController::class, 'apisubmitPreview']);

Route::post('/chatbot/ask', [ChatbotController::class, 'ask']);


