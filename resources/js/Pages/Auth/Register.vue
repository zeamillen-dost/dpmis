<script setup>
    import { ref, onMounted, watch, reactive  } from 'vue';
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
    import AlertBox from '@/Components/AlertBox.vue';
    import TooltipLabel from '@/Components/TooltipLabel.vue';
    import { Head, Link } from '@inertiajs/vue3';
    import { TrashIcon } from '@heroicons/vue/24/outline';
    import axios from 'axios';

    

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

    const fileInputRef = ref(null);
    const imagePreview = ref(null); // holds the base64 preview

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

        if (!file) return;

        const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        const maxSize = 10 * 1024 * 1024; // 10MB in bytes

        // Check file type
        if (!validTypes.includes(file.type)) {
            alert.message = `
                <ul class="list-disc list-inside space-y-1">
                    <li>Invalid file type. Only JPG, JPEG, and PNG are allowed.</li>
                </ul>
            `;
            alert.show = true;
            event.target.value = ''; // reset file input
            form.image = ''; // clear image in form
            imagePreview.value = null;
            return;
        }

        // Check file size
        if (file.size > maxSize) {
            alert.message = `
                <ul class="list-disc list-inside space-y-1">
                    <li>File is too large. Maximum allowed size is 10MB.</li>
                </ul>
            `;
            alert.show = true;
            event.target.value = '';
            form.image = '';
            imagePreview.value = null;
            return;
        }

        // If valid
        form.image = file;

        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    };


    const selectedAgency = ref(null)
    const onAgencySelected = (agency) => {
    form.institution_id = agency?.agency_id || null
    selectedAgency.value = agency
    }

    const getSelectedAgency = (agency_id) => {
        return agencies.value.find(a => a.agency_id === agency_id) || null;
    };

    const updateFundingAgency = (index, agency) => {
        proposalList.value[index].funding_agency_id = agency?.agency_id || null;
    };

    const alert = reactive({
        show: false,
        message: '',
        type: 'error'
    });

    const isSubmitting = ref(false);

    const submit = () => {
        if (isSubmitting.value) return;
           
        alert.show = false;
        alert.message = '';
        alert.type = 'error';

        const errors = [];

        if (!form.title_id) errors.push('Invalid field: Title.');
        if (!form.first_name) errors.push('Invalid field: First Name.');
        if (!form.last_name) errors.push('Invalid field: Last Name.');
        if (!form.gender) errors.push('Invalid field: Sex.');
        if (!form.email) errors.push('Invalid field: Email.');
        if (!form.mobile) errors.push('Invalid field: Mobile number.');
        if (!form.nrcp_member) errors.push('Invalid field: NRCP Member.');
        if (!form.image) errors.push('Invalid field: 2x2 ID Picture.');
        
        if (!educationList.value.length) {
            errors.push('Please add at least one educational background entry.');
        } else {
            educationList.value.forEach((edu, index) => {
                if (!edu.level || !edu.school || !edu.degree || !edu.year_graduated) {
                    errors.push(`Invalid field(s) in Education Entry #${index + 1}.`);
                }
            });
        }

        if (!form.institution_id) errors.push('Invalid field: Primary Institution.');
        if (!form.address) errors.push('Invalid field: Address.');
        if (!form.designation) errors.push('Invalid field: Designation/Position.');
        if (!form.area_assignment_ids) errors.push('Invalid field: Area of Assignment.');
        if (!form.expertise) {
            errors.push('Invalid field: Expertise.');
        } else if (form.expertise.length > 255) {
            errors.push('Expertise/Specialization must not exceed 255 characters.');
        }
        if (!form.username || form.username.length < 4) errors.push('Username must be at least 4 characters.');
        if (!form.password || form.password.length < 8) errors.push('Password must be at least 8 characters.');
        if (form.password !== form.password_confirmation) errors.push('Password confirmation does not match.');
        if (!form.accept_privacy) errors.push('Accept Privacy Note!');
        if (!recaptchaToken.value) errors.push('Please complete the reCAPTCHA.');

        if (errors.length > 0) {
            alert.message = `
                <ul class="list-disc list-inside space-y-1">
                    ${errors.map(e => `<li>${e}</li>`).join('')}
                </ul>
            `;
            alert.show = true;
            return;
        }

        isSubmitting.value = true;
        // Prepare form data
        const payload = new FormData();
        payload.append('username', form.username);
        payload.append('email', form.email);
        payload.append('password', form.password);
        payload.append('password_confirmation', form.password_confirmation);
        payload.append('first_name', form.first_name);
        payload.append('middle_name', form.middle_name || '');
        payload.append('last_name', form.last_name);
        payload.append('suffix_name', form.suffix_name || '');
        payload.append('gender', form.gender);
        payload.append('landline', form.landline || '');
        payload.append('mobile', form.mobile);
        payload.append('title_id', form.title_id);
        payload.append('expertise', form.expertise);
        payload.append('institution_id', form.institution_id);
        payload.append('institution_other', form.institution_other || '');
        payload.append('address', form.address);
        payload.append('designation', form.designation);
        payload.append('employment_status', form.employment_status);
        payload.append('nrcp_member', form.nrcp_member);
        payload.append('recaptcha_token', recaptchaToken.value);

        // Area assignments
        const areaAssignments = Array.isArray(form.area_assignment_ids)
            ? '"' + form.area_assignment_ids.map(item => item.pa_id).join('","') + '"'
            : '""';
            
        // Image
        if (form.image) {
            payload.append('image', form.image);
        }

        // Educations
        payload.append('educations', JSON.stringify(educationList.value));

        // Projects
        if (proposalList.value.length > 0 && form.funding_agency_id) {
            proposalList.value[0].funding_agency_id = form.funding_agency_id;
        }
        payload.append('projects', JSON.stringify(proposalList.value));

        axios.post(route('register'), {
            username: form.username,
            email: form.email,
            password: form.password,
            password_confirmation: form.password_confirmation,
            first_name: form.first_name,
            middle_name: form.middle_name || '',
            last_name: form.last_name,
            suffix_name: form.suffix_name || '',
            gender: form.gender,
            landline: form.landline || '',
            mobile: form.mobile,
            title_id: form.title_id,
            expertise: form.expertise,
            institution_id: form.institution_id,
            institution_other: form.institution_other || '',
            address: form.address,
            designation: form.designation,
            employment_status: form.employment_status,
            nrcp_member: form.nrcp_member,
            recaptcha_token: recaptchaToken.value,
            area_assignment_ids: areaAssignments,
            educations: educationList.value,
            image: form.image,
            projects: proposalList.value.length > 0 ? proposalList.value : [],
        }, {
            headers: {
            'Content-Type': 'multipart/form-data',                
            'Accept': 'application/json'
            }
        })
        .then(response => {
                Swal.fire({
                    icon: 'success',
                    title: 'Successfully Registered!',
                    html: '<span style="color: red; font-weight: bold;">Please check your email to verify your account.</span>',
                }).then(() => {
                    isSubmitting.value = false;
                    router.visit(route('login'));
                });
            })
            .catch(error => {
                isSubmitting.value = false;

                let errorList = '';

                if (error.response && error.response.data && error.response.data.errors) {
                    const errors = error.response.data.errors;
                    errorList = Object.values(errors)
                        .flat()
                        .map(e => `<li>${e}</li>`)
                        .join('');
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Registration Failed',
                    html: errorList
                        ? `<ul class="text-left list-disc list-inside">${errorList}</ul>`
                        : 'Please check the form for missing or incorrect fields.',
                });

                console.error('Registration error:', error.response?.data || error);
            });
        };


    const agencies = ref([]); //Fetch Agency Data

    function fetchAgencies() {
        axios.get('/api/agencies')
            .then(response => {
                agencies.value = response.data;
            })
            .catch(error => {
                console.error('Error fetching agencies:', error);
            });
    }
    onMounted(fetchAgencies);

    const pmpriority_areas = ref([]); //PM Priority Areas

    function fetchPMPriorityAreas() {
        axios.get('/api/fetchPMpriority')
            .then(response => {
                pmpriority_areas.value = response.data;
            })
            .catch(error => {
                console.error('Error fetching PM Priority Areas:', error);
            });
    }

    onMounted(fetchPMPriorityAreas);


    const proponent_role = ref([]); //Fetch Agency Data

    function fetchProponentRoles() {
        axios.get('/api/proponent_roles')
            .then(response => {
                proponent_role.value = response.data;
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
        });
    };

    const validateYear = (event, edu) => {
        const value = event.target.value;
        if (value.length > 4) {
            event.target.value = value.slice(0, 4);
        }
        edu.year_graduated = event.target.value.slice(0, 4);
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
        });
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
            <AlertBox type="info">
                <h2 class="text-lg font-semibold mb-2">Form Note</h2>
                <p>Please read all the given instructions when filling-out each form and remember the following:</p>
                <ul class="list-decimal list-inside space-y-1 text-sm text-left mt-2">
                    <li>Registration will take five (5) minutes only. Prepare a 2x2 ID Picture to be uploaded during the registration process.</li>
                    <li>Each field marked with an Asterisk (<span class="text-red-500">*</span>) is required.</li>
                    <li>You may hover your mouse cursor to each Field Name/Label to read its definition.</li>
                    <li>Follow the given format in filling-out dates or click the Calendar button.</li>
                    <li>Some Steps/Fields have additional instructions, usually in Blue, Orange or Red.</li>
                    <li>Pop-up error boxes and red fonts indicate that there are invalid entries in the submission.</li>
                </ul>
                <div class="mt-4 p-2 bg-red-50 border-l-4 border-red-400 rounded">
                    <p class="text-center font-bold text-red-700">
                    Reminder: The account submitting the proposal will be automatically tagged as the program/project leader.
                    </p>
                </div>
            </AlertBox>

        
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <br>
            <div class="bg-sky-100 p-4 rounded-lg">
                <h2 class="text-left text-1xl text-blue-900 font-bold">Basic Personal Information</h2>
            </div>
            <!-- Title -->
            <div>
                <TooltipLabel for-id="title_id" tooltip="Is a prefix or suffix added to someone's name in certain contexts. It may signify either veneration, an official position or a professional or academic qualification." :required="true">Title <span class="text-red-500">*</span> </TooltipLabel>
                <select
                    id="title_id"
                    v-model="form.title_id"
                    required
                    autocomplete="honorific-prefix"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring focus:ring-indigo-200"
                >
                    <option value="" disabled>Select Title</option>
                    <option value="1">Mr.</option>
                    <option value="3">Ms.</option>
                    <option value="4">Mrs.</option>
                    <option value="20">Ar.</option>
                    <option value="13">Dean</option>
                    <option value="6">Director</option>
                    <option value="2">Dr.</option>
                    <option value="7">Engr.</option>
                    <option value="12">President</option>
                    <option value="11">Prof.</option>
                </select>

                <InputError class="mt-2" :message="form.errors.title_id" />
            </div>


            <!-- Name Fields in One Row -->
            <div class="flex space-x-4">
                <!-- First Name -->
                <div class="w-1/3">
                    <TooltipLabel for-id="first_name" tooltip="Refers to the individual's given name, used to identify them personally." :required="true">First Name <span class="text-red-500">*</span> </TooltipLabel>
                    <TextInput id="first_name" type="text" class="mt-1 block w-full" v-model="form.first_name" required autofocus autocomplete="given-name" />
                    <InputError class="mt-2" :message="form.errors.first_name" />
                </div>

                <!-- Middle Name -->
                <div class="w-1/4">
                    <TooltipLabel for-id="middle_name" tooltip="Refers to the individual's secondary given name or the mother's maiden name. It appears between the first and last names." :required="true">Middle Name </TooltipLabel>
                    <TextInput id="middle_name" type="text" class="mt-1 block w-full" v-model="form.middle_name" autocomplete="additional-name" />
                    <InputError class="mt-2" :message="form.errors.middle_name" />
                </div>

                <!-- Last Name -->
                <div class="w-1/3">
                    <TooltipLabel for-id="last_name" tooltip="Refers to the individual's family name or surname, usually inherited from parents and shared with other family members." :required="true">Last Name <span class="text-red-500">*</span> </TooltipLabel>
                    <TextInput id="last_name" type="text" class="mt-1 block w-full" v-model="form.last_name" required autocomplete="family-name" />
                    <InputError class="mt-2" :message="form.errors.last_name" />
                </div>

                <!-- suffix_name -->
                <div class="w-20">
                    <TooltipLabel for-id="suffix_name" :tooltip="`In the Western English-language naming tradition, follows a person's full name and provides additional information about the person. Post-nominal letters indicate that the individual holds a position, educational degree, accreditation, office, or honor (e.g. 'PhD', 'CCNA', 'OBE'). Other examples include generational designations like 'Sr.' and 'Jr.' (or often 'Snr' and 'Jnr' in British English) and 'III', and legal ones such as 'Estate' and (French) Feme Covert.`" :required="true"> Suffix </TooltipLabel>
                    <TextInput id="suffix_name" type="text" class="mt-1 block w-full" v-model="form.suffix_name" autocomplete="honorific-suffix_name" />
                    <InputError class="mt-2" :message="form.errors.suffix_name" />
                </div>
            </div>


            <!-- gender -->
            <div>
                <TooltipLabel for-id="gender" tooltip="Referring to biological sex (i.e. the state of being male or female)." :required="true">Sex <span class="text-red-500">*</span> </TooltipLabel>
                <select id="gender" v-model="form.gender"  required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="" disabled selected>Select your sex</option>
                    <option value="0">Female</option>
                    <option value="1">Male</option>
                </select>

                <InputError class="mt-2" :message="form.errors.gender" />
            </div>



            <!-- Contact Info Fields in One Row -->
            <div class="flex space-x-4">
                <!-- Email -->
                <div class="w-1/3">
                    <TooltipLabel for-id="email" tooltip="An email address identifies an email box to which email messages are delivered. An email address such as John.Smith@example.com is made up of a local part, an @ symbol, then a case-insensitive domain part." :required="true">Email <span class="text-red-500">*</span> </TooltipLabel>
                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autocomplete="email" />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <!-- landline -->
                <div class="w-1/3">
                    <TooltipLabel for-id="landline" tooltip="Refers to a telephone number connected through a fixed telephone line, typically used for home or office communication. It usually includes an area code and follows the format (e.g., 02-1234-5678 for Metro Manila)." :required="true">Landline Number</TooltipLabel>
                    <TextInput id="landline" type="number" class="mt-1 block w-full" v-model="form.landline" autocomplete="tel" />
                    <InputError class="mt-2" :message="form.errors.landline" />
                </div>

                <!-- Mobile -->
                <div class="w-1/3">
                    <TooltipLabel for-id="mobile" tooltip="Refers to personal cellular phone number used for calls and SMS. This should be active and accessible, as it may be used for verification or contact purposes." :required="true">Mobile number <span class="text-red-500">*</span><span class="text-xs italic text-red-300">(10 digit number)</span> </TooltipLabel>
                    <TextInput id="mobile" type="tel" class="mt-1 block w-full" v-model="form.mobile" required  autocomplete="mobile" maxlength="10" pattern="\d{10}" @input="form.mobile = form.mobile.replace(/[^0-9]/g, '').slice(0, 10)" />
                    <InputError class="mt-2" :message="form.errors.mobile" />
                </div>
            </div>


            <!-- NRCP -->
            <div>               
                <div class="mt-2">
                    <InputLabel for="nrcp_member">Are you an NRCP member? <span class="text-red-500">*</span></InputLabel>
                    <select
                        id="nrcp_member"
                        v-model="form.nrcp_member"
                        required
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="" disabled selected>Select an option</option>
                        <option value="0">Yes</option>
                        <option value="1">No</option>
                    </select>
                </div>

                <InputError class="mt-2" :message="form.errors.nrcp_member" />
            </div>
            <!-- ID Pic -->
            <div>
                <InputLabel for="image"> 2x2 ID Picture (JPEG/PNG Format only)  <span class="text-red-500">*</span></InputLabel>
                <label class="text-red-500 text-xs">Maximum of 10 MB</label>
                <input id="image" ref="fileInputRef" type="file" class="mt-1 block w-full" @change="handleFileUpload"   accept="image/*"  required autocomplete="off" />
                    <div v-if="imagePreview" class="mt-4">
                        <p class="text-sm text-gray-500">Image Preview:</p>
                        <img :src="imagePreview" alt="Image Preview" class="h-32 w-32 object-cover rounded border" />
                    </div>
                <InputError class="mt-2" :message="form.errors.image" />
            </div>
        </div>

        <!-- Educational Background -->
        <br>
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <div class="bg-sky-100 p-4 rounded-lg">            
                <h2 class="text-left text-1xl text-blue-900 font-bold">
                    Educational Background
                    <span class="ml-1">
                        <AddnewButton @click="addEducation">New</AddnewButton>
                    </span>
                </h2>
            </div>

            <div class="grid grid-cols-6 gap-4 font-semibold bg-gray-100 p-2 rounded">
                <div>Level <span class="text-red-500">*</span></div>
                <div>Name of School <span class="text-red-500">*</span></div>
                <div>Degree/Course <span class="text-red-500">*</span></div>
                <div>Year Graduated <span class="text-red-500">*</span></div>
                <div>Academic Honor(s) Received</div>
                <div>Action <span class="text-red-500">*</span></div>
            </div>

            <div v-for="(edu, index) in educationList" :key="index" class="grid grid-cols-6 gap-4 items-center p-2">
                <select v-model="edu.level" class="border p-2">
                    <option disabled value="">Select Level</option>
                    <option value="College">College</option>
                    <option value="Post Baccalaureate">Post Baccalaureate</option>
                    <option value="Master's Degree">Master's Degree</option>
                    <option value="Doctorate">Doctorate</option>
                </select>
                <input type="text" v-model="edu.school" class="border p-2" placeholder="Name of School" />
                <input type="text" v-model="edu.degree" class="border p-2" placeholder="Degree/Course" />
                <input type="number" v-model="edu.year_graduated" class="border p-2" placeholder="Year Graduated" :max="9999" :min="1000"  @input="validateYear($event, edu)" />
                <input type="text" v-model="edu.awards" class="border p-2" placeholder="Honors" />
                <div class="flex space-x-2">
                    <button @click="removeEducation(index)" class="text-red-500 hover:text-red-700">
                        <TrashIcon class="w-5 h-5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Affiliation -->
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <div class="bg-sky-100 p-4 rounded-lg">            
                <h2 class="text-left text-1xl text-blue-900 font-bold">
                    Affiliation
                </h2>
            </div>
            <AlertBox type="info">
                <h2 class="text-sm font-semibold mb-2">Note</h2>
                <h2>If you are unable to find your Primary Institutional Affiliation, please select “Other Agency” and type the complete name in the box provided.</h2>
            </AlertBox>

            <TooltipLabel for-id="institution_id" tooltip="Your main institutional affiliation. If employed by more than one organization, select your primary employer.">
                Primary Institution <span class="text-red-500">*</span></TooltipLabel>            
            <Multiselect id="institution_id" name="institution_id" class="w-full" :options="agencies" :searchable="true" :close-on-select="true" :clear-on-select="false" :preserve-search="true" placeholder="Select Primary Institution" label="title" track-by="agency_id" :model-value="selectedAgency" @update:modelValue="onAgencySelected"/>
            <InputError class="mt-2" :message="form.errors.primary_institution" />

            <!-- Show this input only if Other Agency (value: 4386) is selected -->
            <div v-if="form.institution_id === 4386">
                <InputLabel for="institution_other">  Other Agency <span class="text-red-500">*</span></InputLabel>
                <TextInput id="institution_other" type="text" class="mt-1 block w-full" v-model="form.institution_other" required autocomplete="institution_other" />
                <InputError class="mt-2" :message="form.errors.institution_other" />
            </div>

            <div class="mt-4">
                <TooltipLabel for-id="address" tooltip="Provide the complete address of your primary institution, including region/province/city if applicable.">
                    Address <span class="text-red-500">*</span></TooltipLabel>                
                <TextInput id="address" type="text" class="mt-1 block w-full" v-model="form.address" required autocomplete="address"/>
                <InputError class="mt-2" :message="form.errors.address" />
            </div>
            <div class="mt-4">
                <TooltipLabel for-id="designation" tooltip="Enter your current job title or position. Please do not abbreviate.">
                    Designation/Position <span class="text-red-500">*</span><span class="text-xs italic text-red-300">(Do not abbreviate)</span></TooltipLabel>                
                <TextInput id="designation" type="text" class="mt-1 block w-full" v-model="form.designation" required autocomplete="designation"/>
                <InputError class="mt-2" :message="form.errors.designation" />
            </div>
            <div>
                <TooltipLabel for-id="employment_status" tooltip="Indicate whether your employment is permanent or under a service contract.">
                    Employment Status <span class="text-red-500">*</span></TooltipLabel>
                <select
                    id="employment_status"
                    v-model="form.employment_status"
                    required
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="" disabled selected>Select employment status</option>
                    <option value="Permanent">Permanent</option>
                    <option value="Contract of Service">Contract of Service</option>
                </select>

                <InputError class="mt-2" :message="form.errors.employment_status" />
            </div>


            <div class="mt-4">
                <TooltipLabel for-id="area_assignment_ids" tooltip="Specify your functional or geographic area(s) of responsibility or service. Multiple selections allowed.">
                    Area of Assignment <span class="text-red-500">*</span></TooltipLabel>                
                <Multiselect id="area_assignment_ids" v-model="form.area_assignment_ids" :options="pmpriority_areas"  :multiple="true" :close-on-select="false" :clear-on-select="false" :preserve-search="true"  label="title" track-by="pa_id" placeholder="Select Area of Assignment" class="col-span-9 w-full" />
                <InputError class="mt-2" :message="form.errors.area_assignment_ids" />
            </div>

            <div class="mt-4">
                <TooltipLabel for-id="expertise" tooltip="Is an expert skill or knowledge in a particular field. Expertise is only applicable for Technical Reviewer and Project Team Member to fill." :required="true">Expertise/Specialization (Maximum of 3 areas) <span class="text-red-500">*</span> </TooltipLabel>
                <textarea id="expertise" type="text"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" v-model="form.expertise" required autocomplete="expertise"/>
                <InputError class="mt-2" :message="form.errors.expertise" />
            </div>
        </div>

        <!-- Program(s)/Project(s) involved -->
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
            <div class="bg-sky-100 p-4 rounded-lg">            
               <h2 class="text-left text-1xl text-blue-900 font-bold">
                    Program(s)/Project(s) involved
                    <span class="ml-2">
                        <AddnewButton @click="addProposal">New</AddnewButton>
                    </span>
                </h2>
            </div>                
            <div class="grid grid-cols-9 gap-4 font-semibold bg-gray-100 p-2 rounded">
            
                <div>Program/Project Title</div>
                <div>Start Date </div>
                <div>End Date </div>
                <div class="col-span-2">Funding agency</div>
                <div>Project Status </div>
                <div>Role </div>
                <div>Reference/Link of publication </div>
                <div>Action</div>
            </div>

            <div v-for="(proposal, index) in proposalList" :key="index" class="grid grid-cols-9 gap-4 items-center p-2">
                <input type="text" v-model="proposal.title" required class="border p-2" placeholder="Program/Project Title" />
                <input type="date" v-model="proposal.start_date" required class="border p-2" />
                <input type="date" v-model="proposal.end_date" required class="border p-2"/>
                <Multiselect
                id="funding_agency_id"
                name="funding_agency_id"
                class="border col-span-2"
                :options="agencies"
                :searchable="true"
                :close-on-select="true"
                :clear-on-select="false"
                :preserve-search="true"
                placeholder="Select Funding Agency"
                label="title"
                track-by="agency_id"
                :model-value="getSelectedAgency(proposal.funding_agency_id)"
                @update:modelValue="(value) => updateFundingAgency(index, value)"
                />
                <select v-model="proposal.project_status" required class="border p-2">
                    <option disabled value="">Select Status</option>
                    <option value="22">Completed</option>
                    <option value="17">Ongoing</option>
                </select>
                <select v-model="proposal.proponent_role_id" class="border p-2" required>
                    <option disabled value="">Proponent Role</option>
                    <option v-for="role in proponent_role" :key="role.role_id" :value="role.role_id">
                        {{ role.title }}
                    </option>
                </select>
                <input type="text" v-model="proposal.reference" class="border p-2" placeholder="Reference Link" />
                <div class="flex space-x-2">
                    <button @click="removeProposal(index)" class="text-red-500 hover:text-red-700">
                        <TrashIcon class="w-5 h-5" />
                    </button>
                </div>
            </div>
        </div>

         <!-- User Account -->
        <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
                <div class="bg-sky-100 p-4 rounded-lg">
                    <h2 class="text-left text-1xl text-blue-900"><b>User Account</b></h2>
                </div>

                <div class="mt-4">
                    <TooltipLabel for-id="username" tooltip="A unique identifier used to log in to the system. Usernames are often a combination of letters and/or numbers and must be unique within the system." :required="true">
                    Username <span class="text-red-500">*</span>
                    </TooltipLabel>
                    <TextInput id="username" type="text" class="mt-1 block w-full" v-model="form.username"  @input="form.username = form.username.replace(/\s/g, '')" required autocomplete="username" />
                    <InputError class="mt-2" :message="form.errors.username" />
                </div>

                <div>
                    <TooltipLabel for-id="password" tooltip="A confidential string of characters used to authenticate a user's access to the system. A strong password typically includes a mix of letters, numbers, and symbols." :required="true">
                    Password <span class="text-red-500">*</span>
                    </TooltipLabel>
                    <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" @input="form.password = form.password.replace(/\s/g, '')" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password" />
                </div>

                <div>
                    <TooltipLabel for-id="password_confirmation" tooltip="Used to verify the accuracy of the password. Must match the value entered in the password field." :required="true">
                    Confirm Password <span class="text-red-500">*</span>
                    </TooltipLabel>
                    <TextInput id="password_confirmation" type="password" class="mt-1 block w-full" v-model="form.password_confirmation" @input="form.password_confirmation = form.password_confirmation.replace(/\s/g, '')" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password_confirmation" />
                </div>

                <div class="mt-4">
                    <TooltipLabel for-id="dostprivacynote" tooltip="An official statement explaining how the Department of Science and Technology (DOST) handles, stores, and protects user data submitted through this platform.">
                    DOST Privacy Note
                    </TooltipLabel>
                    <textarea id="dostprivacynote" readonly rows="16" class="mt-1 block w-full text-sm text-gray-700 bg-gray-100 border border-gray-300 rounded-md p-3 resize-none focus:outline-none focus:ring-0 focus:border-gray-300" :value="dostPrivacyNote"></textarea>
                    <InputError class="mt-2" :message="form.errors.dostprivacynote" />
                </div>

                <div class="mt-4 flex items-start space-x-2">
                    <input id="accept_privacy" type="checkbox" name="accept_privacy" class="mt-1 h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500" v-model="form.accept_privacy" required />
                    <label for="accept_privacy" class="text-sm text-gray-700">
                    Yes, I understand and accept the above DOST Privacy Notice. <span class="text-red-500">*</span>
                    </label>
                </div>

                <div class="w-full">
                    <div v-if="recaptchaSiteKey" id="recaptcha-container" class="w-full flex justify-center items-center my-2"></div>
                    <p v-if="form.errors.recaptcha_token" class="text-red-500">
                    {{ form.errors.recaptcha_token }}
                    </p>
                    <span v-if="form.errors.recaptcha_token">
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

            <PrimaryButton :disabled="isSubmitting">Submit</PrimaryButton>

        </div>
    </div>
</form>
    <!-- Floating AlertBox -->
    <div v-if="alert.show" class="fixed top-20 right-6 z-50 w-full max-w-sm bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-md shadow-xl max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-start">
            <h3 class="font-semibold">Error Encounter:</h3>
            <button @click="alert.show = false" class="text-xl leading-none">&times;</button>
        </div>
        <div class="mt-2">
            <div v-html="alert.message"></div>
        </div>
    </div>

    <!-- Fullscreen loading spinner (inside template!) -->
    <div v-if="isSubmitting" class="fixed inset-0 bg-white bg-opacity-70 flex items-center justify-center z-50">
        <img src="/images/loading.gif" alt="Loading..." style="width: 200px; height: 200px;" />
    </div>

</template>
