<?php
namespace App\Http\Controllers;

use App\Models\CallProposals;
use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\HNRDA;
use App\Models\Libraries\HNRDAItems;
use App\Models\Libraries\Portfolio;
use App\Models\Libraries\PriorityAreas;
use App\Models\Libraries\Region;
use App\Models\Libraries\ResearchGrantTypes;
use App\Models\Libraries\SDG;
use App\Models\Libraries\Socioeconomic;
use App\Models\Statuses;
use App\Models\SubmissionLib;
use App\Models\SubmissionLibItems;
use App\Models\SubmissionStatuses;
use App\Models\User;
use App\Models\Roles;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;  
use App\Models\Transitions;
use App\Models\Libraries\Seniors;
use App\Models\Libraries\PersonalServiceItems;
use App\Models\Libraries\MOOEItems;
use App\Models\Libraries\MOOESubcategories;
use App\Models\Libraries\MOOE;
use App\Helpers\StringHelper;
use App\Models\UserData;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\VerifyEmailCustom;
use Illuminate\Support\Facades\URL;



use Inertia\Inertia;




class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")
                ->orWhere('username', 'like', "%$search%");
            });
        }

        // Filter by status
        if ($status = $request->input('status')) {
            switch ($status) {
                case 'blocked':
                    $query->where('block', 1);
                    break;
                case 'for activation':
                    $query->whereJsonContains('params->activate', 1);
                    break;
                case 'verified':
                    $query->whereNotNull('email_verified_at');
                    break;
            }
        }

        if ($role = $request->input('role')) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('title', $role);
            });
        }

        $sortBy = $request->input('sortBy');
        $sortDesc = $request->input('sortDesc', 'false') === 'true';
        $allowedSorts = ['id', 'name', 'email', 'username', 'created_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDesc ? 'desc' : 'asc');
        } else {
            $query->orderBy('id', 'desc'); 
        }


        $perPage = $request->input('perPage', 10);

        if ($perPage == 100000) {
            return response()->json([
                'users' => $query->get(),
                'auth_user' => Auth::user(),
            ]);
        }

        return response()->json([
            'users' => $query->paginate($perPage),
            'auth_user' => Auth::user(),
        ]);
    }

    public function export()
    {
        return Excel::download(new UsersExport, 'users.xlsx');
    }
    
    public function show($id)
    {
        $user = User::with([
            'userData.institution',
            'userEducations',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ])->findOrFail($id);

        $userDetails = $user->toArray();
        $areaAssignments = $user->userData->area_assignments ?? collect();

        $userDetails['user_data']['area_assignment_ids'] = $areaAssignments->map(fn($a) => [
            'pa_id' => $a->pa_id,
            'title' => $a->title,
        ])->values();

        return Inertia::render('User/ProfileView', [
            'user' => $userDetails
        ]);

    }

    public function loginAs($id)
    {
        $admin = Auth::user();

        $isAdmin = $admin->roles()
            ->where('utxvj_pm_user_roles.role_id', 1)
            ->exists();

        if (! $isAdmin) {
            abort(403, 'Unauthorized.');
        }

        $targetUser = User::findOrFail($id);

        // Store original admin ID in session
        session(['impersonator_id' => $admin->id]);

        Auth::login($targetUser);

        return redirect()->route('dashboard');
    }

    public function logoutAs()
    {
        $impersonatorId = session('impersonator_id');

        if (!$impersonatorId) {
            abort(403, 'No impersonation in progress.');
        }

        session()->forget('impersonator_id');

        $admin = User::findOrFail($impersonatorId);
        \Auth::login($admin);

        return redirect('/admin/users-management'); 
    }

    public function blockedUsers(Request $request)
    {
        $users = User::with('roles')
            ->where('block', 1)
            ->whereNotNull('email_verified_at') // ✅ only email-verified users
            ->where('registerDate', '>=', now()->subDays(30))
            ->orderByDesc('registerDate')
            ->get()
            ->map(fn($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'registerDate' => $user->registerDate
                    ? Carbon::parse($user->registerDate)->toIso8601String()
                    : null,
            ]);

        return response()->json([
            'users' => $users,
            'total' => $users->count(),
            'auth_user' => Auth::user(),
        ]);
    }

    public function destroyBlockedUser($id)
    {
        $user = User::findOrFail($id);

        // Optional safety: only allow deleting if blocked
        if ((int) ($user->block ?? 0) !== 1) {
            return response()->json(['message' => 'User is not blocked.'], 422);
        }

        DB::transaction(function () use ($user) {

            // ✅ delete related tables (adjust to your schema)
            DB::table('utxvj_pm_user_data')->where('user_id', $user->id)->delete();
            DB::table('utxvj_pm_user_data_educations')->where('user_id', $user->id)->delete();
            DB::table('utxvj_pm_user_data_projects')->where('user_id', $user->id)->delete();
            DB::table('utxvj_pm_user_roles')->where('user_id', $user->id)->delete();

            // finally delete user
            $user->delete();
        });

        return response()->json([
            'message' => 'User removed successfully.'
        ]);
    }




    public function viewBlockedPage()
    {
        return Inertia::render('User/ProponentActivationAccounts');
    }

    public function activateUser($id)
    {
        $user = User::with(['userData.title'])->findOrFail($id);


        $params = json_decode($user->params, true) ?? [];
        $params['activate'] = 0;

        $user->update([
            'block' => 0,
            'params' => json_encode($params),
        ]);

        $this->sendUserActivatedEmail($user);

        return response()->json([
            'success' => true,
            'message' => 'User has been activated.',
              'debug'   => [
            'salutation'   => $user->userData?->title?->title, // e.g. Architect
            'user'         => trim(($user->userData->first_name ?? '') . ' ' . ($user->userData->last_name ?? '')),
            'username'     => $user->username,
            'email'        => $user->email,
            'raw_userData' => $user->userData, // optional, for inspection
        ],
        ]);
    }


    public function roles()
    {
        return Roles::select('role_id', 'title')->get(); 
    }

    public function toggleBlock($id)
    {
        $user = User::findOrFail($id);

        // current state before toggle
        $wasBlocked = (int) $user->block === 1;

        // toggle block
        $user->block = $wasBlocked ? 0 : 1;

        // ✅ if user is being UNBLOCKED and email is not yet verified, timestamp it
        if ($wasBlocked && is_null($user->email_verified_at)) {
            $user->email_verified_at = now();
        }

        $user->save();

        return response()->json([
            'success' => true,
            'block' => $user->block,
            'email_verified_at' => $user->email_verified_at,
        ]);
    }

    public function sendCustomEmail(Request $request)
    {
        // \Log::info('Request:', $request->all());

        $request->validate([
            'to' => 'required|email',
            'cc' => 'nullable|string',
            'bcc' => 'nullable|string',
            'subject' => 'required|string',
            'body' => 'required|string',
            'attachment' => 'nullable|file|max:30720',
            'no_reply' => 'nullable',
        ]);

        $email = new AdminMessage(
            $request->subject,
            $request->body,
            $request->no_reply
        );

        if ($request->hasFile('attachment')) {
            $email->attach($request->file('attachment')->getRealPath(), [
                'as' => $request->file('attachment')->getClientOriginalName(),
                'mime' => $request->file('attachment')->getMimeType(),
            ]);
        }

        $mailer = Mail::to($request->to);

        if (!empty(trim($request->cc))) {
            $mailer->cc(explode(',', $request->cc));
        }

        if (!empty(trim($request->bcc))) {
            $mailer->bcc(explode(',', $request->bcc));
        }

        $mailer->send($email);

        return response()->json(['message' => 'Email sent']);
    }

    private function sendUserActivatedEmail($user)
    {
        // Load with relations
        $user->load(['userData.title']);

        $email = $user->email;

        $template = DB::table('utxvj_pm_emails')
            ->where('email_key', 'User_Activated')
            ->first();

        if (!$template || !$email) {
            return;
        }

          // GET REAL VALUES
        $salutation = $user->userData?->title?->title ?? '';  // Architect
        $fullName   = trim(($user->userData->first_name ?? '') . ' ' . ($user->userData->last_name ?? ''));
        $username   = $user->username;
        $email      = $user->email;

        // Build parameters
        $params = [
            '{$salutation}' => $salutation,
            '{$user}'       => $fullName,
            '{$username}'   => $username,
        ];

        $subject = str_replace(array_keys($params), array_values($params), $template->subject);
        $body    = str_replace(array_keys($params), array_values($params), $template->body);

        // Send email
        Mail::send('mail.app', [
            'subject' => $subject,
            'body'    => $body,
        ], function ($message) use ($email, $subject) {
            $message->to($email)
                ->from('noreply-dpmis@dost.gov.ph', 'DPMIS Notifications')
                ->subject($subject);
        });

        // Save message log
        DB::table('utxvj_pm_messages')->insert([
            'sender_id'     => auth()->id(),
            'from'          => 'noreply-dpmis@dost.gov.ph',
            'to'            => $email,
            'subject'       => $subject,
            'body'          => $body,
            'date_created'  => now(),
            'date_modefied' => now(),
            'status'        => 0,
        ]);
    }







    public function updateUserInfo(Request $request, $id)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email',
            'mobile' => 'nullable|string|max:20',
            'landline' => 'nullable|string|max:20',
            'designation' => 'nullable|string',
            'employment_status' => 'nullable|string',
            'address' => 'nullable|string',
            'username' => 'required|string|max:255|unique:users,username,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user = User::findOrFail($id);

        $user->update([
            'name' => $request->first_name . ' ' . $request->middle_name . ' ' . $request->last_name,
            'email' => $request->email,
            'username' => $request->username,
            // Optional: only update password if provided
            'password' => $request->password ? bcrypt($request->password) : $user->password,
        ]);

        $user->userData()->updateOrCreate(
            ['user_id' => $user->id],
            $request->only(
                'first_name', 'middle_name', 'last_name', 'mobile', 'landline',
                'designation', 'employment_status', 'address', 'title_id', 'expertise'
            )
        );
        if ($request->has('area_assignment_ids')) {
            $areaIds = collect($request->input('area_assignment_ids'))
                ->map(fn($a) => '"' . (is_array($a) ? $a['pa_id'] : $a) . '"')
                ->filter()
                ->implode(',');

            $user->userData->update([
                'area_assignment_ids' => $areaIds,
            ]);
        }

        $user->load([
            'userData.institution',
            'userEducations',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ]);

        $userDetails = $user->toArray();
        $areaAssignments = $user->userData->area_assignments ?? collect();

        $userDetails['user_data']['area_assignment_ids'] = $areaAssignments->map(fn($a) => [
            'pa_id' => $a->pa_id,
            'title' => $a->title,
        ])->values();

        return response()->json([
            'message' => 'User info updated',
            'user' => $userDetails,
        ]);
    }

    public function edit($id)
    {
        $user = User::with([
            'userData.institution',
            'userEducations',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ])->findOrFail($id);

        $userDetails = $user->toArray();
        $areaAssignments = $user->userData->area_assignments ?? collect();

        $userDetails['user_data']['area_assignment_ids'] = $areaAssignments->map(fn($a) => [
            'pa_id' => $a->pa_id,
            'title' => $a->title,
        ])->values();

        return response()->json([
            'user' => $userDetails,
        ]);
    }

    public function enroll(Request $request)
    {
        try {
            $request->validate([
                'user_ids' => 'required|array',
                'user_ids.*' => 'integer|exists:users,id',
                'role_id' => 'required|integer|exists:utxvj_pm_roles,role_id',
            ]);

            foreach ($request->user_ids as $userId) {
                DB::table('utxvj_pm_user_roles')->updateOrInsert(
                    [
                        'user_id' => $userId,
                        'role_id' => $request->role_id,
                        'division_id' => 2,
                    ],
                    [
                        'enabled' => 1,
                        'notify' => 1,
                    ]
                );
            }

            return response()->json(['message' => 'Users enrolled successfully.']);
        } catch (\Exception $e) {
            Log::error('Enroll Failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        DB::beginTransaction();

        try {
            UserData::whereIn('user_id', $request->user_ids)->delete();
            User::whereIn('id', $request->user_ids)->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Users and related user data deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete users.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function view(Request $request)
    {
        $type = $request->query('type');
        $user = Auth::user();

        $roleIds = $user->roles
            ->pluck('role_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->toArray();

        $hasProponentRole = in_array(2, $roleIds, true);

        // only role 2 = pure proponent
        $isPureProponent = $hasProponentRole && count($roleIds) === 1;

        // admin/staff roles
        $hasElevatedRole = count(array_intersect($roleIds, [1, 3, 8])) > 0;

        // pure proponents stay restricted
        $restrictToUser = $isPureProponent;

        // elevated users can see component projects
        $includeComponents = $hasElevatedRole;

        // helper: treat NULL and 0 as empty
        $whereNullOrZero = function ($query, string $col) {
            return $query->where(function ($q) use ($col) {
                $q->whereNull($col)->orWhere($col, 0);
            });
        };

        $search             = trim((string) $request->input('search', ''));
        $filterCallProposal = $request->input('call_proposal_id');
        $filterStatus       = $request->input('current_status');
        $filterLeaderUser   = $request->input('user_id');
        $filterSectionId    = $request->input('section_id');
        $filterSeniorId     = $request->input('senior_id');
        $filterImplAgencyId = $request->input('implementing_agency_id');
        $filterCfpAgency    = $request->input('cfp_agency');
        $filterEvalAgency   = $request->input('evaluating_agency');
        $filterRegionId     = $request->input('region_id');

        // =========================================================
        // FULLBLOWN BASE QUERY
        // =========================================================
        $query = DB::table('utxvj_pm_submissions as a')
            ->select(
                'a.submission_id',
                'a.reference_id',
                'a.proposal_type',
                'stat.title as current_status_title',
                'stat.legend as current_status_legend',
                'cp.title as call_proposal_title',
                'sd.proposal_code',

            DB::raw("
                CASE
                    WHEN a.proposal_type IN (1,3,5) THEN '-'
                    ELSE COALESCE(sd.public_title, '-')
                END as project_title
            "),

                DB::raw("
                    CASE
                        WHEN a.proposal_type IN (1,3,5) THEN COALESCE(sd.public_title, '-')
                        WHEN a.reference_id IS NOT NULL AND a.reference_id <> 0 THEN COALESCE(refsd.public_title, '-')
                        ELSE '-'
                    END as program_title
                "),

                'agen.title as implementing_agency_title',
                'u.name as submitter_name',

                DB::raw("
                    CASE
                        WHEN a.proposal_type IN (1,3,5) THEN COALESCE(u.name, '-')
                        WHEN a.reference_id IS NOT NULL AND a.reference_id <> 0 THEN COALESCE(program_user.name, '-')
                        ELSE '-'
                    END as program_leader_name
                "),

                'sd.date_submitted',
                'a.user_id',
                'a.current_status',
                'a.call_proposal_id',
                'cp.agency_id as cfp_agency_id',
                'sd.implementing_agency_id'
            )
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'a.submission_id')
            ->leftJoin('utxvj_pm_submissions as refsub', 'refsub.submission_id', '=', 'a.reference_id')
            ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'refsub.submission_id')
            ->leftJoin('users as program_user', 'program_user.id', '=', 'refsub.user_id')
            ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'a.current_status');

        // Non-admin keeps original behavior: hide components
        if (! $includeComponents) {
            $query->where(function ($q) {
                $q->whereNull('a.reference_id')
                ->orWhere('a.reference_id', 0);
            });
        }

        // =========================================================
        // TYPE SWITCH
        // =========================================================
        switch ($type) {
            case 'drafts':
                $query->where('a.current_status', 1);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'concept-drafts':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'new-fullblown-received':
                $query->where('a.current_status', 3);
                $whereNullOrZero($query, 'a.program_id');

                if ($includeComponents) {
                    $query->where(function ($q) {
                        $q->where('a.agency_id', 0)
                        ->orWhere(function ($q2) {
                            $q2->whereNotNull('a.reference_id')
                                ->where('a.reference_id', '<>', 0);
                        });
                    });
                } else {
                    $query->where('a.agency_id', 0);
                }
                break;

            case 'new-concept-received':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'all-concept-submissions':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'forwarded-concept':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'endorsed-by-the-council':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'not-endorsed-by-the-council':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'disapprove-concept-proposals':
                $query = $this->buildConceptQuery($type, $includeComponents);
                break;

            case 'council-cfp':
                $query->where('a.current_status', 3);
                $whereNullOrZero($query, 'a.program_id');
                $query->where('a.agency_id', '<>', 0);
                break;

            case 'technicom':
                $query->where('a.current_status', 3);
                $whereNullOrZero($query, 'a.program_id');
                $query->where('a.agency_id', 4471);
                break;

            case 'for-initial-review':
                $query->whereIn('a.current_status', [4, 5, 6, 7, 9, 10, 11, 30, 33]);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'for-referral-to-council':
                $query->where('a.current_status', 36);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'referred-to-council':
                $query->whereIn('a.current_status', [37, 45])
                    ->where('cp.agency_id', 0)
                    ->whereIn('a.proposal_type', [2, 4, 6]);
                break;

            case 'returned-other-council':
                $query->where('a.current_status', 47);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'in-progress-evaluation':
                $query->whereIn('a.current_status', [3, 4, 12, 36, 37, 38, 40, 43, 45, 47, 49])
                    ->whereIn('a.proposal_type', [2, 4, 6]);
                break;

            case 'for-revision':
                $query->where('a.user_id', $user->id)
                    ->whereIn('a.current_status', [11, 52]);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'endorsed-cfp':
                $query->where('a.current_status', 38)
                    ->where('cp.agency_id', '<>', 0)
                    ->whereIn('a.proposal_type', [2, 4, 6]);
                break;

            case 'endorsed-s4cp':
                $query->where('a.current_status', 38)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('cp.agency_id', 0);
                break;

            case 'endorsed-spdph':
                $query->where('a.current_status', 38)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('cp.agency_id', '<>', 0);
                break;

            case 'nrcp-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('a.call_proposal_id', 362);
                break;

            case 'pcaard-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('a.call_proposal_id', 363);
                break;

            case 'pchrd-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('a.call_proposal_id', 364);
                break;

            case 'pcieerd-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2, 4, 6])
                    ->where('a.call_proposal_id', 365);
                break;

            case 'submissions-by-proponent':
                $query->where('a.current_status', '>', 1);
                $whereNullOrZero($query, 'a.program_id');
                break;

            case 'submissions-by-project':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2, 4, 6, 7]);
                break;

            case 'advanced-search':
                $query->where('a.current_status', '>', 1);
                break;

            case 'pillars':
                $query->where(function ($q) {
                    $q->whereIn('sd.pillars_id', ['1', '2', '3', '4'])
                    ->orWhereIn('sd.pillars_id', [
                        'Human Wellbeing Promoted',
                        'Wealth Creation Fostered',
                        'Wealth Protection Reinforced',
                        'Sustainability Institutionalized'
                    ]);
                })->where('a.current_status', '>', 1);
                break;

            case 'socioeconomic':
                $query->where(function ($q) {
                    $q->where('sd.socioE_ids', 'like', '%"1"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"2"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"3"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"4"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"5"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"6"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"7"%')
                    ->orWhere('sd.socioE_ids', 'like', '%"8"%');
                })->where('a.current_status', '>', 1);
                break;

            default:
                // IMPORTANT:
                // For fullblown search, do not restrict results by status/program_id
                // so searching "TARDIS" behaves more like SQL title search.
                if ($search === '') {
                    $query->where('a.current_status', '>', 1);
                    $whereNullOrZero($query, 'a.program_id');
                }
                break;
        }

        $firstTable = $query->from;
        $isConceptQuery = str_contains($firstTable, 'submissions_conceptproposal');

        // Keep concept restriction.
        // For fullblown, only restrict proposal_type when there is NO search.
        if ($isConceptQuery) {
            $query->whereNotIn('c.proposal_type', [1, 3, 5]);
        } else {
            if ($search === '') {
                $query->whereNotIn('a.proposal_type', [1, 3, 5]);
            }
        }

        // =========================================================
        // REGION AGGREGATION
        // =========================================================
        $regionsBySubmission = DB::table('utxvj_pm_submission_implementation_sites as sis')
            ->select(
                'sis.submission_id',
                DB::raw("GROUP_CONCAT(DISTINCT r.title ORDER BY r.title SEPARATOR ', ') AS region_titles")
            )
            ->leftJoin('utxvj_pm_regions as r', 'r.region_id', '=', 'sis.region_id')
            ->whereNotNull('sis.submission_id')
            ->whereNotNull('sis.region_id')
            ->groupBy('sis.submission_id');

        $regionsByConcept = DB::table('utxvj_pm_submission_implementation_sites as sis')
            ->select(
                'sis.concept_id',
                DB::raw("GROUP_CONCAT(DISTINCT r.title ORDER BY r.title SEPARATOR ', ') AS region_titles")
            )
            ->leftJoin('utxvj_pm_regions as r', 'r.region_id', '=', 'sis.region_id')
            ->whereNotNull('sis.concept_id')
            ->whereNotNull('sis.region_id')
            ->groupBy('sis.concept_id');

        if ($isConceptQuery) {
            $query->leftJoinSub($regionsByConcept, 'regagg', function ($join) {
                $join->on('regagg.concept_id', '=', 'c.concept_id');
            });
            $query->addSelect('regagg.region_titles as region_titles');
        } else {
            $query->leftJoinSub($regionsBySubmission, 'regagg', function ($join) {
                $join->on('regagg.submission_id', '=', 'a.submission_id');
            });
            $query->addSelect('regagg.region_titles as region_titles');
        }

        // =========================================================
        // FILTERS
        // =========================================================

        if (!empty($filterRegionId)) {
            $regionId = (int) $filterRegionId;

            if ($isConceptQuery) {
                $query->whereExists(function ($q) use ($regionId) {
                    $q->select(DB::raw(1))
                    ->from('utxvj_pm_submission_implementation_sites as sis')
                    ->whereColumn('sis.concept_id', 'c.concept_id')
                    ->where('sis.region_id', $regionId);
                });
            } else {
                $query->whereExists(function ($q) use ($regionId) {
                    $q->select(DB::raw(1))
                    ->from('utxvj_pm_submission_implementation_sites as sis')
                    ->whereColumn('sis.submission_id', 'a.submission_id')
                    ->where('sis.region_id', $regionId);
                });
            }
        }

        // SEARCH
        // Concept query keeps broader search.
        // Fullblown query is title-only to match SQL behavior.
        // SEARCH
        if ($search !== '') {
            if ($isConceptQuery) {
                $query->where(function ($q) use ($search) {
                    $q->where('c.proposal_code', 'like', '%' . $search . '%')
                        ->orWhere('c.public_title', 'like', '%' . $search . '%')
                        ->orWhere('p.public_title', 'like', '%' . $search . '%')
                        ->orWhere('cp.title', 'like', '%' . $search . '%')
                        ->orWhere('inst.title', 'like', '%' . $search . '%')
                        ->orWhere('ud.institution_other', 'like', '%' . $search . '%')
                        ->orWhere('u.name', 'like', '%' . $search . '%')
                        ->orWhere('puser.name', 'like', '%' . $search . '%')
                        ->orWhere('regagg.region_titles', 'like', '%' . $search . '%');
                });
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('sd.proposal_code', 'like', '%' . $search . '%')
                        ->orWhere('sd.public_title', 'like', '%' . $search . '%')
                        ->orWhere('refsd.public_title', 'like', '%' . $search . '%')
                        ->orWhere('cp.title', 'like', '%' . $search . '%')
                        ->orWhere('agen.title', 'like', '%' . $search . '%')
                        ->orWhere('u.name', 'like', '%' . $search . '%')
                        ->orWhere('program_user.name', 'like', '%' . $search . '%')
                        ->orWhere('regagg.region_titles', 'like', '%' . $search . '%');
                });
            }
        }

        if (!empty($filterCallProposal)) {
            $query->where($isConceptQuery ? 'c.call_proposal_id' : 'a.call_proposal_id', (int) $filterCallProposal);
        }

        if (!empty($filterStatus)) {
            $query->where($isConceptQuery ? 'c.current_status' : 'a.current_status', (int) $filterStatus);
        }

        if (!empty($filterLeaderUser)) {
            if ($isConceptQuery) {
                $query->where(function ($q) use ($filterLeaderUser) {
                    $q->where('c.user_id', (int) $filterLeaderUser)
                    ->orWhere('p.user_id', (int) $filterLeaderUser);
                });
            } else {
                $query->where(function ($q) use ($filterLeaderUser) {
                    $q->where('a.user_id', (int) $filterLeaderUser)
                    ->orWhere('refsub.user_id', (int) $filterLeaderUser);
                });
            }
        }

        if (!empty($filterImplAgencyId)) {
            if ($isConceptQuery) {
                $query->where('ud.institution_id', (int) $filterImplAgencyId);
            } else {
                $query->where('sd.implementing_agency_id', (int) $filterImplAgencyId);
            }
        }

        if ($filterCfpAgency !== null && $filterCfpAgency !== '') {
            $query->where('cp.agency_id', (int) $filterCfpAgency);
        }

        if (!$isConceptQuery) {
            if (!empty($filterSectionId)) {
                $query->where('sd.section_id', (int) $filterSectionId);
            }

            if (!empty($filterSeniorId)) {
                $query->where('sd.senior_id', (int) $filterSeniorId);
            }

            if ($filterEvalAgency !== null && $filterEvalAgency !== '') {
                $query->where('sd.evaluating_agency_id', (int) $filterEvalAgency);
            }
        }

        // Pure proponent keeps restriction
        if ($restrictToUser) {
            if ($isConceptQuery) {
                $query->where('c.user_id', $user->id);
            } else {
                $query->where('a.user_id', $user->id);
            }
        }

        // =========================================================
        // SORTING
        // =========================================================
        $sortBy  = $request->input('sortBy', 'date_submitted');
        $sortDir = $request->input('sortDir', 'desc') === 'asc' ? 'asc' : 'desc';

        $sortable = $isConceptQuery
            ? [
                'proposal_code'       => 'c.proposal_code',
                'project_title'       => 'project_title',
                'program_title'       => 'program_title',
                'implementing_agency' => 'implementing_agency_title',
                'submitter_name'      => 'submitter_name',
                'program_leader_name' => 'program_leader_name',
                'region'              => 'regagg.region_titles',
                'call_proposal_title' => 'cp.title',
                'current_status'      => 'stat.title',
                'date_submitted'      => 'c.date_submitted',
            ]
            : [
                'proposal_code'       => 'sd.proposal_code',
                'project_title'       => 'project_title',
                'program_title'       => 'program_title',
                'implementing_agency' => 'implementing_agency_title',
                'submitter_name'      => 'submitter_name',
                'program_leader_name' => 'program_leader_name',
                'region'              => 'regagg.region_titles',
                'call_proposal_title' => 'cp.title',
                'current_status'      => 'stat.title',
                'date_submitted'      => 'sd.date_submitted',
            ];

        $column = $sortable[$sortBy] ?? ($isConceptQuery ? 'c.date_submitted' : 'sd.date_submitted');

        $query->orderByRaw("CASE WHEN {$column} IS NULL THEN 1 ELSE 0 END")
            ->orderBy($column, $sortDir);

        if ($isConceptQuery) {
            $query->orderByRaw('CASE WHEN c.reference_id IS NULL OR c.reference_id = 0 OR c.reference_id = "" THEN 1 ELSE 2 END')
                ->orderByDesc('c.concept_id');
        } else {
            $query->orderByRaw('CASE WHEN a.reference_id IS NULL OR a.reference_id = 0 THEN 1 ELSE 2 END')
                ->orderByDesc('a.submission_id');
        }

        $submissions = $query->paginate($request->input('perPage', 10));

        if ($request->wantsJson()) {
            return response()->json($submissions);
        }

        return Inertia::render('User/AdminView', [
            'type' => $type,
            'submissions' => $submissions,
            'filters' => $request->only([
                'search',
                'call_proposal_id',
                'current_status',
                'user_id',
                'section_id',
                'senior_id',
                'implementing_agency_id',
                'region_id',
                'cfp_agency',
                'evaluating_agency',
                'sortBy',
                'sortDir',
                'page',
                'perPage',
            ]),
        ]);
    }


    private function buildConceptQuery($type, $includeComponents = false)
    {
        $query = DB::table('utxvj_pm_submissions_conceptproposal as c')
            ->select(
                'c.concept_id',
                'c.reference_id',
                'c.proposal_code',
                'c.proposal_type',
                'c.date_submitted',
                'c.user_id',
                'c.current_status',
                'c.call_proposal_id',

                'u.name as submitter_name',
                'cp.title as call_proposal_title',
                'stat.title as current_status_title',
                'stat.legend as current_status_legend',

                // ✅ use user_data institution_id directly
                'ud.institution_id as implementing_agency_id',

                // ✅ if Other Agency (4386), show institution_other
                DB::raw("
                    CASE
                        WHEN ud.institution_id = 4386
                            THEN CONCAT('Other Agency - ', COALESCE(NULLIF(ud.institution_other, ''), '—'))
                        ELSE COALESCE(inst.title, '—')
                    END as implementing_agency_title
                "),

                DB::raw("
                    CASE
                        WHEN c.proposal_type IN (1,3,5) THEN '-'
                        ELSE COALESCE(c.public_title, '-')
                    END as project_title
                "),

                DB::raw("
                    CASE
                        WHEN c.proposal_type IN (1,3,5) THEN COALESCE(c.public_title, '-')
                        WHEN c.reference_id IS NOT NULL AND c.reference_id <> 0 AND c.reference_id <> '' THEN COALESCE(p.public_title, '-')
                        ELSE '-'
                    END as program_title
                "),

                DB::raw("
                    CASE
                        WHEN c.proposal_type IN (1,3,5) THEN COALESCE(u.name, '-')
                        WHEN c.reference_id IS NOT NULL AND c.reference_id <> 0 AND c.reference_id <> '' THEN COALESCE(puser.name, '-')
                        ELSE '-'
                    END as program_leader_name
                ")
            )
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'u.id')
            ->leftJoin('utxvj_pm_agencies as inst', 'inst.agency_id', '=', 'ud.institution_id')
            ->leftJoin('utxvj_pm_submissions_conceptproposal as p', 'p.concept_id', '=', 'c.reference_id')
            ->leftJoin('users as puser', 'puser.id', '=', 'p.user_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'c.call_proposal_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'c.current_status');

        // ✅ Non-admin keeps original behavior
        if (! $includeComponents) {
            $query->where(function ($q) {
                $q->whereNull('c.reference_id')
                ->orWhere('c.reference_id', 0)
                ->orWhere('c.reference_id', '');
            });
        }

        if ($type === 'endorsed-by-the-council') {
            $query->where('c.current_status', 53);
        } elseif ($type === 'not-endorsed-by-the-council') {
            $query->whereIn('c.current_status', [54,8,15,44]);
        } elseif ($type === 'new-concept-received') {
            $query->where('c.current_status', 3);
        } elseif ($type === 'forwarded-concept') {
            $query->whereIn('c.current_status', [40, 45]);
        } elseif ($type === 'disapprove-concept-proposals') {
            $query->whereIn('c.current_status', [15])
                ->where('c.proposal_code', 'like', 'CP-%');
        } elseif ($type === 'all-concept-submissions') {
            $query->where('c.current_status', '>', 1)
                ->where('c.proposal_code', 'like', 'CP-%');
        } elseif ($type === 'concept-drafts') {
            $query->where('c.current_status', 1);
        }

    return $query;
}


    private function getSubmissionDetails($id)
    {
        return DB::table('utxvj_pm_submissions as sub')
            ->select(
                'sub.submission_id',
                'sub.user_id',
                'sd.proposal_code',
                'sd.public_title',
                'refsd.public_title as program_title',
                'cp.title as call_proposal_title',
                'u.name as project_leader',
                'sd.date_submitted',
                'sub.updated_at',
                'stat.title as status_title',
                'stat.legend',
                'sub.current_status',
                'sub.date_status_modified',
                'agen.title as implementing_agency_title',
                'sub.proposal_type',
                'sub.proposal_classification'
            )
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'sub.submission_id')
            ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'sub.reference_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'sub.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'sub.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'sub.current_status')
            ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')
            ->where('sub.submission_id', $id)
            ->first();
    }

    private function getSubmissionData($submissionId)
    {
        return DB::table('utxvj_pm_submission_data')
            ->where('submission_id', $submissionId)
            ->first();
    }

    private function parseIdsFlexible($val): array
    {
        if ($val === null || $val === '') return [];
        if (is_array($val)) return array_map('strval', $val);
        if (is_numeric($val)) return [(string) $val];

        if (is_string($val)) {
            $s = trim($val);
            $maybe = json_decode($s, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                if (is_string($maybe)) return [(string) $maybe];
                if (is_array($maybe)) return array_map('strval', $maybe);
            }

            return array_filter(array_map('trim', explode(',', trim($val, '[]'))));
        }

        return [(string) $val];
    }

    private function getAgencyTitles($rawIds): array
    {
        $ids = $this->parseIdsFlexible($rawIds);
        return Agencies::whereIn('agency_id', $ids)
            ->pluck('title')
            ->toArray();
    }

    private function getAvailableActions($statusId)
    {
        return Transitions::where('connected_status_id', $statusId)
            ->where('enabled', 1)
            ->orderBy('title')
            ->get();
    }

    private function getProjectStaff()
    {
        return Seniors::with('officer')
            ->whereNotNull('officer_id')
            ->where('officer_id', '>', 0)
            ->get()
            ->sortBy(fn($staff) => $staff->officer->last_name ?? '')
            ->values()
            ->map(function ($staff) {
                return [
                    'senior_id'      => $staff->senior_id,
                    'title'          => $staff->officer->last_name . ', ' . $staff->officer->first_name,
                    'officer_title'  => $staff->officer_title,
                    'assigned_count' => $staff->assigned_count ?? 0,
                ];
            });
    }

    private function getImplementationSites($submissionId)
    {
        return DB::table('utxvj_pm_submission_implementation_sites as site')
            ->leftJoin('utxvj_pm_countries as country', 'country.country_id', '=', 'site.country_id')
            ->leftJoin('utxvj_pm_regions as region', 'region.region_id', '=', 'site.region_id')
            ->leftJoin('utxvj_pm_provinces as province', 'province.province_id', '=', 'site.province_id')
            ->leftJoin('utxvj_pm_municipalities as municipality', 'municipality.municipality_id', '=', 'site.municipality_id')
            ->leftJoin('utxvj_pm_barangays as barangay', 'barangay.barangay_id', '=', 'site.barangay_id')
            ->select(
                'site.site_id',
                'site.submission_id',
                'site.foreign_barangay',
                'site.foreign_municipality',
                'site.foreign_district',
                'site.foreign_province',
                'site.foreign_region',
                'barangay.title as barangay_name',
                'municipality.title as municipality_name',
                'province.title as province_name',
                'region.title as region_name',
                'country.title as country_name'
            )
            ->where('site.submission_id', $submissionId)
            ->get();
    }

    private function getLineItemBudgetSummaryData($submissionId)
    {
        $libs = SubmissionLib::where('submission_id', $submissionId)->get();
        $budgetData = [];

        foreach ($libs as $index => $lib) {
            $libItems = SubmissionLibItems::where('lib_id', $lib->lib_id)->get();

            $categories = [
                1 => ['title' => 'Personnel Services', 'dost' => 0, 'counterpart' => 0, 'items' => []],
                2 => ['title' => 'Maintenance and Other Operating Expenses', 'dost' => 0, 'counterpart' => 0, 'items' => []],
                3 => ['title' => 'Capital Outlay', 'dost' => 0, 'counterpart' => 0, 'items' => []],
            ];

            foreach ($libItems as $item) {
                $amount = floatval($item->amount);
                $category = $categories[$item->item] ?? null;

                
                if ($item->item == 1 && $item->ps_item_id) {
                    // Get personnel item title and salary
                    $psItem = PersonalServiceItems::with('personalService')->find($item->ps_item_id);
                    if ($psItem && $psItem->personalService) {
                        $positionTitle = $psItem->personalService->title;
                        $salary = $psItem->salary ?? 0;

                        $qty = $item->ps_quantity ?? 0;
                        $months = $item->ps_num_duration ?? 0;

                        $costTypeLabel = $item->cost_type == 0 ? 'Direct Cost' : 'Indirect Cost';
                        $psTypeLabel = $item->ps_type == 0 ? 'Salary' : 'Honoraria';

                        $resolved = sprintf(
                            '<strong>%s - %s</strong><br>%d %s at ₱%s/month × %d month(s)',
                            $costTypeLabel,
                            $psTypeLabel,
                            $qty,
                            $positionTitle,
                            number_format($salary, 2),
                            $months
                        );


                        $item->resolved_title = $resolved;
                    }
                }

                elseif ($item->item == 2 && $item->mooe_item_id) {
                    $mooeItem = MOOEItems::with('subcategory', 'mooe')->find($item->mooe_item_id);

                    if ($mooeItem) {
                        $mooeTitle = $mooeItem->mooe->title ?? '–';
                        $subcatTitle = $mooeItem->subcategory->title ?? '–';
                        $itemTitle = $mooeItem->title ?? '–';

                        $resolved = sprintf(
                            '%s → %s → %s → %s',
                            $mooeTitle,
                            $subcatTitle,
                            $itemTitle,
                            $item->mooe_specification ?? '–'
                        );

                        $item->resolved_title = $resolved;
                    } else {
                        // fallback if the item lookup fails
                        $item->resolved_title = $item->mooe_specification ?? '–';
                    }
                }else {
                    $item->resolved_title = $item->co_description ?? '–';
                }

                if ($category) {
                    $categories[$item->item]['items'][] = $item;

                    if ($item->counterpart_agency_id != 0) {
                        $categories[$item->item]['counterpart'] += $amount;
                    } else {
                        $categories[$item->item]['dost'] += $amount;
                    }
                }
            }

            $yearTotalDOST = array_sum(array_column($categories, 'dost'));
            $yearTotalCounterpart = array_sum(array_column($categories, 'counterpart'));

            $budgetData[] = [
                'year' => $lib->cyear ?? ($index + 1),
                'categories' => $categories,
                'totals' => [
                    'dost' => $yearTotalDOST,
                    'counterpart' => $yearTotalCounterpart,
                    'total' => $yearTotalDOST + $yearTotalCounterpart,
                ],
            ];
        }

        return $budgetData;
    }

    public static function toWords($num): string {
        // fallback if NumberFormatter doesn't exist
        if (!class_exists(\NumberFormatter::class)) {
            return $num; // fallback
        }

        $f = new \NumberFormatter("en", \NumberFormatter::SPELLOUT);
        return ucfirst($f->format($num));
    }

    
    private function getSupplementaryFiles($submissionId)
    {
        return DB::table('utxvj_pm_submission_files as sf')
            ->leftJoin('utxvj_pm_submissions_concept_files as cf', 'cf.submission_id', '=', 'sf.submission_id')
            ->leftJoin('utxvj_pm_supplementaries as sup', 'sup.supplementary_id', '=', 'sf.upload_type')
            ->where('sf.submission_id', $submissionId)
            ->select(
                'sf.file_id',
                'sf.submission_id',
                'sf.title as submission_file_name',
                'sup.title as type_title',
                'sf.title_orig as file_name',
                'sf.date_uploaded as sf_date_uploaded',
                'sf.upload_type',
                'sf.hidden',
                'sf.revision',
                'sf.created_at',
                'cf.concept_id as concept_id',
                'cf.type as category',
                'cf.title as concept_title',
                'cf.title_orig as concept_file_title',
                'cf.date_uploaded as cf_date_uploaded'
            )
            ->orderBy('sf.created_at', 'asc')
            ->get();
    }

private function getMessages($submissionId)
{
    return DB::table('utxvj_pm_submission_messages as sm')
        ->leftJoin('utxvj_pm_messages as em', 'sm.email_id', '=', 'em.message_id')
        ->leftJoin('users as u', 'em.sender_id', '=', 'u.id')
        ->leftJoin('utxvj_pm_roles as sr', 'sr.role_id', '=', 'sm.sender_role_id')
        ->leftJoin('utxvj_pm_roles as rr', 'rr.role_id', '=', 'sm.receiver_role_id')
        ->where('sm.submission_id', $submissionId)
        ->select([
            'sm.submission_id',
            'em.subject',
            'em.body',
            'em.date_created',
            'u.name as sender_name',
            'sr.title as sender_role',
            'rr.title as receiver_role',
        ])
        ->orderBy('em.date_created', 'desc')
        ->get();
}


    public function getProjectTeamMembers($submissionId)
    {
        
        return DB::table('users as us')
            ->leftJoin('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'us.id')
            ->leftJoin('utxvj_pm_user_roles as ur', 'ur.user_id', '=', 'us.id')
            ->leftJoin('utxvj_pm_proponent_roles as pr', 'pr.role_id', '=', 'ur.role_id')
            ->leftJoin('utxvj_pm_submissions as sub', function ($join) {
                $join->on('sub.user_id', '=', 'us.id');
            })
            ->select(
                'us.name',
                'us.email',
                'ud.expertise',
                'pr.title as role'
            )
            ->where('sub.submission_id', $submissionId)
            ->get();
    }

    private function getSubmissionStatuses($submissionId)
    {
        return SubmissionStatuses::with(['user', 'status', 'transition'])
            ->where('submission_id', $submissionId)
            ->orderBy('date_created', 'asc')
            ->get()
            ->map(function ($status) {
                return [
                    'submission_status_id' => $status->submission_status_id,
                    'transition_id'        => $status->transition_id,
                    'transition_title'     => optional($status->transition)->title_past,
                    'user_id'              => $status->user_id,
                    'updated_by'           => optional($status->user)->name ?? 'System-Updated',
                    'date_created'         => $status->date_created,
                    'date_actual'          => $status->date_actual,
                    'evaluation_level'     => $status->evaluation_level,
                    'remarks'              => $status->remarks,
                    'status'               => optional($status->status)->title,
                    'legend'               => optional($status->status)->legend,
                ];
            });
    }

    public function viewDetails($id)
    {
        $submission = $this->getSubmissionDetails($id);

        if (!$submission) {
            abort(404, 'Submission not found');
        }

        $submission->details = $this->getSubmissionData($submission->submission_id);

        $submission->details->co_implementing_agency_titles = $this->getAgencyTitles($submission->details->co_implementing_agency_ids ?? '');
        $submission->details->cooperating_agency_titles = $this->getAgencyTitles($submission->details->cooperating_agencies ?? '');

        $availableActions = $this->getAvailableActions($submission->current_status);

        $projectProposalStaff = $this->getProjectStaff();

        $sites = $this->getImplementationSites($submission->submission_id);

        $libSummary = $this->getLineItemBudgetSummaryData($submission->submission_id);

        $file =  $this->getSupplementaryFiles($submission->submission_id);

        $messages = $this->getMessages($submission->submission_id);

        $projectTeamMembers = $this->getProjectTeamMembers($submission->submission_id);

        $statuses = $this->getSubmissionStatuses($submission->submission_id);

        return Inertia::render('User/SubmissionDetails', [
            'submission'           => $submission,
            'availableActions'     => $availableActions,
            'projectProposalStaff' => $projectProposalStaff,
            'pillars'              => DostPillars::all(),
            'priorityAreas'        => PriorityAreas::all(),
            'socioeconomic'        => Socioeconomic::all(),
            'portfolios'           => Portfolio::all(),
            'hnrda'                => HNRDA::all(),
            'hnrdaItems'           => HNRDAItems::all(),
            'sdgs'                 => SDG::all(),
            'grantTypes'           => ResearchGrantTypes::all(),
            'agencies'             => Agencies::all(),
            'sites'                => $sites,
            'budget_summary'       => $libSummary,
            'files'                => $file,
            'messages'             => $messages,
            'projectTeamMembers'   => $projectTeamMembers,
            'statuses'             => $statuses,

        ]);
    }

    // UserController.php

    public function getUserDetails($id)
    {
        $user = User::with('userData')->findOrFail($id);

        return response()->json([
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->role?->title,
            'user_data' => $user->userData,
        ]);
    }

    public function filterOptions()
    {
        return response()->json([
            
            'callProposals' => CallProposals:: where('enabled', 1)
                ->orderByDesc('call_proposal_id')
                ->select('call_proposal_id', 'title')
                ->get(),

            'statuses' => Statuses::orderBy('title')
                ->select('status_id', 'title')
                ->get(),

            'agencies' => Agencies::orderBy('title')
                ->select('agency_id', 'title')
                ->get(),

            'leaders' => DB::table('utxvj_pm_user_roles as ur')
                ->join('utxvj_pm_user_data as ud', 'ud.user_id', '=', 'ur.user_id')
                ->join('users as u', 'u.id', '=', 'ur.user_id')
                ->where('ur.role_id', 2) // leader role
                ->where('u.block', 0)
                ->groupBy('u.id', 'u.name')
                ->orderBy('u.name')
                ->select('u.id', 'u.name')
                ->get(),

            'regions' => Region::orderBy('title')
            ->select('region_id', 'title')
            ->get(),
        ]);
    }

public function resendVerification($id)
{
    $authUser = auth()->user();

    $isAllowed = $authUser
        && $authUser->roles()
            ->wherePivotIn('role_id', [1, 3])
            ->exists();

    if (! $isAllowed) {
        return response()->json([
            'message' => 'Unauthorized action.'
        ], 403);
    }

    $user = User::findOrFail($id);

    if ($user->hasVerifiedEmail()) {
        return response()->json([
            'message' => 'This user is already verified.'
        ], 422);
    }

    if (! $user instanceof MustVerifyEmail) {
        return response()->json([
            'message' => 'This user does not support email verification.'
        ], 422);
    }

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]
    );

    Mail::to($user->email)->send(
        new VerifyEmailCustom($user, $verificationUrl, true)
    );

    return response()->json([
        'message' => 'Verification email resent successfully.'
    ]);
}













}
