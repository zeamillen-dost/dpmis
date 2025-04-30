<script setup>
    import { ref, onMounted, watch } from 'vue';
    import InputError from '@/Components/InputError.vue';
    import InputLabel from '@/Components/InputLabel.vue';
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import AddnewButton from '@/Components/AddnewButton.vue';
    import TextInput from '@/Components/TextInput.vue';
    import Multiselect from 'vue-multiselect';
    import 'vue-multiselect/dist/vue-multiselect.min.css';
    import { useForm } from '@inertiajs/vue3';
    import Swal from 'sweetalert2';
    import { router } from '@inertiajs/vue3';



    const siteKey = '6Lcc8ygrAAAAAHTrSRrm9QfSK4ai5a3LXbIHrIGS'; 
    const recaptchaToken = ref(null);
    const recaptchaSiteKey = ref(siteKey);
    const recaptchaRendered = ref(false);


    const onVerify = (token) => {
    recaptchaToken.value = token;
    };

    const onExpired = () => {
    recaptchaToken.value = null;
    };

    const form = useForm({
            username: '',
            email: '',
            password: '',
            password_confirmation: '',
            first_name: '',
            middle_name: '',
            last_name: '',
            suffix_name: '',
            gender: '',
            landline: '',
            mobile: '',
            title_id: '',
            expertise: '',
            institution_id: '',
            institution_other: '',
            address: '',
            designation: '',
            employment_status: '',
            area_assignment_ids: '',
            image: '',
            nrcp_member: '',
            recaptcha: '',
            recaptcha_token: '', // Add reCAPTCHA token to forms
            educations: [
                { level: '', school: '', degree: '', year_graduated: '', awards: '' }
            ],
            projects: [
                { title: '', start_date: '', end_date: '', funding_agency_id: '', other_funding_agency: '', proponent_role_id: '', project_status: '', reference: '' }
            ]
        });
    
    const handleFileUpload = (event) => {
        const file = event.target.files[0];
        if (file) {
            form.image_path = file; // Assign the selected file to the form
            const reader = new FileReader();
            reader.onload = (e) => {
            photoPreview.value = e.target.result; // Set the photo preview
            };
            reader.readAsDataURL(file);
        }
    };

    const submit = () => {
        if (!recaptchaToken.value) {
            alert('Please complete the reCAPTCHA.');
            return;
        }

        form.recaptcha_token = recaptchaToken.value; // Assign reCAPTCHA response to form
        form.area_assignment_ids = '"' + form.area_assignment_ids.map(item => item.pa_id).join('","') + '"';
        form.educations = educationList.value;
        form.projects = proposalList.value;

        form.post(route('register'), {
            onSuccess: () => {
                Swal.fire({
                    icon: 'success',
                    title: 'Successfully registered!',
                    text: 'Check your email for the verification link.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    router.visit(route('home'));
                });
            },
        });
    };

    const agencies = ref([]); //Fetch Agency Data

    function fetchAgencies() {
    fetch('/api/agencies')
        .then(response => response.json())
        .then(data => {
        agencies.value = data;
        })
        .catch(error => {
        console.error('Error fetching agencies:', error);
        });
    }
    onMounted(fetchAgencies);


    const pmpriority_areas = ref([]); //PM Priority Areas

    function fetchPMPriorityAreas() {
        fetch('/api/fetchPMpriority')  
            .then(response => response.json())
            .then(data => {
            pmpriority_areas.value = data;
            })
            .catch(error => {
            console.error('Error fetching PM Priority Areas:', error);
            });
        }
    onMounted(fetchPMPriorityAreas);


    const proponent_role = ref([]); //Fetch Agency Data

    function fetchProponentRoles() {
    fetch('/api/proponent_roles')
        .then(response => response.json())
        .then(data => {
            proponent_role.value = data; // Store fetched data in the reactive variable
        })
        .catch(error => {
            console.error('Error fetching proponent role:', error);
        });
    }

    onMounted(fetchProponentRoles);


    const educationList = ref([]); //Education

    const addEducation = () => {
        educationList.value.push({
            level: '',
            school: '',
            degree: '',
            year_graduated: '',
            awards: '',
            isSaved: false // default: not saved
        });
    };

    const toggleEditSave = (edu) => {
        // If not saved, save it
        if (!edu.isSaved) {
            edu.isSaved = true;
        } else {
            // If already saved, allow editing again
            edu.isSaved = false;
        }
    };

    const removeEducation = (index) => {
        educationList.value.splice(index, 1);
    };

    const proposalList = ref([]); //Program/Project Involved


    const addProposal = () => {
        proposalList.value.push({
            title: '',
            start_date: '',
            end_date: '',
            funding_agency_id: '',
            other_funding_agency: '',
            project_status: '',
            proponent_role_id: '',
            reference: '',
            isSaved: false // default: not saved
        });
    };

    const toggleEditSaved = (proposal) => {
        // If not saved, save it
        if (!proposal.isSaved) {
            proposal.isSaved = true;
        } else {
            // If already saved, allow editing again
            proposal.isSaved = false;
        }
    };

    const removeProposal = (index) => {
        proposalList.value.splice(index, 1);
    };

    watch(() => form.institution_id, (newVal) => {
        if (newVal != 4386) {
            form.institution_other = '';
        }
    });

    onMounted(() => {
        const waitForGrecaptcha = () => {
            if (typeof grecaptcha !== 'undefined' && document.getElementById("recaptcha-container")) {
            grecaptcha.ready(() => {
                try {
                grecaptcha.render("recaptcha-container", {
                    sitekey: recaptchaSiteKey.value,
                    callback: onVerify,
                    'expired-callback': onExpired,
                    'error-callback': (err) => console.error("reCAPTCHA error", err),
                });
                recaptchaRendered.value = true;
                console.log("reCAPTCHA rendered successfully.");
                } catch (error) {
                console.error("Error rendering reCAPTCHA:", error);
                }
            });
            } else {
            setTimeout(waitForGrecaptcha, 100); // retry after 100ms
            }
        };

        waitForGrecaptcha();
    });

    const dostPrivacyNote = `
    This Privacy Notice describes how Department of Science and Technology (DOST) collect, use, disclose, transfer, store, retain or otherwise process your information when you sign up for an account for this website.

    This Privacy Notice applies to your use of our services and covers information collected in connection with your access and use of this services. Please read this Privacy Notice carefully. By continuing to interact with our services, you are consenting to the practices described in this Privacy Notice.

    Information we collect about you
    We need to collect information about you to provide you with the Services or the support you request. The type of information we collect are being shared to internal information systems of DOST.

    Information you provide
    We collect information you provide when you sign up for an account, go through our identity or account verification process, authenticate into your account, communicate with us, answer our surveys, upload content, or otherwise use the Services.

    We collect information about you when you use our services, including: Identification information. Name, Contact Number, Position, Agency, Email Address and Sector when you sign up for an account.

    Other Information you provide. Information that you voluntarily provide to us, including your evaluation responses; or any other actions performed on the Services.

    Information from us
    This website holds all confidential and proprietary information in confidence and will not use such information except as may be authorized by Department of Science and Technology (DOST) and Proponent of the project proposal and will prevent its unauthorized dissemination. Unauthorized disclosure could cause harm and significant damage to the proponent.

    Upon request, all written or descriptive matter, including electronic file of the project proposal and other documents forwarded to you must return to DOST and no copy shall be retained to your custody.
    `;
</script>

<template>
    <Head title="Register"/>

    <form @submit.prevent="submit">
    <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">

        <h1 class="text-3xl font-bold text-blue-900">User Registration</h1> 
       <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700">
       
        <!-- Form Note Section -->
        <div class="mb-6 p-4 bg-blue-200 border-l-4 text-black-900 rounded">
            <h2 class="text-lg font-semibold mb-2">Form Note</h2>
            <h2>Please read all the given instructions when filling-out each form and remember the following:</h2>
            <ul class="list-decimal list-inside space-y-1 text-sm">
            
                <li>Registration will take five (5) minutes only. Prepare a 2x2 ID Picture to be uploaded during the registration process.</li>
                <li>Each field marked with an Asterisk (<span class="text-red-500">*</span>) is required.</li>
                <li>You may hover your mouse cursor to each Field Name/Label to read its definition.</li>
                <li>Follow the given format in filling-out dates or click the Calendar button.</li>
                <li>Some Steps/Fields have additional instructions, usually in Blue, Orange or Red.</li>
                <li>Pop-up error boxes and red fonts indicate that there are invalid entries in the submission.</li>
            </ul>
            <br>
            <div class="mb-2 p-2 bg-red-100 border-l-4 text-black-900 rounded">
                <p class="text-center font-bold">Reminder: The account submitting the proposal will be automatically tagged as the program/project leader.</p>
            </div>
        </div>
        
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <br>
            <h2 class="text-left text-3xl  text-blue-900"><b>Basic Personal Information</b></h2>
            <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700">
            <!-- Title -->
            <div>
                <InputLabel for="title">Title <span class="text-red-500">*</span></InputLabel>

                <select
                    id="title"
                    v-model="form.title"
                    required
                    autocomplete="honorific-prefix"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring focus:ring-indigo-200"
                >
                    <option value="" disabled>Select Title</option>
                    <option value="1">Mr.</option>
                    <option value="3">Ms.</option>
                    <option value="3">Mrs.</option>
                    <option value="4">Ar.</option>x
                    <option value="13">Dean</option>
                    <option value="6">Director</option>
                    <option value="2">Dr.</option>
                    <option value="7">Engr.</option>
                    <option value="12">President</option>
                    <option value="11">Prof.</option>
                </select>

                <InputError class="mt-2" :message="form.errors.title" />
            </div>


            <!-- Name Fields in One Row -->
            <div class="flex space-x-4">
                <!-- First Name -->
                <div class="w-1/3">
                    <InputLabel for="first_name">First Name <span class="text-red-500">*</span></InputLabel>
                    <TextInput id="first_name" type="text" class="mt-1 block w-full" v-model="form.first_name" required autofocus autocomplete="given-name" />
                    <InputError class="mt-2" :message="form.errors.first_name" />
                </div>

                <!-- Middle Name -->
                <div class="w-1/4">
                    <InputLabel for="middle_name">Middle Name <span class="text-red-500">*</span></InputLabel>
                    <TextInput id="middle_name" type="text" class="mt-1 block w-full" v-model="form.middle_name" required autocomplete="additional-name" />
                    <InputError class="mt-2" :message="form.errors.middle_name" />
                </div>

                <!-- Last Name -->
                <div class="w-1/3">
                    <InputLabel for="last_name">Last Name <span class="text-red-500">*</span></InputLabel>
                    <TextInput id="last_name" type="text" class="mt-1 block w-full" v-model="form.last_name" required autocomplete="family-name" />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>

                <!-- suffix_name -->
                <div class="w-20">
                    <InputLabel for="suffix_name">Suffix</InputLabel>
                    <TextInput id="suffix_name" type="text" class="mt-1 block w-full" v-model="form.suffix_name" autocomplete="honorific-suffix_name" />
                    <InputError class="mt-2" :message="form.errors.suffix_name" />
                </div>
            </div>


            <!-- gender -->
            <div>
                <InputLabel>Gender <span class="text-red-500">*</span></InputLabel>

                <div class="flex items-center space-x-6 mt-2">
                    <label class="inline-flex items-center">
                        <input
                            type="radio"
                            value="0"
                            v-model="form.gender"
                            required
                            class="text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="ml-2">Female</span>
                    </label>

                    <label class="inline-flex items-center">
                        <input
                            type="radio"
                            value="1"
                            v-model="form.gender"
                            required
                            class="text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="ml-2">Male</span>
                    </label>

                    <label class="inline-flex items-center">
                        <input
                            type="radio"
                            value="NA"
                            v-model="form.gender"
                            required
                            class="text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="ml-2">Prefer not to say</span>
                    </label>
                </div>

                <InputError class="mt-2" :message="form.errors.gender" />
            </div>


            <!-- Contact Info Fields in One Row -->
            <div class="flex space-x-4">
                <!-- Email -->
                <div class="w-1/3">
                    <InputLabel for="email"> Email <span class="text-red-500">*</span></InputLabel>
                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autocomplete="email" />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <!-- landline -->
                <div class="w-1/3">
                    <InputLabel for="landline">Landline number</InputLabel>
                    <TextInput id="landline" type="tel" class="mt-1 block w-full" v-model="form.landline" autocomplete="tel" />
                    <InputError class="mt-2" :message="form.errors.landline" />
                </div>

                <!-- Mobile -->
                <div class="w-1/3">
                    <InputLabel  for="mobile"> Mobile number (+63) <span class="text-red-500">*</span>     <span class="text-xs italic text-red-300">(10 digit number)</span></InputLabel>
                    <TextInput id="mobile" type="tel" class="mt-1 block w-full" v-model="form.mobile" required  autocomplete="mobile" maxlength="10" pattern="\d{10}" @input="form.mobile = form.mobile.replace(/[^0-9]/g, '').slice(0, 10)" />
                    <InputError class="mt-2" :message="form.errors.mobile" />
                </div>
            </div>


            <!-- NRCP -->
            <div>
                <InputLabel for="nrcp_member">Are you an NRCP member? <span class="text-red-500">*</span></InputLabel>
                
                <div class="mt-2 flex space-x-6">
                    <label class="inline-flex items-center">
                        <input
                            type="radio"
                            id="nrcp_member_yes"
                            name="nrcp_member"
                            value="0"
                            v-model="form.nrcp_member"
                            required
                            class="text-indigo-600 border-gray-300 focus:ring-indigo-500"
                        />
                        <span class="ml-2">Yes</span>
                    </label>

                    <label class="inline-flex items-center">
                        <input
                            type="radio"
                            id="nrcp_member_no"
                            name="nrcp_member"
                            value="1"
                            v-model="form.nrcp_member"
                            required
                            class="text-indigo-600 border-gray-300 focus:ring-indigo-500"
                        />
                        <span class="ml-2">No</span>
                    </label>
                </div>

                <InputError class="mt-2" :message="form.errors.nrcp_member" />
            </div>
            <!-- ID Pic -->
            <div>
                <InputLabel for="image"> 2x2 ID Picture (JPEG/PNG Format only) <span class="text-red-500">*</span></InputLabel>
                <input id="image" ref="fileInputRef" type="file" class="mt-1 block w-full" @change="handleFileUpload"   accept="image/*"  required autocomplete="off" />
                <InputError class="mt-2" :message="form.errors.image" />
            </div>
        </div>

        <!-- Educational Background -->
        <br>
        <div>
            <h2 class="text-left text-3xl text-blue-900 font-bold">
                Educational Background
                <span class="ml-2">
                    <AddnewButton @click="addEducation">New</AddnewButton>
                </span>
            </h2>
            <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700" />

            <div class="grid grid-cols-6 gap-4 font-semibold bg-gray-100 p-2 rounded">
                <div>Level <span class="text-red-500">*</span></div>
                <div>Name of School <span class="text-red-500">*</span></div>
                <div>Degree/Course <span class="text-red-500">*</span></div>
                <div>Year Graduated <span class="text-red-500">*</span></div>
                <div>Academic Honor(s) Received</div>
                <div>Action <span class="text-red-500">*</span></div>
            </div>

            <div v-for="(edu, index) in educationList" :key="index" class="grid grid-cols-6 gap-4 items-center p-2">
                <select v-model="edu.level" :disabled="edu.isSaved" class="border p-2">
                    <option disabled value="">Select Level</option>
                    <option value="College">College</option>
                    <option value="Post Baccalaureate">Post Baccalaureate</option>
                    <option value="Master's Degree">Master's Degree</option>
                    <option value="Doctorate">Doctorate</option>
                </select>
                <input type="text" v-model="edu.school" :readonly="edu.isSaved" required class="border p-2" placeholder="Name of School" />
                <input type="text" v-model="edu.degree" :readonly="edu.isSaved" required class="border p-2" placeholder="Degree/Course" />
                <input type="text" v-model="edu.year_graduated" :readonly="edu.isSaved" required class="border p-2" placeholder="Year Graduated" />
                <input type="text" v-model="edu.awards" :readonly="edu.isSaved" class="border p-2" placeholder="Honors" />
                <div class="flex space-x-2">
                    <button @click="toggleEditSave(edu)" 
                        :class="edu.isSaved ? 'text-blue-500 hover:text-blue-700' : 'text-green-500 hover:text-green-700'">
                        <span v-if="!edu.isSaved">Save</span>
                        <span v-else>Edit</span>
                    </button>
                    <button @click="removeEducation(index)" class="text-red-500 hover:text-red-700">Remove</button>
                </div>
            </div>
        </div>

        <!-- Affiliation -->
       

        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <br><h2 class="text-left text-3xl  text-blue-900"><b>Affiliation</b></h2> 
            <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700">

            <div class="mb-6 p-4 bg-blue-200 border-l-4 text-black-900 rounded">
                <h2 class="text-sm font-semibold mb-2"> Note</h2>
                <h2>If you are unable to find your Primary Institutional Affiliation, please select “Other Agency” and type the complete name in the box provided.</h2>
            </div>

            <InputLabel for="institution_id">Primary Institution <span class="text-red-500">*</span></InputLabel>
            <select id="institution_id" name="institution_id" class="col-span-9 w-full border px-3 py-2" v-model="form.institution_id" required >
                <option disabled value="">Select Primary Institution</option>
                <option v-for="agency in agencies" :key="agency.agency_id" :value="agency.agency_id">
                    {{ agency.title }}
                </option>
            </select>

            <InputError class="mt-2" :message="form.errors.primary_institution" />

            <!-- Show this input only if Other Agency (value: 4386) is selected -->
            <div class="mt-4" v-if="form.institution_id == 4386">
                <InputLabel for="institution_other" />  Other Agency <span class="text-red-500">*</span>
                <TextInput id="institution_other" type="text" class="mt-1 block w-full" v-model="form.institution_other" required autocomplete="institution_other" />
                <InputError class="mt-2" :message="form.errors.institution_other" />
            </div>

            <div class="mt-4">
                <InputLabel for="address">Address <span class="text-red-500">*</span></InputLabel>
                <TextInput id="address" type="text" class="mt-1 block w-full" v-model="form.address" required autocomplete="address"/>
                <InputError class="mt-2" :message="form.errors.address" />
            </div>
            <div class="mt-4">
                <InputLabel for="designation">Designation/Position <span class="text-red-500">*</span></InputLabel>
                <TextInput id="designation" type="text" class="mt-1 block w-full" v-model="form.designation" required autocomplete="designation"/>
                <InputError class="mt-2" :message="form.errors.designation" />
            </div>
            <div>
                <InputLabel for="employment_status">Employment Status <span class="text-red-500">*</span></InputLabel>
                
                <div class="mt-2 flex space-x-6">
                    <label class="inline-flex items-center">
                        <input type="radio" id="permanent" name="employment_status" value="Permanent" v-model="form.employment_status" required class="text-indigo-600 border-gray-300 focus:ring-indigo-500"/>
                        <span class="ml-2">Permanent</span>
                    </label>

                    <label class="inline-flex items-center">
                        <input type="radio" id="cos" name="employment_status" value="Contract of Service" v-model="form.employment_status" required class="text-indigo-600 border-gray-300 focus:ring-indigo-500"/>
                        <span class="ml-2">Contract of Service</span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.employment_status" />
            </div>

            <div class="mt-4">
                <InputLabel for="area_assignment_ids">Area of Assignment <span class="text-red-500">*</span></InputLabel>
                <Multiselect id="area_assignment_ids" v-model="form.area_assignment_ids" :options="pmpriority_areas"  :multiple="true" :close-on-select="false" :clear-on-select="false" :preserve-search="true"  label="title" track-by="pa_id" placeholder="Select Area of Assignment" class="col-span-9 w-full" />
                <InputError class="mt-2" :message="form.errors.area_assignment_ids" />
            </div>

            <div class="mt-4">
                <InputLabel for="expertise">Expertise/Specialization (Maximum of 3 areas)<span class="text-red-500">*</span></InputLabel>
                <TextInput id="expertise" type="text" class="mt-1 block w-full" v-model="form.expertise" required autocomplete="expertise"/>
                <InputError class="mt-2" :message="form.errors.expertise" />
            </div>
        </div>

        <!-- Program(s)/Project(s) involved -->
        <br><h2 class="text-left text-3xl text-blue-900 font-bold">
                Program(s)/Project(s) involved
                <span class="ml-2">
                    <AddnewButton @click="addProposal">New</AddnewButton>
                </span>
            </h2>

           <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700">
            
                <div class="grid grid-cols-8 gap-4 font-semibold bg-gray-100 p-2 rounded">
                
                    <div>Program/Project Title</div>
                    <div>Start Date </div>
                    <div>End Date </div>
                    <div>Funding agency </div>
                    <div>Project Status </div>
                    <div>Role </div>
                    <div>Reference/Link of publication </div>
                    <div>Action</div>
                </div>

                <div v-for="(proposal, index) in proposalList" :key="index" class="grid grid-cols-8 gap-4 items-center p-2">
                    <input type="text" v-model="proposal.title" :readonly="proposal.isSaved" required class="border p-2" placeholder="Program/Project Title" />
                    <input type="date" v-model="proposal.start_date" :readonly="proposal.isSaved" required class="border p-2" />
                    <input type="date" v-model="proposal.end_date" :readonly="proposal.isSaved" required class="border p-2"/>
                    <select id="funding_agency_id" name="funding_agency_id" class="border p-2" v-model="proposal.funding_agency_id" required> placeholder="Funding Agency" >
                        <option disabled value="">Select Funding Agency</option>
                        <option v-for="agency in agencies" :key="agency.agency_id" :value="agency.agency_id">
                            {{ agency.title }}
                        </option>
                    </select>
                    <select v-model="proposal.project_status" :disabled="proposal.isSaved" required class="border p-2">
                        <option disabled value="">Select Status</option>
                        <option value="22">Completed</option>
                        <option value="17">Ongoing</option>
                    </select>
                    <select v-model="proposal.proponent_role_id" :disabled="proposal.isSaved" class="border p-2" required>
                        <option disabled value="">Proponent Role</option>
                        <option v-for="role in proponent_role" :key="role.role_id" :value="role.role_id">
                            {{ role.title }}
                        </option>
                    </select>
                    <input type="text" v-model="proposal.reference" :readonly="proposal.isSaved" required class="border p-2" placeholder="Reference Link" />
                    <div class="flex space-x-2">
                        <button @click="toggleEditSaved(proposal)" 
                            :class="proposal.isSaved ? 'text-blue-500 hover:text-blue-700' : 'text-green-500 hover:text-green-700'">
                            <span v-if="!proposal.isSaved">Save</span>
                            <span v-else>Edit</span>
                        </button>
                        <button @click="removeProposal(index)" class="text-red-500 hover:text-red-700">Remove</button>
                    </div>
                </div>

             <!-- User Account -->
            <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
                <br><h2 class="text-left text-3xl  text-blue-900"><b>User Account</b></h2> 
                <hr class="h-px my-8 bg-gray-200 border-0 dark:bg-gray-700">
                
                <div class="mt-4">
                <InputLabel for="username"/>Username <span class="text-red-500">*</span>
                <TextInput id="username" type="text" class="mt-1 block w-full" v-model="form.username" required autocomplete="username"/>
                <InputError class="mt-2" :message="form.errors.username" />
                </div>
                <!-- Password -->
                <div>
                    <InputLabel for="password" /> Password <span class="text-red-500">*</span>
                    <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password" />

                </div>

                <!-- Confirm Password -->
                <div>
                    <InputLabel for="password_confirmation"/>Confirm Password <span class="text-red-500">*</span>
                    <TextInput id="password_confirmation" type="password" class="mt-1 block w-full" v-model="form.password_confirmation" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password_confirmation" />
                </div>
                <div class="mt-4">
                    <InputLabel for="dostprivacynote">DOST Privacy Note</InputLabel>
                    <textarea id="dostprivacynote" readonly rows="16" class="mt-1 block w-full text-sm text-gray-700 bg-gray-100 border border-gray-300 rounded-md p-3 resize-none focus:outline-none focus:ring-0 focus:border-gray-300" :value="dostPrivacyNote"></textarea>
                    <InputError class="mt-2" :message="form.errors.dostprivacynote" />
                </div>
                
                <div class="mt-4 flex items-start space-x-2">
                    <input id="accept_privacy" type="checkbox" name="accept_privacy" class="mt-1 h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500" required/>
                    <label for="accept_privacy" class="text-sm text-gray-700"> 
                        Yes, I understand and accept the above DOST Privacy Notice. <span class="text-red-500">*</span>
                    </label>
                </div>
                <!-- CAPTCHA -->
                <div class="w-full">
                    <div v-if="recaptchaSiteKey" id="recaptcha-container" class="w-full flex justify-center items-center my-2"></div>
                        <p v-if="form.errors.recaptcha_token" class="text-red-500">
                            {{ form.errors.recaptcha_token }}
                        </p>
                        <span v-if="form.errors.recaptcha_token" class="...">
                            {{ form.errors.recaptcha_token }}
                        </span>
                </div>
            </div>
       


        <!-- Submit Section -->
        <div class="flex items-center justify-end pt-4 border-t border-gray-200">
            <Link
                :href="route('login')"
                class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                Already registered?
            </Link>

            <PrimaryButton
                class="ms-4"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
                 @click="submit"
            >
                Register
            </PrimaryButton>
        </div>
    </div>
</form>

</template>
