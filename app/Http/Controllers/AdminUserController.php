<?php
namespace App\Http\Controllers;

use App\Models\Libraries\Agencies;
use App\Models\Libraries\DostPillars;
use App\Models\Libraries\HNRDA;
use App\Models\Libraries\HNRDAItems;
use App\Models\Libraries\Portfolio;
use App\Models\Libraries\PriorityAreas;
use App\Models\Libraries\ResearchGrantTypes;
use App\Models\Libraries\SDG;
use App\Models\Libraries\Socioeconomic;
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

        $admin = \App\Models\User::findOrFail($impersonatorId);
        \Auth::login($admin);

        return redirect('/admin/users-management'); 
    }

    public function blockedUsers(Request $request)
    {
        $perPage = $request->input('perPage', 10);
        $mode    = $request->input('mode', 'split'); // default: split

        if ($mode === 'count') {
            $recentCount = User::where('block', 1)
                ->where('registerDate', '>=', now()->subDays(30))
                ->count();

            return response()->json([
                'total' => $recentCount
            ]);
        }

        // Get recent (within 30 days)
        $recentUsers = User::with('roles')
            ->where('block', 1)
            ->where('registerDate', '>=', now()->subDays(30))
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

        // Get older (over 30 days) paginated
        $oldUsers = User::with('roles')
            ->where('block', 1)
            ->where('registerDate', '<', now()->subDays(30))
            ->paginate($perPage)
            ->through(fn($user) => [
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
            'recent_users' => $recentUsers,
            'old_users'    => $oldUsers,
            'auth_user'    => Auth::user(),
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

        $user->block = $user->block ? 0 : 1;
        $user->save();

        return response()->json([
            'success' => true,
            'block' => $user->block,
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

        DB::table('users')->whereIn('id', $request->user_ids)->delete();

        return response()->json(['message' => 'Users deleted successfully.']);
    }

    // public function view(Request $request)
    // {
    //     $type = $request->query('type');
    //     $user = Auth::user();

    //     \Log::info(' ADMIN VIEW triggered', [
    //         'type' => $type,
    //         'user_id' => $user->id,
    //         'role' => $user->roles->pluck('title'),
    //     ]);

    //     //  Role checks
    //     $roleIds = $user->roles->pluck('role_id')->toArray();
    //     $isAdmin = in_array(1, $roleIds);             // Administrator
    //     $isSPDRecordsStaff = in_array(3, $roleIds);   // SPD Records Staff (adjust if needed)
    //     $isProponent = in_array(2, $roleIds);         // Proponent

    //     //  Base query for fullblown proposals
    //     $query = DB::table('utxvj_pm_submissions as sub')
    //         ->select(
    //             'sub.submission_id',
    //             'sub.reference_id',
    //             'sub.proposal_type',
    //             'stat.title as current_status_title',
    //             'cp.title as call_proposal_title',
    //             'sd.proposal_code',
    //             'sd.public_title as project_title',
    //             'refsd.public_title as program_title',
    //             'agen.title as implementing_agency_title',
    //             'u.name as submitter_name',          // project leader
    //             'program_user.name as program_leader_name', // program leader
    //             'sd.date_submitted'
    //         )
    //         ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'sub.submission_id')
    //         ->leftJoin('utxvj_pm_submissions as refsub', 'refsub.submission_id', '=', 'sub.reference_id')
    //         ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'refsub.submission_id')
    //         ->leftJoin('users as program_user', 'program_user.id', '=', 'refsub.user_id')
    //         ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')
    //         ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'sub.call_proposal_id')
    //         ->leftJoin('users as u', 'u.id', '=', 'sub.user_id')
    //         ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'sub.current_status');

    //     //  Apply condition based on "type"
    //     switch ($type) {
    //         case 'nrcp-2027':
    //             \Log::info('📦 Fetching NRCP-2027');
    //             $query->where('sub.current_status', '>', 1)
    //                 ->whereIn('sub.proposal_type', [2, 4, 6])
    //                 ->where('sub.call_proposal_id', 362);
    //             break;

    //         case 'pcaard-2027':
    //             $query->where('sub.current_status', '>', 1)
    //                 ->whereIn('sub.proposal_type', [2, 4, 6])
    //                 ->where('sub.call_proposal_id', 363);
    //             break;

    //         case 'pchrd-2027':
    //             $query->where('sub.current_status', '>', 1)
    //                 ->whereIn('sub.proposal_type', [2, 4, 6])
    //                 ->where('sub.call_proposal_id', 364);
    //             break;

    //         case 'pcieerd-2027':
    //             \Log::info('📦 Fetching PCIEERD-2027');
    //             $query->where('sub.current_status', '>', 1)
    //                 ->whereIn('sub.proposal_type', [2, 4, 6])
    //                 ->where('sub.call_proposal_id', 365);
    //             break;

    //         case 'new-fullblown-received':
    //             $query->where('sub.current_status', 3)
    //                 ->whereNull('sub.program_id')
    //                 ->where('sub.agency_id', 0);
    //             break;

    //         case 'endorsed-by-the-council':
    //         case 'not-endorsed-by-the-council':
    //         case 'new-concept-received':
    //             //  Replace with concept query block
    //             $query = $this->buildConceptQuery($type, $isProponent);
    //             break;

    //         case 'council-cfp':
    //             $query->where('sub.current_status', 3)
    //                 ->whereNull('sub.program_id')
    //                 ->where('sub.agency_id', '<>', 0);
    //             break;

    //         case 'technicom':
    //             $query->where('sub.current_status', 3)
    //                 ->whereNull('sub.program_id')
    //                 ->where('sub.agency_id', 4471);
    //             break;

    //         case 'endorsed':
    //             $query->where('sub.current_status', 38)
    //                 ->where('sub.agency_id', '<>', 0)
    //                 ->whereIn('sub.proposal_type', [1, 2, 3, 4, 5, 6, 7]);
    //             break;

    //         case 'forwarded':
    //             $query->whereIn('sub.current_status', [4, 30])
    //                 ->whereNull('sub.program_id');
    //             break;

    //         case 'all':
    //         default:
    //             $query->where('sub.current_status', '>', 1)
    //                 ->whereNull('sub.program_id');
    //             break;
    //     }

    //     //  Apply role-based access control
    //     // Allow Admins and SPD Records Staff to see all submissions
    //     // Only Proponents are limited to their own
    //     if ($isProponent && !$isAdmin && !$isSPDRecordsStaff) {
    //         if (str_contains($type, 'concept')) {
    //             $query->where(function ($q) use ($user) {
    //                 $q->where('c.user_id', $user->id)
    //                 ->orWhereIn('c.reference_id', function ($sub) use ($user) {
    //                     $sub->select('concept_id')
    //                         ->from('utxvj_pm_submissions_conceptproposal')
    //                         ->where('user_id', $user->id);
    //                 });
    //             });
    //         } else {
    //             $query->where('sub.user_id', $user->id);
    //         }
    //     }

    //     \Log::info(' Role-based filter applied', [
    //         'user_id' => $user->id,
    //         'roles' => $roleIds,
    //         'isAdmin' => $isAdmin,
    //         'isSPDRecordsStaff' => $isSPDRecordsStaff,
    //         'isProponent' => $isProponent,
    //         'type' => $type,
    //     ]);

    //     \Log::info(' SQL Preview', [
    //         'sql' => $query->toSql(),
    //         'bindings' => $query->getBindings()
    //     ]);

    //     //  Execute query
    //     $submissions = $query->paginate($request->input('perPage', 10));

    //     if ($request->wantsJson()) {
    //         return response()->json($submissions);
    //     }

    //     return Inertia::render('User/AdminView', [
    //         'type' => $type,
    //         'submissions' => $submissions,
    //     ]);
    // }

    public function view(Request $request)
    {
        $type = $request->query('type');
        $user = Auth::user();

        // \Log::info('🧩 ADMIN VIEW triggered', [
        //     'type' => $type,
        //     'user_id' => $user->id,
        //     'role' => $user->roles->pluck('title'),
        // ]);

        // 🧩 Role checks
        $roleIds = $user->roles->pluck('role_id')->toArray();
        $isAdmin = in_array(1, $roleIds);
        $isSPDRecordsStaff = in_array(3, $roleIds);
        $isProponent = in_array(2, $roleIds);

        // 🧩 Base query
        $query = DB::table('utxvj_pm_submissions as a')
            ->select(
                'a.submission_id',
                'a.reference_id',
                'a.proposal_type',
                'stat.title as current_status_title',
                'cp.title as call_proposal_title',
                'sd.proposal_code',
                'sd.public_title as project_title',
                'refsd.public_title as program_title',
                'agen.title as implementing_agency_title',
                'u.name as submitter_name',
                'program_user.name as program_leader_name',
                'sd.date_submitted'
            )
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'a.submission_id')
            ->leftJoin('utxvj_pm_submissions as refsub', 'refsub.submission_id', '=', 'a.reference_id')
            ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'refsub.submission_id')
            ->leftJoin('users as program_user', 'program_user.id', '=', 'refsub.user_id')
            ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'a.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'a.current_status');

        // 🧩 Apply filter logic by type
        switch ($type) {
            // --- NEW & RECEIVED ---
            case 'new-fullblown-received':
                $query->where('a.current_status', 3)
                    ->whereNull('a.program_id')
                    ->where('a.agency_id', 0);
                break;

            case 'new-concept-received':
                $query = $this->buildConceptQuery($type, $isProponent);
                break;

            case 'council-cfp':
                $query->where('a.current_status', 3)
                    ->whereNull('a.program_id')
                    ->where('a.agency_id', '<>', 0);
                break;

            case 'technicom':
                $query->where('a.current_status', 3)
                    ->whereNull('a.program_id')
                    ->where('a.agency_id', 4471);
                break;

            // --- STATUS FLOW ---
            case 'for-initial-review':
                $query->whereIn('a.current_status', [4,5,6,7,9,10,11,30,33])
                    ->whereNull('a.program_id');
                break;

            case 'for-referral-to-council':
                $query->where('a.current_status', 36)
                    ->whereNull('a.program_id');
                break;

            case 'referred-to-council':
                $query->whereIn('a.current_status', [37,45])
                    ->where('cp.agency_id', 0)
                    ->whereIn('a.proposal_type', [2,4,6]);
                break;

            case 'returned-other-council':
                $query->where('a.current_status', 47)
                    ->whereNull('a.program_id');
                break;

            case 'in-progress-evaluation':
                $query->whereIn('a.current_status', [3,4,12,36,37,38,40,43,45,47,49])
                    ->whereIn('a.proposal_type', [2,4,6]);
                break;

            case 'for-revision':
                $query->where('a.user_id', $user->id)
                    ->whereIn('a.current_status', [11,52])
                    ->whereNull('a.program_id');
                break;

            // --- ENDORSEMENTS ---
            case 'endorsed-cfp': // Council CFP
                $query->where('a.current_status', 38)
                    ->where('cp.agency_id', '<>', 0)
                    ->whereIn('a.proposal_type', [2,4,6]);
                break;

            case 'endorsed-s4cp': // S4CP & others
                $query->where('a.current_status', 38)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('cp.agency_id', 0);
                break;

            case 'endorsed-spdph':
                $query->where('a.current_status', 38)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('cp.agency_id', '<>', 0);
                break;

            // --- COUNCIL-YEAR CATEGORIES ---
            case 'nrcp-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('a.call_proposal_id', 362);
                break;

            case 'pcaard-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('a.call_proposal_id', 363);
                break;

            case 'pchrd-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('a.call_proposal_id', 364);
                break;

            case 'pcieerd-2027':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2,4,6])
                    ->where('a.call_proposal_id', 365);
                break;

            // --- SUMMARY & AGGREGATES ---
            case 'submissions-by-proponent':
                $query->where('a.current_status', '>', 1)
                    ->whereNull('a.program_id');
                break;

            case 'submissions-by-project':
                $query->where('a.current_status', '>', 1)
                    ->whereIn('a.proposal_type', [2,4,6,7]);
                break;

            case 'advanced-search':
                // Placeholder for your custom join-heavy advanced search
                $query->where('a.current_status', '>', 1);
                break;

            case 'pillars':
                $query
                    ->where(function ($q) {
                        $q->whereIn('sd.pillars_id', ['1', '2', '3', '4'])
                        ->orWhereIn('sd.pillars_id', [
                            'Human Wellbeing Promoted',
                            'Wealth Creation Fostered',
                            'Wealth Protection Reinforced',
                            'Sustainability Institutionalized'
                        ]);
                    })
                    ->where('a.current_status', '>', 1);
                break;

            case 'socioeconomic':
                $query
                    ->where(function ($q) {
                        $q->where('sd.socioE_ids', 'like', '%"1"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"2"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"3"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"4"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"5"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"6"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"7"%')
                        ->orWhere('sd.socioE_ids', 'like', '%"8"%');
                    })
                    ->where('a.current_status', '>', 1);
                break;



            

            // --- DEFAULT / ALL ---
            case 'endorsed-by-the-council':
            case 'not-endorsed-by-the-council':
                $query = $this->buildConceptQuery($type, $isProponent);
                break;

            default:
                $query->where('a.current_status', '>', 1)
                    ->whereNull('a.program_id');
                break;
        }

        // 🧩 Role-based restriction for proponents
        if ($isProponent && !$isAdmin && !$isSPDRecordsStaff) {
            if (str_contains($type, 'concept')) {
                $query->where(function ($q) use ($user) {
                    $q->where('c.user_id', $user->id)
                    ->orWhereIn('c.reference_id', function ($sub) use ($user) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $user->id);
                    });
                });
            } else {
                $query->where('a.user_id', $user->id);
            }
        }

        // 🧩 Debug logging
        // \Log::info('🧩 SQL Preview', [
        //     'sql' => $query->toSql(),
        //     'bindings' => $query->getBindings(),
        // ]);

        // 🧩 Role-based restriction for proponents
        if ($isProponent && !$isAdmin && !$isSPDRecordsStaff) {
            if (str_contains($type, 'concept')) {
                $query->where(function ($q) use ($user) {
                    $q->where('c.user_id', $user->id)
                    ->orWhereIn('c.reference_id', function ($sub) use ($user) {
                        $sub->select('concept_id')
                            ->from('utxvj_pm_submissions_conceptproposal')
                            ->where('user_id', $user->id);
                    });
                });
            } else {
                $query->where('a.user_id', $user->id);
            }
        }

        // 🧩 Sorting logic
        $sortBy = $request->input('sortBy', 'date_submitted');
        $sortDir = $request->input('sortDir', 'desc');

        $firstTable = $query->from;
        $isConceptQuery = str_contains($firstTable, 'submissions_conceptproposal');

        // Map safe columns
        $sortable = [
            'proposal_code' => $isConceptQuery ? 'c.proposal_code' : 'sd.proposal_code',
            'project_title' => $isConceptQuery ? 'c.public_title' : 'sd.public_title',
            'date_submitted' => $isConceptQuery ? 'c.date_submitted' : 'sd.date_submitted',
        ];
        $column = $sortable[$sortBy] ?? ($isConceptQuery ? 'c.date_submitted' : 'sd.date_submitted');

        // --- Actual sorting ---
        $query->orderByRaw("CASE WHEN {$column} IS NULL THEN 1 ELSE 0 END")
            ->orderBy($column, $sortDir);

        if ($isConceptQuery) {
            // ✅ FIXED: Ensure date_submitted truly drives order
            $query->orderByRaw('CASE WHEN c.reference_id IS NULL THEN 1 ELSE 2 END') // Programs after Projects
                ->orderByDesc('c.concept_id');
        } else {
            $query->orderBy('a.proposal_type', 'asc')
                ->orderByDesc('a.submission_id');
        }





        
        $submissions = $query->paginate($request->input('perPage', 10));

        if ($request->wantsJson()) {
            return response()->json($submissions);
        }

        return Inertia::render('User/AdminView', [
            'type' => $type,
            'submissions' => $submissions,
        ]);
    }



    private function buildConceptQuery($type, $isProponent)
    {
        $userId = Auth::id();

        //  Base query: still a Query Builder (no get() yet!)
        $query = DB::table('utxvj_pm_submissions_conceptproposal as c')
            ->select(
                'c.concept_id',
                'c.reference_id',
                'c.proposal_code',
                'c.public_title as project_title',
                'c.proposal_type',
                'c.date_submitted',
                'u.name as submitter_name',
                'puser.name as program_leader_name',
                'cp.title as call_proposal_title',
                'stat.title as current_status_title',
                'a.title as implementing_agency_title',
                'p.public_title as program_title'
            )
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('utxvj_pm_submissions_conceptproposal as p', 'p.concept_id', '=', 'c.reference_id')
            ->leftJoin('users as puser', 'puser.id', '=', 'p.user_id')
            ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'c.cooperating_agency_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'c.call_proposal_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'c.current_status');

        //  Filter by type
        if ($type === 'endorsed-by-the-council') {
            $query->where('c.current_status', 53);
        } elseif ($type === 'not-endorsed-by-the-council') {
            $query->where('c.current_status', 54);
        } elseif ($type === 'new-concept-received') {
            $query->where('c.current_status', 3);
        }

        //  Restrict to logged-in proponent’s items
        if ($isProponent) {
            $query->where(function($q) use ($userId) {
                $q->where('c.user_id', $userId)
                ->orWhereIn('c.reference_id', function($sub) use ($userId) {
                    $sub->select('concept_id')
                        ->from('utxvj_pm_submissions_conceptproposal')
                        ->where('user_id', $userId);
                });
            });
        }

        //  Return builder (NOT ->get())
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












}
