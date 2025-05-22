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

        foreach ($request->input('projects') as $project) {
            $user->userProjects()->create([
                'title' => $project['title'],
                'start_date' => $project['start_date'],
                'end_date' => $project['end_date'],
                'project_status' => $project['project_status'],
                'proponent_role_id' => $project['proponent_role_id'],
                'reference' => $project['reference'],
                'funding_agency_id' => $project['funding_agency']['agency_id'] ?? null,
                'other_funding_agency' => $project['funding_agency']['agency_id'] ? null : ($project['funding_agency']['title'] ?? null),
            ]);
        }

        return response()->json(['message' => 'Projects saved successfully.'], 200);
    }

    public function updateProjectRoles(Request $request)
    {
        $request->validate([
            'updates' => 'required|array',
            'updates.*.usr_project_id' => 'required|integer|exists:utxvj_pm_user_data_projects,usr_project_id',
            'updates.*.project_status' => 'required|in:17,22',
            'updates.*.proponent_role_id' => 'required|integer',
        ]);

        foreach ($request->input('updates') as $update) {
            \App\Models\UserProjects::where('usr_project_id', $update['usr_project_id'])->update([
                'project_status' => $update['project_status'],
                'proponent_role_id' => $update['proponent_role_id'],
            ]);
        }

        return response()->json(['message' => 'Projects updated.']);
    }

}
