<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CSFController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileImageController;
use App\Http\Controllers\GuessController;
use App\Http\Controllers\Proponents\FullBlownSubmissionsController;
use App\Http\Controllers\Proponents\SubmissionLibController;
use App\Http\Controllers\Proponents\ConceptSubmissionsController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\Proponents\CouncilAuthController;
use App\Http\Controllers\Proponents\ForwardProposalController;
use App\Http\Controllers\Libraries\{
    AgencyController,
    StatusController,
    CountryController,
    RegionController,
    ProvinceController,
    MunicipalityController,
    BarangayController,

    AgendaController,
    AgendaItemsController,
    AmendmentsController,
    DostPillarsController,
    EmailTemplatesController,
    FileTypesController,
    FunctionsController,
    GADController,
    HNRDAController,
    MOOEController,
    NUHRAController,
    NUHRAClassificationsController,
    NUHRAPrioritiesController,
    OutcomesController,
    PDPController,
    PersonalServiceController,
    PMpriorityAreasController,
    PortfolioController,
    PresidentAgendaController,
    PREXCController,
    PriorityAreasController,
    ResearchGrantTypesController,
    STFieldsController,
    SDGController,
    SixPsController,
    SocioeconomicController,
    STActivityClassificationsController,
    SupplementariesController,
    TechnicomClassificationController,
    MonitoringStatusesController,
    NonRDTypeController
};
use App\Http\Controllers\Libraries\LocationController;
use App\Http\Controllers\ExecomAgendaController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AgendaController as ControllersAgendaController;
use App\Http\Controllers\APILogController;
use App\Models\Titles;
use App\Http\Controllers\fetchProponentRoles;
use App\Http\Controllers\CallProposalsController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\OrsDvController;
use App\Models\CallProposals;
use App\Http\Controllers\CouncilDashboardController;
use App\Http\Controllers\ProgressReportController;
use App\Http\Controllers\WorkplanReportController;
use App\Http\Controllers\RdPlanController;
use App\Http\Controllers\DownloadController;










Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

// Logout route (must be under 'auth')
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');


Route::get('/track', function () {
    return Inertia::render('Track');
})->name('track');

// Route::get('/execom', function () {
//     return Inertia::render('Execom');
// })->name('execom');
Route::get('/execom', [ExecomAgendaController::class, 'showPublic'])->name('execom-gendas.show.public');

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

Route::get('/access-denied', function () {
    return Inertia::render('AccessDenied');
})->name('access.denied');

Route::post('/getSubmissionStatuses', [GuessController::class, 'getSubmissionStatuses'])->name('submission.statuses');
Route::get('/getCallForProposals', [GuessController::class, 'getCallForProposals'])->name('call_for_proposals');
Route::get('/concept-proposal-export-to-pdf',[ConceptSubmissionsController::class, 'export'])->name('concept.pdf.public');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/projects', [ProfileController::class, 'storeProjects'])->name('profile.projects.store');
    Route::put('/profile/projects/update', [ProfileController::class, 'updateProjectRoles'])->name('profile.projects.update');
    Route::delete('/profile/projects/{usr_project_id}', [ProfileController::class, 'destroyProject'])
        ->name('profile.projects.destroy');

    
    Route::get('/profile-image/{user}', [ProfileImageController::class, 'show'])
        ->whereNumber('user')
        ->name('profile.image');

    Route::post('/profile/image/update', [ProfileImageController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('profile.image.update');

    Route::put('/user/password', [PasswordController::class, 'update'])->name('user-password.update');

    Route::prefix('admin')->group(function () {
        Route::resource('execom-gendas', ExecomAgendaController::class)->names('execom-gendas');

        Route::get('activity-logs/page', [ActivityLogController::class,'page'])->name('activity-logs.page');
        Route::resource('activity-logs', ActivityLogController::class)->names('activity-logs');

        Route::get('api-logs/page', [APILogController::class,'page'])->name('api-logs.page');
        Route::resource('api-logs', APILogController::class)->names('api-logs');
    });

    //Libraries Resources
    Route::prefix('libraries')->group(function () {
        Route::resource('agencies', AgencyController::class)->names('agencies');
        Route::get('/api/agencies', [AgencyController::class, 'list'])->name('agencies.list');

        Route::get('locations/barangays/', [LocationController::class, 'barangays'])->name('locations.barangays');
        Route::resource('location', LocationController::class);
        
        Route::resource('status', StatusController::class)->names('status');
        Route::get('/statuses/list', [StatusController::class, 'list'])->name('statuses.list');
  
        Route::resource('country', CountryController::class)->names('country');
        Route::get('/countries/list', [CountryController::class, 'list'])->name('countries.list');

        Route::resource('region', RegionController::class)->names('region');
        Route::get('/regions/list', [RegionController::class, 'list'])->name('regions.list');

        Route::resource('province', ProvinceController::class)->names('province');
        Route::get('/provinces/list', [ProvinceController::class, 'list'])->name('provinces.list');
        
        Route::resource('municipality', MunicipalityController::class)->names('municipality');
        Route::get('/municipalities/list', [MunicipalityController::class, 'list'])->name('municipalities.list');
        
        Route::resource('barangay', BarangayController::class)->names('barangay');
        Route::get('/barangays/list', [BarangayController::class, 'list'])->name('barangays.list');

        Route::resource('agenda', AgendaController::class)->names('agenda');
        Route::get('agenda-items/page', [AgendaItemsController::class,'page'])->name('agenda-items.page');
        Route::resource('agenda-items', AgendaItemsController::class)->names('agenda-items');
        
        Route::get('amendments/page', [AmendmentsController::class,'page'])->name('amendments.page');
        Route::resource('amendments', AmendmentsController::class)->names('amendments');

        Route::get('dost-outcomes/page', [OutcomesController::class,'page'])->name('dost-outcomes.page');
        Route::resource('dost-outcomes', OutcomesController::class)->names('dost-outcomes');

        Route::get('dost-pillars/page', [DostPillarsController::class,'page'])->name('dost-pillars.page');
        Route::resource('dost-pillars', DostPillarsController::class)->names('dost-pillars');

        Route::get('st-fields/page', [STFieldsController::class,'page'])->name('st-fields.page');
        Route::resource('st-fields', STFieldsController::class)->names('st-fields');

        Route::get('gad-items/page', [GADController::class,'page'])->name('gad-items.page');
        Route::resource('gad-items', GADController::class)->names('gad-items');

        Route::get('hnrda-items/page', [HNRDAController::class,'page'])->name('hnrda-items.page');
        Route::resource('hnrda-items', HNRDAController::class)->names('hnrda-items');

        Route::get('mooe-items/page', [MOOEController::class,'page'])->name('mooe-items.page');
        Route::resource('mooe-items', MOOEController::class)->names('mooe-items');
        
        Route::get('personnel-services/page', [PersonalServiceController::class,'page'])->name('personnel-services.page');
        Route::resource('personnel-services', PersonalServiceController::class)->names('personnel-services');

        Route::get('pdp-items/page', [PDPController::class,'page'])->name('pdp-items.page');
        Route::resource('pdp-items', PDPController::class)->names('pdp-items');

        Route::get('president-agenda/page', [PresidentAgendaController::class,'page'])->name('president-agenda.page');
        Route::resource('president-agenda', PresidentAgendaController::class)->names('president-agenda');

        Route::get('priority-areas/page', [PriorityAreasController::class,'page'])->name('priority-areas.page');
        Route::resource('priority-areas', PriorityAreasController::class)->names('priority-areas');
        
        Route::get('prexcs/page', [PREXCController::class,'page'])->name('prexcs.page');
        Route::resource('prexcs', PREXCController::class)->names('prexcs');
        
        Route::get('file-types/page', [FileTypesController::class,'page'])->name('file-types.page');
        Route::resource('file-types', FileTypesController::class)->names('file-types');
        
        Route::get('monitoring-statuses/page', [MonitoringStatusesController::class,'page'])->name('monitoring-statuses.page');
        Route::resource('monitoring-statuses', MonitoringStatusesController::class)->names('monitoring-statuses');
        
        Route::get('research-grant-types/page', [ResearchGrantTypesController::class,'page'])->name('research-grant-types.page');
        Route::resource('research-grant-types', ResearchGrantTypesController::class)->names('research-grant-types');
        
        Route::get('st-activity-classifications/page', [STActivityClassificationsController::class,'page'])->name('st-activity-classifications.page');
        Route::resource('st-activity-classifications', STActivityClassificationsController::class)->names('st-activity-classifications');

        Route::get('supplementaries/page', [SupplementariesController::class,'page'])->name('supplementaries.page');
        Route::resource('supplementaries', SupplementariesController::class)->names('supplementaries');

        Route::get('sdgs/page', [SDGController::class,'page'])->name('sdgs.page');
        Route::resource('sdgs', SDGController::class)->names('sdgs');
        
        Route::get('non-rd-types/page', [NonRDTypeController::class,'page'])->name('non-rd-types.page');
        Route::resource('non-rd-types', NonRDTypeController::class)->names('non-rd-types');

        Route::resource('email-templates', EmailTemplatesController::class)->names('email-templates');
        Route::resource('functions', FunctionsController::class)->names('functions');
        Route::resource('nuhra', NUHRAController::class)->names('nuhra');
        Route::resource('nuhra-classifications', NUHRAClassificationsController::class)->names('nuhra-classifications');
        Route::resource('nuhra-priorities', NUHRAPrioritiesController::class)->names('nuhra-priorities');
        Route::resource('pm-priority-areas', PMpriorityAreasController::class)->names('pm-priority-areas');
        Route::resource('portfolio', PortfolioController::class)->names('portfolio');
        Route::resource('six-ps', SixPsController::class)->names('six-ps');
        
        Route::resource('socioeconomic', SocioeconomicController::class)->names('socioeconomic');
        Route::resource('technicom-classification', TechnicomClassificationController::class)->names('classification');
        Route::get('hnrda', [HNRDAController::class, 'list'])->name('hnrda.list');
        Route::get('hnrda-item', [HNRDAController::class, 'itemlist'])->name('hnrda.itemlist');
    });





    //Full Blown Submissions custom routes
    Route::get('/submissions/list', [FullBlownSubmissionsController::class, 'fetchFullBlownList'])->name('submissions.list');
    Route::get('/submissions/public-titles', [FullBlownSubmissionsController::class, 'publicTitles']);

    Route::get('/submissions/{submission}/step1', [FullBlownSubmissionsController::class, 'getStep1']);
    Route::get('/submissions/{submission}/step2b', [FullBlownSubmissionsController::class, 'getStep2b']);
    Route::get('/submissions/{submission}/step3', [FullBlownSubmissionsController::class, 'getStep3']);
    
    Route::get('/submissions/{submission}/step6', [FullBlownSubmissionsController::class, 'getStep6']);
    Route::post('/submissions/step6/upload', [FullBlownSubmissionsController::class, 'saveStep6']);
    Route::get('/submissions/file/{file}/download', [FullBlownSubmissionsController::class, 'downloadSupplementaryFile']);
    Route::get('/submissions/file/{file}/view', [FullBlownSubmissionsController::class, 'viewSupplementaryFile']);
    Route::delete('/submissions/file/{file}/delete', [FullBlownSubmissionsController::class, 'deleteSupplementaryFile']);
    // FullBlownSubmissions resource routes
    // must be ABOVE the resource() call
    Route::get('/submissions/create/{submission?}', [FullBlownSubmissionsController::class, 'create'])
        ->where('submission', '[0-9]+')
        ->name('submissions.create');

    // THEN your resource call
    Route::resource('submissions', FullBlownSubmissionsController::class);

    Route::get('/submissions/{submission}/equipments', [FullBlownSubmissionsController::class, 'getEquipments']);



    Route::post('/concepts/disapprove', [ConceptSubmissionsController::class, 'disapprove']);
    Route::post('/concepts/withdraw', [ConceptSubmissionsController::class, 'withdraw']);
    // Submission LIB resource routes
    Route::resource('lib', SubmissionLibController::class);
    Route::post('/lib/{lib}/counterpartAgency', [SubmissionLibController::class, 'createCounterpartAgency']);
    Route::put('/lib/{lib}/counterpartAgency/{cpId}', [SubmissionLibController::class, 'updateCounterpartAgency']);
    Route::post('/lib/{lib}/createItem', [SubmissionLibController::class, 'createItem']);
    Route::put('/lib/{lib}/updateItem/{itemId}', [SubmissionLibController::class, 'updateItem']);
    Route::get('/lib/by-submission/{submissionId}', [SubmissionLibController::class, 'bySubmission']);


    Route::get('/concept/add', [ConceptSubmissionsController::class, 'add'])->name('concept.add');
    Route::get('/concept/submissions', [ConceptSubmissionsController::class, 'index'])->name('concept.index');
    Route::get('/concept/list', [ConceptSubmissionsController::class, 'fetchConceptList'])->name('concept.list');
    Route::get('/concept/{id}/view', [ConceptSubmissionsController::class, 'view'])
    ->name('concept.view');



    Route::get('/admin/users', [AdminUserController::class, 'index']);
    Route::get('/admin/users-management', function () {
        return Inertia::render('User/UsersManagement');
    })->name('admin.users.management');
    Route::get('/admin/users/export', [AdminUserController::class, 'export'])->name('admin.users.export');
    Route::get('/admin/users/{id}', [AdminUserController::class, 'show'])->name('admin.users.show');

    Route::post('/admin/users/{id}/login-as', [AdminUserController::class, 'loginAs'])
        ->middleware(['auth']) 
        ->name('admin.users.loginAs');

    Route::post('/admin/logout-as', [AdminUserController::class, 'logoutAs'])
    ->middleware(['auth'])
    ->name('admin.logoutAs');
    Route::get('/admin/proponent-activation-accounts', [AdminUserController::class, 'viewBlockedPage'])->middleware(['auth']);
    Route::get('/admin/proponent-activation-data', [AdminUserController::class, 'blockedUsers'])->middleware(['auth']);
    Route::post('/admin/activate-user/{id}', [AdminUserController::class, 'activateUser'])->middleware(['auth']);
    // delete blocked user + related data
    Route::delete('/admin/blocked-users/{id}', [AdminUserController::class, 'destroyBlockedUser'])->middleware(['auth']);
    Route::get('/admin/proponent-roles', function () {
        return Inertia::render('Libraries/ProponentRoles');    
    })->name('proponent-roles');
    Route::post('/educations', [EducationController::class, 'store'])->name('educations.store');
    Route::put('/educations/{id}', [EducationController::class, 'update'])->name('educations.update');
    Route::delete('/educations/{id}', [EducationController::class, 'destroy'])->name('educations.destroy');

    Route::get('/admin/roles', [AdminUserController::class, 'roles']);
    Route::post('/admin/users/{id}/toggle-block', [AdminUserController::class, 'toggleBlock']);
    Route::post('/admin/users/{id}/send-email', [AdminUserController::class, 'sendEmail']);
    Route::post('/admin/send-email', [AdminUserController::class, 'sendCustomEmail']);
    Route::put('/admin/users/{id}/update-info', [AdminUserController::class, 'updateUserInfo']);
    Route::get('/admin/users/{id}/edit', [AdminUserController::class, 'edit']);
    Route::post('/admin/users/enroll', [AdminUserController::class, 'enroll']);
    Route::post('/admin/users/delete', [AdminUserController::class, 'bulkDelete']);
    Route::post('/admin/users/{id}/resend-verification', [AdminUserController::class, 'resendVerification'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('admin.users.resendVerification');

    Route::middleware(['auth', 'verified'])->prefix('concept')->name('concept.')->group(function () {
    Route::get('/', [ConceptSubmissionsController::class, 'index'])->name('index');
    Route::get('/{statusSlug}', [ConceptSubmissionsController::class, 'status'])->name('status');
    Route::get('/add/{id?}', [ConceptSubmissionsController::class, 'add'])->name('add');
    Route::post('/', [ConceptSubmissionsController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [ConceptSubmissionsController::class, 'edit'])->name('edit');

    });

    Route::get('/councils/{code}/oauth-token', [CouncilAuthController::class, 'token']); // step 1
    Route::post('/forward-proposal', [ForwardProposalController::class, 'store']);        // step 2
    Route::middleware(['auth'])             
        ->prefix('api')                       
        ->group(function () {
            Route::get('/concepts/endorsed/full', [ConceptSubmissionsController::class, 'endorsedConceptsFull'])
                ->name('concepts.endorsed.full');
        });
    Route::post('/concepts/queue-api-tmp', [ConceptSubmissionsController::class, 'queueConceptToApiTmp']);
    Route::get('/api/titles', function () { return Titles::select('title_id as value', 'title')->get();});
    Route::delete('/lib/{libId}/counterpartAgency/{cpId}', [SubmissionLibController::class, 'deleteCounterpartAgency']);
    Route::put('/lib/{lib}/updateItem/{itemId}', [SubmissionLibController::class, 'updateItem']);
    Route::delete('/lib-items/{id}', [FullBlownSubmissionsController::class, 'destroy']);
    Route::get('/proponent_roles', [fetchProponentRoles::class, 'getProponentRoles']);
    Route::post('/proponents/save', [FullBlownSubmissionsController::class, 'saveSubmissionProponent2']);
    Route::get('/proponents/list/{submission_id}', [FullBlownSubmissionsController::class, 'listBySubmission']);
    Route::delete('/proponents/delete/{id}', [FullBlownSubmissionsController::class, 'deleteMember']);
    Route::post('/proponents/update/{id}', [FullBlownSubmissionsController::class, 'updateMember']); 
    Route::post('/proponents/{id?}/update-linked-submission', [FullBlownSubmissionsController::class, 'updateLinkedSubmission']);
    Route::post('/proponents/update-linked-submission', [FullBlownSubmissionsController::class, 'updateLinkedSubmission']);


    Route::get('/supplementaries', [SupplementariesController::class, 'dropdown']);
    Route::get('/submissions/{submission}/concepts/{concept}/sites-with-names',[FullBlownSubmissionsController::class, 'getSitesWithNames'])->name('submissions.concepts.sites-with-names');
    Route::get('/submission/{submission_id}/supplementary-files', [FullBlownSubmissionsController::class, 'getSupplementaryFiles']);
    Route::get('/submissions/{submission}/team-members',[FullBlownSubmissionsController::class, 'getTeamMember']);
    Route::get('/concepts/{conceptId}/components', [FullBlownSubmissionsController::class, 'components']);
    // For NEW component project prefill
    Route::get('/submissions/{program}/components/{concept}/prefill',
    [FullBlownSubmissionsController::class, 'fetchMinimalComponent']);
    Route::get('/submissions/revise/{id}', [FullBlownSubmissionsController::class, 'edit'])->name('submissions.revise');

    // For EDITING a component project using submission_id
    Route::get('/submissions/component-project/{submission}/edit',
    [FullBlownSubmissionsController::class, 'editComponentSubmission']);

    Route::get('/components/{conceptId}', [FullBlownSubmissionsController::class, 'editComponentProject']);
    Route::get( '/submissions/{submission}/components/{project}/lib',[FullBlownSubmissionsController::class, 'showComponentLib'])->name('component.lib');
    Route::get('/submissions/{program}/components', [FullBlownSubmissionsController::class, 'componentsByProgramSubmission']);

    Route::post('/component-project/save', [FullBlownSubmissionsController::class, 'saveComponentProject']);
    Route::get('/component-project/lib/{submission}', [FullBlownSubmissionsController::class, 'lib'])->name('component.lib');
    // Route::get('/submissions/{submissionId}/program-lib-budget', [FullBlownSubmissionsController::class, 'getProgramLineItemBudget']);
    // Route::get('/submissions/{submissionId}/lib-budget', [FullBlownSubmissionsController::class, 'getLineItemBudget']);
        Route::get('/submissions/{submissionId}/lib-budget', [FullBlownSubmissionsController::class, 'getLibBudget']);
Route::get('/submissions/{id}/can-submit', [FullBlownSubmissionsController::class, 'canSubmit']);

    Route::get('/fullblown/status', [FullBlownSubmissionsController::class, 'statusPage'])->name('submissions.status-page');
    Route::get('/fullblown/filter', [FullBlownSubmissionsController::class, 'filterByStatus'])->name('submissions.filter');
    Route::get('/admin/proposals/classification-options', [AdminUserController::class, 'classificationOptions']);
    Route::get('/dashboard-counts', [DashboardController::class, 'getCounts']);
    Route::get('/submissions/{id}/view', [FullBlownSubmissionsController::class, 'viewDetails'])->name('proponent.submissions.viewDetails');


    Route::get('/admin/proposals/view', [AdminUserController::class, 'view'])->name('admin.proposals.view');
    Route::get('/admin/submissions/{id}/view', [AdminUserController::class, 'viewDetails'])->name('admin.submissions.viewDetails');
    Route::get('/user/{id}', [AdminUserController::class, 'getUserDetails']);



    Route::prefix('admin')->middleware(['auth'])->group(function () {
        Route::get('getCallForProposals', [CallProposalsController::class, 'adminIndex']);
        
        // already present:
        Route::get('/update-call-for-proposal', [CallProposalsController::class, 'updateIndex']);
        Route::get('call-for-proposals', [CallProposalsController::class, 'index']);
        Route::get('call-for-proposals/create', [CallProposalsController::class, 'create']);
        Route::post('call-for-proposals', [CallProposalsController::class, 'store']);
        Route::get('call-for-proposals/{id}/edit', [CallProposalsController::class, 'edit']);
        Route::put('call-for-proposals/{id}', [CallProposalsController::class, 'update']);
        Route::delete('call-for-proposals/{id}', [CallProposalsController::class, 'destroy']);
        Route::get('call-for-proposals/{id}', [CallProposalsController::class, 'showJson']); // JSON for edit modal

    });
Route::post('/submissions/{submission}/convert-to-project', [FullBlownSubmissionsController::class, 'convertToProject']);
    Route::prefix('admin')->group(function () {
        Route::get('/update-agencies', [AgencyController::class, 'admiIndex'])->name('agencies.admiIndex');
        Route::get('/getAgencies', [AgencyController::class, 'list'])->name('agencies.list');
        Route::post('/agencies', [AgencyController::class, 'store'])->name('agencies.store');
        Route::get('/agencies/{agency}', [AgencyController::class, 'edit'])->name('agencies.edit');
        Route::put('/agencies/{agency}', [AgencyController::class, 'update'])->name('agencies.update');
        Route::delete('/agencies/{agency}', [AgencyController::class, 'destroy'])->name('agencies.destroy');
        Route::get('/agency/list-with-classification', [AgencyController::class, 'listWithClassification'])->name('agencies.listWithClassification');
    });
    Route::get('/csf/user', [CsfController::class, 'me']);

    Route::get('/csf/export', [CSFController::class, 'export'])->name('csf.export');

    Route::get('/csf/reports', function () {
        return inertia('Dashboards/CsfReports'); // Vue page
    })->name('csf.reports');
    Route::get('/csf/search', [CSFController::class, 'search'])->name('csf.search');

    Route::get('/ajax/concept-status/{statusId}', [ConceptSubmissionsController::class, 'statusPaginated'])
    ->middleware(['auth']) // ensure user must be logged in
    ->name('ajax.concept.status');

    Route::post('/editor-image-upload', [FullBlownSubmissionsController::class, 'uploadImageTinyEditor']);

    Route::middleware(['auth'])->group(function () {
    // Route::get('/finance-releases', [FinancialReportController::class, 'index'])
    //         ->name('finance-releases.index');
    // });

    
    Route::middleware(['auth'])->prefix('equipment')->group(function () {

        // EQUIPMENT / AEP
        Route::post('/items', [EquipmentController::class, 'addEquipment']);
        Route::put('/items/{subequip}', [EquipmentController::class, 'editEquipment']);
        Route::delete('/items/{subequip}', [EquipmentController::class, 'deleteEquipment']);

        // SUPPLEMENTARIES
        Route::post('/supplementaries/upload', [EquipmentController::class, 'uploadSupplementary']);
        Route::post('/supplementaries/list', [EquipmentController::class, 'getUploadedSupplementariesByLib']);

        // LIB / LISTING
        Route::post('/lib/years', [EquipmentController::class, 'getLibYears']);
        Route::post('/lib/items', [EquipmentController::class, 'getLibItemsCo']);
        Route::post('/aep/list', [EquipmentController::class, 'getActualEquipmentList']);

        // STATUS / VERIFY
        Route::post('/status', [EquipmentController::class, 'getSubEquipStatus']);
        Route::post('/returned-for-revision', [EquipmentController::class, 'getReturnedForRevisionData']);
        Route::post('/lep/verify', [EquipmentController::class, 'verifySubmissionOfLEP']);

        // SUBMIT LEP
        Route::post('/lep/submit', [EquipmentController::class, 'submitLEP']);

        // REVISION HISTORY
        Route::post('/revision-history', [EquipmentController::class, 'getRevisionHistory']);
        Route::post('/revision-history/by-date', [EquipmentController::class, 'getRevisionHistoryByDate']);

        // EXPORT
        Route::get('/export/lep', [EquipmentController::class, 'exportLEP']);
        Route::get('/export/revision-history', [EquipmentController::class, 'exportRevisionHistoryList']);
        Route::get('/supplementaries', [EquipmentController::class, 'getSupplementaryTypes']);
        Route::post('/agencies', [EquipmentController::class, 'getEquipmentAgencies']);
    });
    Route::middleware(['auth'])->prefix('orsdv')->group(function () {

        // LIB YEARS (project years)
        Route::post('/lib/years', [OrsDvController::class, 'getLibYears']);

        // AGENCIES (dropdown: implementing + co-implementing + "All Agencies")
        Route::post('/agencies', [OrsDvController::class, 'getAgencies']);

        // SUMMARY TABLE (Agency / Approved / Unobligated / Obligated)
        Route::post('/summary', [OrsDvController::class, 'getOrsSummaryByYear']);

        // OBLIGATIONS TABLE
        Route::post('/obligations/list', [OrsDvController::class, 'getObligationsByYear']);

        // MODAL: agency details (prefill payee + unobligated)
        Route::post('/agency/details', [OrsDvController::class, 'getAgencyDetails']);

        // SUBMIT ORS (obligate)
        Route::post('/obligations/create', [OrsDvController::class, 'createObligation']);

        // MODAL: obligation details (prefill DV modal)
        Route::post('/obligations/details', [OrsDvController::class, 'getObligationDetails']);

        // SUBMIT DV (release/disburse)
        Route::post('/dv/create', [OrsDvController::class, 'createDisbursement']);

        // EXPORTS
        Route::get('/export/ors/{ors}', [OrsDvController::class, 'exportORS']);
        Route::get('/export/dv/{dv}', [OrsDvController::class, 'exportDV']);
    });
    });
    // Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    // ->middleware('guest')
    // ->name('password.email');


});

require __DIR__.'/auth.php';


Route::middleware(['auth', 'verified'])
    ->post('/agenda/{slug?}', [AgendaController::class, 'store'])
    ->name('agenda.store');


Route::middleware(['auth'])->get(
    '/proponent/council/payload-preview',
    [ForwardProposalController::class, 'payloadPreview']
)->name('council.payload.preview');

Route::middleware(['auth'])->group(function () {
    Route::post('/admin/proposals/disapprove', [ConceptSubmissionsController::class, 'disapprove'])
        ->name('admin.proposals.disapprove');
});

Route::get('/call-proposals/{id}/status', function ($id) {
    $call = CallProposals::findOrFail($id);

    $isOpen = (int)$call->enabled === 1
        && (!$call->end_date || now()->lessThanOrEqualTo($call->end_date));

    return response()->json([
        'is_open'  => $isOpen,
        'end_date' => $call->end_date,
    ]);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/council/dashboard', [CouncilDashboardController::class, 'dashboard'])
        ->name('council.dashboard');

    Route::get('/council/proposals/view', [CouncilDashboardController::class, 'view'])
        ->name('council.proposals.view');

    // ✅ NEW: counts endpoint (like /dashboard-counts)
    Route::get('/council/dashboard-counts', [CouncilDashboardController::class, 'getCounts'])
        ->name('council.dashboard.counts');
        
});

Route::get('/listof/proponents', [FullBlownSubmissionsController::class, 'proponents']);


Route::prefix('admin')->middleware(['auth'])->group(function () {
// Page (Inertia) + Ajax JSON (same URL)
    Route::get('/proposals/view', [AdminUserController::class, 'view'])
        ->name('admin.proposals.view');

    // Dropdown options for filters (like Joomla SQL fields)
    Route::get('/proposals/filter-options', [AdminUserController::class, 'filterOptions'])
        ->name('admin.proposals.filterOptions');
});

Route::get('/progress-report/{submissionId}', [ProgressReportController::class, 'show']);
Route::get('/workplan-report/{submissionId}', [WorkplanReportController::class, 'show']);
Route::get('/chatbot', function () {
    return Inertia::render('Chatbot');
});
Route::get('/libraries/api/agencies/by-ids', [FullBlownSubmissionsController::class, 'byIds']);


Route::middleware(['auth'])->group(function () {
    Route::get('/admin/rd-plan', [RdPlanController::class, 'index'])->name('admin.rd-plan');

    // ✅ add this
    Route::get('/admin/getProjects', [RdPlanController::class, 'getProjects'])
        ->name('admin.getProjects');

    // ✅ (optional) if you really use this PATCH route from Vue and it’s NOT in api.php
    Route::patch('/admin/saveProjectClassification/{project}', [RdPlanController::class, 'saveProjectClassification'])
        ->name('admin.saveProjectClassification');
});
Route::get('/admin/reports/projects.xlsx', [RdPlanController::class, 'exportRdPlanExcel'])
    ->name('admin.reports.rdplan.excel');
Route::post('/admin/rdplan/save', [RdPlanController::class, 'save']);

    // routes/web.php
    Route::get('/storage-download/submissions/{submission}/{filename}', function ($submission, $filename) {
        $path = public_path("storage/submissions/{$submission}/supplementary/{$filename}");

        abort_unless(file_exists($path), 404);

        // force download
        return response()->download($path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    })->where('filename', '.*');


Route::get('/downloads', [DownloadController::class, 'index'])->name('downloads');
Route::get('/downloads/file', [DownloadController::class, 'download'])->name('downloads.file');

Route::post('/submissions/export/detailed_rd_project', [DownloadController::class, 'rd'])
    ->name('submissions.print.rd');

Route::post('/submissions/export/detailed_nonrd_project', [DownloadController::class, 'nonrd'])
    ->name('submissions.print.nonrd');

Route::post('/submissions/export/detailed_rd_program', [DownloadController::class, 'rdprogram'])
    ->name('submissions.print.rdprogram');

    Route::delete('/submission-implementation-sites/{siteId}', [FullBlownSubmissionsController::class, 'deleteImplementationSite']);

Route::delete('/submissions/{submission}/delete', [FullBlownSubmissionsController::class, 'deleteSubmissions'])
    ->name('submissions.deleteSubmissions');