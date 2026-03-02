<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;


class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load([
            'userData',
            'userEducations',
            'userProjects',
            'userData.institution',
            'userProjects.fundingAgency',
            'userProjects.proponentRole',
        ]);

        $userData = $user->userData;

        // Safely get area assignments collection
        $areaAssignments = $userData->area_assignments ?? collect();

        // Transform for frontend display
        $formattedAreaAssignments = $areaAssignments->map(fn($area) => [
            'pa_id' => $area->pa_id,
            'title' => $area->title,
        ])->values();

        // Inject area_assignment_ids into user data (for Multiselect model binding)
        $userDetails = $user->toArray();
        $userDetails['user_data']['area_assignment_ids'] = $areaAssignments->pluck('pa_id')->toArray();

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'userDetails' => $userDetails,
            'areaAssignments' => $formattedAreaAssignments,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->email = $request->validated('email');
        $user->save();

        $userData = $user->userData;

        $userData->fill($request->only([
            'title_id',
            'landline',
            'mobile',
            'nrcp_member',
            'institution_id',
            'institution_other',
            'address',
            'designation',
            'employment_status',
            'expertise',
        ]));

        // Store area_assignment_ids as quoted comma-separated string
       $userData->area_assignment_ids = collect($request->input('area_assignment_ids'))
        ->pluck('pa_id') 
        ->map(fn($id) => '"' . $id . '"')
        ->implode(',');

        $userData->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function storeProjects(Request $request)
    {
        $request->validate([
            'projects' => 'required|array',
            'projects.*.title' => 'required|string',
            'projects.*.start_date' => 'required|date',
            'projects.*.end_date' => 'required|date',
            'projects.*.project_status' => 'required|in:22,17',
            'projects.*.proponent_role_id' => 'required|integer',
            'projects.*.reference' => 'nullable|string',
            'projects.*.funding_agency.agency_id' => 'nullable|integer',
            'projects.*.funding_agency.title' => 'nullable|string',
        ]);

        $user = $request->user();
        $created = [];

        foreach ($request->input('projects') as $project) {
            $p = $user->userProjects()->create([
                'title' => $project['title'],
                'start_date' => $project['start_date'],
                'end_date' => $project['end_date'],
                'project_status' => $project['project_status'],
                'proponent_role_id' => $project['proponent_role_id'],
                'reference' => $project['reference'],
                'funding_agency_id' => $project['funding_agency']['agency_id'] ?? null,
                'other_funding_agency' => !empty($project['funding_agency']['agency_id'])
                    ? null
                    : ($project['funding_agency']['title'] ?? null),
            ]);

            // load relations so frontend immediately has funding_agency + proponent_role
            $created[] = $p->load(['fundingAgency', 'proponentRole']);
        }

        return response()->json([
            'message' => 'Projects saved successfully.',
            'projects' => $created,
        ], 200);
    }

    public function updateProjectRoles(Request $request)
    {
        $request->validate([
            'updates' => 'required|array',
            'updates.*.usr_project_id' => 'required|integer|exists:utxvj_pm_user_data_projects,usr_project_id',

            // ✅ new fields
            'updates.*.title' => 'required|string|max:255',
            'updates.*.start_date' => 'required|date',
            'updates.*.end_date' => 'required|date',

            'updates.*.funding_agency_id' => 'nullable|integer',
            'updates.*.other_funding_agency' => 'nullable|string|max:255',

            'updates.*.project_status' => 'required|in:17,22',
            'updates.*.proponent_role_id' => 'required|integer',

            'updates.*.reference' => 'nullable|string|max:255',
        ]);

        $userId = $request->user()->id;

        foreach ($request->input('updates') as $update) {

            // if funding_agency_id is set, force other to null
            if (!empty($update['funding_agency_id'])) {
                $update['other_funding_agency'] = null;
            }

            \App\Models\UserProjects::where('usr_project_id', $update['usr_project_id'])
                ->where('user_id', $userId) // IMPORTANT: prevent editing other users
                ->update([
                    'title' => $update['title'],
                    'start_date' => $update['start_date'],
                    'end_date' => $update['end_date'],
                    'funding_agency_id' => $update['funding_agency_id'] ?? null,
                    'other_funding_agency' => $update['other_funding_agency'] ?? null,
                    'project_status' => $update['project_status'],
                    'proponent_role_id' => $update['proponent_role_id'],
                    'reference' => $update['reference'] ?? null,
                ]);
        }

        return response()->json(['message' => 'Projects updated.']);
    }

    public function destroyProject(Request $request, $usr_project_id)
    {
        $user = $request->user();

        // delete ONLY the logged-in user's project (prevents deleting others)
        $deleted = \App\Models\UserProjects::where('usr_project_id', $usr_project_id)
            ->where('user_id', $user->id)   // adjust column if different
            ->delete();

        if (!$deleted) {
            return response()->json(['message' => 'Project not found.'], 404);
        }

        return response()->json(['message' => 'Project deleted.'], 200);
    }

}
