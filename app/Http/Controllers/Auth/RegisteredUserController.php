<?php

    namespace App\Http\Controllers\Auth;

    use App\Http\Controllers\Controller;
    use App\Models\User;
    use App\Models\UserData;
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
    use Illuminate\Validation\ValidationException;
    use Illuminate\Validation\Rule;
    use Illuminate\Support\Facades\File;
    use Illuminate\Support\Facades\Http;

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
        // public function store(Request $request)
        // {
        //     if ($request->expectsJson()) {
        //         config(['inertia.response_type' => 'json']);
        //     }

        //     $request->validate([
        //         // IMPORTANT: ensure uniqueness in BOTH tables
        //         'username' => [
        //             'required','string','max:255',
        //             Rule::unique('users','username'),
        //             Rule::unique('utxvj_users','username'),
        //         ],
        //         'email' => [
        //             'required','string','email','max:255',
        //             Rule::unique('users','email'),
        //             Rule::unique('utxvj_users','email'),
        //         ],

        //         'password' => ['required', 'confirmed', Rules\Password::defaults()],
        //         'first_name' => 'required|string|max:100',
        //         'middle_name' => 'nullable|string|max:100',
        //         'last_name' => 'required|string|max:100',
        //         'suffix_name' => 'nullable|string|max:50',
        //         'gender' => 'nullable|string|max:10',
        //         'landline' => 'nullable|string|max:50',
        //         'mobile' => 'nullable|string|max:50',
        //         'title_id' => 'required|integer',
        //         'expertise' => 'nullable|string|max:255',
        //         'institution_id' => 'nullable|integer',
        //         'institution_other' => 'nullable|string|max:255',
        //         'address' => 'nullable|string|max:255',
        //         'designation' => 'nullable|string|max:255',
        //         'employment_status' => 'nullable|string|max:100',
        //         'area_assignment_ids' => 'nullable|string|max:255',
        //         'image' => 'required|image|mimes:jpeg,jpg,png|max:10240',
        //         'nrcp_member' => 'nullable|boolean',
        //         'recaptcha_token' => 'required',

        //         'educations' => 'nullable|array',
        //         'educations.*.level' => 'required|string|max:255',
        //         'educations.*.school' => 'required|string|max:255',
        //         'educations.*.degree' => 'nullable|string|max:255',
        //         'educations.*.year_graduated' => 'nullable|integer',
        //         'educations.*.awards' => 'nullable|string|max:255',

        //         'projects' => 'nullable|array',
        //         'projects.*.title' => 'required|string',
        //         'projects.*.start_date' => 'nullable|date',
        //         'projects.*.end_date' => 'nullable|date',
        //         'projects.*.funding_agency_id' => 'nullable|integer',
        //         'projects.*.other_funding_agency' => 'nullable|string|max:255',
        //         'projects.*.proponent_role_id' => 'nullable|integer',
        //         'projects.*.project_status' => 'nullable|integer',
        //         'projects.*.reference' => 'nullable|string|max:255',
        //     ]);

        //     DB::beginTransaction();

        //     try {
        //         // 1) Create in V1 table first (ID authority)
        //         $legacyId = DB::table('utxvj_users')->insertGetId([
        //             'name'         => $request->first_name . ' ' . $request->last_name,
        //             'username'     => $request->username,
        //             'email'        => $request->email,
        //             'password'     => Hash::make($request->password),
        //             'block'        => 1,
        //             'sendEmail'    => 1,

        //             // utxvj_users has NOT NULL datetime columns with zero defaults,
        //             // so set valid dates to avoid strict-mode issues later:
        //             'registerDate' => now(),
        //             'lastvisitDate'=> '1970-01-01 00:00:00',
        //             'lastResetTime'=> '1970-01-01 00:00:00',

        //             'activation'   => '',
        //             'params'       => json_encode(['activate' => 1]),
        //             'resetCount'   => 0,
        //             'otpKey'       => '',
        //             'otep'         => '',
        //             'requireReset' => 0,
        //         ]);

        //         // 2) Create in V2 users with SAME ID (no auto-increment!)
        //         $user = new User();
        //         $user->id = $legacyId;
        //         $user->name = $request->first_name . ' ' . $request->last_name;
        //         $user->username = $request->username;
        //         $user->email = $request->email;
        //         $user->password = Hash::make($request->password);
        //         $user->block = 1;
        //         $user->params = json_encode(['activate' => 1]);
        //         $user->registerDate = now();
        //         $user->save();

        //         // 3) Role insert (use upsert to be safe)
        //         DB::table('utxvj_pm_user_roles')->updateOrInsert(
        //             ['user_id' => $legacyId, 'division_id' => 2, 'role_id' => 2],
        //             ['enabled' => 1, 'notify' => 1]
        //         );

        //         // 4) Image upload (use legacyId = user id)
        //         $imagePath = null;
        //         if ($request->hasFile('image')) {
        //             $file = $request->file('image');
        //             $extension = $file->getClientOriginalExtension();
        //             $filename = $legacyId . '.' . $extension;

        //             $destinationPath = storage_path('images/profile');
        //             if (!file_exists($destinationPath)) {
        //                 mkdir($destinationPath, 0755, true);
        //             }

        //             $file->move($destinationPath, $filename);
        //             $imagePath = $filename;
        //         }

        //         // 5) UserData (your connected table)
        //         $user->userData()->create([
        //             'dost_researcher_id' => now()->year . '-' . $legacyId,
        //             'first_name' => $request->first_name,
        //             'middle_name' => $request->middle_name,
        //             'last_name' => $request->last_name,
        //             'suffix_name' => $request->suffix_name,
        //             'gender' => $request->gender,
        //             'landline' => $request->landline,
        //             'mobile' => $request->mobile,
        //             'username' => $request->username,
        //             'title_id' => $request->title_id,
        //             'expertise' => $request->expertise,
        //             'institution_id' => $request->institution_id,
        //             'institution_other' => $request->institution_other,
        //             'address' => $request->address,
        //             'designation' => $request->designation,
        //             'employment_status' => $request->employment_status,
        //             'area_assignment_ids' => $request->area_assignment_ids,
        //             'image' => $imagePath,
        //             'nrcp_member' => $request->nrcp_member,
        //         ]);

        //         // 6) Educations
        //         if (is_array($request->educations)) {
        //             foreach ($request->educations as $education) {
        //                 $user->userEducations()->create([
        //                     'level' => $education['level'],
        //                     'school' => $education['school'],
        //                     'degree' => $education['degree'] ?? null,
        //                     'year_graduated' => $education['year_graduated'] ?? null,
        //                     'awards' => $education['awards'] ?? null,
        //                 ]);
        //             }
        //         }

        //         // 7) Projects
        //         if (is_array($request->projects)) {
        //             foreach ($request->projects as $project) {
        //                 $user->userProjects()->create([
        //                     'title' => $project['title'],
        //                     'start_date' => $project['start_date'] ?? null,
        //                     'end_date' => $project['end_date'] ?? null,
        //                     'funding_agency_id' => $project['funding_agency_id'] ?? null,
        //                     'other_funding_agency' => $project['other_funding_agency'] ?? null,
        //                     'proponent_role_id' => $project['proponent_role_id'] ?? null,
        //                     'project_status' => $project['project_status'] ?? null,
        //                     'reference' => $project['reference'] ?? null,
        //                 ]);
        //             }
        //         }

        //         DB::commit();

        //         // email verify (outside transaction is fine)
        //         $verificationUrl = URL::temporarySignedRoute(
        //             'verification.verify',
        //             now()->addMinutes(60),
        //             ['id' => $user->id, 'hash' => sha1($user->email)]
        //         );
        //         Mail::to($user->email)->send(new VerifyEmailCustom($user, $verificationUrl));

        //         return redirect()->route('login')->with('status', 'Verification email sent. Please check your inbox.');

        //     } catch (\Throwable $e) {
        //         DB::rollBack();

        //         \Log::error('Registration error: '.$e->getMessage(), [
        //             'request' => $request->except(['password','password_confirmation']),
        //             'trace' => $e->getTraceAsString(),
        //         ]);

        //         return back()->withErrors(['registration' => 'Registration failed. Please try again.']);
        //     }
        // }

        public function store(Request $request)
        {
            if ($request->expectsJson()) {
                config(['inertia.response_type' => 'json']);
            }

            $request->validate([
                // ✅ Only check V2 table now
                'username' => [
                    'required', 'string', 'max:255',
                    Rule::unique('users', 'username'),
                ],
                'email' => [
                    'required', 'string', 'email', 'max:255',
                    Rule::unique('users', 'email'),
                ],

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
                'area_assignment_ids' => 'required|string|max:255',
                'image' => [
                    'required',
                    'file',
                    'image',
                    'mimetypes:image/jpeg,image/png',
                    'max:10240',
                ],
                'nrcp_member' => 'nullable|boolean',
                'recaptcha_token' => ['required', 'string'],

                'educations' => 'nullable|array',
                'educations.*.level' => 'required|string|max:255',
                'educations.*.school' => 'required|string|max:255',
                'educations.*.degree' => 'nullable|string|max:255',
                'educations.*.year_graduated' => 'nullable|integer',
                'educations.*.awards' => 'nullable|string|max:255',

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

            // ✅ VERIFY reCAPTCHA v2 CHECKBOX HERE
            $recaptchaResponse = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret'   => config('services.recaptcha.secret'),
                'response' => $request->recaptcha_token,
                'remoteip' => $request->ip(),
            ]);

            if (! $recaptchaResponse->successful()) {
                throw ValidationException::withMessages([
                    'recaptcha' => ['reCAPTCHA service is unavailable. Please try again.'],
                ]);
            }

            $recaptcha = $recaptchaResponse->json();

            if (! ($recaptcha['success'] ?? false)) {
                \Log::warning('reCAPTCHA failed during registration', [
                    'ip' => $request->ip(),
                    'errors' => $recaptcha['error-codes'] ?? [],
                ]);

                throw ValidationException::withMessages([
                    'recaptcha' => ['reCAPTCHA verification failed. Please try again.'],
                ]);
            }

            // 🔍 Check if same full name already exists
            $existingUser = UserData::where('first_name', $request->first_name)
                ->where('last_name', $request->last_name)
                ->where(DB::raw('COALESCE(middle_name,"")'), $request->middle_name ?? '')
                ->exists();

            if ($existingUser) {
                throw ValidationException::withMessages([
                    'first_name' => ['A user with the same data already exists.']
                ]);
            }
            DB::beginTransaction();

            try {
                // ✅ 1) Create directly in users (AUTO-INCREMENT ID)
                $user = new User();
                $user->name = $request->first_name . ' ' . $request->last_name;
                $user->username = $request->username;
                $user->email = $request->email;
                $user->password = Hash::make($request->password);

                // Keep these only if they EXIST in your users table
                $user->block = 1;
                $user->params = json_encode(['activate' => 1]);
                $user->registerDate = now();

                $user->save(); // ✅ now you have $user->id

                // ✅ 2) Role insert using the new user id
                DB::table('utxvj_pm_user_roles')->updateOrInsert(
                    ['user_id' => $user->id, 'division_id' => 2, 'role_id' => 2],
                    ['enabled' => 1, 'notify' => 1]
                );

                // ✅ 3) Image upload (use $user->id)
                $imagePath = null;

                if ($request->hasFile('image')) {
                    $file = $request->file('image');
                    $mime = $file->getMimeType();

                    $safeExtension = match ($mime) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        default => null,
                    };

                    if (!$safeExtension) {
                        throw ValidationException::withMessages([
                            'image' => ['Invalid image type. Only JPG and PNG are allowed.']
                        ]);
                    }

                    $destinationPath = storage_path('images/profile');

                    if (!File::isDirectory($destinationPath)) {
                        File::makeDirectory($destinationPath, 0755, true);
                    }

                    $filename = $user->id . '.' . $safeExtension;
                    $file->move($destinationPath, $filename);

                    $imagePath = $filename;
                }

                // ✅ 4) UserData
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

                // ✅ 5) Educations
                if (is_array($request->educations)) {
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

                // ✅ 6) Projects
                if (is_array($request->projects)) {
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

            // ✅ Email verification
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            Mail::to($user->email)->send(new VerifyEmailCustom($user, $verificationUrl));

            // ✅ IMPORTANT: return JSON if request expects JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'user_id' => $user->id,
                    'message' => 'Registered. Verification email sent.'
                ], 201);
            }

            return redirect()->route('login')->with('status', 'Verification email sent. Please check your inbox.');


            } catch (\Throwable $e) {
                DB::rollBack();

                \Log::error('Registration error: ' . $e->getMessage(), [
                    'request' => $request->except(['password','password_confirmation']),
                ]);

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Registration failed. Please try again.', // (optional: hide this in prod)
                    ], 500);
                }

                return back()->withErrors(['registration' => 'Registration failed. Please try again.']);

            }
        }

    }
