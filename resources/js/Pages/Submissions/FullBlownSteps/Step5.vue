<script setup>
  import { ref, watch, onMounted, computed } from 'vue'
  import { storeToRefs } from 'pinia'
  import { useProposalFormStore } from '@/stores/proposalFormStore'
  import AddnewButton from '@/Components/AddnewButton.vue'
  import Multiselect from 'vue-multiselect'
  import axios from 'axios' 
  import Swal from 'sweetalert2'


  // ----- Store Setup -----
  const proposalFormStore = useProposalFormStore()
  const { selectedConcept, libraries } = storeToRefs(proposalFormStore)

  const emit = defineEmits(['next', 'prev'])

  const conceptId = computed(() => proposalFormStore.formData?.step1?.concept_proposal ?? null)
  const agencies = computed(() => libraries.value.agencies || [])
  const leaderLabel = computed(() => {
  const type = selectedConcept.value?.concept?.proposal_type
    return [1, 3, 5].includes(type) ? 'Program Leader' : 'Project Leader'
  })

  const teamMembers = ref([])

  // ----- Modal -----
  const showAddTeamModal = ref(false)

  // ----- Titles fetched directly -----
  const titles = ref([]) 
  const proponentRoles = ref([])

  onMounted(async () => {
    const submissionId = proposalFormStore.submissionId
    console.log('[S5] submissionId:', submissionId)

    if (submissionId) {
      await fetchTeamMembers()
    }
    try {
      const { data } = await axios.get('/proponent_roles')
      proponentRoles.value = data
      console.log('Fetched roles:', JSON.parse(JSON.stringify(proponentRoles.value)))

    } catch (error) {
      console.error('Failed to fetch roles:', error)
    }
  })


  // ----- Team Member (From main user data) -----
  const teamMember = computed(() => {
    const info = selectedConcept.value?.userInfo
    const userData = selectedConcept.value?.concept?.user?.user_data
    return {
      name: selectedConcept.value?.concept?.user?.name,
      email: info?.email,
      phone: info?.phone,
      position: info?.position || userData?.designation,
      institution: info?.institution || userData?.institution?.title,
      expertise: userData?.expertise || '—',
      role: leaderLabel.value,
    }
  })

  // ----- Team Form -----
  const teamForm = ref({
    dost_id: '',
    title: '',
    first_name: '',
    middle_name: '',
    last_name: '',
    suffix_name: '',
    sex: '',
    expertise: '',
    email: '',
    landline: '',
    mobile: '',
    institution_id: '',
    institution_other: '',
    role: '',
  })

  // ----- Lifecycle -----
  onMounted(async () => {
    try {
      const { data } = await axios.get('/api/titles')
      titles.value = data
      console.log('Fetched titles:', titles.value)
    } catch (error) {
      console.error('Failed to fetch titles:', error)
    }

    console.log('[S5] conceptId from step1:', conceptId.value)

    if (conceptId.value) {
      await proposalFormStore.fetchEndorsedConcepts()
      proposalFormStore.chooseConceptById(conceptId.value)
      await fetchTeamMembers()
      console.log('[S5] selectedConcept after fetch:', proposalFormStore.selectedConcept)

      if (teamMember.value) {
        console.log('[S5] Team Member:', teamMember.value)
      } else {
        console.warn('[S5] No team member found')
      }
    } else {
      console.warn('[S5] No conceptId found in step1')
    }
  })

  watch(selectedConcept, (v) => {
    if (v) {
      console.log('[S5] selectedConcept changed:', v)
    }
  }, { immediate: true })

  // ----- Helpers -----
  function closeModal() {
    showAddTeamModal.value = false
  }

  function handleNext() {
    emit('next')
  }
  function handlePrev() {
    emit('prev')
  }

  async function addTeamMember() {
    if (
      !teamForm.value.first_name ||
      !teamForm.value.last_name ||
      !teamForm.value.email ||
      !teamForm.value.role ||
      !teamForm.value.title ||
      !teamForm.value.sex
    ) {
      alert('Please fill in all required fields.')
      return
    }

    const submission_id = proposalFormStore.submissionId

    if (!submission_id) {
      alert('Submission ID is missing. Please go back to Step 1.')
      return
    }

    const payload = {
      submission_id,
      first_name: teamForm.value.first_name,
      middle_name: teamForm.value.middle_name,
      last_name: teamForm.value.last_name,
      suffix_name: teamForm.value.suffix_name,
      gender: teamForm.value.sex,
      expertise: teamForm.value.expertise,
      email: teamForm.value.email,
      landline: teamForm.value.landline,
      mobile: teamForm.value.mobile,
      institution_id: teamForm.value.institution_id?.agency_id ?? null,
      other_institution: teamForm.value.institution_other,
      role_id: teamForm.value.role?.role_id ?? null,
      title_id: teamForm.value.title?.value ?? null,
      researcher_id: teamForm.value.dost_id,
      proponent_id: teamForm.value.proponent_id ?? null,
    }
    const url = isEditing.value ? `/proponents/update/${editProponentId.value}` : '/proponents/save'
    try {
      const { data } = await axios.post(url, payload)
      Swal.fire({
      icon: 'success',
      title: 'Adding team members saved successfully!',
      confirmButtonColor: '#3085d6',
      confirmButtonText: 'OK',
      }).then(() => {
        closeModal()
        isEditing.value = false
        editProponentId.value = null
        fetchTeamMembers() 
      });
    } catch (error) {
      console.error('[S5] Failed to save proponent:', error.response?.data ?? error)
      alert('Failed to save team member.')
    }
  }

  // Fetch team members
  async function fetchTeamMembers() {
    try {
      const { data } = await axios.get(
        `/proponents/list/${proposalFormStore.submissionId}`,
        { params: { concept_id: proposalFormStore.formData?.step1?.concept_proposal } }
      )
      console.log('[S5] Raw fetched teamMembers:', data)
      teamMembers.value = data
    } catch (error) {
      console.error('[S5] Failed to fetch team members:', error)
    }
  }


  const isEditing = ref(false)
const editProponentId = ref(null)

// Edit team member
function editTeamMember(member) {
  isEditing.value = true
  editProponentId.value = member.proponent_id
  teamForm.value = {
    dost_id: member.researcher_id,
    title: titles.value.find(t => t.value === member.title_id) || '',
    first_name: member.first_name,
    middle_name: member.middle_name,
    last_name: member.last_name,
    suffix_name: member.suffix_name,
    sex: member.gender,
    expertise: member.expertise,
    email: member.email,
    landline: member.landline,
    mobile: member.mobile,
    institution_id: agencies.value.find(a => a.agency_id === member.institution_id) || '',
    institution_other: member.other_institution,
    role: proponentRoles.value.find(r => r.role_id === member.role_id) || '',
    proponent_id: member.proponent_id,
  }
  showAddTeamModal.value = true
}

// Delete team member
async function deleteTeamMember(proponentId) {
  const confirm = await Swal.fire({
    title: 'Are you sure?',
    text: 'This will permanently delete the team member.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  })

  if (confirm.isConfirmed) {
    try {
      await axios.delete(`/proponents/delete/${proponentId}`)
      await fetchTeamMembers()
      Swal.fire('Deleted!', 'Team member has been removed.', 'success')
    } catch (error) {
      console.error('[S5] Failed to delete proponent:', error)
      Swal.fire('Error', 'Failed to delete team member.', 'error')
    }
  }
}


</script>


<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 5: Team Members</h2>
    <hr class="mb-4" />

    <!-- Team Members Table -->
    <div>
      <div class="flex justify-between items-center mb-2">
        <span class="font-semibold text-blue-00">Added Team Members</span>
        <AddnewButton @click="showAddTeamModal = true">Add a New Project Team</AddnewButton>
      </div>

      <table class="w-full border shadow-md">
        <thead>
          <tr class="bg-blue-300 text-black-800 text-sm text-left">
            <th class="py-2 px-4">NAME</th>
            <th class="py-2 px-4">CONTACT DETAILS</th>
            <th class="py-2 px-4">EXPERTISE</th>
            <th class="py-2 px-4">ROLE</th>
            <th class="py-2 px-4">ACTION</th>
          </tr>
        </thead>
        <tbody>
          <!-- Main Team Member -->
          <tr v-if="teamMember" class="text-sm border-t">
            <td class="py-2 px-4">{{ teamMember.name }}</td>
            <td class="py-2 px-4">{{ teamMember.email }}</td>
            <td class="py-2 px-4">{{ teamMember.expertise }}</td>
            <td class="py-2 px-4">{{ teamMember.role }}</td>
            <td class="py-2 px-4 italic text-gray-400"></td>
          </tr>

          <!-- Additional Team Members -->
          <tr v-for="member in teamMembers" :key="member.proponent_id" class="text-sm border-t">
            <td class="py-2 px-4">
              {{ member.last_name }}, {{ member.first_name }} {{ member.middle_name }}
            </td>
            <td class="py-2 px-4">{{ member.email }}</td>
            <td class="py-2 px-4">{{ member.expertise }}</td>
            <td class="py-2 px-4">{{ member.role_title }}</td>
            <td class="py-2 px-4 flex gap-2">
              <button @click="editTeamMember(member)" class="text-blue-600 hover:underline">Edit</button>
              <button @click="deleteTeamMember(member.proponent_id)" class="text-red-600 hover:underline">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal -->
    <div v-if="showAddTeamModal" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50">
      <div class="bg-white p-6 rounded shadow-lg max-w-4xl w-full overflow-y-auto max-h-[90vh]">
        <h3 class="text-lg font-bold mb-4">Add Project Team</h3>

        <!-- Note -->
        <div class="bg-blue-100 p-3 text-sm rounded mb-4">
          <p class="font-bold">Note</p>
          <ul class="list-disc ml-5 text-xs">
            <li>Each field marked with an Asterisk (*) is required.</li>
            <li>Hover your mouse over field names to see definitions.</li>
            <li>DO NOT directly copy and paste images.</li>
          </ul>
        </div>

        <!-- Form Grid -->
        <div class="grid grid-cols-12 gap-4 text-sm">

          <label class="col-span-3 text-right pt-2">DOST Researcher ID:</label>
          <input v-model="teamForm.dost_id" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Title<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.title"
              :options="titles"
              label="title"
              track-by="value"
              placeholder="Select Title"
              class="w-full"
            />
          </div>

          <label class="col-span-3 text-right pt-2">First Name<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.first_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Middle Name:</label>
          <input v-model="teamForm.middle_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Last Name<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.last_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Suffix Name:</label>
          <input v-model="teamForm.suffix_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Sex<span class="text-red-500">*</span>:</label>
          <select v-model="teamForm.sex" class="col-span-9 form-select border rounded p-2">
            <option value="">Select Sex</option>
            <option value="1">Male</option>
            <option value="0">Female</option>
          </select>

          <label class="col-span-3 text-right pt-2">Expertise<span class="text-red-500">*</span>:</label>
          <textarea v-model="teamForm.expertise" class="col-span-9 form-textarea border rounded p-2"></textarea>

          <label class="col-span-3 text-right pt-2">Email Address<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.email" class="col-span-9 form-input border rounded p-2" type="email" />

          <label class="col-span-3 text-right pt-2">Landline:</label>
          <input v-model="teamForm.landline" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Mobile (+63):</label>
          <input
            v-model="teamForm.mobile"
            class="col-span-9 form-input border rounded p-2"
            type="tel"
            pattern="[0-9]{10}"
            maxlength="10"
            placeholder="9123456789"
          />

          <!-- Note Block -->
          <div class="col-span-12 bg-blue-100 text-xs p-3 rounded my-2">
            <strong>Note:</strong> If you are unable to find your Primary Institutional Affiliation, select "Other Agency" and type it manually.
          </div>

          <label class="col-span-3 text-right pt-2">Primary Institutional Affiliation<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.institution_id"
              :options="agencies"
              placeholder="Select Primary Institutional Affiliation"
              label="title"
              track-by="agency_id"
              class="w-full"
            />
          </div>

          <label class="col-span-3 text-right pt-2">Other Institutional Affiliation:</label>
          <input v-model="teamForm.institution_other" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Role<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.role"
              :options="proponentRoles"
              label="title"
              track-by="role_id"
              placeholder="Select Role"
              class="w-full"
            />
          </div>
        </div>

        <!-- Footer buttons -->
        <div class="flex justify-end space-x-2 mt-6">
          <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded">Cancel</button>
          <button @click="addTeamMember" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add Project Team</button>
        </div>
      </div>
    </div>


    <!-- Navigation Buttons -->
    <div class="mt-6 flex justify-between">
      <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
        ← Back
      </button>
      <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>
      <button type="submit" @click="handleNext" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">
        Next →
      </button>
    </div>
  </div>
</template>
