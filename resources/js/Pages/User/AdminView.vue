<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import axios from 'axios'
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue' // 🆕 your button component


const props = defineProps({
  type: String,
  submissions: Object
})

const search = ref('')
const sortBy = ref('date_submitted')
const sortDir = ref('desc')
const page = ref(1)
const limit = ref(10)
const isLoading = ref(false)
const submissionLists = ref([])
const pagination = ref({})

const statusLabel = computed(() =>
  props.type?.toUpperCase().replace(/-/g, ' ') || 'All Submissions'
)

onMounted(() => {
  if (props.submissions?.data) {
    submissionLists.value = props.submissions.data
    pagination.value = {
      total: props.submissions.total,
      from: props.submissions.from,
      to: props.submissions.to,
      last_page: props.submissions.last_page,
    }
  }
})

const fetchSubmissions = async () => {
  isLoading.value = true
  try {
    const response = await axios.get('/admin/proposals/view', {
      params: {
        type: props.type,
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        page: page.value,
        perPage: limit.value,
      }
    })
    submissionLists.value = response.data.data
    pagination.value = {
      total: response.data.total,
      from: response.data.from,
      to: response.data.to,
      last_page: response.data.last_page,
    }
  } catch (err) {
    console.error('[AdminView.vue] Failed to fetch proposals:', err)
  } finally {
    isLoading.value = false
  }
}

watch([search, sortBy, sortDir, page, limit], fetchSubmissions, { immediate: true })

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = column
    sortDir.value = 'asc'
  }
}

// --- Added checkbox selection and council forwarding logic ---
const userRoleIds = computed(() => props.auth?.user?.roles?.map(r => r.role_id) || []) // 🆕
const canForwardToCouncil = computed(() => userRoleIds.value.some(id => [1, 3].includes(id))) // 🆕

const selectedIds = ref([])
const selectAll = ref(false)
const showCouncilModal = ref(false)
const selectedCouncil = ref(null)
const forwardRemarks = ref('')
const currentConceptId = ref(null)
const loading = ref(false)

const openCouncilModal = (concept_id) => {
  currentConceptId.value = concept_id
  selectedCouncil.value = null
  forwardRemarks.value = ''
  showCouncilModal.value = true
}

function toggleSelectAll() {
  if (selectAll.value) {
    selectedIds.value = submissionLists.value.map(
      (p) => p.submission_id ?? p.concept_id
    )
  } else {
    selectedIds.value = []
  }
}



async function getCouncilToken(code) {
  const { data } = await axios.get(`/councils/${code}/oauth-token`)
  if (!data?.ok) throw new Error(data?.message || 'Token request failed.')
  return data
}

const forward = async () => {
  if (!selectedCouncil.value) {
    Swal.fire('Missing Council', 'Please select a council.', 'warning')
    return
  }
  if (!forwardRemarks.value.trim()) {
    Swal.fire('Missing Remarks', 'Please enter your remarks.', 'warning')
    return
  }
  if (!selectedIds.value.length) {
    Swal.fire('Missing Proposal', 'Please select at least one proposal to forward.', 'warning')
    return
  }

  loading.value = true
  try {
    const tokenInfo = await getCouncilToken(selectedCouncil.value)
    console.log('TOKEN OK:', JSON.stringify(tokenInfo, null, 2))

    const { data } = await axios.post('/forward-proposal', {
      council: selectedCouncil.value,
      concept_ids: selectedIds.value, // 👈 array
      remarks: forwardRemarks.value,
      debug: true,
    })

    if (data?.debug) {
      console.log('DEBUG forward:', JSON.stringify(data, null, 2))
      Swal.fire('Debug Mode', 'Check the console for token/endpoints/payload.', 'info')
    } else if (data?.ok) {
      Swal.fire('Success', 'Forwarded successfully.', 'success')
      await fetchSubmissions()
    } else {
      Swal.fire('Error', data?.message || 'Forwarding failed.', 'error')
    }
  } catch (err) {
    console.error(err)
    Swal.fire('Request Failed', err.response?.data?.message || err.message || 'Something went wrong.', 'error')
  } finally {
    loading.value = false
    showCouncilModal.value = false
  }
}

</script>
<template>
  <Head :title="`Submissions: ${statusLabel}`" />

  <div class="w-full px-6"><br /><br />
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ statusLabel }}</h2>

    <!-- 💠 Forward to Council Button -->
    <div class="mb-4 flex justify-between items-center gap-4">
      <div class="flex gap-2">
        <ForwardProposalButton @click="showCouncilModal = true">
          FORWARD TO COUNCIL
        </ForwardProposalButton>
      </div>
      <div class="flex gap-4 w-full justify-end">
        <input v-model="search" type="text" placeholder="Search by Proposal Title..." class="border border-gray-300 rounded px-4 py-2 w-full max-w-md" />
        <select v-model="limit" class="border border-gray-300 rounded px-5 py-2">
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>
      </div>
    </div>

    <div v-if="isLoading" class="text-gray-500">Loading submissions...</div>

    <table class="min-w-full bg-white shadow rounded">
      <thead>
        <tr class="bg-blue-200 text-left text-lg uppercase text-black-600">
          <th class="px-4 py-3">
            <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" />
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('proposal_code')">Proposal Code</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('public_title')">Project Title</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('program_title')">Program Title</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('implementing_agency')">Implementing Agency</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('project_leader')">Proposal Leader</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('cfp')">Call for Proposal</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('date_submitted')">Date Submitted</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('current_status')">Current Status</th>
          <th class="px-4 py-3">Action</th>
        </tr>
      </thead>

      <tbody>
        <tr
          v-for="submission in submissionLists"
          :key="submission.submission_id"
          class="border-t"
        >
          <!-- Checkbox -->
          <td class="px-4 py-2">
            <input type="checkbox" v-model="selectedIds" :value="submission.submission_id ?? submission.concept_id" />
          </td>

          <!-- Proposal Code -->
          <td class="px-4 py-2 text-lg">{{ submission.proposal_code ?? '-' }}</td>

        <!-- 🧩 PROJECT TITLE -->
        <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
          <template v-if="[2, 4, 6].includes(submission.proposal_type)">
            <Link
              :href="submission.submission_id
                ? `/submissions/${submission.submission_id}/view`
                : `/concept/${submission.concept_id}/view`"
            >
              {{ submission.project_title ?? '-' }}
            </Link>
          </template>
          <span v-else>-</span>
        </td>

        <!-- 🧩 PROGRAM TITLE -->
        <td class="px-4 py-2 text-blue-600 hover:underline text-lg">
          <!-- For Program -->
          <template v-if="[1, 3, 5].includes(submission.proposal_type)">
            <Link
              :href="submission.submission_id
                ? `/submissions/${submission.submission_id}/view`
                : `/concept/${submission.concept_id}/view`"
            >
              {{ submission.project_title ?? '-' }}
            </Link>
          </template>

          <!-- For Component Project -->
          <template v-else-if="submission.program_title">
            <Link
              :href="submission.reference_id
                ? `/submissions/${submission.reference_id}/view`
                : `/concept/${submission.reference_id}/view`"
            >
              {{ submission.program_title }}
            </Link>
          </template>

          <!-- Otherwise -->
          <span v-else>-</span>
        </td>


          <!-- Implementing Agency -->
          <td class="px-4 py-2 text-lg">
            {{ submission.implementing_agency_title ?? '-' }}
          </td>

          <!-- Proposal Leader -->
          <td class="px-4 py-2 leading-tight whitespace-normal text-lg">
            <!-- If Program -->
            <template v-if="[1,3,5].includes(submission.proposal_type)">
              <strong>Program Leader:</strong>
              {{ submission.submitter_name ?? '-' }}
            </template>

            <!-- If Component Project -->
            <template v-else-if="[2,4,6].includes(submission.proposal_type)">
              <div>
                <strong>Program Leader:</strong>
                {{ submission.program_leader_name ?? '-' }}
              </div>
              <div>
                <strong>Project Leader:</strong>
                {{ submission.submitter_name ?? '-' }}
              </div>
            </template>

            <!-- Otherwise (Standalone) -->
            <template v-else>
              <strong>Project Leader:</strong>
              {{ submission.submitter_name ?? '-' }}
            </template>
          </td>

          <!-- Call for Proposal -->
          <td class="px-4 py-2 text-lg">
            {{ submission.call_proposal_title ?? '-' }}
          </td>

          <!-- Date Submitted -->
          <td class="px-4 py-2 text-lg">
            {{ submission.date_submitted ?? '-' }}
          </td>

          <!-- Current Status -->
          <td class="px-4 py-2 text-lg">
            {{ submission.current_status_title ?? '-' }}
          </td>
          <!-- Action -->
          <td class="px-4 py-2 text-lg">
           <Link :href="submission.submission_id ? `/submissions/${submission.submission_id}/view` : `/concept/${submission.concept_id}/view`" class="text-blue-600 hover:underline">
            View
          </Link>

          </td>
        </tr>
      </tbody>
    </table>



    <!-- Pagination -->
    <div class="mt-4 flex justify-between items-center text-lg text-red-600">
      <span v-if="pagination.total > 0">
        Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}
      </span>
      <span v-else>No submissions found.</span>

      <div class="flex gap-2">
        <button :disabled="page <= 1" @click="page--" class="bg-red-600 text-white px-4 py-1 px-3 py-1 border rounded hover:bg-gray-100">
          Prev
        </button>
        <button :disabled="page >= pagination.last_page" @click="page++" class="bg-blue-600 text-white px-4 py-1 px-3 py-1 border rounded hover:bg-gray-100">
          Next
        </button>
      </div>
    </div>

    <!-- 🆕 COUNCIL MODAL -->
    <div v-if="showCouncilModal" class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
        <h3 class="text-lg font-semibold mb-4">Select Council to Forward</h3>
        <ul class="space-y-3 mb-4">
          <li v-for="council in ['NRCP', 'PCAARRD', 'PCIEERD', 'PCHRD']" :key="council">
            <button
              @click="selectedCouncil = council"
              :class="[
                'w-full text-left px-4 py-2 border rounded',
                selectedCouncil === council ? 'bg-blue-100 border-blue-500 font-bold' : 'hover:bg-blue-50'
              ]"
            >{{ council }}</button>
          </li>
        </ul>
        <div v-if="selectedCouncil" class="mb-4">
          <label for="forwardRemarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks</label>
          <textarea id="forwardRemarks" v-model="forwardRemarks"
            class="w-full border border-gray-300 rounded px-3 py-2 text-sm resize-none focus:outline-none focus:ring-1 focus:ring-blue-400"
            rows="3"
            placeholder="Enter remarks for forwarding...">
          </textarea>
        </div>
        <div class="flex justify-between items-center mt-4">
          <button @click="showCouncilModal = false" class="text-sm text-gray-600 hover:underline">Cancel</button>
          <button
            v-if="selectedCouncil"
            @click="forward"
            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm"
            :disabled="loading">
            {{ loading ? 'Submitting...' : 'Submit' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

