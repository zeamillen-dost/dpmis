<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Roles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Mail;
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

    public function sendEmail(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $user = User::findOrFail($id);
        
        Mail::raw($request->message, function ($mail) use ($user) {
            $mail->to($user->email)
                ->subject('Message from Admin');
        });

        return response()->json(['success' => true]);
    }







}
