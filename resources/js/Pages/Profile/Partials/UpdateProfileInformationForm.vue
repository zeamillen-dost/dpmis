<script setup>
import { ref, computed, onMounted } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage, router } from '@inertiajs/vue3';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import Multiselect from 'vue-multiselect';
import Swal from 'sweetalert2';
import { TrashIcon } from '@heroicons/vue/24/outline';

const proposalList = ref([]);

const proponent_role = ref([]); 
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

const addProposal = () => {
  proposalList.value.push({
    title: '',
    start_date: '',
    end_date: '',
    funding_agency: null,
    project_status: '',
    proponent_role_id: '',
    reference: ''
  });
};

const removeProposal = (index) => {
  proposalList.value.splice(index, 1);
};

const saveProposals = async () => {
  try {
    await axios.post(route('profile.projects.store'), {
      projects: proposalList.value
    });

    Swal.fire({
      icon: 'success',
      title: 'Saved!',
      text: 'New projects have been saved.',
      confirmButtonColor: '#10B981',
    });

    proposalList.value = [];
    router.reload({ only: ['userDetails'] });

  } catch (error) {
    console.error(error);
    Swal.fire({
      icon: 'error',
      title: 'Error!',
      text: 'Failed to save projects. Please try again.',
    });
  }
};

const saveProjectUpdates = async () => {
  const changed = editableProjects.value.filter(p =>
    p.project_status !== p.original_status ||
    p.proponent_role_id !== p.original_role
  );

  if (changed.length === 0) {
    Swal.fire('No Changes', 'Nothing was modified.', 'info');
    return;
  }

  try {
    await axios.put('/profile/projects/update', { updates: changed });

    Swal.fire({
      icon: 'success',
      title: 'Updated!',
      text: 'Project statuses and roles updated.',
      confirmButtonColor: '#10B981',
    });

    isUpdatingProjects.value = false;

    // ✅ Refresh the page data completely
    await router.reload();
  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to save changes.', 'error');
  }
};



const isUpdatingProjects = ref(false);
const editableProjects = ref([]);
const updateProposal = () => {
  if (isUpdatingProjects.value) {
    // Cancel update mode
    isUpdatingProjects.value = false;
    editableProjects.value = [];
  } else {
    // Enter update mode
    isUpdatingProjects.value = true;

    editableProjects.value = userDetails.user_projects.map(proj => ({
      usr_project_id: proj.usr_project_id,
      project_status: proj.project_status,
      proponent_role_id: proj.proponent_role?.role_id ?? null,
      original_status: proj.project_status,
      original_role: proj.proponent_role?.role_id ?? null,
    }));
  }
};





defineProps({
  mustVerifyEmail: Boolean,
  status: String,
});

const userDetails = usePage().props.userDetails;
const user = usePage().props.userDetails;
const isEditing = ref(false);
console.log('Component loaded, isEditing:', isEditing)

const areaAssignments = usePage().props.areaAssignments;

const agencies = ref([]);
const selectedAgency = ref(null);

const fetchAgencies = async () => {
  try {
    const res = await axios.get('/api/agencies'); // Make sure this route exists
    agencies.value = res.data;

    // once loaded, match with institution_id
    selectedAgency.value = agencies.value.find(
      (a) => a.agency_id === form.institution_id
    ) || null;
  } catch (err) {
    console.error('Error loading agencies:', err);
  }
};

onMounted(fetchAgencies);
const onAgencySelected = (agency) => {
  form.institution_id = agency?.agency_id || '';
  selectedAgency.value = agency;
};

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

const form = useForm({
  title_id: user.user_data?.title_id || '',
  email: user.email || '',
  landline: user.user_data?.landline || '',
  mobile: user.user_data?.mobile || '',
  nrcp_member: user.user_data?.nrcp_member || '',
  institution_id: user.user_data?.institution_id || '',
  institution_other: user.user_data?.institution_other || '',
  address: user.user_data?.address || '',
  designation: user.user_data?.designation || '',
  employment_status: user.user_data?.employment_status || '',
  area_assignment_ids: areaAssignments || [],
  expertise: user.user_data?.expertise || '',
});

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const titleOptions = {
  1: 'Mr.',
  2: 'Dr.',
  3: 'Ms.',
  20: 'Ar.',
  6: 'Director',
  7: 'Engr.',
  11: 'Prof.',
  12: 'President',
  13: 'Dean',
  4: 'Mrs.' 
};

const activeTab = ref('details');

const submitUpdate = () => {
  form.put(route('profile.update'), {
    preserveScroll: true,

    onSuccess: () => {
      isEditing.value = false;

      Swal.fire({
        icon: 'success',
        title: 'Successfully Updated!',
        text: 'Your profile information has been saved.',
        confirmButtonColor: '#10B981', // Tailwind green-500
      });
    },

    onError: (errors) => {
      console.error('Validation failed:', errors);
    },
  });
};



</script>

<template>
  <section class="w-full px-6 py-4 mx-auto max-w-screen-2xl">

        <header>
          <h2 class="text-lg font-medium text-gray-900">Profile Information</h2>
          <p class="mt-1 text-sm text-gray-600">
            Update your account's profile information, email address, and password.
          </p>
        </header>

        <!-- Tabs -->
          <div class="mt-4 flex space-x-9 border-b border-gray-200">
            <button
              :class="['pb-2 border-b-2 font-medium', activeTab === 'details' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700']"
              @click="activeTab = 'details'"
            >
              Details
            </button>
            <button
              :class="['pb-2 border-b-2 font-medium', activeTab === 'password' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700']"
              @click="activeTab = 'password'"
            >
              Password
            </button>
          </div>

          <!-- Tab Content: Details -->

        <div v-show="activeTab === 'details'">
          <div class="space-y-8">

            <div class="mt-6 flex flex-col items-center text-center text-sm font-semibold text-gray-700">
              <img :src="route('profile.image', userDetails.user_data?.image)" alt="Profile Picture" class="w-32 h-32 object-cover rounded-full border mb-4"/>
              <div>
                DOST Researcher ID: {{ userDetails.user_data?.dost_researcher_id }}<br />
                Date of Registration:
                {{ new Date(userDetails.created_at).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) }}
              </div>
            </div>


            <!-- Basic Personal Information -->
            <section class="border">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800 flex justify-between items-center">
                <span>Basic Personal Information</span>
                  <div class="flex items-center gap-2">
                    <button  @click="isEditing = !isEditing" class="bg-blue-600 text-white text-xs px-3 py-1 rounded-full hover:bg-blue-700">
                      {{ isEditing ? 'Cancel' : 'Update' }}
                    </button>

                    <button v-if="isEditing" @click="submitUpdate" class="bg-green-600 text-white text-xs px-3 py-1 rounded-full hover:bg-green-700">
                      Save Changes
                    </button>
                  </div>
              </div>
              <table class="w-full table-fixed text-sm border-t border-gray-300">
                <tbody>
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Title</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ titleOptions[form.title_id] || 'N/A' }}</div>
                      <div v-else>
                        <select v-model="form.title_id" class="border p-1 rounded">
                          <option value="">Select Title</option>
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
                      </div>
                    </td>
                  </tr>
                  <tr><td class="px-4 py-2 font-semibold w-1/2">Name</td><td class="px-4 py-2">{{ userDetails.name }}</td></tr>
                  <tr><td class="px-4 py-2 font-semibold w-1/2">Sex</td><td class="px-4 py-2">{{ userDetails.user_data?.gender === 1 ? 'Male' : 'Female' }}</td></tr>
            <!-- Email -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Email</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.email }}</div>
                      <div v-else><input v-model="form.email" type="email" class="w-full border p-1 rounded" /></div>
                    </td>
                  </tr>              
                  <!-- Landline -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Telephone number (landline)</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.landline || '—' }}</div>
                      <div v-else><input v-model="form.landline" type="text" class="w-full border p-1 rounded" /></div>
                    </td>
                  </tr>

                  <!-- Mobile -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Mobile number (+63)</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.mobile }}</div>
                      <div v-else><input v-model="form.mobile" type="text" class="w-full border p-1 rounded" maxlength="10" /></div>
                    </td>
                  </tr>
                  <!-- NRCP Member -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">NRCP Member</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.nrcp_member == 0 ? 'Yes' : 'No' }}</div>
                      <div v-else>
                        <select v-model="form.nrcp_member" class="w-full border p-1 rounded">
                          <option value="" disabled>Select</option>
                          <option value="0">Yes</option>
                          <option value="1">No</option>
                        </select>
                      </div>
                    </td>
                  </tr>            
                </tbody>
              </table>
            </section>

            <!-- Affiliation -->
            <section class="border">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Affiliation</div>
              <table class="w-full table-fixed text-sm border-t border-gray-300">
                <tbody>
            <!-- Institution -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Primary Institution</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ selectedAgency?.title || '—' }}</div>
                      <div v-else>
                        <Multiselect
                          v-model="selectedAgency"
                          :options="agencies"
                          :searchable="true"
                          label="title"
                          track-by="agency_id"
                          placeholder="Select Institution"
                          class="w-full"
                          @update:modelValue="onAgencySelected"
                        />
                      </div>
                      <div v-if="form.institution_id === 4386">
                          <InputLabel for="institution_other">  Other Agency <span class="text-red-500">*</span></InputLabel>
                          <TextInput id="institution_other" type="text" class="mt-1 block w-full" v-model="form.institution_other" required autocomplete="institution_other" />
                          <InputError class="mt-2" :message="form.errors.institution_other" />
                      </div>
                    </td>
                  </tr>
                  <!-- Address -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Address</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.address }}</div>
                      <div v-else><input v-model="form.address" type="text" class="w-full border p-1 rounded" /></div>
                    </td>
                  </tr>

                  <!-- Designation -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Designation</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.designation }}</div>
                      <div v-else><input v-model="form.designation" type="text" class="w-full border p-1 rounded" /></div>
                    </td>
                  </tr>

                  <!-- Employment Status -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Employment Status</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.employment_status }}</div>
                      <div v-else>
                        <select v-model="form.employment_status" class="w-full border p-1 rounded">
                          <option value="">Select Status</option>
                          <option value="Permanent">Permanent</option>
                          <option value="Contract of Service">Contract of Service</option>
                        </select>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Area of Assignment</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">
                        {{ form.area_assignment_ids.map(a => a.title).join(', ') }}
                      </div>
                      <div v-else>
                        <Multiselect
                          v-model="form.area_assignment_ids"
                          :options="pmpriority_areas"
                          :multiple="true"
                          :searchable="true"
                          label="title"
                          track-by="pa_id"
                          placeholder="Select Area of Assignment"
                          class="w-full"
                        />
                      </div>
                    </td>
                  </tr>


                  <!-- Expertise -->
                  <tr>
                    <td class="px-4 py-2 font-semibold w-1/2">Expertise/Specialization</td>
                    <td class="px-4 py-2">
                      <div v-if="!isEditing">{{ form.expertise }}</div>
                      <div v-else>
                        <textarea v-model="form.expertise" rows="2" class="w-full border p-1 rounded"></textarea>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </section>

            <!-- Educational Background -->
            <section class="border">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Educational Background</div>
                <table class="w-full table-fixed text-sm border-t border-gray-300">
                  <thead class="bg-gray-100 font-semibold">
                    <tr>
                      <th class="px-4 py-2 w-64 text-left">Level</th>
                      <th class="px-4 py-2 text-left">Name of School</th>
                      <th class="px-4 py-2 text-left">Degree/Course</th>
                      <th class="px-4 py-2 text-left">Year Graduated</th>
                      <th class="px-4 py-2 text-left">Academic Honor(s)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(edu, i) in userDetails.user_educations" :key="i">
                      <td class="px-4 py-2 w-64">{{ edu.level }}</td>
                      <td class="px-4 py-2">{{ edu.school }}</td>
                      <td class="px-4 py-2">{{ edu.degree }}</td>
                      <td class="px-4 py-2">{{ edu.year_graduated }}</td>
                      <td class="px-4 py-2">{{ edu.awards || '—' }}</td>
                    </tr>
                  </tbody>
                </table>
            </section>


            <!-- Projects -->
            <section class="border">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800 flex justify-between items-center">
                <span>Programs/Projects involved</span>
                <div class="flex space-x-1">
                  <button @click="addProposal" class="bg-blue-600 text-white text-xs px-3 py-1 rounded-full hover:bg-blue-700">
                    New
                  </button>
                  <button @click="updateProposal" class="bg-blue-600 text-white text-xs px-3 py-1 rounded-full hover:bg-blue-700">
                    {{ isUpdatingProjects ? 'Cancel' : 'Update' }}
                  </button>
                  <button  v-if="isUpdatingProjects" @click="saveProjectUpdates" class="bg-green-600 text-white text-xs px-3 py-1 rounded-full hover:bg-green-700">
                    Save Changes
                  </button>
                  <button v-if="proposalList.length" @click="saveProposals" class="bg-green-600 text-white text-xs px-3 py-1 rounded-full hover:bg-green-700">
                    Save New
                  </button>
                </div>              
              </div>

              <!-- Existing Projects -->
              <table class="w-full text-sm border-t border-gray-300">
                <thead class="bg-gray-100 font-semibold">
                  <tr>
                    <th class="px-4 py-2">Program/Project Title</th>
                    <th class="px-4 py-2">Implementation Period</th>
                    <th class="px-4 py-2">Funding Agency</th>
                    <th class="px-4 py-2">Project Status</th>
                    <th class="px-4 py-2">Role</th>
                    <th class="px-4 py-2">Reference/Link of Publication</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(proj, i) in userDetails.user_projects" :key="proj.usr_project_id">
                    <td class="px-4 py-2">{{ proj.title }}</td>
                    <td class="px-4 py-2">{{ proj.start_date }} - {{ proj.end_date }}</td>
                    <td class="px-4 py-2">{{ proj.funding_agency?.title || proj.other_funding_agency }}</td>

                    <!-- Editable Project Status -->
                    <td class="px-4 py-2">
                      <div v-if="isUpdatingProjects">
                        <select v-model="editableProjects[i].project_status" class="border p-1 rounded text-sm">
                          <option value="22">Completed</option>
                          <option value="17">Ongoing</option>
                        </select>
                      </div>
                      <div v-else>
                        {{ proj.project_status === 22 ? 'Completed' : 'Ongoing' }}
                      </div>
                    </td>

                    <!-- Editable Role -->
                    <td class="px-4 py-2">
                      <div v-if="isUpdatingProjects">
                        <select v-model="editableProjects[i].proponent_role_id" class="border p-1 rounded text-sm">
                          <option disabled value="">Select Role</option>
                          <option v-for="role in proponent_role" :key="role.role_id" :value="role.role_id">
                            {{ role.title }}
                          </option>
                        </select>
                      </div>
                      <div v-else>
                        {{ proj.proponent_role?.title || '—' }}
                      </div>
                    </td>
                    <td class="px-4 py-2">{{ proj.reference || '—' }}</td>
                  </tr>
                </tbody>
              </table>

              <!-- Editable Projects -->
              <div class="mt-4">

                <div v-for="(proposal, index) in proposalList" :key="index" class="grid grid-cols-9 gap-4 items-center p-2">
                  <input type="text" v-model="proposal.title" class="border p-2" placeholder="Program/Project Title" />
                  <input type="date" v-model="proposal.start_date" class="border p-2" />
                  <input type="date" v-model="proposal.end_date" class="border p-2" />

                  <Multiselect
                    v-model="proposal.funding_agency"
                    :options="agencies"
                    :searchable="true"
                    :close-on-select="true"
                    :clear-on-select="false"
                    :preserve-search="true"
                    placeholder="Select Funding Agency"
                    label="title"
                    track-by="agency_id"
                    class="border col-span-2"
                  />

                  <select v-model="proposal.project_status" class="border p-2">
                    <option disabled value="">Select Status</option>
                    <option value="22">Completed</option>
                    <option value="17">Ongoing</option>
                  </select>

                  <select v-model="proposal.proponent_role_id" class="border p-2">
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
            </section>
          </div>
        </div>

        <!-- Tab Content: Password -->
        <div name="Password" v-show="activeTab === 'password'">
          <form
            v-show="activeTab === 'password'"
            @submit.prevent="passwordForm.put(route('user-password.update'))"
            class="mt-6 space-y-6"
          >
            <input type="text" name="username" :value="user.email" class="hidden" autocomplete="username" />

            <div>
              <InputLabel for="current_password" value="Current Password" />
              <TextInput id="current_password" type="password" class="mt-1 block w-full" v-model="passwordForm.current_password" required autocomplete="current-password" />
              <InputError class="mt-2" :message="passwordForm.errors.current_password" />
            </div>

            <div>
              <InputLabel for="password" value="New Password" />
              <TextInput id="password" type="password" class="mt-1 block w-full" v-model="passwordForm.password" required autocomplete="new-password" />
              <InputError class="mt-2" :message="passwordForm.errors.password" />
            </div>

            <div>
              <InputLabel for="password_confirmation" value="Confirm Password" />
              <TextInput id="password_confirmation" type="password" class="mt-1 block w-full" v-model="passwordForm.password_confirmation" required autocomplete="new-password" />
              <InputError class="mt-2" :message="passwordForm.errors.password_confirmation" />
            </div>

            <div class="flex items-center gap-4">
              <PrimaryButton :disabled="passwordForm.processing">Update Password</PrimaryButton>
              <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
                <p v-if="passwordForm.recentlySuccessful" class="text-sm text-gray-600">Password updated.</p>
              </Transition>
            </div>
          </form>
        </div>
  </section>
</template>
