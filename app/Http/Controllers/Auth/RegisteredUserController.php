<?php

    namespace App\Http\Controllers\Auth;

    use App\Http\Controllers\Controller;
    use App\Models\User;
    use Illuminate\Auth\Events\Registered;
    use Illuminate\Http\RedirectResponse;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Hash;
    use Illuminate\Validation\Rules;
    use Inertia\Inertia;
    use Inertia\Response;
    use App\Mail\VerifyEmailCustom;
    use Illuminate\Support\Facades\Mail;
    use Illuminate\Support\Facades\URL;
    use Illuminate\Support\Facades\DB;


    class RegisteredUserController extends Controller
    {
        /**
         * Display the registration view.
         */
        public function create(): Response
        {
            return Inertia::render('Auth/Register');
        }

        /**
         * Handle an incoming registration request.
         *
         * @throws \Illuminate\Validation\ValidationException
         */
        public function store(Request $request)
        {
            if ($request->expectsJson()) {
                config(['inertia.response_type' => 'json']);
            }
           // dd($request->all());
            $request->validate([
                'username' => 'required|string|max:255|unique:users,username',
                'email' => 'required|string|email|max:255|unique:users,email',
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
                'first_name' => 'required|string|max:100',
                'middle_name' => 'nullable|string|max:100',
                'last_name' => 'required|string|max:100',
                'suffix_name' => 'nullable|string|max:50',
                'gender' => 'nullable|string|max:10',
                'landline' => 'nullable|string|max:50',
                'mobile' => 'nullable|string|max:50',
                'title_id' => 'required|integer',
                'expertise' => 'nullable|string|max:255',
                'institution_id' => 'nullable|integer',
                'institution_other' => 'nullable|string|max:255',
                'address' => 'nullable|string|max:255',
                'designation' => 'nullable|string|max:255',
                'employment_status' => 'nullable|string|max:100',
                'area_assignment_ids' => 'nullable|string|max:255',
                'image' => 'required|image|mimes:jpeg,jpg,png|max:10240',
                'nrcp_member' => 'nullable|boolean',
                'recaptcha_token' => 'required',
        
                // Validate educations (array)
                'educations' => 'nullable|array',
                'educations.*.level' => 'required|string|max:255',
                'educations.*.school' => 'required|string|max:255',
                'educations.*.degree' => 'nullable|string|max:255',
                'educations.*.year_graduated' => 'nullable|integer',
                'educations.*.awards' => 'nullable|string|max:255',
        
                // Validate projects (array)
                'projects' => 'nullable|array',
                'projects.*.title' => 'required|string',
                'projects.*.start_date' => 'nullable|date',
                'projects.*.end_date' => 'nullable|date',
                'projects.*.funding_agency_id' => 'nullable|integer',
                'projects.*.other_funding_agency' => 'nullable|string|max:255',
                'projects.*.proponent_role_id' => 'nullable|integer',
                'projects.*.project_status' => 'nullable|integer',
                'projects.*.reference' => 'nullable|string|max:255',
            ]);

            DB::beginTransaction(); // Start transaction
            try {   
                // Create User
                $user = User::create([
                    'name' => $request->first_name . ' ' . $request->last_name,
                    'username' => $request->username,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'block' => 1, //  Block user after registration
                    'params' => json_encode(['activate' => 1]), // Set activate=1 on first registration
                    'registerDate' => now(),
                ]); 

                $user->userRoles()->create([
                    'division_id' => 2, // For SPD
                    'role_id' => 2,  // Proponent     
                    'enabled' => 1,
                    'notify' => 1,
                ]);
                

                    // Handle Image Upload
                $imagePath = null;

                if ($request->hasFile('image')) {
                    $file = $request->file('image');
                    $extension = $file->getClientOriginalExtension();
                    $filename = $user->id . '.' . $extension;
                
                    // Full internal path (NOT public)
                    $destinationPath = storage_path('images/profile');
                
                    // Make sure the directory exists
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }
                
                    // Move file to private storage
                    $file->move($destinationPath, $filename);
                
                    // Save the internal relative path if needed for future reference
                    $imagePath = $filename;
                }
                    
            
                // Create UserData
                $user->userData()->create([
                    'dost_researcher_id' => now()->year . '-' . $user->id,
                    'first_name' => $request->first_name,
                    'middle_name' => $request->middle_name,
                    'last_name' => $request->last_name,
                    'suffix_name' => $request->suffix_name,
                    'gender' => $request->gender,
                    'landline' => $request->landline,
                    'mobile' => $request->mobile,
                    'username' => $request->username,
                    'title_id' => $request->title_id,
                    'expertise' => $request->expertise,
                    'institution_id' => $request->institution_id,
                    'institution_other' => $request->institution_other,
                    'address' => $request->address,
                    'designation' => $request->designation,
                    'employment_status' => $request->employment_status,
                    'area_assignment_ids' => $request->area_assignment_ids,
                    'image' => $imagePath,
                    'nrcp_member' => $request->nrcp_member,
                ]);

                // Create User Educations
                if ($request->has('educations')) {
                    foreach ($request->educations as $education) {
                        $user->userEducations()->create([
                            'level' => $education['level'],
                            'school' => $education['school'],
                            'degree' => $education['degree'] ?? null,
                            'year_graduated' => $education['year_graduated'] ?? null,
                            'awards' => $education['awards'] ?? null,
                        ]);
                    }
                }

                // Create User Projects
                if ($request->has('projects')) {
                    foreach ($request->projects as $project) {
                        $user->userProjects()->create([
                            'title' => $project['title'],
                            'start_date' => $project['start_date'] ?? null,
                            'end_date' => $project['end_date'] ?? null,
                            'funding_agency_id' => $project['funding_agency_id'] ?? null,
                            'other_funding_agency' => $project['other_funding_agency'] ?? null,
                            'proponent_role_id' => $project['proponent_role_id'] ?? null,
                            'project_status' => $project['project_status'] ?? null,
                            'reference' => $project['reference'] ?? null,
                        ]);
                    }
                }
                DB::commit(); 
                    // Send verification email
                    $verificationUrl = URL::temporarySignedRoute(
                        'verification.verify',
                        now()->addMinutes(60),
                        ['id' => $user->id, 'hash' => sha1($user->email)]
                    );
                    Mail::to($user->email)->send(new VerifyEmailCustom($user, $verificationUrl));
                    return redirect()->route('login')->with('status', 'Verification email sent. Please check your inbox.');
            } catch (\Throwable $e) {
                DB::rollBack();
                    \Log::error('Registration error: '.$e->getMessage(), [
                        'request' => $request->all(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                report($e); 
                return back()->withErrors(['registration' => 'Registration failed. Please try again.']);
            }        
        }
    }
