<script setup>
import { ref, onMounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Multiselect from 'vue-multiselect';
import 'vue-multiselect/dist/vue-multiselect.min.css';
import Swal from 'sweetalert2';
import axios from 'axios';

const props = defineProps({ user: Object });
const emit = defineEmits(['close']);
const userData = props.user.user_data || {};
const agencies = ref([]);
const pmpriority_areas = ref([]);
const selectedAgency = ref(null);
const isEditingInfo = ref(false);
const isEditingAff = ref(false);
const isEditingPass = ref(false);

const form = useForm({
  title_id: userData.title_id || '',
  first_name: userData.first_name || '',
  middle_name: userData.middle_name || '',
  last_name: userData.last_name || '',
  email: props.user.email || '',
  username: props.user.username || '',
  password: '',
  password_confirmation: '',
  landline: userData.landline || '',
  mobile: userData.mobile || '',
  nrcp_member: userData.nrcp_member || '',
  institution_id: userData.institution_id || '',
  institution_other: userData.institution_other || '',
  address: userData.address || '',
  designation: userData.designation || '',
  employment_status: userData.employment_status || '',
  area_assignment_ids: userData.area_assignment_ids || [],
  expertise: userData.expertise || '',
});

const fetchAgencies = async () => {
  try {
    const res = await axios.get('/api/agencies');
    agencies.value = res.data;
    selectedAgency.value = agencies.value.find(
      a => String(a.agency_id) === String(form.institution_id)
    ) || null;
  } catch (err) {
    console.error('Error loading agencies:', err);
  }
};

const fetchPMPriorityAreas = async () => {
  try {
    const res = await axios.get('/api/fetchPMpriority');
    pmpriority_areas.value = res.data;
  } catch (error) {
    console.error('Error fetching PM Priority Areas:', error);
  }
};

const onAgencySelected = (agency) => {
  form.institution_id = agency?.agency_id || '';
  selectedAgency.value = agency;
};

const submitUpdate = async () => {
  const payload = {
    ...form,
    area_assignment_ids: form.area_assignment_ids.map(a => a.pa_id || a),
    }
    try {
    const res = await axios.put(`/admin/users/${props.user.id}/update-info`, payload);
        Swal.fire('Success', 'User information updated.', 'success')
        emit('updated')
        emit('close')
    } catch (err) {
        console.error(err)
        Swal.fire('Error', 'Failed to update.', 'error')
    }
}

onMounted(() => {
  fetchAgencies();
  fetchPMPriorityAreas();
});

const titleOptions = {
  1: 'Mr.',
  2: 'Dr.',
  3: 'Ms.',
  4: 'Mrs.',
  6: 'Director',
  7: 'Engr.',
  11: 'Prof.',
  12: 'President',
  13: 'Dean',
  20: 'Ar.',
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

</script>


<style scoped>
.input {
  @apply border p-2 rounded w-full text-sm;
}
</style>
<template>
  <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center overflow-y-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 w-[90vw] max-w-[1200px] max-h-[90vh] overflow-y-auto relative space-y-6">
      <button @click="$emit('close')" class="absolute top-3 right-3 text-gray-600 hover:text-black">
        <font-awesome-icon  icon="times"/> 
      </button>
      <!-- Profile Header -->
        <div class="text-center">
            <img :src="route('profile.image', props.user.user_data?.image)" alt="Profile Picture" class="block mx-auto  w-32 h-32 object-cover rounded-full border mb-4"/>
                <div class="mt-2">
                    DOST Researcher ID: {{ props.user.user_data?.dost_researcher_id }}<br />
                    Date of Registration:
                    {{ new Date(props.user.created_at).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                </div>
        </div>
        <!-- Basic Personal Info -->
        <div class="border rounded-md">
            <div class="bg-blue-100 px-4 py-2 flex justify-between items-center">
                <span class="font-semibold text-sm">Basic Personal Information</span>
                <button @click="isEditingInfo = !isEditingInfo" class="text-xs text-blue-600 underline">
                {{ isEditingInfo ? 'Done' : 'Edit' }}
                </button>
            </div>
            <div class="grid grid-cols-1 gap-2 p-4 text-sm">
                <!-- Title -->
                <div>
                    <strong>Title</strong>
                    <div v-if="!isEditingInfo">{{ titleOptions[form.title_id] || '—' }}</div>
                    <div v-else>
                        <select v-model="form.title_id" class="input">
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
                </div>

                <!-- First Name -->
                <div>
                    <strong>First Name</strong>
                    <div v-if="!isEditingInfo">{{ form.first_name || '—' }}</div>
                    <div v-else><input v-model="form.first_name" class="input" type="text" /></div>
                </div>

                <!-- Middle Name -->
                <div>
                    <strong>Middle Name</strong>
                    <div v-if="!isEditingInfo">{{ form.middle_name || '—' }}</div>
                    <div v-else><input v-model="form.middle_name" class="input" type="text" /></div>
                </div>

                <!-- Last Name -->
                <div>
                    <strong>Last Name</strong>
                    <div v-if="!isEditingInfo">{{ form.last_name || '—' }}</div>
                    <div v-else><input v-model="form.last_name" class="input" type="text" /></div>
                </div>

                <!-- Sex -->
                <div>
                    <strong>Sex</strong>
                    <div>{{ userData?.gender === 1 ? 'Male' : 'Female' }}</div>
                </div>

                <!-- Email -->
                <div>
                    <strong>Email</strong>
                    <div v-if="!isEditingInfo">{{ form.email || '—' }}</div>
                    <div v-else><input v-model="form.email" type="email" class="input" /></div>
                </div>

                <!-- Landline -->
                <div>
                    <strong>Telephone number (landline)</strong>
                    <div v-if="!isEditingInfo">{{ form.landline || '—' }}</div>
                    <div v-else><input v-model="form.landline" class="input" /></div>
                </div>

                <!-- Mobile -->
                <div>
                    <strong>Mobile number (+63)</strong>
                    <div v-if="!isEditingInfo">{{ form.mobile || '—' }}</div>
                    <div v-else><input v-model="form.mobile" class="input" /></div>
                </div>

                <!-- NRCP Member -->
                <div>
                    <strong>NRCP Member</strong>
                    <div v-if="!isEditingInfo">
                        {{ form.nrcp_member === '0' ? 'Yes' : 'No' }}
                    </div>
                    <div v-else>
                        <select v-model="form.nrcp_member" class="input">
                        <option value="0">Yes</option>
                        <option value="1">No</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <!-- Affiliation Section -->
        <div class="border rounded-md">
            <div class="bg-blue-100 px-4 py-2 font-semibold text-sm flex justify-between items-center">
                <span>Affiliation</span>
                <button @click="isEditingAff = !isEditingAff" class="text-xs text-blue-600 underline"> {{ isEditingAff ? 'Done' : 'Edit' }} </button>
            </div>
            <div class="grid grid-cols-2 gap-4 p-4 text-sm">
                <!-- Primary Institution -->
                <div>
                    <strong>Primary Institution</strong>
                    <div v-if="!isEditingAff">{{ selectedAgency?.title || '—' }}</div>
                    <div v-else>
                        <Multiselect v-model="selectedAgency" :options="agencies" :searchable="true" label="title" track-by="agency_id" placeholder="Select Institution" class="w-full" @update:modelValue="onAgencySelected"/>
                    </div>
                    <div v-if="form.institution_id === 4386">
                        <label for="institution_other" class="text-xs">Other Agency <span class="text-red-500">*</span></label>
                        <input v-model="form.institution_other" type="text" class="input mt-1" />
                    </div>
                </div>

                <!-- Address -->
                <div>
                    <strong>Address</strong>
                    <div v-if="!isEditingAff">{{ form.address || '—' }}</div>
                    <div v-else><input v-model="form.address" type="text" class="input" /></div>
                </div>

                <!-- Designation -->
                <div>
                    <strong>Designation</strong>
                    <div v-if="!isEditingAff">{{ form.designation || '—' }}</div>
                    <div v-else><input v-model="form.designation" type="text" class="input" /></div>
                </div>

                <!-- Employment Status -->
                <div>
                    <strong>Employment Status</strong>
                    <div v-if="!isEditingAff">{{ form.employment_status || '—' }}</div>
                    <div v-else>
                        <select v-model="form.employment_status" class="input">
                        <option value="">Select Status</option>
                        <option value="Permanent">Permanent</option>
                        <option value="Contract of Service">Contract of Service</option>
                        </select>
                    </div>
                </div>

                <!-- Area of Assignment -->
                <div>
                    <strong>Area of Assignment</strong>
                    <div v-if="!isEditingAff">
                        {{ form.area_assignment_ids?.map(a => a.title).join(', ') || '—' }}
                    </div>
                    <div v-else>
                        <Multiselect v-model="form.area_assignment_ids" :options="pmpriority_areas" :multiple="true" :searchable="true" label="title" track-by="pa_id" placeholder="Select Area of Assignment" class="w-full"/>
                    </div>
                </div>

                <!-- Expertise -->
                <div>
                    <strong>Expertise/Specialization</strong>
                    <div v-if="!isEditingAff">{{ form.expertise || '—' }}</div>
                    <div v-else>
                        <textarea v-model="form.expertise" rows="2" class="input"></textarea>
                    </div>
                </div>
            </div>
        </div>
        <!-- Account Section -->
        <div class="border rounded-md">
            <div class="bg-blue-100 px-4 py-2 font-semibold text-sm flex justify-between items-center">
                <span>Accounts</span>
                <button @click="isEditingPass = !isEditingPass" class="text-xs text-blue-600 underline"> {{ isEditingPass ? 'Done' : 'Edit' }} </button>
            </div>
            <div class="grid grid-cols-1 gap-2 p-4 text-sm">

                <strong>Username</strong>
                <div v-if="!isEditingPass">{{ form.username || '—' }}</div>
                <div v-else>
                    <input v-model="form.username" type="text" class="input" />
                </div>
                <div>
                    <strong>Password</strong>
                    <div v-if="!isEditingPass">••••••••</div>
                    <div v-else>
                        <input v-model="form.password" type="password" class="input" placeholder="Leave blank to keep current password" />
                    </div>
                </div>
                <div>
                    <strong>Confirm Password</strong>
                    <div v-if="!isEditingPass">••••••••</div>
                    <div v-else>
                        <input v-model="form.password_confirmation" type="password" class="input" />
                    </div>
                </div>
            </div>
        </div>

      <!-- Action Buttons -->
      <div class="flex justify-end gap-2">
        <button @click="submitUpdate" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 text-sm">Save Changes</button>
        <button @click="$emit('close')" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400 text-sm">Cancel</button>
      </div>
    </div>
  </div>
</template>