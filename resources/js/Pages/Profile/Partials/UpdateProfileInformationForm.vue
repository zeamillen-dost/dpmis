<script setup>
import { ref, reactive, onMounted, watch } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage, router } from '@inertiajs/vue3';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import Multiselect from 'vue-multiselect';
import Swal from 'sweetalert2';
import { PencilIcon, CheckIcon, XMarkIcon, TrashIcon } from '@heroicons/vue/24/solid';
import axios from 'axios';
import AddnewButton from '@/Components/AddnewButton.vue';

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

const removeExistingProject = async (projectId) => {
  const confirm = await Swal.fire({
    title: 'Are you sure?',
    text: 'This will permanently delete the project.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, delete it!',
  });

  if (!confirm.isConfirmed) return;

  try {
    await axios.delete(route('profile.projects.destroy', projectId));

    // ✅ REAL-TIME remove from UI
    existingProjects.value = existingProjects.value.filter(
      p => p.usr_project_id !== projectId
    );

    // reset edit state (avoid wrong index)
    editingRowIndex.value = null;

    Swal.fire('Deleted!', 'Project has been removed.', 'success');
  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to delete project.', 'error');
  }
};


const saveProposals = async () => {
  try {
    const { data } = await axios.post(route('profile.projects.store'), {
      projects: proposalList.value
    });

    // ✅ REAL-TIME append new projects to UI list
    if (data?.projects?.length) {
      existingProjects.value.push(...data.projects);
    }

    Swal.fire({
      icon: 'success',
      title: 'Saved!',
      text: 'New projects have been saved.',
      confirmButtonColor: '#10B981',
    });

    proposalList.value = []; // clear new-entry rows
  } catch (error) {
    console.error(error);
    Swal.fire({
      icon: 'error',
      title: 'Error!',
      text: 'Failed to save projects. Please try again.',
    });
  }
};
const saveProjectUpdates = async (i) => {
  const row = editableProjects.value[i];

  // build payload for backend
  const payload = {
    usr_project_id: row.usr_project_id,
    title: row.title,
    start_date: row.start_date,
    end_date: row.end_date,
    project_status: row.project_status,
    proponent_role_id: row.proponent_role_id,
    reference: row.reference,

    funding_agency_id: row.funding_agency?.agency_id ?? null,
    other_funding_agency: row.funding_agency?.agency_id
      ? null
      : (row.other_funding_agency || null),
  };

  try {
    await axios.put('/profile/projects/update', { updates: [payload] });

    // update role object for display
    const updatedRole = proponent_role.value.find(
      r => r.role_id === payload.proponent_role_id
    );

    // ✅ REAL-TIME update existingProjects
    const idx = existingProjects.value.findIndex(
      p => p.usr_project_id === payload.usr_project_id
    );

    if (idx !== -1) {
      existingProjects.value[idx] = {
        ...existingProjects.value[idx],
        title: payload.title,
        start_date: payload.start_date,
        end_date: payload.end_date,
        project_status: payload.project_status,
        reference: payload.reference,

        funding_agency: payload.funding_agency_id ? row.funding_agency : null,
        other_funding_agency: payload.funding_agency_id ? null : payload.other_funding_agency,

        proponent_role: updatedRole || existingProjects.value[idx].proponent_role,
      };
    }

    editingRowIndex.value = null;

    Swal.fire({
      icon: 'success',
      title: 'Updated!',
      text: 'Project updated successfully.',
      confirmButtonColor: '#10B981',
    });
  } catch (err) {
    console.error(err);
    Swal.fire('Error', 'Failed to save changes.', 'error');
  }
};

const editingRowIndex= ref(null);
const editableProjects = ref([]);
const updateProposal = (index) => {
  if (editingRowIndex.value === index) {
    editingRowIndex.value = null; // cancel
    return;
  }

  editingRowIndex.value = index;

  editableProjects.value = existingProjects.value.map((proj) => ({
    usr_project_id: proj.usr_project_id,

    // ✅ make all editable
    title: proj.title ?? '',
    start_date: (proj.start_date ?? '').toString().slice(0, 10), // date input needs YYYY-MM-DD
    end_date: (proj.end_date ?? '').toString().slice(0, 10),
    project_status: String(proj.project_status ?? ''),

    // funding agency
    funding_agency: proj.funding_agency ?? null,         // object from your list if exists
    other_funding_agency: proj.other_funding_agency ?? '',

    // role
    proponent_role_id: proj.proponent_role?.role_id ?? null,

    // reference
    reference: proj.reference ?? '',
  }));
};


defineProps({
  mustVerifyEmail: Boolean,
  status: String,
});

const userDetails = usePage().props.userDetails;
const existingProjects = ref([]);

// keep in sync if the page props ever change (optional but safe)
watch(
  () => usePage().props.userDetails?.user_projects,
  (projects) => {
    existingProjects.value = (projects || []).map(p => ({ ...p }));
  },
  { immediate: true }
);

const user = usePage().props.userDetails;
const isEditing = ref(false);
const areaAssignments = usePage().props.areaAssignments;

const agencies = ref([]);
const selectedAgency = ref(null);

const fetchAgencies = async () => {
  try {
    const res = await axios.get('/api/agencies'); 
    agencies.value = res.data;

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
        confirmButtonColor: '#10B981', 
      });
    },

    onError: (errors) => {
      console.error('Validation failed:', errors);
    },
  });
};

const imagePreview = ref(null)
const selectedImage = ref(null)

const handleFileUpload = (event) => {
  const file = event.target.files[0]
  if (file) {
    selectedImage.value = file
    const reader = new FileReader()
    reader.onload = (e) => {
      imagePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const submitProfileImage = async () => {
  const formData = new FormData()
  formData.append('image', selectedImage.value)

  try {
    await axios.post(route('profile.image.update'), formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })

    await Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Profile picture updated successfully.',
      confirmButtonColor: '#3085d6',
    })

    location.reload()
  } catch (error) {
    console.error('Error uploading image:', error.response?.data || error)

    await Swal.fire({
      icon: 'error',
      title: 'Upload Failed',
      text: error.response?.data?.message || 'Unknown error occurred.',
      confirmButtonColor: '#d33',
    })
  }
}


const educationList = ref([])
const editEducation = (edu) => {
  edu.isEditing = true
}

onMounted(() => {
  // Initialize from backend if needed
  educationList.value = userDetails.user_educations.map(e => ({ ...e,  isEditing: false, }))

})

const addEducation = () => {
  educationList.value.push({
    level: '',
    school: '',
    degree: '',
    year_graduated: '',
    awards: '',
    isEditing: true,
  })
}

const saveEducation = async (edu) => {
  const isNew = !edu.usr_edu_id

  try {
    const response = isNew
      ? await axios.post(route('educations.store'), edu)
      : await axios.put(route('educations.update', { id: edu.usr_edu_id }), edu)

    if (isNew) {
      Object.assign(edu, response.data) // set returned usr_edu_id etc
    }
    edu.isEditing = false
    Swal.fire({
      icon: 'success',
      title: 'Saved',
      text: isNew ? 'New education added' : 'Education updated',
    })
  } catch (err) {
    console.error(err)
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Something went wrong while saving.',
    })
  }
}

const removeEducation = async (index, edu) => {
  if (edu.usr_edu_id) {
    const confirmed = await Swal.fire({
      icon: 'warning',
      title: 'Confirm Deletion',
      text: 'Are you sure you want to delete this entry?',
      showCancelButton: true,
      confirmButtonColor: '#e3342f',
      confirmButtonText: 'Yes, delete it!',
    })

    if (!confirmed.isConfirmed) return

    try {
      await axios.delete(route('educations.destroy', { id: edu.usr_edu_id }))
      Swal.fire('Deleted!', '', 'success')
    } catch (err) {
      console.error(err)
      Swal.fire('Error!', 'Failed to delete entry.', 'error')
      return
    }
  }

  educationList.value.splice(index, 1)
}

    const validateYear = (event, edu) => {
        const value = event.target.value;
        if (value.length > 4) {
            event.target.value = value.slice(0, 4);
        }
        edu.year_graduated = event.target.value.slice(0, 4);
    };

</script>

<template>
  <section class="px-6 py-4 mx-auto max-w-screen-2xl">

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
              <img
                :src="userDetails?.id ? route('profile.image', { user: userDetails.id }) : '/images/default-avatar.png'"
                alt="Profile Picture"
                class="w-32 h-32 object-cover rounded-full border mb-4"
              />              
              <!-- Image Preview -->
              <div v-if="imagePreview" class="mt-2">
                <img :src="imagePreview" alt="Preview" class="h-24 w-24 object-cover rounded border" />
              </div>

              <!-- Upload Button -->
              <button  type="button" class="mt-2 px-4 py-1 text-sm bg-blue-600 text-white rounded hover:bg-blue-700" @click="$refs.fileInput.click()">
                Update Profile Picture
              </button>

              <!-- Hidden File Input -->
              <input  ref="fileInput" type="file" class="hidden" @change="handleFileUpload" accept="image/*"/>

              <!-- Optional Save Button -->
              <button v-if="selectedImage" @click="submitProfileImage" class="mt-2 px-4 py-1 text-sm bg-green-600 text-white rounded hover:bg-green-700">
                Save New Picture
              </button>

              <div class="mt-2">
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
                          <option value="Regular">Regular</option>
                          <option value="S&T Fellow">S&T Fellow</option>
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
            <br>
            <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg space-y-4">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800 flex justify-between items-center">
                <span>Educational Background</span>
                <div class="flex space-x-1">
                  <AddnewButton @click="addEducation"> New Education </AddnewButton>
                </div>              
              </div>

              <div class="grid grid-cols-6 gap-4 font-semibold bg-gray-100 p-2 rounded">
                <div>Level <span class="text-red-500">*</span></div>
                <div>Name of School <span class="text-red-500">*</span></div>
                <div>Degree/Course <span class="text-red-500">*</span></div>
                <div>Year Graduated <span class="text-red-500">*</span></div>
                <div>Academic Honor(s) Received</div>
                <div>Action</div>
              </div>

              <div v-for="(edu, index) in educationList" :key="index" class="grid grid-cols-6 gap-4 items-center p-2 border-b" >
                <select v-model="edu.level" class="border p-2" :disabled="!edu.isEditing" >
                  <option disabled value="">Select Level</option>
                  <option value="College">College</option>
                  <option value="Post Baccalaureate">Post Baccalaureate</option>
                  <option value="Master's Degree">Master's Degree</option>
                  <option value="Doctorate">Doctorate</option>
                </select>
                <input type="text" v-model="edu.school" class="border p-2"  :readonly="!edu.isEditing" placeholder="Name of School" />
                <input type="text" v-model="edu.degree" class="border p-2"  :readonly="!edu.isEditing"  placeholder="Degree/Course" />
                <input type="number" v-model="edu.year_graduated" class="border p-2"  :readonly="!edu.isEditing" placeholder="Year" :max="9999" :min="1000" @input="validateYear($event, edu)" />
                <input type="text" v-model="edu.awards" class="border p-2"  :readonly="!edu.isEditing" placeholder="Honors" />
                <div class="flex space-x-2">
                  <template v-if="edu.isEditing">
                    <button @click="saveEducation(edu)" class="text-green-600 font-semibold hover:underline"> <CheckIcon class="w-5 h-5" /></button>
                    <button @click="removeEducation(index, edu)" class="text-red-500 hover:text-red-700"> <TrashIcon class="w-5 h-5" /></button>
                  </template>
                  <template v-else>
                    <button @click="editEducation(edu)" class="text-blue-600 font-semibold hover:underline" title="Edit Education"><PencilIcon class="w-5 h-5" /></button>
                    <button @click="removeEducation(index, edu)" class="text-red-500 hover:text-red-700" title="Delete Education"> <TrashIcon class="w-5 h-5" /></button>
                  </template>
                </div>
              </div>
            </div>



            <!-- Projects -->
            <section class="border">
              <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800 flex justify-between items-center">
                <span>Programs/Projects involved</span>
                <div class="flex space-x-1">
                  <AddnewButton @click="addProposal"> New Projects </AddnewButton>
                </div>              
              </div>

              <!-- Existing Projects -->
              <table class="text-sm border-t border-gray-300">
                <thead class="w-full bg-gray-100 font-semibold">
                  <tr>
                    <th class="px-4 py-2">Program/Project Title</th>
                    <th class="px-4 py-2">Implementation Period</th>
                    <th class="px-4 py-2">Funding Agency</th>
                    <th class="px-4 py-2">Project Status</th>
                    <th class="px-4 py-2">Role</th>
                    <th class="px-4 py-2">Reference/Link of Publication</th>
                    <th class="px-4 py-2">Actions</th>                    
                  </tr>
                </thead>
                <tbody>
                <tr v-for="(proj, i) in existingProjects" :key="proj.usr_project_id">
                  <!-- Title -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i">
                      <input v-model="editableProjects[i].title" class="border p-1 rounded w-full text-sm" />
                    </div>
                    <div v-else>{{ proj.title }}</div>
                  </td>

                  <!-- Period -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i" class="flex gap-2">
                      <input type="date" v-model="editableProjects[i].start_date" class="border p-1 rounded text-sm" />
                      <input type="date" v-model="editableProjects[i].end_date" class="border p-1 rounded text-sm" />
                    </div>
                    <div v-else>
                      {{ (proj.start_date || '').toString().slice(0,10) }} - {{ (proj.end_date || '').toString().slice(0,10) }}
                    </div>
                  </td>

                  <!-- Funding Agency -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i" class="space-y-2">
                      <Multiselect
                        v-model="editableProjects[i].funding_agency"
                        :options="agencies"
                        :searchable="true"
                        label="title"
                        track-by="agency_id"
                        placeholder="Select Funding Agency"
                        class="w-full"
                      />
                      <!-- if no selected agency, allow "other" -->
                      <input
                        v-if="!editableProjects[i].funding_agency"
                        v-model="editableProjects[i].other_funding_agency"
                        type="text"
                        class="border p-1 rounded w-full text-sm"
                        placeholder="Other funding agency (optional)"
                      />
                    </div>
                    <div v-else>
                      {{ proj.funding_agency?.title || proj.other_funding_agency || '—' }}
                    </div>
                  </td>

                  <!-- Project Status -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i">
                      <select v-model="editableProjects[i].project_status" class="border p-1 rounded text-sm">
                        <option value="22">Completed</option>
                        <option value="17">Ongoing</option>
                      </select>
                    </div>
                    <div v-else>
                      {{ Number(proj.project_status) === 22 ? 'Completed' : 'Ongoing' }}
                    </div>
                  </td>

                  <!-- Role -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i">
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

                  <!-- Reference -->
                  <td class="px-4 py-2">
                    <div v-if="editingRowIndex === i">
                      <input v-model="editableProjects[i].reference" class="border p-1 rounded w-full text-sm" />
                    </div>
                    <div v-else>{{ proj.reference || '—' }}</div>
                  </td>

                  <!-- Actions -->
                  <td class="px-4 py-2 flex items-center space-x-2">
                    <button @click="updateProposal(i)" class="text-blue-600 hover:text-blue-800"
                            :title="editingRowIndex === i ? 'Cancel Edit' : 'Edit'">
                      <component :is="editingRowIndex === i ? XMarkIcon : PencilIcon" class="w-5 h-5" />
                    </button>

                    <button v-if="editingRowIndex === i" @click="saveProjectUpdates(i)"
                            class="text-green-600 hover:text-green-800" title="Save Changes">
                      <CheckIcon class="w-5 h-5" />
                    </button>

                    <button @click="removeExistingProject(proj.usr_project_id)"
                            class="text-red-500 hover:text-red-700" title="Delete Project">
                      <TrashIcon class="w-5 h-5" />
                    </button>
                  </td>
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
                    <button v-if="proposalList.length" @click="saveProposals" class="text-green-600 hover:text-green-800" title="Save Changes">
                      <CheckIcon class="w-5 h-5" />
                    </button>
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
