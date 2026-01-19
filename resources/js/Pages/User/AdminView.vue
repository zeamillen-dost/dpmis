<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import axios from 'axios'
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue' // 🆕 your button component
  import Swal from 'sweetalert2';


const props = defineProps({
  type: String,
  submissions: Object,
  auth: Object,
  errors: Object,
  impersonator_id: [String, Number, null],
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
const canDisapprove = computed(() => userRoleIds.value.some(id => [1, 3, 8].includes(id))) // 🆕

const selectedIds = ref([])
const selectAll = ref(false)

function toggleSelectAll() {
  if (selectAll.value) {
    selectedIds.value = displaySubmissions.value.map(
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


// COUNCIL MAP
const COUNCIL_MAP = {
  1: "NRCP",
  2: "PCAARRD",
  3: "PCIEERD",
  4: "PCHRD"
};

// AUTO FORWARD HANDLER
async function autoForwardSelected() {
  if (!selectedIds.value.length) {
    Swal.fire("No Selection", "Please select at least one proposal.", "warning");
    return;
  }

  Swal.fire({
    title: "Forwarding...",
    text: "Please wait while proposals are being forwarded.",
    allowOutsideClick: false,
    allowEscapeKey: false,
    didOpen: () => Swal.showLoading()
  });

  try {
    // LOOP THROUGH EACH SELECTED PROPOSAL
    for (const id of selectedIds.value) {
      const submission = submissionLists.value.find(
        s =>
          s.submission_id === id ||
          s.concept_id === id
      );

      if (!submission) continue;

      // GET CALL PROPOSAL AGENCY ID
      const agencyId =
        submission.call_proposal_agency_id ??
        submission.call_proposal?.agency_id ??
        null;

      if (!agencyId || !COUNCIL_MAP[agencyId]) {
        console.warn(`❌ Missing or invalid agency_id for concept_id ${id}`);
        continue;
      }

      const council = COUNCIL_MAP[agencyId];

      // OPTIONAL TOKEN PRECHECK
      await getCouncilToken(council);

      const payload = {
        council,
        concept_id: submission.concept_id ?? submission.submission_id,
        remarks: `Auto-forwarded via AdminView based on call proposal agency_id = ${agencyId}`,
        debug: false
      };

      console.log("📤 Sending payload:", payload);

      const { data } = await axios.post("/forward-proposal", payload);

      console.log("✔️ Response:", data);
    }

    Swal.close();
    Swal.fire(
      "Success",
      "Selected proposals were forwarded to their designated councils.",
      "success"
    );

    await fetchSubmissions();
  } catch (err) {
    Swal.close();
    console.error(err);
    Swal.fire(
      "Error",
      err.response?.data?.message || err.message,
      "error"
    );
  }
}

//Disapprove proposal
async function disapproveSelected() {
  if (!selectedIds.value.length) {
    Swal.fire(
      'No Selection',
      'Please select at least one proposal to disapprove.',
      'warning'
    )
    return
  }

  const confirm = await Swal.fire({
    title: 'Disapprove Proposal(s)?',
    text: 'This action will mark the selected proposal(s) as Disapproved.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626', // red-600
    confirmButtonText: 'Yes, Disapprove',
  })

  if (!confirm.isConfirmed) return

  try {
    Swal.fire({
      title: 'Processing...',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading(),
    })

    await axios.post('/admin/proposals/disapprove', {
      ids: selectedIds.value,
      status_id: 15,
    })

    Swal.fire(
      'Disapproved',
      'Selected proposal(s) have been disapproved.',
      'success'
    )

    selectedIds.value = []
    selectAll.value = false

    await fetchSubmissions()
  } catch (err) {
    console.error(err)
    Swal.fire(
      'Error',
      err.response?.data?.message || 'Failed to disapprove proposals.',
      'error'
    )
  }
}


function hexToRgb(hex) {
  if (!hex) return null
  let h = hex.replace('#', '').trim()
  if (h.length === 3) h = h.split('').map(c => c + c).join('')
  if (h.length !== 6) return null
  const num = parseInt(h, 16)
  return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 }
}

function getTextColor(bgHex) {
  const rgb = hexToRgb(bgHex)
  if (!rgb) return '#111827' // gray-900
  // relative luminance / contrast heuristic
  const luminance = (0.2126 * rgb.r + 0.7152 * rgb.g + 0.0722 * rgb.b) / 255
  return luminance > 0.55 ? '#111827' : '#FFFFFF'
}

function statusStyle(submission) {
  const bg = submission.current_status_legend || '#E5E7EB' // gray-200
  return {
    backgroundColor: bg,
    color: getTextColor(bg),
    padding: '4px 10px',
    borderRadius: '9999px',
    fontWeight: '600',
    display: 'inline-block',
    lineHeight: '1.2',
    fontSize: '0.95rem',
  }
}
function hasReferenceId(val) {
  return val !== null && val !== undefined && val !== '' && Number(val) !== 0
}

const displaySubmissions = computed(() => {
  // ✅ Hide component projects (those with reference_id)
  return (submissionLists.value || []).filter(s => !hasReferenceId(s.reference_id))
})

</script>
<template>
  <Head :title="`Submissions: ${statusLabel}`" />

  <div class="w-full px-6"><br /><br />
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ statusLabel }}</h2>

    <!-- 💠 Forward to Council Button -->
    <div class="mb-4 flex justify-between items-center gap-4">
      <button
        v-if="canDisapprove"
        @click="disapproveSelected"
        class="flex items-center gap-2 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 disabled:opacity-50"
        :disabled="!selectedIds.length"
      >
        <!-- X icon -->
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round"
                d="M6 18L18 6M6 6l12 12" />
        </svg>
        Disapprove Proposal
      </button>

      <div class="flex gap-2">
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
          v-for="submission in displaySubmissions"
          :key="submission.submission_id ?? submission.concept_id"
          class="border-t"
        >

          <!-- Checkbox -->
          <td class="px-4 py-2">
            <input type="checkbox" v-model="selectedIds" :value="submission.submission_id ?? submission.concept_id" />
          </td>

          <!-- Proposal Code -->
          <td class="px-4 py-2 text-lg">{{ submission.proposal_code ?? '-' }}</td>

        <!--  PROJECT TITLE -->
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

        <!--  PROGRAM TITLE -->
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
            <span :style="statusStyle(submission)">
              {{ submission.current_status_title ?? '-' }}
            </span>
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
  </div>
</template>

