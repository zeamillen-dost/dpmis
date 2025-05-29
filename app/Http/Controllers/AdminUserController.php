<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use App\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;
use Inertia\Inertia;


class AdminUserController extends Controller
{
    public function index(Request $request)
    {
       $query = User::with('roles');

// $users = $query->get();

// foreach ($users as $user) {
//     \Log::info("User {$user->id} roles: " . json_encode($user->roles->pluck('title', 'role_id')->toArray()));
// }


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

        // Safe sorting
        $sortBy = $request->input('sortBy');
        $sortDesc = $request->input('sortDesc', 'false') === 'true';

        if (!empty($sortBy)) {
            $query->orderBy($sortBy, $sortDesc ? 'desc' : 'asc');
        } else {
            $query->orderBy('id', 'desc');
        }

        $perPage = $request->input('perPage', 10);

        if ($perPage == 100000) {
            return response()->json([
                'users' => $query->get(),
                'auth_user' => Auth::user(), // add this
            ]);
        }

        return response()->json([
            'users' => $query->paginate($perPage),
            'auth_user' => Auth::user(), // add this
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

        // Manually inject resolved area assignments into the array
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

        return redirect('/admin/users-management'); // ✅ FULL page redirect
    }









}
