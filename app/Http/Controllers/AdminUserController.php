<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Roles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;  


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
        $query = User::with('roles')->where('block', 1);

        $perPage = $request->input('perPage', 10);
        $users = $query->paginate($perPage);

        return response()->json([
            'users' => $users,
            'auth_user' => Auth::user(),
        ]);
    }


    public function viewBlockedPage()
    {
        return Inertia::render('User/ProponentActivationAccounts');
    }

    public function activateUser($id)
    {
        $user = User::findOrFail($id);

        $params = json_decode($user->params, true) ?? [];
        $params['activate'] = 0;

        $user->update([
            'block' => 0,
            'params' => json_encode($params),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User has been activated.',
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
        \Log::info('Request:', $request->all());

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

   public function view(Request $request)
    {
        $type = $request->query('type');

        $query = DB::table('utxvj_pm_submissions as sub')
            ->select(
                'sub.submission_id',
                'stat.title as current_status_title',
                'cp.title as call_proposal_title',
                'sd.proposal_code',
                'sd.public_title as project_title',
                'refsd.public_title as program_title',
                'agen.title as implementing_agency_title',
                'u.name as submitter_name'
            )
            ->leftJoin('utxvj_pm_submission_data as sd', 'sd.submission_id', '=', 'sub.submission_id')
            ->leftJoin('utxvj_pm_submission_data as refsd', 'refsd.submission_id', '=', 'sub.reference_id')
            ->leftJoin('utxvj_pm_agencies as agen', 'agen.agency_id', '=', 'sd.implementing_agency_id')
            ->leftJoin('utxvj_pm_call_proposals as cp', 'cp.call_proposal_id', '=', 'sub.call_proposal_id')
            ->leftJoin('users as u', 'u.id', '=', 'sub.user_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'sub.current_status');

        switch ($type) {
            case 'nrcp-2027':
                $query->where('sub.current_status', '>', 1)
                    ->whereIn('sub.proposal_type', [2, 4, 6])
                    ->where('sub.call_proposal_id', 362);
                break;
            case 'pcaard-2027':
                $query->where('sub.current_status', '>', 1)
                    ->whereIn('sub.proposal_type', [2, 4, 6])
                    ->where('sub.call_proposal_id', 363);
                break;
            case 'pchrd-2027':
                $query->where('sub.current_status', '>', 1)
                    ->whereIn('sub.proposal_type', [2, 4, 6])
                    ->where('sub.call_proposal_id', 364);
                break;
            case 'pcieerd-2027':
                $query->where('sub.current_status', '>', 1)
                    ->whereIn('sub.proposal_type', [2, 4, 6])
                    ->where('sub.call_proposal_id', 365);
                break;
            case 'new-received':
                $query->where('sub.current_status', 3)
                    ->whereNull('sub.program_id')
                    ->where('sub.agency_id', 0);
                break;
            case 'council-cfp':
                $query->where('sub.current_status', 3)
                    ->whereNull('sub.program_id')
                    ->where('sub.agency_id', '<>', 0);
                break;
            case 'technicom':
                $query->where('sub.current_status', 3)
                    ->whereNull('sub.program_id')
                    ->where('sub.agency_id', 4471);
                break;
            case 'endorsed':
                $query->where('sub.current_status', 38)
                    ->where('sub.agency_id', '<>', 0)
                    ->whereIn('sub.proposal_type', [1, 2, 3, 4, 5, 6, 7]);
                break;
            case 'forwarded':
                $query->whereIn('sub.current_status', [4, 30])
                    ->whereNull('sub.program_id');
                break;
            case 'all':
            default:
                $query->where('sub.current_status', '>', 1)
                    ->whereNull('sub.program_id');
                break;
        }

        $submissions = $query->paginate($request->input('perPage', 10));

        // Check if request wants JSON (from Axios)
        if ($request->wantsJson()) {
            return response()->json($submissions);
        }

        // Else, render the Inertia page
        return Inertia::render('User/AdminView', [
            'type' => $type,
            'submissions' => $submissions
        ]);
    }









}
